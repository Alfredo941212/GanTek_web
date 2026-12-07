@extends('layouts.app')
@section('title', 'Jornadas de ordeña | GanTek')
@section('heading', 'Jornadas de ordeña')
@section('subheading', 'Consulta la producción registrada desde la aplicación móvil.')

@section('content')
@php
    $finalizadasHoy = $sesionesHoy->where('estado', 'finalizado');
    $enProduccion = $sesionesHoy->where('estado', 'en_produccion')->count();
    $enEspera = $sesionesHoy->where('estado', 'en_espera')->count();
@endphp
<div class="milking-page">
    <div class="milking-heading">
        <div><span class="milking-kicker">SEGUIMIENTO DE TU HATO</span><h2>Jornada de hoy</h2><p>Revisa el estado de cada grupo y su producción registrada.</p></div>
        <span class="milking-today">{{ today()->format('d/m/Y') }}</span>
    </div>

    <div class="milking-summary" aria-label="Resumen de la jornada de hoy">
        <div class="milking-stat"><span class="milking-icon">@include('partials.icon', ['name' => 'Ordeños'])</span><div><span>Grupos de hoy</span><strong>{{ $sesionesHoy->count() }}</strong><small>{{ $enProduccion }} en producción · {{ $enEspera }} en espera</small></div></div>
        <div class="milking-stat"><span class="milking-icon">✓</span><div><span>Grupos finalizados</span><strong>{{ $finalizadasHoy->count() }}</strong><small>Sesiones terminadas hoy</small></div></div>
        <div class="milking-stat milking-stat-highlight"><span class="milking-icon">L</span><div><span>Producción finalizada</span><strong>{{ $finalizadasHoy->isNotEmpty() ? number_format($finalizadasHoy->sum('litros_totales'), 2).' L' : 'Sin datos' }}</strong><small>Solo sesiones finalizadas de hoy</small></div></div>
    </div>

    <section class="milking-section" aria-labelledby="jornada-titulo">
        <div class="milking-section-heading"><div><h2 id="jornada-titulo">Estado de los grupos</h2><p>La jornada se inicia y se actualiza desde la aplicación móvil.</p></div><span class="milking-label">{{ $sesionesHoy->isEmpty() ? 'Sin jornada hoy' : 'Jornada de hoy' }}</span></div>
        @if($sesionesHoy->isEmpty())
            <div class="milking-empty milking-notice"><span class="milking-empty-icon">@include('partials.icon', ['name' => 'Ordeños'])</span><div><span class="milking-notice-label">INFORMACIÓN DE HOY</span><h3>Aún no hay jornada registrada hoy</h3><p>Cuando corresponda, inicia la jornada desde GanTek Mobile. Los grupos y su progreso aparecerán aquí.</p></div></div>
        @else
            @if($enEspera > 0)
                <div class="milking-progress-notice"><span aria-hidden="true">◷</span><p><strong>{{ $enEspera }} {{ $enEspera === 1 ? 'grupo en espera' : 'grupos en espera' }}</strong><br>Su progreso se actualiza desde GanTek Mobile.</p></div>
            @endif
            <div class="milking-cards">
                @foreach($sesionesHoy as $sesion)
                    @php
                        $promedio = $sesion->litros_totales !== null && $sesion->cantidad_vacas > 0 ? $sesion->litros_totales / $sesion->cantidad_vacas : null;
                        $estadoTexto = match ($sesion->estado) {'en_produccion' => 'En producción', 'en_espera' => 'En espera', 'finalizado' => 'Finalizado', default => ucfirst(str_replace('_', ' ', $sesion->estado))};
                    @endphp
                    <article @class(['milking-card', 'milking-card-active' => $sesion->estado === 'en_produccion', 'milking-card-waiting' => $sesion->estado === 'en_espera', 'milking-card-done' => $sesion->estado === 'finalizado'])>
                        <div class="milking-card-heading"><div><h3>{{ $sesion->grupo?->nombre ?? 'Grupo' }}</h3><small>Orden: {{ $sesion->grupo?->orden ?? '—' }}</small></div><span @class(['milking-status', 'milking-status-active' => $sesion->estado === 'en_produccion', 'milking-status-waiting' => $sesion->estado === 'en_espera', 'milking-status-done' => $sesion->estado === 'finalizado'])>{{ $estadoTexto }}</span></div>
                        <div class="milking-card-metrics">
                            <div><span>Vacas</span><strong>{{ $sesion->cantidad_vacas ?? '—' }}</strong></div>
                            <div><span>Producción</span><strong>{{ $sesion->litros_totales !== null ? number_format($sesion->litros_totales, 2).' L' : 'Pendiente' }}</strong></div>
                            <div><span>Duración</span><strong>{{ $sesion->duracion_minutos !== null ? $sesion->duracion_minutos.' min' : '—' }}</strong></div>
                            <div><span>Promedio por vaca</span><strong>{{ $promedio !== null ? number_format($promedio, 2).' L' : '—' }}</strong></div>
                        </div>
                        <div class="milking-times"><span>Inicio: {{ $sesion->hora_inicio?->format('H:i') ?? '—' }}</span><span>Fin: {{ $sesion->hora_fin?->format('H:i') ?? '—' }}</span></div>
                        @if($sesion->observaciones)<p class="milking-observation"><strong>Observaciones:</strong> {{ $sesion->observaciones }}</p>@endif
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <section class="milking-section" aria-labelledby="historial-titulo">
        <div class="milking-section-heading"><div><span class="milking-kicker">PRODUCCIÓN REGISTRADA</span><h2 id="historial-titulo">Historial reciente</h2><p>Sesiones finalizadas, de la más reciente a la más antigua.</p></div><a class="milking-link" href="{{ route('produccion.analisis') }}">Ver análisis de producción →</a></div>
        @if($historial->isEmpty())
            <div class="milking-empty"><span class="milking-empty-icon">@include('partials.icon', ['name' => 'Ordeños'])</span><div><h3>Aún no hay historial</h3><p>Las sesiones finalizadas aparecerán aquí.</p></div></div>
        @else
            <div class="milking-table-scroll"><table class="milking-table">
                <thead><tr><th>Fecha</th><th>Grupo</th><th>Vacas</th><th>Producción</th><th>Duración</th><th>Promedio por vaca</th></tr></thead>
                <tbody>
                    @foreach($historial as $sesion)
                        @php($promedio = $sesion->litros_totales !== null && $sesion->cantidad_vacas > 0 ? $sesion->litros_totales / $sesion->cantidad_vacas : null)
                        <tr><td>{{ $sesion->fecha->format('d/m/Y') }}</td><td>{{ $sesion->grupo?->nombre ?? 'Grupo' }}</td><td>{{ $sesion->cantidad_vacas ?? '—' }}</td><td><strong>{{ $sesion->litros_totales !== null ? number_format($sesion->litros_totales, 2).' L' : '—' }}</strong></td><td>{{ $sesion->duracion_minutos !== null ? $sesion->duracion_minutos.' min' : '—' }}</td><td>{{ $promedio !== null ? number_format($promedio, 2).' L/vaca' : '—' }}</td></tr>
                    @endforeach
                </tbody>
            </table></div>
            @if($historial instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator && $historial->hasPages())
                <nav class="milking-pagination" aria-label="Páginas del historial de ordeñas">
                    <span>Mostrando {{ $historial->firstItem() }} a {{ $historial->lastItem() }} de {{ $historial->total() }} sesiones</span>
                    <div>@if(!$historial->onFirstPage())<a href="{{ $historial->previousPageUrl() }}">← Anterior</a>@endif <span>Página {{ $historial->currentPage() }} de {{ $historial->lastPage() }}</span> @if($historial->hasMorePages())<a href="{{ $historial->nextPageUrl() }}">Siguiente →</a>@endif</div>
                </nav>
            @endif
        @endif
    </section>
</div>
@endsection
