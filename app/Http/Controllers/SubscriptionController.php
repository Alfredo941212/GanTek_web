<?php

namespace App\Http\Controllers;

use App\Services\MercadoPagoSubscriptionService;
use App\Services\PlanLimitsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use RuntimeException;

class SubscriptionController extends Controller
{
    public function __construct(private MercadoPagoSubscriptionService $billing) {}

    public function show(Request $request, PlanLimitsService $plans): View
    {
        $subscription = $this->billing->subscription($request->user());
        $paidUntil = $subscription ? $this->billing->paidUntil($subscription->id) : null;
        $latestInvoice = $subscription ? $this->billing->invoices($subscription->id)->latest('due_at')->first() : null;
        $hasAccess = $paidUntil?->isFuture() ?? false;
        $status = match (true) {
            ! $subscription => 'available',
            $subscription->status === 'cancelled' => $hasAccess ? 'cancelled' : 'available',
            $subscription->status === 'paused' => 'paused',
            in_array($latestInvoice->status ?? null, ['rejected', 'recycling', 'cancelled', 'amount_mismatch'], true) => 'failed',
            $hasAccess => 'active',
            $paidUntil !== null => 'expired',
            default => 'pending',
        };

        $price = $subscription && $status !== 'available'
            ? $subscription->amount_cents / 100
            : config('services.mercado_pago.monthly_price');

        return view('subscription.show', [
            'enabled' => $this->billing->enabled(),
            'publicCheckoutUrl' => $this->billing->publicCheckoutUrl(),
            'subscription' => $subscription,
            'status' => $status,
            'price' => $price,
            'paidUntil' => $paidUntil?->timezone(config('app.timezone')),
            'hasAccess' => $hasAccess,
            'usage' => $plans->usage($request->user()),
            'nextCharge' => $subscription?->next_charge_at
                ? Carbon::parse($subscription->next_charge_at, 'UTC')->timezone(config('app.timezone'))
                : null,
        ]);
    }

    public function sendPublicPlanLink(Request $request): RedirectResponse
    {
        abort_unless($this->billing->publicCheckoutUrl(), 404);

        $user = $request->user();
        $link = URL::temporarySignedRoute('subscription.link-public', now()->addMinutes(30), [
            'account' => $user->id,
            'email_hash' => hash('sha256', $user->email),
        ]);

        Mail::raw("Abre este enlace con tu sesión de GanTek para vincular GanTek Premium:\n".$link,
            fn ($message) => $message->to($user->email)->subject('Vincula tu suscripción de GanTek'));

        return to_route('subscription.show')->with('success', 'Enviamos un enlace de vinculación a tu correo.');
    }

    public function linkPublicPlan(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless((string) $user->id === $request->query('account')
            && hash('sha256', $user->email) === $request->query('email_hash'), 403);

        try {
            $linked = $this->billing->linkPublicPlan($user);
        } catch (ConnectionException|RequestException|RuntimeException $error) {
            report($error);

            return to_route('subscription.show')->withErrors([
                'subscription' => 'No pudimos verificar la suscripción. Inténtalo de nuevo.',
            ]);
        }

        return $linked
            ? to_route('subscription.show')->with('success', 'Suscripción vinculada. Premium se activa al confirmar el pago.')
            : to_route('subscription.show')->withErrors([
                'subscription' => 'No pudimos vincular una suscripción única con el correo de esta cuenta.',
            ]);
    }

    public function start(Request $request): RedirectResponse
    {
        abort_unless($this->billing->enabled(), 503);

        try {
            $url = $this->billing->start($request->user());
        } catch (ConnectionException|RequestException $error) {
            $message = 'No pudimos conectar con Mercado Pago. Vuelve a intentarlo.';

            if (app()->environment('local')) {
                $message = $error instanceof RequestException
                    ? 'Mercado Pago respondió HTTP '.$error->response->status()
                    : 'PHP no pudo establecer conexión con Mercado Pago';

                $detail = $error instanceof RequestException ? $error->response->json('message') : null;

                if (is_string($detail) && trim($detail) !== '') {
                    $message .= ' · '.Str::limit(trim($detail), 240);
                }
            }

            return to_route('subscription.show')->withErrors(['subscription' => $message]);
        }

        return $url ? redirect()->away($url) : to_route('subscription.show');
    }

    public function cancel(Request $request): RedirectResponse
    {
        abort_unless($this->billing->enabled(), 503);
        $request->validate(['subscription_id' => ['required', 'integer']]);
        $subscription = $this->billing->subscription($request->user());
        abort_unless($subscription && $subscription->id === $request->integer('subscription_id'), 404);

        try {
            $this->billing->cancel($subscription);
        } catch (ConnectionException|RequestException|RuntimeException) {
            return to_route('subscription.show')->withErrors(['subscription' => 'Mercado Pago no confirmó la cancelación. Consulta tu suscripción y vuelve a intentarlo.']);
        }

        return to_route('subscription.show');
    }

    public function webhook(Request $request): Response
    {
        abort_unless($this->billing->enabled(), 503);
        $id = $this->billing->signedResourceId($request);
        abort_unless($id !== null, 401);

        try {
            $this->billing->sync((string) $request->input('type'), $id);
        } catch (ConnectionException|RequestException|RuntimeException) {
            return response('No se pudo conciliar la notificación.', 503);
        }

        return response('', 200);
    }
}
