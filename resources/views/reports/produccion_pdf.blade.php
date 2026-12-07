<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">

    <title>Reporte de producción GanTek</title>

    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #222;
        }

        h1 {
            font-size: 21px;
            margin-bottom: 5px;
            color: #174d3a;
        }

        h2 {
            font-size: 15px;
            margin-top: 22px;
            margin-bottom: 8px;
            color: #174d3a;
        }

        .info {
            margin-bottom: 15px;
            line-height: 1.6;
        }

        .cards {
            width: 100%;
            margin-bottom: 10px;
        }

        .card {
            display: inline-block;
            width: 28%;
            min-height: 48px;
            padding: 8px;
            margin-right: 1%;
            margin-bottom: 7px;
            border: 1px solid #d8e1dc;
            vertical-align: top;
        }

        .card strong {
            display: block;
            font-size: 14px;
            margin-top: 4px;
        }

        .estado-box {
            margin-top: 10px;
            margin-bottom: 15px;
            padding: 10px;
            border: 1px solid #d5ddd9;
            background: #f5f7f6;
        }

        .estado-normal {
            background: #e7f5eb;
        }

        .estado-atencion {
            background: #fff5d6;
        }

        .estado-bajo {
            background: #fde8e4;
        }

        .estado-sin-datos {
            background: #f2f2f2;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }

        th,
        td {
            border: 1px solid #d9dfdc;
            padding: 5px;
            text-align: left;
        }

        th {
            background-color: #e8f0ec;
            font-size: 10px;
        }

        td {
            font-size: 10px;
        }

        .positivo {
            color: #18794e;
            font-weight: bold;
        }

        .negativo {
            color: #b83d35;
            font-weight: bold;
        }

        .footer {
            margin-top: 25px;
            font-size: 9px;
            color: #666;
        }
    </style>
</head>

<body>

    <h1>
        GanTek - Reporte de producción
    </h1>

    <div class="info">

        <strong>Usuario:</strong>
        {{ $usuario->name ?? 'Usuario GanTek' }}
        <br>
        <strong>Fecha de emisión:</strong> {{ now()->format('d/m/Y H:i') }}
        <br>

        <strong>Periodo:</strong>
        {{ ucfirst($periodo) }}
        <br>

        <strong>Desde:</strong>
        {{ \Illuminate\Support\Carbon::parse($desde)->format('d/m/Y') }}
        <br>

        <strong>Hasta:</strong>
        {{ \Illuminate\Support\Carbon::parse($hasta)->format('d/m/Y') }}

    </div>

    <div class="cards">

        <div class="card">
            Producción total

            <strong>
                {{ number_format($resumen['total'], 2) }} L
            </strong>
        </div>

        <div class="card">
            Promedio diario

            <strong>
                {{ $resumen['promedio'] !== null ? number_format($resumen['promedio'], 2).' L' : 'Sin datos' }}
            </strong>
        </div>

        <div class="card">
            Meta diaria

            <strong>
                {{ number_format($resumen['meta_diaria'], 2) }} L
            </strong>
        </div>

    </div>

    <div class="cards">

        <div class="card">
            Días del periodo

            <strong>
                {{ $resumen['dias'] }}
            </strong>
        </div>

        <div class="card">
            Días con registros finalizados

            <strong>
                {{ $resumen['dias_con_produccion'] }}
            </strong>
        </div>

        <div class="card">
            Sesiones realizadas

            <strong>
                {{ $resumen['sesiones'] }}
            </strong>
        </div>

    </div>

    <div class="cards">

        <div class="card">
            Cumplimiento

            <strong>
                @if ($resumen['cumplimiento'] === null)
                    No disponible
                @else
                    {{ number_format($resumen['cumplimiento'], 2) }} %
                @endif
            </strong>
        </div>

        <div class="card">
            Precio actual

            <strong>
                {{ $resumen['precio_actual'] !== null ? '$'.number_format($resumen['precio_actual'], 2) : 'Sin precio' }}
            </strong>
        </div>

        <div class="card">
            Ingreso estimado

            <strong>
                {{ $resumen['ingreso_estimado'] !== null ? '$'.number_format($resumen['ingreso_estimado'], 2) : 'No disponible' }}
            </strong>
        </div>

    </div>

    @php
        $estadoTexto = match ($resumen['estado']) {
            'normal' => 'Normal',
            'atencion' => 'Atención',
            'produccion_baja' => 'Producción baja',
            'sin_datos' => 'Sin datos',
            default => ucfirst(str_replace('_', ' ', $resumen['estado'])),
        };

        $estadoClase = match ($resumen['estado']) {
            'normal' => 'estado-normal',
            'atencion' => 'estado-atencion',
            'produccion_baja' => 'estado-bajo',
            'sin_datos' => 'estado-sin-datos',
            default => 'estado-sin-datos',
        };
    @endphp

    <div class="estado-box {{ $estadoClase }}">

        <strong>
            Estado de producción:
            {{ $estadoTexto }}
        </strong>

        <br><br>

        @if ($resumen['estado'] === 'sin_datos')

            No existen registros de ordeña finalizados para el periodo seleccionado.

        @else

            <strong>Diferencia contra meta:</strong>

            @if ($resumen['diferencia_litros'] !== null)

                <span class="{{ $resumen['diferencia_litros'] < 0 ? 'negativo' : 'positivo' }}">
                    {{ $resumen['diferencia_litros'] > 0 ? '+' : '' }}
                    {{ number_format($resumen['diferencia_litros'], 2) }} L
                </span>

            @endif

            <br>

            <strong>Diferencia económica estimada contra meta:</strong>

            @if ($resumen['impacto_estimado'] !== null)

                <span class="{{ $resumen['impacto_estimado'] < 0 ? 'negativo' : 'positivo' }}">
                    {{ $resumen['impacto_estimado'] > 0 ? '+' : '' }}
                    ${{ number_format($resumen['impacto_estimado'], 2) }}
                </span>

            @else
                No disponible: falta precio histórico.
            @endif

        @endif

    </div>

    <h2>
        Producción diaria
    </h2>

    <table>

        <thead>
            <tr>
                <th>Fecha</th>
                <th>Litros</th>
                <th>Meta</th>
                <th>Cumpl.</th>
                <th>Precio/L</th>
                <th>Ingreso</th>
                <th>Impacto</th>
                <th>Sesiones</th>
            </tr>
        </thead>

        <tbody>

            @forelse ($resumen['diaria'] as $registro)

                <tr>

                    <td>
                        {{ \Illuminate\Support\Carbon::parse($registro['fecha'])->format('d/m/Y') }}
                    </td>

                    <td>
                        {{ number_format($registro['litros'], 2) }}
                    </td>

                    <td>
                        {{ number_format($registro['meta'], 2) }}
                    </td>

                    <td>
                        {{ number_format($registro['cumplimiento'], 2) }} %
                    </td>

                    <td>
                        {{ $registro['precio_litro'] !== null ? '$'.number_format($registro['precio_litro'], 2) : 'Sin precio' }}
                    </td>

                    <td>
                        {{ $registro['ingreso_estimado'] !== null ? '$'.number_format($registro['ingreso_estimado'], 2) : 'No disponible' }}
                    </td>

                    <td>
                        {{ $registro['impacto_estimado'] !== null ? '$'.number_format($registro['impacto_estimado'], 2) : 'No disponible' }}
                    </td>

                    <td>
                        {{ $registro['sesiones'] }}
                    </td>

                </tr>

            @empty

                <tr>
                    <td colspan="8">
                        No existen registros de producción para el periodo seleccionado.
                    </td>
                </tr>

            @endforelse

        </tbody>

    </table>

    <h2>
        Producción por grupo
    </h2>

    <table>

        <thead>
            <tr>
                <th>Grupo</th>
                <th>Litros</th>
                <th>Sesiones</th>
            </tr>
        </thead>

        <tbody>

            @forelse ($resumen['grupos'] as $registro)

                <tr>

                    <td>
                        {{ $registro['grupo'] }}
                    </td>

                    <td>
                        {{ number_format($registro['litros'], 2) }} L
                    </td>

                    <td>
                        {{ $registro['sesiones'] }}
                    </td>

                </tr>

            @empty

                <tr>
                    <td colspan="3">
                        No hay producción registrada por grupo.
                    </td>
                </tr>

            @endforelse

        </tbody>

    </table>

    <div class="footer">

        Solo se incluyen días con sesiones finalizadas. Los días sin registros no equivalen a cero; un día registrado puede tener ordeñas pendientes.
        La meta utilizada es la actual. El ingreso supone la venta de toda la leche al precio histórico, sin descontar costos; no es ganancia.
        <br>

        Reporte generado por GanTek el
        {{ now()->format('d/m/Y H:i') }}.

    </div>

</body>

</html>
