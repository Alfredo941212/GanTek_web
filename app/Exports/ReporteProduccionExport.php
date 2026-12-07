<?php

namespace App\Exports;

use App\Models\User;
use App\Services\ReporteProduccionService;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class ReporteProduccionExport implements FromArray, WithHeadings, WithTitle
{
    public function __construct(
        private User $user,
        private string $desde,
        private string $hasta
    ) {}

    public function array(): array
    {
        $service = app(
            ReporteProduccionService::class
        );

        $resumen = $service->resumen(
            $this->user,
            $this->desde,
            $this->hasta
        );

        $filas = [];

        /*
        |--------------------------------------------------------------------------
        | Resumen general
        |--------------------------------------------------------------------------
        */

        $filas[] = [
            'tipo' => 'Resumen',
            'fecha_o_grupo' => 'Producción total',
            'litros' => $resumen['total'],
            'meta' => '',
            'cumplimiento' => '',
            'precio_litro' => '',
            'ingreso_estimado' => '',
            'diferencia' => '',
            'impacto_estimado' => '',
            'sesiones' => '',
            'estado' => '',
        ];

        $filas[] = [
            'tipo' => 'Resumen',
            'fecha_o_grupo' => 'Promedio diario',
            'litros' => $resumen['promedio'],
            'meta' => '',
            'cumplimiento' => '',
            'precio_litro' => '',
            'ingreso_estimado' => '',
            'diferencia' => '',
            'impacto_estimado' => '',
            'sesiones' => '',
            'estado' => '',
        ];

        $filas[] = [
            'tipo' => 'Resumen',
            'fecha_o_grupo' => 'Meta diaria',
            'litros' => '',
            'meta' => $resumen['meta_diaria'],
            'cumplimiento' => '',
            'precio_litro' => '',
            'ingreso_estimado' => '',
            'diferencia' => '',
            'impacto_estimado' => '',
            'sesiones' => '',
            'estado' => '',
        ];

        $filas[] = [
            'tipo' => 'Resumen',
            'fecha_o_grupo' => 'Cumplimiento general',
            'litros' => '',
            'meta' => '',
            'cumplimiento' => $resumen['cumplimiento'],
            'precio_litro' => '',
            'ingreso_estimado' => '',
            'diferencia' => '',
            'impacto_estimado' => '',
            'sesiones' => '',
            'estado' => $resumen['estado'],
        ];

        $filas[] = [
            'tipo' => 'Resumen',
            'fecha_o_grupo' => 'Ingreso estimado',
            'litros' => '',
            'meta' => '',
            'cumplimiento' => '',
            'precio_litro' => $resumen['precio_actual'],
            'ingreso_estimado' => $resumen['ingreso_estimado'],
            'diferencia' => $resumen['diferencia_litros'],
            'impacto_estimado' => $resumen['impacto_estimado'],
            'sesiones' => $resumen['sesiones'],
            'estado' => $resumen['estado'],
        ];

        /*
        |--------------------------------------------------------------------------
        | Producción diaria
        |--------------------------------------------------------------------------
        */

        foreach ($resumen['diaria'] as $registro) {
            $filas[] = [
                'tipo' => 'Producción diaria',
                'fecha_o_grupo' => $registro['fecha'],
                'litros' => $registro['litros'],
                'meta' => $registro['meta'],
                'cumplimiento' => $registro['cumplimiento'],
                'precio_litro' => $registro['precio_litro'],
                'ingreso_estimado' => $registro['ingreso_estimado'],
                'diferencia' => $registro['diferencia'],
                'impacto_estimado' => $registro['impacto_estimado'],
                'sesiones' => $registro['sesiones'],
                'estado' => '',
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | Producción por grupo
        |--------------------------------------------------------------------------
        */

        foreach ($resumen['grupos'] as $registro) {
            $filas[] = [
                'tipo' => 'Producción por grupo',
                'fecha_o_grupo' => $registro['grupo'],
                'litros' => $registro['litros'],
                'meta' => '',
                'cumplimiento' => '',
                'precio_litro' => '',
                'ingreso_estimado' => '',
                'diferencia' => '',
                'impacto_estimado' => '',
                'sesiones' => $registro['sesiones'],
                'estado' => '',
            ];
        }

        return $filas;
    }

    public function headings(): array
    {
        return [
            'Tipo',
            'Fecha / Grupo',
            'Litros',
            'Meta',
            'Cumplimiento %',
            'Precio / L',
            'Ingreso estimado',
            'Diferencia',
            'Impacto estimado',
            'Sesiones',
            'Estado',
        ];
    }

    public function title(): string
    {
        return 'Producción';
    }
}