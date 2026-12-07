<?php

namespace App\Services;

use App\Models\ConfiguracionProduccion;
use App\Models\PrecioLeche;
use App\Models\SesionOrdenio;
use App\Models\User;
use Carbon\Carbon;

class ReporteProduccionService
{
    public function resumen(
        User $user,
        string $desde,
        string $hasta
    ): array {

        /*
        |--------------------------------------------------------------------------
        | Configuración de producción
        |--------------------------------------------------------------------------
        */

        $config = ConfiguracionProduccion::firstOrCreate(
            ['user_id' => $user->id],
            [
                'meta_diaria_litros' => 120,
                'precio_litro' => 12,
            ]
        );

        $metaDiaria = (float) $config->meta_diaria_litros;

        /*
        |--------------------------------------------------------------------------
        | Precio actual
        |--------------------------------------------------------------------------
        */

        $precioActual = PrecioLeche::query()
            ->where('user_id', $user->id)
            ->whereNull('fecha_fin')
            ->latest('fecha_inicio')
            ->first();

        $precioLitroActual = $precioActual
            ? (float) $precioActual->precio_litro
            : 0;

        /*
        |--------------------------------------------------------------------------
        | Sesiones finalizadas
        |--------------------------------------------------------------------------
        */

        $sesiones = SesionOrdenio::query()
            ->where('user_id', $user->id)
            ->where('estado', 'finalizado')
            ->whereBetween('fecha', [
                $desde,
                $hasta,
            ])
            ->with([
                'grupo:id,nombre,orden',
            ])
            ->orderBy('fecha')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Producción total
        |--------------------------------------------------------------------------
        */

        $total = (float) $sesiones
            ->sum('litros_totales');

        /*
        |--------------------------------------------------------------------------
        | Días calendario del periodo
        |--------------------------------------------------------------------------
        */

        $diasPeriodo = max(
            Carbon::parse($desde)
                ->diffInDays(Carbon::parse($hasta)) + 1,
            1
        );

        /*
        |--------------------------------------------------------------------------
        | Producción diaria
        |--------------------------------------------------------------------------
        */

        $produccionAgrupada = $sesiones
            ->groupBy(function ($sesion) {
                return Carbon::parse(
                    $sesion->fecha
                )->toDateString();
            });

        $produccionDiaria = collect();

        $fechaActual = Carbon::parse($desde);
        $fechaFinal = Carbon::parse($hasta);

        while ($fechaActual->lte($fechaFinal)) {

            $fecha = $fechaActual->toDateString();

            $sesionesDia = $produccionAgrupada->get(
                $fecha,
                collect()
            );

            $litros = (float) $sesionesDia
                ->sum('litros_totales');

            /*
            |--------------------------------------------------------------------------
            | Precio histórico vigente
            |--------------------------------------------------------------------------
            */

            $precio = PrecioLeche::query()
                ->where('user_id', $user->id)
                ->whereDate(
                    'fecha_inicio',
                    '<=',
                    $fecha
                )
                ->where(function ($query) use ($fecha) {
                    $query
                        ->whereNull('fecha_fin')
                        ->orWhereDate(
                            'fecha_fin',
                            '>=',
                            $fecha
                        );
                })
                ->latest('fecha_inicio')
                ->first();

            $precioLitroDia = $precio
                ? (float) $precio->precio_litro
                : 0;

            /*
            |--------------------------------------------------------------------------
            | Cumplimiento diario
            |--------------------------------------------------------------------------
            */

            $cumplimientoDia = $metaDiaria > 0
                ? ($litros / $metaDiaria) * 100
                : 0;

            /*
            |--------------------------------------------------------------------------
            | Ingreso diario
            |--------------------------------------------------------------------------
            */

            $ingresoDia =
                $litros * $precioLitroDia;

            /*
            |--------------------------------------------------------------------------
            | Diferencia e impacto económico diario
            |--------------------------------------------------------------------------
            */

            $diferenciaDia =
                $litros - $metaDiaria;

            $impactoDia =
                $diferenciaDia * $precioLitroDia;

            $produccionDiaria->push([
                'fecha' => $fecha,

                'litros' => round(
                    $litros,
                    2
                ),

                'meta' => round(
                    $metaDiaria,
                    2
                ),

                'cumplimiento' => round(
                    $cumplimientoDia,
                    2
                ),

                'precio_litro' => round(
                    $precioLitroDia,
                    2
                ),

                'ingreso_estimado' => round(
                    $ingresoDia,
                    2
                ),

                'diferencia' => round(
                    $diferenciaDia,
                    2
                ),

                'impacto_estimado' => round(
                    $impactoDia,
                    2
                ),

                'sesiones' =>
                    $sesionesDia->count(),
            ]);

            $fechaActual->addDay();
        }

        /*
        |--------------------------------------------------------------------------
        | Indicadores generales
        |--------------------------------------------------------------------------
        */

        $promedio = $total / $diasPeriodo;

        $cumplimiento = $metaDiaria > 0
            ? ($promedio / $metaDiaria) * 100
            : 0;

        /*
        |--------------------------------------------------------------------------
        | Estado
        |--------------------------------------------------------------------------
        */

        if ($sesiones->isEmpty()) {

            $estado = 'sin_datos';
            $cumplimientoGeneral = null;

        } else {

            $cumplimientoGeneral = $cumplimiento;

            if ($cumplimiento >= 95) {
                $estado = 'normal';
            } elseif ($cumplimiento >= 80) {
                $estado = 'atencion';
            } else {
                $estado = 'produccion_baja';
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Indicadores económicos
        |--------------------------------------------------------------------------
        */

        $ingresoEstimado = (float) $produccionDiaria
            ->sum('ingreso_estimado');

        if ($sesiones->isEmpty()) {

            $metaPeriodo = null;
            $diferenciaLitros = null;
            $impactoEstimado = null;

        } else {

            $metaPeriodo =
                $metaDiaria * $diasPeriodo;

            $diferenciaLitros =
                $total - $metaPeriodo;

            $impactoEstimado = (float)
                $produccionDiaria
                    ->sum('impacto_estimado');
        }

        /*
        |--------------------------------------------------------------------------
        | Producción por grupo
        |--------------------------------------------------------------------------
        */

        $porGrupo = $sesiones
            ->groupBy('grupo_ordenio_id')
            ->map(function ($sesionesGrupo) {

                $primera = $sesionesGrupo->first();

                return [
                    'grupo' =>
                        $primera->grupo?->nombre
                        ?? 'Sin grupo',

                    'litros' => round(
                        (float) $sesionesGrupo
                            ->sum('litros_totales'),
                        2
                    ),

                    'sesiones' =>
                        $sesionesGrupo->count(),
                ];
            })
            ->values();

        /*
        |--------------------------------------------------------------------------
        | Respuesta
        |--------------------------------------------------------------------------
        */

        return [

            'total' => round(
                $total,
                2
            ),

            'promedio' => round(
                $promedio,
                2
            ),

            'dias' => $diasPeriodo,

            'dias_con_produccion' =>
                $produccionAgrupada->count(),

            'sesiones' =>
                $sesiones->count(),

            'vacas_atendidas' =>
                (int) $sesiones
                    ->sum('cantidad_vacas'),

            'meta_diaria' => round(
                $metaDiaria,
                2
            ),

            'meta_periodo' =>
                $metaPeriodo !== null
                    ? round($metaPeriodo, 2)
                    : null,

            'cumplimiento' =>
                $cumplimientoGeneral !== null
                    ? round(
                        $cumplimientoGeneral,
                        2
                    )
                    : null,

            'estado' => $estado,

            'precio_actual' => round(
                $precioLitroActual,
                2
            ),

            'ingreso_estimado' => round(
                $ingresoEstimado,
                2
            ),

            'diferencia_litros' =>
                $diferenciaLitros !== null
                    ? round(
                        $diferenciaLitros,
                        2
                    )
                    : null,

            'impacto_estimado' =>
                $impactoEstimado !== null
                    ? round(
                        $impactoEstimado,
                        2
                    )
                    : null,

            'diaria' =>
                $produccionDiaria,

            'grupos' =>
                $porGrupo,
        ];
    }
}