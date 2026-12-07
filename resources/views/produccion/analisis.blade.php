@extends('layouts.app')

@section('title', 'Análisis de producción | GanTek')

@section('heading', 'Análisis de producción')

@section('subheading')
    Analiza el rendimiento productivo y económico de tu finca.
@endsection

@section('content')

    @php
        $estadoTexto = match ($estado) {
            'normal' => 'Normal',
            'atencion' => 'Atención',
            'produccion_baja' => 'Producción baja',
            'sin_datos' => 'Sin datos',
            default => ucfirst(str_replace('_', ' ', $estado)),
        };

        $estadoClase = match ($estado) {
            'normal' => 'estado-normal',
            'atencion' => 'estado-atencion',
            'produccion_baja' => 'estado-bajo',
            'sin_datos' => 'estado-sin-datos',
            default => 'estado-sin-datos',
        };

        $maxLitros = max($produccionDiaria->max('litros') ?? 0, $metaDiaria, 1);
    @endphp

    <div class="analisis-produccion">

        {{-- ========================================================= --}}
        {{-- ENCABEZADO --}}
        {{-- ========================================================= --}}

        <div class="analisis-header">
            <div>
                <h2>Análisis de producción</h2>
                <p>
                    Consulta el comportamiento de la producción de leche,
                    el cumplimiento de metas y su impacto económico.
                </p>
            </div>

            <a href="{{ route('produccion.configuracion.edit') }}" class="btn-secundario">
                Configurar producción
            </a>
        </div>

        {{-- ========================================================= --}}
        {{-- FILTROS --}}
        {{-- ========================================================= --}}

        <form method="GET" action="{{ route('produccion.analisis') }}" class="filtros-card">
            <div class="filtro-grupo">
                <label for="desde">
                    Desde
                </label>

                <input type="date" id="desde" name="desde" value="{{ $desde }}" required>
            </div>

            <div class="filtro-grupo">
                <label for="hasta">
                    Hasta
                </label>

                <input type="date" id="hasta" name="hasta" value="{{ $hasta }}" required>
            </div>

            <button type="submit" class="btn-consultar">
                Consultar
            </button>
        </form>

        {{-- ========================================================= --}}
        {{-- INDICADORES PRINCIPALES --}}
        {{-- ========================================================= --}}

        <div class="indicadores-grid">

            <div class="indicador-card">
                <div class="indicador-icono">
                    🥛
                </div>

                <div>
                    <span class="indicador-label">
                        Producción total
                    </span>

                    <strong>
                        {{ number_format($produccionTotal, 2) }} L
                    </strong>

                    <small>
                        Periodo seleccionado
                    </small>
                </div>
            </div>

            <div class="indicador-card">
                <div class="indicador-icono">
                    📊
                </div>

                <div>
                    <span class="indicador-label">
                        Promedio diario
                    </span>

                    <strong>
                        {{ $promedioDiario !== null ? number_format($promedioDiario, 2).' L' : 'Sin datos' }}
                    </strong>

                    <small>
                        Por día con registros finalizados
                    </small>
                </div>
            </div>

            <div class="indicador-card">
                <div class="indicador-icono">
                    🎯
                </div>

                <div>
                    <span class="indicador-label">
                        Meta diaria
                    </span>

                    <strong>
                        {{ number_format($metaDiaria, 2) }} L
                    </strong>

                    <small>
                        Objetivo configurado
                    </small>
                </div>
            </div>

            <div class="indicador-card">
                <div class="indicador-icono">
                    %
                </div>

                <div>
                    <span class="indicador-label">
                        Cumplimiento
                    </span>

                    <strong>
                        <strong>
                            @if ($cumplimiento === null)
                                No disponible
                            @else
                                {{ number_format($cumplimiento, 2) }} %
                            @endif
                        </strong>
                    </strong>

                    <small>
                        Respecto a la meta
                    </small>
                </div>
            </div>

            <div class="indicador-card">
                <div class="indicador-icono">
                    $
                </div>

                <div>
                    <span class="indicador-label">
                        Precio actual
                    </span>

                    <strong>
                        {{ $precioLitro !== null ? '$'.number_format($precioLitro, 2) : 'Sin precio' }}
                    </strong>

                    <small>
                        MXN por litro
                    </small>
                </div>
            </div>

            <div class="indicador-card indicador-ingreso">
                <div class="indicador-icono">
                    ↗
                </div>

                <div>
                    <span class="indicador-label">
                        Ingreso estimado
                    </span>

                    <strong>
                        {{ $ingresoEstimado !== null ? '$'.number_format($ingresoEstimado, 2) : 'No disponible' }}
                    </strong>

                    <small>
                        {{ $faltanPrecios ? 'Faltan precios históricos' : 'Según precios históricos · no es ganancia' }}
                    </small>
                </div>
            </div>

        </div>

        <div class="analisis-cobertura" role="status">
            <strong>{{ $diasRegistrados }} de {{ $diasPeriodo }} días con registros finalizados</strong>
            <span>Los {{ $diasPeriodo - $diasRegistrados }} días sin registros no se consideran producción cero. La meta mostrada es la actual; un día registrado puede tener ordeñas pendientes.</span>
            <span>El ingreso supone que toda la leche registrada se vende al precio histórico; no incluye costos ni representa ganancia.</span>
            @if ($faltanPrecios)<span>Falta precio histórico en al menos un día; el ingreso y la diferencia económica no se pueden calcular completos.</span>@endif
        </div>

        {{-- ========================================================= --}}
        {{-- ESTADO + IMPACTO --}}
        {{-- ========================================================= --}}

        <div class="analisis-grid">

            <section class="panel-card">

                <div class="panel-titulo">
                    <div>
                        <span class="panel-icono">
                            ⚠
                        </span>

                        Estado de producción
                    </div>
                </div>

                <div class="estado-contenido {{ $estadoClase }}">

                    <div class="estado-principal">
                        {{ $estadoTexto }}
                    </div>

                    @if ($estado === 'sin_datos')
                        <p>
                            No existen registros de ordeña finalizados para el periodo seleccionado.
                            GanTek no puede determinar el rendimiento de producción sin información registrada.
                        </p>
                    @else
                        <p>
                            En los días con registros, el promedio fue de
                            <strong>
                                {{ number_format($promedioDiario, 2) }} L
                            </strong>

                            frente a una meta diaria de

                            <strong>
                                {{ number_format($metaDiaria, 2) }} L.
                            </strong>
                        </p>
                    @endif

                    <div class="estado-metricas">

                        <div>
                            <span>Diferencia vs. meta en días registrados</span>

                            @if ($diferenciaLitros === null)
                                <strong>No disponible</strong>
                            @else
                                <strong class="{{ $diferenciaLitros < 0 ? 'texto-negativo' : 'texto-positivo' }}">
                                    {{ $diferenciaLitros > 0 ? '+' : '' }}
                                    {{ number_format($diferenciaLitros, 2) }} L
                                </strong>
                            @endif
                        </div>

                        <div>
                            <span>Cumplimiento</span>

                            @if ($cumplimiento === null)
                                <strong>No disponible</strong>
                            @else
                                <strong>
                                    {{ number_format($cumplimiento, 2) }} %
                                </strong>
                            @endif
                        </div>

                        <div>
                            <span>Diferencia estimada vs. meta</span>

                            @if ($impactoEstimado === null)
                                <strong>No disponible</strong>
                            @else
                                <strong class="{{ $impactoEstimado < 0 ? 'texto-negativo' : 'texto-positivo' }}">
                                    {{ $impactoEstimado > 0 ? '+' : '' }}
                                    ${{ number_format($impactoEstimado, 2) }}
                                </strong>
                            @endif
                        </div>

                    </div>

                </div>

            </section>

            <section class="panel-card">

                <div class="panel-titulo">
                    <div>
                        <span class="panel-icono">
                            📋
                        </span>

                        Resumen del periodo
                    </div>
                </div>

                <div class="resumen-lista">

                    <div>
                        <span>Periodo</span>

                        <strong>
                            {{ \Illuminate\Support\Carbon::parse($desde)->format('d/m/Y') }}
                            -
                            {{ \Illuminate\Support\Carbon::parse($hasta)->format('d/m/Y') }}
                        </strong>
                    </div>

                    <div>
                        <span>Producción total</span>

                        <strong>
                            {{ number_format($produccionTotal, 2) }} L
                        </strong>
                    </div>

                    <div>
                        <span>Promedio diario</span>

                        <strong>
                            {{ $promedioDiario !== null ? number_format($promedioDiario, 2).' L' : 'Sin datos' }}
                        </strong>
                    </div>

                    <div>
                        <span>Meta diaria</span>

                        <strong>
                            {{ number_format($metaDiaria, 2) }} L
                        </strong>
                    </div>

                    <div>
                        <span>Precio actual</span>

                        <strong>
                            {{ $precioLitro !== null ? '$'.number_format($precioLitro, 2) : 'Sin precio' }}
                        </strong>
                    </div>

                    <div class="resumen-destacado">
                        <span>Ingreso estimado</span>

                        <strong>
                            {{ $ingresoEstimado !== null ? '$'.number_format($ingresoEstimado, 2).' MXN' : 'No disponible' }}
                        </strong>
                    </div>

                </div>

            </section>

        </div>

        {{-- ========================================================= --}}
        {{-- GRÁFICA --}}
        {{-- ========================================================= --}}

        <section class="panel-card">

            <div class="panel-titulo">
                <div>
                    <span class="panel-icono">
                        📊
                    </span>

                    Producción diaria
                </div>

                <small>
                    Meta: {{ number_format($metaDiaria, 2) }} L/día
                </small>
            </div>

            @if ($produccionDiaria->isEmpty())

                <div class="sin-datos">
                    No existen registros de producción para el periodo seleccionado.
                </div>
            @else
                <p class="grafica-ayuda">Cada barra representa un día con ordeñas finalizadas. Escala máxima: {{ number_format($maxLitros, 2) }} L; meta actual: {{ number_format($metaDiaria, 2) }} L. Desliza horizontalmente para ver más fechas.</p>
                <div class="grafica-scroll" tabindex="0" role="region" aria-label="Gráfica de producción diaria, desplazable horizontalmente">
                <div class="grafica">

                    @foreach ($produccionDiaria as $dia)
                        @php
                            $altura = min(100, ($dia['litros'] / $maxLitros) * 100);
                        @endphp

                        <div class="grafica-item">

                            <span class="grafica-valor">
                                {{ number_format($dia['litros'], 2) }} L
                            </span>

                            <div class="grafica-columna">
                                <span class="grafica-meta" style="bottom: {{ min(100, ($metaDiaria / $maxLitros) * 100) }}%;" aria-hidden="true"></span>

                                <div role="img" aria-label="{{ $dia['fecha'] }}: {{ number_format($dia['litros'], 2) }} litros, {{ number_format($dia['cumplimiento'], 2) }} por ciento de la meta" class="grafica-barra
                                    {{ $dia['cumplimiento'] < 80 ? 'barra-baja' : ($dia['cumplimiento'] < 95 ? 'barra-atencion' : 'barra-normal') }}"
                                    style="height: {{ $altura }}%;">
                                </div>

                            </div>

                            <span class="grafica-fecha">
                                {{ \Illuminate\Support\Carbon::parse($dia['fecha'])->format('d/m') }}
                            </span>

                        </div>
                    @endforeach

                </div>
                </div>

                <div class="leyenda">
                    <span><i class="leyenda-meta"></i> Meta diaria actual</span>
                    <span>
                        <i class="leyenda-normal"></i>
                        Desde 95 %
                    </span>

                    <span>
                        <i class="leyenda-atencion"></i>
                        De 80 % a menos de 95 %
                    </span>

                    <span>
                        <i class="leyenda-baja"></i>
                        Menos de 80 %
                    </span>
                </div>

            @endif

        </section>

        {{-- ========================================================= --}}
        {{-- TABLA --}}
        {{-- ========================================================= --}}

        <section class="panel-card">

            <div class="panel-titulo">
                <div>
                    Producción diaria del periodo
                </div>
            </div>

            <div class="tabla-responsive">

                <table class="tabla-produccion">

                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Producción</th>
                            <th>Meta</th>
                            <th>Cumplimiento</th>
                            <th>Precio/L</th>
                            <th>Ingreso estimado</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse ($produccionDiaria as $dia)
                            <tr>

                                <td>
                                    {{ \Illuminate\Support\Carbon::parse($dia['fecha'])->format('d/m/Y') }}
                                </td>

                                <td>
                                    <strong>
                                        {{ number_format($dia['litros'], 2) }} L
                                    </strong>
                                </td>

                                <td>
                                    {{ number_format($dia['meta'], 2) }} L
                                </td>

                                <td>

                                    @php
                                        $claseCumplimiento =
                                            $dia['cumplimiento'] >= 95
                                                ? 'badge-normal'
                                                : ($dia['cumplimiento'] >= 80
                                                    ? 'badge-atencion'
                                                    : 'badge-bajo');
                                    @endphp

                                    <span class="badge {{ $claseCumplimiento }}">
                                        {{ number_format($dia['cumplimiento'], 2) }} %
                                    </span>

                                </td>

                                <td>
                                    {{ $dia['precio_litro'] !== null ? '$'.number_format($dia['precio_litro'], 2) : 'Sin precio' }}
                                </td>

                                <td>
                                    <strong>
                                        {{ $dia['ingreso_estimado'] !== null ? '$'.number_format($dia['ingreso_estimado'], 2) : 'No disponible' }}
                                    </strong>
                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="6" class="tabla-vacia">
                                    No existen registros para este periodo.
                                </td>
                            </tr>
                        @endforelse

                    </tbody>

                </table>

            </div>

        </section>

        {{-- ========================================================= --}}
        {{-- ACCIONES --}}
        {{-- ========================================================= --}}

        <div class="acciones-reporte">

            <a href="{{ route('produccion.analisis', [
                'desde' => $desde,
                'hasta' => $hasta,
            ]) }}"
                class="btn-reporte btn-secundario">
                Ver reporte
            </a>

            <a href="{{ route('reportes.produccion.pdf', [
                'periodo' => 'personalizado',
                'desde' => $desde,
                'hasta' => $hasta,
            ]) }}"
                class="btn-reporte btn-principal" target="_blank">
                Descargar PDF
            </a>

            <a href="{{ route('reportes.produccion.excel', [
                'periodo' => 'personalizado',
                'desde' => $desde,
                'hasta' => $hasta,
            ]) }}"
                class="btn-reporte btn-secundario">
                Descargar Excel
            </a>

        </div>

    </div>

    <style>
        .analisis-produccion {
            padding: 8px 4px 30px;
        }

        .analisis-cobertura { display: flex; flex-direction: column; gap: 4px; margin-bottom: 20px; padding: 15px 18px; border-left: 4px solid #ca9b32; border-radius: 10px; background: #fff9e9; color: #395346; font-size: 14px; }
        .analisis-cobertura strong { color: #173f2d; }
        .grafica-ayuda { color: #526b5e; font-size: 14px; }
        .grafica-scroll { overflow-x: auto; }
        .grafica-scroll:focus-visible { outline: 3px solid #c6952b; outline-offset: 3px; }
        .leyenda .leyenda-meta { width: 20px; height: 0; border-top: 2px dashed #8f6517; border-radius: 0; }

        .analisis-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
        }

        .analisis-header h2 {
            margin: 0;
            color: #123f32;
            font-size: 28px;
        }

        .analisis-header p {
            margin: 6px 0 0;
            color: #587168;
        }

        /* FILTROS */

        .filtros-card {
            display: flex;
            gap: 16px;
            align-items: end;
            background: rgba(255, 255, 255, .9);
            border: 1px solid #c9dbd2;
            border-radius: 16px;
            padding: 18px;
            margin-bottom: 22px;
            box-shadow: 0 4px 12px rgba(18, 63, 50, .08);
        }

        .filtro-grupo {
            flex: 1;
        }

        .filtro-grupo label {
            display: block;
            font-weight: 700;
            color: #164a39;
            margin-bottom: 7px;
        }

        .filtro-grupo input {
            width: 100%;
            padding: 11px 12px;
            border: 1px solid #a9c4b7;
            border-radius: 10px;
            background: white;
            box-sizing: border-box;
        }

        .btn-consultar {
            border: none;
            background: #0e6243;
            color: white;
            border-radius: 10px;
            padding: 12px 25px;
            font-weight: 700;
            cursor: pointer;
        }

        /* INDICADORES */

        .indicadores-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 20px;
        }

        .indicador-card {
            display: flex;
            align-items: center;
            gap: 15px;
            background: rgba(255, 255, 255, .92);
            border: 1px solid #cbded5;
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0 4px 14px rgba(0, 0, 0, .06);
            border-top: 3px solid #7ca784;
        }

        .indicador-ingreso {
            background: linear-gradient(135deg,
                    #f5fff8,
                    #e4f5e8);
            border-top-color: #c89a35;
        }

        .indicador-icono {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 48px;
            height: 48px;
            border-radius: 13px;
            background: #e3f4e9;
            color: #0b6b45;
            font-size: 22px;
            font-weight: 800;
        }

        .indicador-card div:last-child {
            display: flex;
            flex-direction: column;
        }

        .indicador-label {
            color: #557269;
            font-size: 14px;
            margin-bottom: 4px;
        }

        .indicador-card strong {
            color: #123f32;
            font-size: 24px;
        }

        .indicador-card small {
            margin-top: 4px;
            color: #71847d;
        }

        /* PANELES */

        .analisis-grid {
            display: grid;
            grid-template-columns: 1.35fr 1fr;
            gap: 18px;
            margin-bottom: 20px;
        }

        .panel-card {
            background: rgba(255, 255, 255, .93);
            border: 1px solid #cbded5;
            border-radius: 17px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 14px rgba(0, 0, 0, .06);
        }

        .panel-titulo {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 800;
            font-size: 19px;
            color: #123f32;
            margin-bottom: 16px;
        }

        .panel-icono {
            margin-right: 8px;
        }

        /* ESTADO */

        .estado-contenido {
            border-radius: 14px;
            padding: 18px;
        }

        .estado-normal {
            background: #e8f7ec;
            border: 1px solid #a8d9b4;
        }

        .estado-atencion {
            background: #fff6dc;
            border: 1px solid #ead491;
        }

        .estado-bajo {
            background: #fff0ed;
            border: 1px solid #e9b4ab;
        }

        .estado-sin-datos {
            background: #f4f6f5;
            border: 1px solid #ccd5d1;
        }

        .estado-sin-datos .estado-principal {
            color: #5f7069;
        }

        .estado-principal {
            font-size: 26px;
            font-weight: 800;
            margin-bottom: 10px;
        }

        .estado-metricas {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-top: 16px;
        }

        .estado-metricas div {
            padding: 10px;
            background: rgba(255, 255, 255, .65);
            border-radius: 10px;
            text-align: center;
        }

        .estado-metricas span {
            display: block;
            font-size: 13px;
            color: #667971;
        }

        .estado-metricas strong {
            display: block;
            margin-top: 5px;
            font-size: 20px;
        }

        .texto-negativo {
            color: #c63d35;
        }

        .texto-positivo {
            color: #18794e;
        }

        /* RESUMEN */

        .resumen-lista>div {
            display: flex;
            justify-content: space-between;
            gap: 20px;
            padding: 10px 0;
            border-bottom: 1px solid #e0ebe5;
        }

        .resumen-lista span {
            color: #62776f;
        }

        .resumen-destacado {
            background: #e5f5e8;
            padding: 12px !important;
            border-radius: 10px;
            border-bottom: none !important;
            margin-top: 5px;
        }

        /* GRÁFICA */

        .grafica {
            height: 280px;
            display: flex;
            align-items: end;
            gap: 22px;
            padding: 25px 15px 8px;
            border-bottom: 1px solid #c8d8d0;
            width: max-content;
            min-width: 100%;
            box-sizing: border-box;
        }

        .grafica-item {
            flex: 1;
            height: 100%;
            min-width: 76px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .grafica-valor {
            height: 25px;
            font-size: 13px;
            font-weight: 700;
            color: #284f42;
        }

        .grafica-columna {
            flex: 1;
            width: 56px;
            display: flex;
            align-items: end;
            position: relative;
        }

        .grafica-meta { position: absolute; left: -8px; right: -8px; border-top: 2px dashed #8f6517; z-index: 1; pointer-events: none; }

        .grafica-barra {
            width: 100%;
            border-radius: 8px 8px 2px 2px;
            min-height: 0;
        }

        .barra-normal {
            background: #3aad59;
        }

        .barra-atencion {
            background: #d9a72f;
        }

        .barra-baja {
            background: #d4574f;
        }

        .grafica-fecha {
            margin-top: 8px;
            font-size: 13px;
            color: #567067;
        }

        .leyenda {
            display: flex;
            gap: 22px;
            margin-top: 15px;
            font-size: 13px;
            flex-wrap: wrap;
        }

        .leyenda span {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .leyenda i {
            width: 10px;
            height: 10px;
            display: inline-block;
            border-radius: 50%;
        }

        .leyenda-normal {
            background: #3aad59;
        }

        .leyenda-atencion {
            background: #d9a72f;
        }

        .leyenda-baja {
            background: #d4574f;
        }

        /* TABLA */

        .tabla-responsive {
            overflow-x: auto;
        }

        .tabla-produccion {
            width: 100%;
            border-collapse: collapse;
        }

        .tabla-produccion th {
            background: #dcefd8;
            color: #154936;
            text-align: left;
            padding: 12px;
        }

        .tabla-produccion td {
            padding: 12px;
            border-bottom: 1px solid #dfebe5;
        }

        .tabla-produccion tbody tr:hover {
            background: #f5faf7;
        }

        .badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 700;
        }

        .badge-normal {
            background: #d9f4df;
            color: #1b723a;
        }

        .badge-atencion {
            background: #fff0bd;
            color: #8a6412;
        }

        .badge-bajo {
            background: #ffdcd8;
            color: #a63530;
        }

        .tabla-vacia,
        .sin-datos {
            text-align: center;
            padding: 35px !important;
            color: #72857d;
        }

        /* BOTONES */

        .acciones-reporte {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 5px;
        }

        .btn-reporte {
            padding: 12px 24px;
            border-radius: 10px;
            font-weight: 700;
            text-decoration: none;
            text-align: center;
        }

        .btn-principal {
            background: #0e6243;
            color: white;
            border: 1px solid #0e6243;
        }

        .btn-secundario {
            color: #0e6243;
            background: white;
            border: 1px solid #0e6243;
        }
.analisis-header .btn-secundario {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 11px 18px;
    border-radius: 10px;
    background: #ffffff;
    color: #0e6243;
    border: 1px solid #0e6243;
    text-decoration: none;
    font-weight: 700;
    white-space: nowrap;
    transition: all .2s ease;
}

.analisis-header .btn-secundario:hover {
    background: #0e6243;
    color: #ffffff;
}
        /* RESPONSIVE */

        @media (max-width: 950px) {

            .indicadores-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .analisis-grid {
                grid-template-columns: 1fr;
            }

        }

        @media (max-width: 600px) {

            .filtros-card {
                flex-direction: column;
                align-items: stretch;
            }

            .indicadores-grid {
                grid-template-columns: 1fr;
            }

            .estado-metricas {
                grid-template-columns: 1fr;
            }

            .acciones-reporte {
                flex-direction: column;
            }

            .grafica {
                gap: 8px;
            }

            .grafica-columna {
                width: 35px;
            }

        }
    </style>

@endsection
