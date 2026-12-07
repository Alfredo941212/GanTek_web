<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\MercadoPagoSubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class SubscriptionBillingTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorization_does_not_activate_the_plan_and_a_confirmed_invoice_is_applied_once(): void
    {
        config([
            'services.mercado_pago.token' => 'test-token',
            'services.mercado_pago.webhook_secret' => 'test-secret',
            'services.mercado_pago.monthly_price' => '329',
        ]);
        $this->travelTo(now()->setDate(2027, 1, 5)->startOfDay());
        $user = User::factory()->create();
        $status = 'authorized';

        Http::preventStrayRequests();
        Http::fake([
            'https://api.mercadopago.com/preapproval' => fn ($request) => Http::response([
                'id' => 'subscription123',
                'external_reference' => $request['external_reference'],
                'status' => 'pending',
                'init_point' => 'https://www.mercadopago.com.mx/subscriptions/checkout?preapproval_id=subscription123',
            ]),
            'https://api.mercadopago.com/preapproval/subscription123' => function () use (&$status) {
                return Http::response([
                    'id' => 'subscription123',
                    'external_reference' => DB::table('billing_subscriptions')->value('reference'),
                    'status' => $status,
                    'next_payment_date' => '2027-02-05T12:00:00Z',
                ]);
            },
            'https://api.mercadopago.com/authorized_payments/123' => Http::response([
                'preapproval_id' => 'subscription123',
                'debit_date' => '2027-01-05T12:00:00Z',
                'last_modified' => '2027-01-05T12:10:00Z',
                'status' => 'processed',
                'payment' => ['id' => 456, 'status' => 'approved'],
            ]),
            'https://api.mercadopago.com/v1/payments/456' => Http::response([
                'currency_id' => 'MXN',
                'transaction_amount' => 329,
                'status' => 'approved',
            ]),
        ]);

        $this->actingAs($user)->get(route('subscription.show'))
            ->assertOk()->assertSee('Suscribirme con Mercado Pago');
        $this->post(route('subscription.start'))->assertRedirectContains('mercadopago.com.mx');
        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && $request->url() === 'https://api.mercadopago.com/preapproval'
            && (float) $request['auto_recurring']['transaction_amount'] === 329.0);

        $subscription = app(MercadoPagoSubscriptionService::class)->subscription($user);

        $this->notify('subscription_preapproval', 'subscription123')->assertOk();
        $this->assertNull(app(MercadoPagoSubscriptionService::class)->paidUntil($subscription->id));
        $this->get(route('subscription.show'))->assertOk()->assertSee('Pago en proceso');

        $this->postJson('/api/webhooks/mercado-pago?data.id=123', [
            'type' => 'subscription_authorized_payment',
        ])->assertUnauthorized();
        $this->assertDatabaseCount('billing_invoices', 0);

        $this->notify('subscription_authorized_payment', '123')->assertOk();
        $this->notify('subscription_authorized_payment', '123')->assertOk();
        $this->assertDatabaseCount('billing_invoices', 1);
        $this->assertDatabaseHas('billing_invoices', [
            'status' => 'approved',
            'paid_until' => '2027-02-05 12:00:00',
        ]);

        $this->get(route('subscription.show'))->assertOk()->assertSee('Plan activo');

        $status = 'cancelled';
        $this->post(route('subscription.cancel'), ['subscription_id' => $subscription->id])
            ->assertRedirect(route('subscription.show'));
        $this->assertDatabaseHas('billing_subscriptions', ['id' => $subscription->id, 'status' => 'cancelled']);
        $this->assertTrue(app(MercadoPagoSubscriptionService::class)->paidUntil($subscription->id)->isFuture());
        $this->get(route('subscription.show'))->assertOk()->assertSee('Renovación cancelada');
    }

    private function notify(string $topic, string $id): TestResponse
    {
        $timestamp = (string) now()->timestamp;
        $signature = hash_hmac('sha256', "id:$id;request-id:test-request;ts:$timestamp;", 'test-secret');

        return $this->postJson('/api/webhooks/mercado-pago?data.id='.$id, ['type' => $topic], [
            'x-request-id' => 'test-request',
            'x-signature' => "ts=$timestamp,v1=$signature",
        ]);
    }
}
