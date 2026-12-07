<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ConfiguracionProduccion;
use App\Models\PrecioLeche;
use App\Models\SesionOrdenio;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AnalisisProduccionController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        /*
        |--------------------------------------------------------------------------
        | Periodo
        |--------------------------------------------------------------------------
        */

        $desde = $request->query(
            'desde',
            now()->subDays(6)->toDateString()
        );

        $hasta = $request->query(
            'hasta',
            now()->toDateString()
        );

        /*
        |--------------------------------------------------------------------------
        | Configuración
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

        $precioLitro = $precioActual
            ? (float) $precioActual->precio_litro
            : 0;

        /*
        |--------------------------------------------------------------------------
        | Producción total
        |--------------------------------------------------------------------------
        */

        $produccionTotal = (float) SesionOrdenio::query()
            ->where('user_id', $user->id)
            ->whereBetween('fecha', [$desde, $hasta])
            ->where('estado', 'finalizado')
            ->sum('litros_totales');

        /*
        |--------------------------------------------------------------------------
        | Días del periodo
        |--------------------------------------------------------------------------
        */

        $dias = max(
            Carbon::parse($desde)
                ->diffInDays(Carbon::parse($hasta)) + 1,
            1
        );

        /*
        |--------------------------------------------------------------------------
        | Producción diaria + precio histórico
        |--------------------------------------------------------------------------
        */

        $produccionDiaria = SesionOrdenio::query()
            ->where('user_id', $user->id)
            ->whereBetween('fecha', [$desde, $hasta])
            ->where('estado', 'finalizado')
            ->selectRaw(
                'DATE(fecha) as fecha, SUM(litros_totales) as litros'
            )
            ->groupByRaw('DATE(fecha)')
            ->orderBy('fecha')
            ->get()
            ->map(function ($registro) use ($metaDiaria, $user) {

                $fecha = Carbon::parse(
                    $registro->fecha
                )->format('Y-m-d');

                $litros = (float) $registro->litros;

                /*
                |--------------------------------------------------------------------------
                | Precio vigente en esa fecha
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

                return [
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
                ];
            });

        /*
        |--------------------------------------------------------------------------
        | Indicadores productivos
        |--------------------------------------------------------------------------
        */

        $promedioDiario =
            $produccionTotal / $dias;

        if ($produccionDiaria->isEmpty()) {

            $cumplimiento = null;
            $estado = 'sin_datos';

        } else {

            $cumplimiento = $metaDiaria > 0
                ? ($promedioDiario / $metaDiaria) * 100
                : 0;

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
        | Ingreso estimado
        |--------------------------------------------------------------------------
        */

        $ingresoEstimado = (float) $produccionDiaria
            ->sum('ingreso_estimado');

        /*
        |--------------------------------------------------------------------------
        | Diferencia e impacto económico
        |--------------------------------------------------------------------------
        */

        if ($produccionDiaria->isEmpty()) {

            $diferenciaLitros = null;
            $impactoEstimado = null;

        } else {

            $metaPeriodo =
                $metaDiaria * $dias;

            $diferenciaLitros =
                $produccionTotal - $metaPeriodo;

            /*
            |--------------------------------------------------------------------------
            | Impacto usando precio histórico diario
            |--------------------------------------------------------------------------
            */

            $impactoEstimado = 0;

            $fechaActual = Carbon::parse($desde);
            $fechaFinal = Carbon::parse($hasta);

            while ($fechaActual->lte($fechaFinal)) {

                $fecha =
                    $fechaActual->format('Y-m-d');

                $produccionDia = $produccionDiaria
                    ->firstWhere(
                        'fecha',
                        $fecha
                    );

                $litrosDia = $produccionDia
                    ? (float) $produccionDia['litros']
                    : 0;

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

                $precioDia = $precio
                    ? (float) $precio->precio_litro
                    : 0;

                $diferenciaDia =
                    $litrosDia - $metaDiaria;

                $impactoEstimado +=
                    $diferenciaDia * $precioDia;

                $fechaActual->addDay();
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Respuesta
        |--------------------------------------------------------------------------
        */

        return response()->json([

            'user_id' => $user->id,

            'periodo' => [
                'desde' => $desde,
                'hasta' => $hasta,
                'dias' => $dias,
            ],

            'produccion_total' => round(
                $produccionTotal,
                2
            ),

            'promedio_diario' => round(
                $promedioDiario,
                2
            ),

            'meta_diaria' => round(
                $metaDiaria,
                2
            ),

            'cumplimiento' =>
                $cumplimiento !== null
                    ? round(
                        $cumplimiento,
                        2
                    )
                    : null,

            'estado' => $estado,

            'precio_litro' => round(
                $precioLitro,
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

            'produccion_diaria' =>
                $produccionDiaria,
        ]);
    }
}