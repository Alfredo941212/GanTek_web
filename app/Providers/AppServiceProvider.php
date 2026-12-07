<?php

namespace App\Providers;

use App\Models\Finca;
use App\Models\Ganado;
use App\Models\Lote;
use App\Models\RegistroOrdenio;
use App\Models\Tarea;
use App\Models\Vacuna;
use App\Models\Vacunacion;
use App\Models\Veterinario;
use App\Policies\CatalogoPolicy;
use App\Policies\GanaderiaPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        View::composer('layouts.app', function ($view): void {
            $user = auth()->user();
            if (! $user) {
                return;
            }

            $tareas = Tarea::where('user_id', $user->id);
            $proximas = (clone $tareas)->where('estado', 'pendiente')->whereDate('fecha', '>=', today());
            $view->with('agendaPrioritarias', (clone $proximas)->where('prioridad', 'alta')->count());
            $view->with('agendaVencidas', (clone $tareas)->where(function ($query): void {
                $query->where('estado', 'vencida')->orWhere(function ($pendientes): void {
                    $pendientes->where('estado', 'pendiente')->whereDate('fecha', '<', today());
                });
            })->count());
            $view->with('agendaProximas', (clone $proximas)
                ->orderBy('fecha')->orderBy('hora')
                ->orderByRaw("CASE WHEN prioridad = 'alta' THEN 0 WHEN prioridad = 'media' THEN 1 ELSE 2 END")
                ->orderBy('id')->limit(4)->get());
        });

        foreach ([Finca::class, Lote::class, Ganado::class, Vacunacion::class, RegistroOrdenio::class] as $model) {
            Gate::policy($model, GanaderiaPolicy::class);
        }
        foreach ([Vacuna::class, Veterinario::class] as $model) {
            Gate::policy($model, CatalogoPolicy::class);
        }

        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by(mb_strtolower((string) $request->input('email')).'|'.$request->ip()),
            Limit::perMinute(30)->by($request->ip()),
        ]);
    }
}
