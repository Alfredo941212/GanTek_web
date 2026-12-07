<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ConfiguracionProduccion;
use App\Models\SesionOrdenio;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AnalisisProduccionController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $desde = $request->query(
            'desde',
            now()->startOfDay()->toDateString()
        );

        $hasta = $request->query(
            'hasta',
            now()->endOfDay()->toDateString()
        );


        $config = ConfiguracionProduccion::firstOrCreate(
            ['user_id' => $user->id],
            [
                'meta_diaria_litros' => 120,
                'precio_litro' => 12,
            ]
        );

        $produccionTotal = (float) SesionOrdenio::query()
            ->where('user_id', $user->id)
            ->whereBetween('fecha', [$desde, $hasta])
            ->where('estado', 'finalizado')
            ->sum('litros_totales');

        $dias = max(
            Carbon::parse($desde)
                ->diffInDays(Carbon::parse($hasta)) + 1,
            1
        );

        $promedioDiario = $produccionTotal / $dias;

        $metaDiaria = (float) $config->meta_diaria_litros;
        $precioLitro = (float) $config->precio_litro;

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

        $ingresoEstimado = $produccionTotal * $precioLitro;

        $metaPeriodo = $metaDiaria * $dias;

        $diferenciaLitros = $produccionTotal - $metaPeriodo;

        $impactoEstimado = $diferenciaLitros * $precioLitro;

        $produccionDiaria = SesionOrdenio::query()
            ->where('user_id', $user->id)
            ->whereBetween('fecha', [$desde, $hasta])
            ->where('estado', 'finalizado')
            ->selectRaw('DATE(fecha) as fecha, SUM(litros_totales) as litros')
            ->groupByRaw('DATE(fecha)')
            ->orderBy('fecha')
            ->get()
            ->map(function ($registro) use ($metaDiaria) {
                $litros = (float) $registro->litros;

                $cumplimientoDia = $metaDiaria > 0
                    ? ($litros / $metaDiaria) * 100
                    : 0;

                return [
                    'fecha' => Carbon::parse($registro->fecha)->format('Y-m-d'),
                    'litros' => round($litros, 2),
                    'meta' => round($metaDiaria, 2),
                    'cumplimiento' => round($cumplimientoDia, 2),
                ];
            });

        return response()->json([
            'user_id' => $user->id,

            'periodo' => [
                'desde' => $desde,
                'hasta' => $hasta,
                'dias' => $dias,
            ],

            'produccion_total' => round($produccionTotal, 2),
            'promedio_diario' => round($promedioDiario, 2),
            'meta_diaria' => round($metaDiaria, 2),
            'cumplimiento' => round($cumplimiento, 2),
            'estado' => $estado,
            'precio_litro' => round($precioLitro, 2),
            'ingreso_estimado' => round($ingresoEstimado, 2),
            'diferencia_litros' => round($diferenciaLitros, 2),
            'impacto_estimado' => round($impactoEstimado, 2),
            'produccion_diaria' => $produccionDiaria,
        ]);
    }
}
