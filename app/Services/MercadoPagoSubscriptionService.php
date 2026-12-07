<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use stdClass;

class MercadoPagoSubscriptionService
{
    public function enabled(): bool
    {
        return filled(config('services.mercado_pago.token'))
            && filled(config('services.mercado_pago.webhook_secret'))
            && preg_match('/^[1-9][0-9]{0,5}(\.[0-9]{1,2})?$/D', (string) config('services.mercado_pago.monthly_price')) === 1;
    }

    public function subscription(User $user): ?stdClass
    {
        return $this->subscriptions()->where('user_id', $user->id)->latest('id')->first();
    }

    public function invoices(int $subscriptionId): Builder
    {
        return DB::table('billing_invoices')->where('billing_subscription_id', $subscriptionId);
    }

    public function start(User $user): ?string
    {
        [$subscription, $created] = DB::transaction(function () use ($user): array {
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $subscription = $this->subscription($user);

            if ($subscription && ($subscription->status !== 'cancelled' || $this->paidUntil($subscription->id)?->isFuture())) {
                return [$subscription, false];
            }

            $id = $this->subscriptions()->insertGetId([
                'user_id' => $user->id,
                'reference' => (string) Str::uuid(),
                'amount_cents' => (int) round((float) config('services.mercado_pago.monthly_price') * 100),
                'status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return [$this->subscriptions()->find($id), true];
        });

        if ($subscription->provider_id) {
            return $subscription->status === 'pending' ? $this->checkoutUrl($subscription->checkout_url) : null;
        }

        if (! $created) {
            $results = $this->client()->get('/preapproval/search', [
                'external_reference' => $subscription->reference,
            ])->throw()->json('results', []);
            $remote = collect($results)->firstWhere('external_reference', $subscription->reference);

            if (! $remote) {
                return null;
            }
        } else {
            $response = $this->client()->post('/preapproval', [
                'reason' => 'Plan mensual GanTek',
                'external_reference' => $subscription->reference,
                'payer_email' => $user->email,
                'auto_recurring' => [
                    'frequency' => 1,
                    'frequency_type' => 'months',
                    'transaction_amount' => $subscription->amount_cents / 100,
                    'currency_id' => 'MXN',
                ],
                'back_url' => route('subscription.show'),
                'status' => 'pending',
            ]);

            if (in_array($response->status(), [400, 401, 403, 422], true)) {
                $this->subscriptions()->where('id', $subscription->id)->whereNull('provider_id')->delete();
            }

            $remote = $response->throw()->json();
        }

        $this->syncSubscription($remote, $subscription->reference);

        return ($remote['status'] ?? null) === 'pending'
            ? $this->checkoutUrl($remote['init_point'] ?? null)
            : null;
    }

    public function cancel(stdClass $subscription): void
    {
        if (! $subscription->provider_id || $subscription->status === 'cancelled') {
            return;
        }

        $remote = $this->client()->put('/preapproval/'.$subscription->provider_id, [
            'status' => 'cancelled',
        ])->throw()->json();

        if (($remote['status'] ?? null) !== 'cancelled') {
            throw new RuntimeException('Mercado Pago no confirmó la cancelación.');
        }

        $this->subscriptions()->where('id', $subscription->id)->update([
            'status' => 'cancelled',
            'next_charge_at' => null,
            'updated_at' => now(),
        ]);
    }

    public function paidUntil(int $subscriptionId): ?Carbon
    {
        return $this->date($this->invoices($subscriptionId)->max('paid_until'));
    }

    public function signedResourceId(Request $request): ?string
    {
        $id = $request->query('data_id');
        $requestId = $request->header('x-request-id');
        $parts = [];

        foreach (explode(',', (string) $request->header('x-signature')) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');
            $parts[trim($key)] = trim($value);
        }

        $timestamp = $parts['ts'] ?? '';
        $signature = $parts['v1'] ?? '';
        $secret = (string) config('services.mercado_pago.webhook_secret');

        if (! is_string($id) || ! ctype_alnum($id) || ! $requestId || ! ctype_digit($timestamp) || $secret === '') {
            return null;
        }

        $manifest = 'id:'.strtolower($id).";request-id:$requestId;ts:$timestamp;";

        return hash_equals(hash_hmac('sha256', $manifest, $secret), $signature) ? $id : null;
    }

    public function sync(string $topic, string $id): void
    {
        if ($topic === 'subscription_preapproval') {
            $this->syncSubscription($this->client()->get('/preapproval/'.$id)->throw()->json());

            return;
        }

        if ($topic !== 'subscription_authorized_payment') {
            return;
        }

        $invoice = $this->client()->get('/authorized_payments/'.$id)->throw()->json();
        $providerId = $invoice['preapproval_id'] ?? null;

        if (! is_string($providerId) || ! ctype_alnum($providerId)) {
            return;
        }

        $remote = $this->client()->get('/preapproval/'.$providerId)->throw()->json();
        $this->syncSubscription($remote);

        DB::transaction(function () use ($id, $invoice, $providerId): void {
            $subscription = $this->subscriptions()->where('provider_id', $providerId)->lockForUpdate()->first();
            $dueAt = $this->date($invoice['debit_date'] ?? null);
            $modifiedAt = $this->date($invoice['last_modified'] ?? null);

            if (! $subscription || ! $dueAt || ! $modifiedAt) {
                return;
            }

            $existing = $this->invoices($subscription->id)->where('id', $id)->first();

            if ($existing && $this->date($existing->modified_at)->gt($modifiedAt)) {
                return;
            }

            $status = data_get($invoice, 'payment.status') ?: ($invoice['status'] ?? 'pending');
            $paidUntil = null;

            if ($status === 'approved') {
                $paymentId = data_get($invoice, 'payment.id');
                if (! ctype_digit((string) $paymentId)) {
                    throw new RuntimeException('La factura aprobada no contiene un ID de pago.');
                }

                $payment = $this->client()->get('/v1/payments/'.$paymentId)->throw()->json();
                $status = $payment['status'] ?? 'pending';

                if ($status === 'approved'
                    && ($payment['currency_id'] ?? null) === 'MXN'
                    && (int) round((float) ($payment['transaction_amount'] ?? 0) * 100) === $subscription->amount_cents) {
                    $paidUntil = $dueAt->copy()->addMonthNoOverflow();
                }
            }

            DB::table('billing_invoices')->updateOrInsert(['id' => $id], [
                'billing_subscription_id' => $subscription->id,
                'status' => $paidUntil ? 'approved' : ($status === 'approved' ? 'amount_mismatch' : $status),
                'due_at' => $dueAt,
                'modified_at' => $modifiedAt,
                'paid_until' => $paidUntil,
            ]);
        });
    }

    private function syncSubscription(array $remote, ?string $expectedReference = null): void
    {
        $reference = $remote['external_reference'] ?? null;
        $id = $remote['id'] ?? null;

        if (! is_string($reference) || ! is_string($id) || ! ctype_alnum($id)
            || ($expectedReference !== null && $expectedReference !== $reference)) {
            return;
        }

        $this->subscriptions()->where('reference', $reference)
            ->where(fn (Builder $query) => $query->whereNull('provider_id')->orWhere('provider_id', $id))
            ->where('status', '!=', 'cancelled')
            ->update([
                'provider_id' => $id,
                'checkout_url' => $this->checkoutUrl($remote['init_point'] ?? null),
                'status' => $remote['status'] ?? 'pending',
                'next_charge_at' => $this->date($remote['next_payment_date'] ?? null),
                'updated_at' => now(),
            ]);
    }

    private function date(?string $value): ?Carbon
    {
        return $value ? Carbon::parse($value, 'UTC')->utc() : null;
    }

    private function checkoutUrl(?string $value): ?string
    {
        $url = parse_url($value ?? '');

        return ($url['scheme'] ?? null) === 'https'
            && in_array($url['host'] ?? null, ['www.mercadopago.com.mx', 'www.mercadopago.com'], true)
            && ! isset($url['user']) && ! isset($url['pass']) ? $value : null;
    }

    private function subscriptions(): Builder
    {
        return DB::table('billing_subscriptions');
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl('https://api.mercadopago.com')
            ->withToken((string) config('services.mercado_pago.token'))
            ->acceptJson()
            ->connectTimeout(5)
            ->timeout(12);
    }
}
