<?php

namespace Tests\Feature;

use App\Models\Finca;
use App\Models\Ganado;
use App\Models\Lote;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class PlanLimitsTest extends TestCase
{
    public function test_quotas_apply_per_account_in_web_and_api_until_a_payment_is_confirmed(): void
    {
        $buyer = User::factory()->create();
        $farm = Finca::factory()->conUbicacionCatalogada()->for($buyer)->create();
        $lots = Lote::factory()->count(2)->for($farm)->create();
        foreach ($lots as $lot) {
            Ganado::factory()->count(5)->for($lot)->create();
        }

        Finca::factory()->create();

        $subscriptionId = DB::table('billing_subscriptions')->insertGetId([
            'user_id' => $buyer->id,
            'reference' => (string) Str::uuid(),
            'amount_cents' => 19900,
            'status' => 'authorized',
        ]);

        $requests = [
            'fincas' => ['nombre' => 'Otra finca', 'estado_clave' => '01', 'municipio_clave' => '01001'],
            'lotes' => ['nombre' => 'Otro lote', 'finca_id' => $farm->id, 'estado' => 'Activo', 'produccion_minima_por_vaca' => 4],
            'ganado' => [
                'lote_id' => $lots->first()->id,
                'arete_siniiga' => 'MX-PLAN-11',
                'sexo' => 'Hembra',
                'fecha_ingreso' => today()->toDateString(),
                'estado_productivo' => 'En producción',
                'produccion_minima_diaria' => 4,
                'estado' => 'Activo',
            ],
        ];

        $this->actingAs($buyer)->get(route('subscription.show'))->assertOk()->assertSee('Tu plan actual · Gratis');
        foreach ($requests as $resource => $payload) {
            $this->from(route($resource.'.create'))->post(route($resource.'.store'), $payload)
                ->assertRedirect(route($resource.'.create'))->assertSessionHasErrors('plan');
        }

        $this->withToken($buyer->createToken('gantek-mobile')->plainTextToken);
        foreach ($requests as $resource => $payload) {
            $this->postJson('/api/'.$resource, $payload)->assertUnprocessable()->assertJsonValidationErrors('plan');
        }

        DB::table('billing_invoices')->insert([
            'id' => 'invoice-plan',
            'billing_subscription_id' => $subscriptionId,
            'status' => 'approved',
            'due_at' => now()->utc(),
            'modified_at' => now()->utc(),
            'paid_until' => now()->utc()->addDay(),
        ]);
        DB::table('billing_subscriptions')->where('id', $subscriptionId)->update(['status' => 'cancelled']);

        $this->get(route('subscription.show'))->assertOk()->assertSee('Tu plan actual · Premium');

        foreach ($requests as $resource => $payload) {
            $this->postJson('/api/'.$resource, $payload)->assertCreated();
        }

        $this->travel(2)->days();
        $this->get(route('subscription.show'))->assertOk()->assertSee('Tu plan actual · Gratis');
        $this->postJson('/api/lotes', array_replace($requests['lotes'], ['nombre' => 'Lote después del vencimiento']))
            ->assertUnprocessable()->assertJsonValidationErrors('plan');
        $this->assertDatabaseHas('ganado', ['arete_siniiga' => 'MX-PLAN-11']);
    }
}
