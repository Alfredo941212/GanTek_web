@extends('layouts.app')
@section('title', 'Inicio | GanTek')
@section('heading', 'Tu finca, de un vistazo')
@section('subheading', 'Producción, salud y cuidados: cada decisión empieza con información.')

@section('content')
<div class="dashboard-page dashboard-home">
    <div class="dashboard-home-heading">
        <div><span class="dashboard-kicker">RESUMEN DE TU FINCA</span><h2>Lo importante para hoy</h2><p>Consulta tu ganado y las actividades que necesitan atención.</p></div>
        <a class="btn" href="{{ route('agenda.index') }}">Ver agenda <span aria-hidden="true">→</span></a>
    </div>

    <div class="dashboard-overview">
        <a class="dashboard-metric" href="{{ route('ganado.index') }}">
            <span class="dashboard-metric-icon">@include('partials.icon', ['name' => 'Ganado'])</span>
            <span class="dashboard-metric-content"><span>Animales activos</span><strong>{{ $activos }}</strong><small>Ver mi ganado →</small></span>
        </a>
        <a class="dashboard-metric" href="#vacunas-proximas">
            <span class="dashboard-metric-icon">@include('partials.icon', ['name' => 'Vacunaciones'])</span>
            <span class="dashboard-metric-content"><span>Vacunas próximas</span><strong>{{ $proximas->count() }}</strong><small>En los próximos 30 días</small></span>
        </a>
        <a class="dashboard-metric {{ $vencidas->isNotEmpty() ? 'dashboard-metric-alert' : '' }}" href="#vacunas-vencidas">
            <span class="dashboard-metric-icon">@include('partials.icon', ['name' => 'Alerta'])</span>
            <span class="dashboard-metric-content"><span>Vacunas vencidas</span><strong>{{ $vencidas->count() }}</strong><small>{{ $vencidas->isNotEmpty() ? 'Requieren revisión' : 'Sin aplicaciones vencidas' }}</small></span>
        </a>
    </div>

    <section id="avisos" class="dashboard-alerts" tabindex="-1" aria-labelledby="dashboard-alerts-title">
        <div class="dashboard-section-heading"><div><span class="dashboard-kicker">CUIDADO DE TU HATO</span><h2 id="dashboard-alerts-title">Avisos que necesitan atención</h2></div><a href="{{ route('vacunaciones.index') }}">Ver vacunaciones →</a></div>
        <div class="dashboard-alert-grid">
            <article id="vacunas-vencidas" class="dashboard-panel dashboard-alert-panel {{ $vencidas->isNotEmpty() ? 'has-alert' : '' }}">
                <div class="dashboard-panel-heading"><div><span class="dashboard-icon dashboard-icon-warning">@include('partials.icon', ['name' => 'Alerta'])</span><h3>Vacunación vencida</h3></div><span class="dashboard-count">{{ $vencidas->count() }}</span></div>
                <p>Aplicaciones pendientes cuya fecha ya pasó.</p>
                <ul class="dashboard-list">
                    @forelse($vencidas as $registro)
                        <li><div><a href="{{ route('ganado.show', $registro->ganado) }}">{{ $registro->ganado->arete_siniiga }}</a><span>{{ $registro->vacuna->nombre }}</span></div><strong class="dashboard-date overdue">{{ $registro->proxima_aplicacion->format('d/m/Y') }}</strong></li>
                    @empty
                        <li class="dashboard-empty">Sin aplicaciones vencidas.</li>
                    @endforelse
                </ul>
            </article>

            <article class="dashboard-panel dashboard-alert-panel {{ $alertasProduccion->isNotEmpty() ? 'has-alert' : '' }}">
                <div class="dashboard-panel-heading"><div><span class="dashboard-icon dashboard-icon-warning">@include('partials.icon', ['name' => 'Alerta'])</span><h3>Producción individual baja</h3></div><span class="dashboard-count">{{ $alertasProduccion->count() }}</span></div>
                <p>Ordeñas registradas ayer por debajo del mínimo diario del animal.</p>
                <ul class="dashboard-list">
                    @forelse($alertasProduccion as $alerta)
                        <li><div><a href="{{ route('ganado.show', $alerta->id) }}">{{ $alerta->arete_siniiga }}@if($alerta->nombre) · {{ $alerta->nombre }}@endif</a><span>Registrado: {{ number_format($alerta->produccion, 2) }} L · Mínimo: {{ number_format($alerta->produccion_minima_diaria, 2) }} L</span></div><strong class="dashboard-date overdue">Revisar</strong></li>
                    @empty
                        <li class="dashboard-empty">No hay alertas en las ordeñas registradas ayer.</li>
                    @endforelse
                </ul>
                <small class="dashboard-help">Los animales sin registros de ayer no se incluyen en esta alerta.</small>
            </article>
        </div>
    </section>

    <div class="dashboard-main-grid">
        <section id="vacunas-proximas" class="dashboard-panel">
            <div class="dashboard-panel-heading"><div><span class="dashboard-icon">@include('partials.icon', ['name' => 'Vacunaciones'])</span><h3>Próximas vacunaciones</h3></div><span class="dashboard-count">{{ $proximas->count() }}</span></div>
            <p>Aplicaciones programadas durante los próximos 30 días.</p>
            <ul class="dashboard-list">
                @forelse($proximas as $registro)
                    <li><div><a href="{{ route('ganado.show', $registro->ganado) }}">{{ $registro->ganado->arete_siniiga }}</a><span>{{ $registro->vacuna->nombre }}</span></div><strong class="dashboard-date">{{ $registro->proxima_aplicacion->format('d/m/Y') }}</strong></li>
                @empty
                    <li class="dashboard-empty">No hay aplicaciones próximas programadas.</li>
                @endforelse
            </ul>
            <a class="dashboard-link" href="{{ route('vacunaciones.index') }}">Consultar vacunaciones →</a>
        </section>

        <section class="dashboard-panel">
            <div class="dashboard-panel-heading"><div><span class="dashboard-icon">@include('partials.icon', ['name' => 'Ganado'])</span><h3>Ganado reciente</h3></div><a class="dashboard-link" href="{{ route('ganado.index') }}">Ver todo →</a></div>
            <p>Últimos animales registrados en tu cuenta.</p>
            <div class="table-scroll"><table class="dashboard-table">
                <thead><tr><th>Animal</th><th>Lote</th><th>Estado</th></tr></thead>
                <tbody>
                    @forelse($animales as $animal)
                        <tr><td><a href="{{ route('ganado.show', $animal) }}">{{ $animal->arete_siniiga }}</a></td><td>{{ $animal->lote->nombre }}</td><td>{{ $animal->estado }}</td></tr>
                    @empty
                        <tr><td colspan="3">Sin animales registrados.</td></tr>
                    @endforelse
                </tbody>
            </table></div>
        </section>
    </div>

    <div class="dashboard-quick-links" aria-label="Accesos rápidos">
        <a class="btn primary" href="{{ route('ganado.create') }}">+ Registrar ganado</a>
        <a class="btn" href="{{ route('vacunaciones.create') }}">+ Registrar vacunación</a>
        <a class="btn" href="{{ route('produccion.analisis') }}">Ver análisis de producción →</a>
    </div>
</div>
@endsection
