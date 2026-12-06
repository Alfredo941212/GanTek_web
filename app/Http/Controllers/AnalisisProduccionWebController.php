<?php

namespace App\Http\Controllers;

use App\Models\ConfiguracionProduccion;
use App\Models\PrecioLeche;
use App\Models\SesionOrdenio;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AnalisisProduccionWebController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        /*
        |--------------------------------------------------------------------------
        | Periodo
        |--------------------------------------------------------------------------
        */

        $desde = $request->input(
            'desde',
            now()->subDays(6)->toDateString()
        );

        $hasta = $request->input(
            'hasta',
            now()->toDateString()
        );

        /*
        |--------------------------------------------------------------------------
        | Configuración del productor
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
        | Precio actual de la leche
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
        | Cantidad de días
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

                $fecha = Carbon::parse($registro->fecha)
                    ->format('Y-m-d');

                $litros = (float) $registro->litros;

                /*
                |--------------------------------------------------------------------------
                | Precio vigente para ese día
                |--------------------------------------------------------------------------
                */

                $precio = PrecioLeche::query()
                    ->where('user_id', $user->id)
                    ->whereDate('fecha_inicio', '<=', $fecha)
                    ->where(function ($query) use ($fecha) {
                        $query
                            ->whereNull('fecha_fin')
                            ->orWhereDate('fecha_fin', '>=', $fecha);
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

                $ingresoDia = $litros * $precioLitroDia;

                return [
                    'fecha' => $fecha,
                    'litros' => round($litros, 2),
                    'meta' => round($metaDiaria, 2),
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

        $promedioDiario = $produccionTotal / $dias;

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
| Indicadores económicos
|--------------------------------------------------------------------------
*/

        $ingresoEstimado = (float) $produccionDiaria
            ->sum('ingreso_estimado');

        if ($produccionDiaria->isEmpty()) {

            $diferenciaLitros = null;
            $impactoEstimado = null;
        } else {

            /*
    |--------------------------------------------------------------------------
    | Diferencia contra la meta del periodo completo
    |--------------------------------------------------------------------------
    */

            $metaPeriodo = $metaDiaria * $dias;

            $diferenciaLitros =
                $produccionTotal - $metaPeriodo;

            /*
    |--------------------------------------------------------------------------
    | Impacto económico usando precio histórico por día
    |--------------------------------------------------------------------------
    */

            $impactoEstimado = 0;

            $fechaActual = Carbon::parse($desde);
            $fechaFinal = Carbon::parse($hasta);

            while ($fechaActual->lte($fechaFinal)) {

                $fecha = $fechaActual->format('Y-m-d');

                /*
        | Producción registrada para ese día.
        | Si no hubo registro, se considera 0 L
        | para comparar contra la meta del periodo.
        */

                $produccionDia = $produccionDiaria
                    ->firstWhere('fecha', $fecha);

                $litrosDia = $produccionDia
                    ? (float) $produccionDia['litros']
                    : 0;

                /*
        | Buscar precio histórico vigente
        | para esa fecha.
        */

                $precio = PrecioLeche::query()
                    ->where('user_id', $user->id)
                    ->whereDate('fecha_inicio', '<=', $fecha)
                    ->where(function ($query) use ($fecha) {
                        $query
                            ->whereNull('fecha_fin')
                            ->orWhereDate('fecha_fin', '>=', $fecha);
                    })
                    ->latest('fecha_inicio')
                    ->first();

                $precioDia = $precio
                    ? (float) $precio->precio_litro
                    : 0;

                /*
        | Diferencia e impacto del día
        */

                $diferenciaDia =
                    $litrosDia - $metaDiaria;

                $impactoEstimado +=
                    $diferenciaDia * $precioDia;

                $fechaActual->addDay();
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Vista
        |--------------------------------------------------------------------------
        */

        return view('produccion.analisis', [
            'desde' => $desde,
            'hasta' => $hasta,

            'produccionTotal' => round(
                $produccionTotal,
                2
            ),

            'promedioDiario' => round(
                $promedioDiario,
                2
            ),

            'metaDiaria' => round(
                $metaDiaria,
                2
            ),

            'cumplimiento' => $cumplimiento !== null
                ? round($cumplimiento, 2)
                : null,

            'estado' => $estado,

            'precioLitro' => round(
                $precioLitro,
                2
            ),

            'ingresoEstimado' => round(
                $ingresoEstimado,
                2
            ),

            'diferenciaLitros' => $diferenciaLitros !== null
                ? round($diferenciaLitros, 2)
                : null,

            'impactoEstimado' => $impactoEstimado !== null
                ? round($impactoEstimado, 2)
                : null,

            'produccionDiaria' => $produccionDiaria,
        ]);
    }
}
