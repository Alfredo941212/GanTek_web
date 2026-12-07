<?php

namespace App\Services;

use App\Models\ConfiguracionProduccion;
use App\Models\PrecioLeche;
use App\Models\SesionOrdenio;
use App\Models\User;
use Carbon\Carbon;

class ReporteProduccionService
{
    /** @return array<string, mixed> */
    public function resumen(User $user, string $desde, string $hasta): array
    {
        $config = ConfiguracionProduccion::firstOrCreate(
            ['user_id' => $user->id],
            ['meta_diaria_litros' => 120, 'precio_litro' => 12],
        );
        $metaDiaria = (float) $config->meta_diaria_litros;
        $precioActual = PrecioLeche::query()->where('user_id', $user->id)
            ->whereNull('fecha_fin')->latest('fecha_inicio')->first();
        $precios = PrecioLeche::query()->where('user_id', $user->id)
            ->whereDate('fecha_inicio', '<=', $hasta)
            ->where(fn ($query) => $query->whereNull('fecha_fin')->orWhereDate('fecha_fin', '>=', $desde))
            ->orderByDesc('fecha_inicio')->get();
        $sesiones = SesionOrdenio::query()->where('user_id', $user->id)
            ->where('estado', 'finalizado')->whereBetween('fecha', [$desde, $hasta])
            ->with('grupo:id,nombre,orden')->orderBy('fecha')->get();
        $total = (float) $sesiones->sum('litros_totales');
        $diasPeriodo = (int) Carbon::parse($desde)->diffInDays(Carbon::parse($hasta)) + 1;
        $agrupadas = $sesiones->groupBy(fn ($sesion): string => Carbon::parse($sesion->fecha)->toDateString());
        $diaria = $agrupadas->map(function ($sesionesDia, string $fecha) use ($precios, $metaDiaria): array {
            $litros = (float) $sesionesDia->sum('litros_totales');
            $precio = $precios->first(fn (PrecioLeche $precio): bool => Carbon::parse($precio->fecha_inicio)->toDateString() <= $fecha
                && ($precio->fecha_fin === null || Carbon::parse($precio->fecha_fin)->toDateString() >= $fecha));
            $precioDia = $precio ? (float) $precio->precio_litro : null;
            $diferencia = $litros - $metaDiaria;

            return [
                'fecha' => $fecha,
                'litros' => round($litros, 2),
                'meta' => round($metaDiaria, 2),
                'cumplimiento' => $metaDiaria > 0 ? round($litros / $metaDiaria * 100, 2) : 0,
                'precio_litro' => $precioDia !== null ? round($precioDia, 2) : null,
                'ingreso_estimado' => $precioDia !== null ? round($litros * $precioDia, 2) : null,
                'diferencia' => round($diferencia, 2),
                'impacto_estimado' => $precioDia !== null ? round($diferencia * $precioDia, 2) : null,
                'sesiones' => $sesionesDia->count(),
            ];
        })->values();
        $diasRegistrados = $diaria->count();
        $promedio = $diasRegistrados ? $total / $diasRegistrados : null;
        $cumplimiento = $promedio !== null ? ($metaDiaria > 0 ? $promedio / $metaDiaria * 100 : 0) : null;
        $estado = match (true) {
            $cumplimiento === null => 'sin_datos',
            $cumplimiento >= 95 => 'normal',
            $cumplimiento >= 80 => 'atencion',
            default => 'produccion_baja',
        };
        $faltanPrecios = $diaria->contains(fn (array $dia): bool => $dia['precio_litro'] === null);
        $grupos = $sesiones->groupBy('grupo_ordenio_id')->map(fn ($grupo): array => [
            'grupo' => $grupo->first()->grupo?->nombre ?? 'Sin grupo',
            'litros' => round((float) $grupo->sum('litros_totales'), 2),
            'sesiones' => $grupo->count(),
        ])->values();

        return [
            'total' => round($total, 2),
            'promedio' => $promedio !== null ? round($promedio, 2) : null,
            'dias' => $diasPeriodo,
            'dias_con_produccion' => $diasRegistrados,
            'sesiones' => $sesiones->count(),
            'vacas_atendidas' => (int) $sesiones->sum('cantidad_vacas'),
            'meta_diaria' => round($metaDiaria, 2),
            'meta_periodo' => $diasRegistrados ? round($metaDiaria * $diasRegistrados, 2) : null,
            'cumplimiento' => $cumplimiento !== null ? round($cumplimiento, 2) : null,
            'estado' => $estado,
            'precio_actual' => $precioActual ? round((float) $precioActual->precio_litro, 2) : null,
            'ingreso_estimado' => $diasRegistrados && ! $faltanPrecios ? round((float) $diaria->sum('ingreso_estimado'), 2) : null,
            'diferencia_litros' => $diasRegistrados ? round($total - $metaDiaria * $diasRegistrados, 2) : null,
            'impacto_estimado' => $diasRegistrados && ! $faltanPrecios
                ? round((float) $diaria->sum(fn (array $dia): float => ($dia['litros'] - $metaDiaria) * $dia['precio_litro']), 2)
                : null,
            'faltan_precios' => $faltanPrecios,
            'diaria' => $diaria,
            'grupos' => $grupos,
        ];
    }
}
