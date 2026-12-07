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

        $fechas = $request->validate([
            'desde' => ['nullable', 'date_format:Y-m-d', 'required_with:hasta'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'required_with:desde', 'after_or_equal:desde'],
        ]);
        $desde = $fechas['desde'] ?? now()->subDays(6)->toDateString();
        $hasta = $fechas['hasta'] ?? now()->toDateString();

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
            : null;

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
                    : null;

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

                $ingresoDia = $precioLitroDia !== null ? $litros * $precioLitroDia : null;

                return [
                    'fecha' => $fecha,
                    'litros' => round($litros, 2),
                    'meta' => round($metaDiaria, 2),
                    'cumplimiento' => round(
                        $cumplimientoDia,
                        2
                    ),
                    'precio_litro' => $precioLitroDia !== null ? round($precioLitroDia, 2) : null,
                    'ingreso_estimado' => $ingresoDia !== null ? round($ingresoDia, 2) : null,
                ];
            });

        /*
        |--------------------------------------------------------------------------
        | Indicadores productivos
        |--------------------------------------------------------------------------
        */

        $diasRegistrados = $produccionDiaria->count();
        $promedioDiario = $diasRegistrados > 0 ? $produccionTotal / $diasRegistrados : null;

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

        $faltanPrecios = $produccionDiaria->contains(fn (array $dia): bool => $dia['precio_litro'] === null);
        $ingresoEstimado = $diasRegistrados > 0 && ! $faltanPrecios ? (float) $produccionDiaria->sum('ingreso_estimado') : null;

        if ($produccionDiaria->isEmpty()) {

            $diferenciaLitros = null;
            $impactoEstimado = null;
        } else {

            $metaPeriodo = $metaDiaria * $diasRegistrados;
            $diferenciaLitros = $produccionTotal - $metaPeriodo;
            $impactoEstimado = $faltanPrecios ? null : $produccionDiaria->sum(
                fn (array $dia): float => ($dia['litros'] - $metaDiaria) * $dia['precio_litro']
            );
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

            'promedioDiario' => $promedioDiario !== null ? round($promedioDiario, 2) : null,
            'diasPeriodo' => (int) $dias,
            'diasRegistrados' => $diasRegistrados,
            'faltanPrecios' => $faltanPrecios,

            'metaDiaria' => round(
                $metaDiaria,
                2
            ),

            'cumplimiento' => $cumplimiento !== null
                ? round($cumplimiento, 2)
                : null,

            'estado' => $estado,

            'precioLitro' => $precioLitro !== null ? round($precioLitro, 2) : null,

            'ingresoEstimado' => $ingresoEstimado !== null ? round($ingresoEstimado, 2) : null,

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
