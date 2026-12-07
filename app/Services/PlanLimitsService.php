<?php

namespace App\Services;

use App\Models\Finca;
use App\Models\Ganado;
use App\Models\Lote;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PlanLimitsService
{
    private const FREE_LIMITS = [
        Finca::class => ['label' => 'fincas', 'limit' => 1],
        Lote::class => ['label' => 'lotes', 'limit' => 2],
        Ganado::class => ['label' => 'animales', 'limit' => 10],
    ];

    public function __construct(private MercadoPagoSubscriptionService $billing) {}

    public function isPremium(User $user): bool
    {
        $subscription = $this->billing->subscription($user);

        return $subscription !== null
            && ($this->billing->paidUntil($subscription->id)?->isFuture() ?? false);
    }

    /** @return list<array{label: string, limit: int, count: int}> */
    public function usage(User $user): array
    {
        $usage = [];

        foreach (self::FREE_LIMITS as $model => $quota) {
            $usage[] = $quota + ['count' => $model::query()->forUser($user)->count()];
        }

        return $usage;
    }

    /**
     * @template TModel of Model
     *
     * @param  class-string<TModel>  $model
     * @param  Closure(): TModel  $create
     * @return TModel
     */
    public function create(User $user, string $model, Closure $create): Model
    {
        return DB::transaction(function () use ($user, $model, $create): Model {
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            $quota = self::FREE_LIMITS[$model];

            if (! $this->isPremium($user) && $model::query()->forUser($user)->count() >= $quota['limit']) {
                throw ValidationException::withMessages([
                    'plan' => "Alcanzaste el límite del plan Gratis para {$quota['label']} ({$quota['limit']}). Libera espacio o contrata Premium para agregar más.",
                ]);
            }

            return $create();
        });
    }
}
