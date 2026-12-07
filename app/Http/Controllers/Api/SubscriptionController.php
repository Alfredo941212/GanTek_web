<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MercadoPagoSubscriptionService;
use App\Services\PlanLimitsService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class SubscriptionController extends Controller
{
    public function __construct(
        private MercadoPagoSubscriptionService $billing
    ) {}

    public function show(Request $request, PlanLimitsService $plans): JsonResponse
    {
        $subscription = $this->billing->subscription($request->user());

        $paidUntil = $subscription
            ? $this->billing->paidUntil($subscription->id)
            : null;

        $latestInvoice = $subscription
            ? $this->billing->invoices($subscription->id)
                ->latest('due_at')
                ->first()
            : null;

        $hasAccess = $paidUntil?->isFuture() ?? false;

        $status = match (true) {
            ! $subscription => 'available',
            $subscription->status === 'cancelled' =>
                $hasAccess ? 'cancelled' : 'available',
            $subscription->status === 'paused' => 'paused',
            in_array(
                $latestInvoice->status ?? null,
                ['rejected', 'recycling', 'cancelled', 'amount_mismatch'],
                true
            ) => 'failed',
            $hasAccess => 'active',
            $paidUntil !== null => 'expired',
            default => 'pending',
        };

        $price = $subscription && $status !== 'available'
            ? $subscription->amount_cents / 100
            : config('services.mercado_pago.monthly_price');

        return response()->json([
            'enabled' => $this->billing->enabled(),
            'plan' => $hasAccess ? 'premium' : 'free',
            'status' => $status,
            'price' => (float) $price,
            'currency' => 'MXN',
            'has_access' => $hasAccess,
            'subscription_id' => $subscription?->id,
            'paid_until' => $paidUntil?->toIso8601String(),
            'next_charge_at' => $subscription?->next_charge_at,
            'usage' => $plans->usage($request->user()),
        ]);
    }

    public function start(Request $request): JsonResponse
    {
        if (! $this->billing->enabled()) {
            return response()->json([
                'message' => 'Los pagos no están disponibles actualmente.',
            ], 503);
        }

        try {
            $url = $this->billing->start($request->user());
        } catch (ConnectionException|RequestException|RuntimeException $error) {
            report($error);

            return response()->json([
                'message' => 'No se pudo iniciar la suscripción. Inténtalo nuevamente.',
            ], 502);
        }

        if (! $url) {
            return response()->json([
                'message' => 'No hay un nuevo enlace de pago disponible. Consulta el estado de tu suscripción.',
                'checkout_url' => null,
            ], 409);
        }

        return response()->json([
            'message' => 'Enlace de pago generado correctamente.',
            'checkout_url' => $url,
        ]);
    }

    public function cancel(Request $request): JsonResponse
    {
        if (! $this->billing->enabled()) {
            return response()->json([
                'message' => 'El servicio de suscripciones no está disponible.',
            ], 503);
        }

        $validated = $request->validate([
            'subscription_id' => ['required', 'integer'],
        ]);

        $subscription = $this->billing->subscription($request->user());

        if (! $subscription ||
            (int) $subscription->id !== (int) $validated['subscription_id']) {
            return response()->json([
                'message' => 'Suscripción no encontrada.',
            ], 404);
        }

        try {
            $this->billing->cancel($subscription);
        } catch (ConnectionException|RequestException|RuntimeException $error) {
            report($error);

            return response()->json([
                'message' => 'No se pudo confirmar la cancelación.',
            ], 502);
        }

        return response()->json([
            'message' => 'Solicitud de cancelación procesada.',
        ]);
    }
}
