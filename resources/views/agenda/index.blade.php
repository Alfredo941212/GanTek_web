@extends('layouts.app')

@section('title', 'Agenda inteligente | GanTek')

@section('heading', 'Agenda inteligente')
@section('subheading', 'Organiza tareas, recordatorios y actividades generadas por GanTek.')

@section('content')

    <div class="dashboard-page">

        <div class="stats-grid">

            <div class="stat-card">
                <span>Pendientes</span>
                <strong>
                    {{ $estadisticas['pendientes'] }}
                </strong>
                <small>Actividades por realizar</small>
            </div>

            <div class="stat-card">
                <span>Completadas</span>
                <strong>
                    {{ $estadisticas['completadas'] }}
                </strong>
                <small>Tareas finalizadas</small>
            </div>

            <div class="stat-card">
                <span>Vencidas</span>
                <strong>
                    {{ $estadisticas['vencidas'] }}
                </strong>
                <small>Actividades fuera de fecha</small>
            </div>

            <div class="stat-card">
                <span>Prioridad alta</span>
                <strong>
                    {{ $estadisticas['prioridad_alta'] }}
                </strong>
                <small>Requieren atención</small>
            </div>

            <div class="stat-card">
                <span>Automática</span>
                <strong>
                    {{ $estadisticas['automaticas'] }}
                </strong>
                <small>Tareas automáticas</small>
            </div>

        </div>

        <div class="two-columns agenda-columns">

            <section class="panel agenda-create">

                <h2>Nueva tarea</h2>

                <form method="POST" action="{{ route('agenda.store') }}">
                    @csrf

                    <div class="form-group">
                        <label for="titulo">Título</label>

                        <input type="text" id="titulo" name="titulo" value="{{ old('titulo') }}" placeholder="Ej. Revisar el ganado" required>

                        @error('titulo')
                            <small class="error-text">
                                {{ $message }}
                            </small>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="descripcion">Descripción</label>

                        <textarea id="descripcion" name="descripcion" rows="3">{{ old('descripcion') }}</textarea>
                    </div>

                    <div class="form-group">
                        <label for="tipo">Tipo</label>

                        <select id="tipo" name="tipo" required>
                            <option value="general" @selected(old('tipo', 'general') === 'general')>General</option>
                            <option value="ordenio" @selected(old('tipo') === 'ordenio')>Ordeña</option>
                            <option value="vacunacion" @selected(old('tipo') === 'vacunacion')>Vacunación</option>
                            <option value="veterinaria" @selected(old('tipo') === 'veterinaria')>Veterinaria</option>
                            <option value="produccion" @selected(old('tipo') === 'produccion')>Producción</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="fecha">Fecha</label>

                        <input type="date" id="fecha" name="fecha"
                            value="{{ old('fecha', today()->toDateString()) }}" min="{{ today()->toDateString() }}"
                            required>
                    </div>

                    <div class="form-group">
                        <label for="hora">Hora</label>

                        <input type="time" id="hora" name="hora" value="{{ old('hora') }}">
                    </div>

                    <div class="form-group">
                        <label for="prioridad">Prioridad</label>

                        <select id="prioridad" name="prioridad" required>
                            <option value="baja" @selected(old('prioridad') === 'baja')>Baja</option>
                            <option value="media" @selected(old('prioridad', 'media') === 'media')>Media</option>
                            <option value="alta" @selected(old('prioridad') === 'alta')>Alta</option>
                        </select>
                    </div>

                    <div class="form-group">

                        <label>
                            <input type="hidden" name="recordatorio" value="0">
                            <input type="checkbox" name="recordatorio" value="1" @checked(old('recordatorio', true))>

                            Activar recordatorio
                        </label>
                        <small>Consulta tus tareas en el acceso rápido de la agenda; no se envían notificaciones externas.</small>

                    </div>

                    <button class="btn primary" type="submit">
                        Crear tarea
                    </button>

                </form>

            </section>


            <section class="panel agenda-list">

                <h2>Próximas actividades</h2>
                <p>Primero aparecen las tareas pendientes por fecha; después, las vencidas y el historial.</p>

                @forelse($tareas as $tarea)
                    <div class="agenda-task agenda-{{ $tarea->prioridad }} {{ $tarea->estado }}">

                        <div class="agenda-task-header">

                            <div>
                                <strong>
                                    {{ $tarea->titulo }}
                                </strong>

                                <div class="agenda-meta">

                                    {{ $tarea->fecha->format('d/m/Y') }}

                                    @if ($tarea->hora)
                                        · {{ \Carbon\Carbon::parse($tarea->hora)->format('H:i') }}
                                    @endif

                                </div>
                            </div>

                            <span class="agenda-status">
                                {{ ucfirst($tarea->estado) }}
                            </span>

                        </div>

                        @if ($tarea->descripcion)
                            <p>
                                {{ $tarea->descripcion }}
                            </p>
                        @endif

                        <div class="agenda-labels">

                            <span>
                                {{ ucfirst($tarea->tipo) }}
                            </span>

                            <span>
                                Prioridad {{ $tarea->prioridad }}
                            </span>

                            @if ($tarea->creada_por_ia)
                                <span>
                                    Automática
                                </span>
                            @else
                                <span>
                                    Manual
                                </span>
                            @endif

                        </div>

                        @if (in_array($tarea->estado, ['pendiente', 'vencida']))
                            <div class="agenda-actions">

                                <form method="POST" action="{{ route('agenda.completar', $tarea) }}">
                                    @csrf
                                    @method('PATCH')

                                    <button class="btn primary" type="submit">
                                        Completar
                                    </button>

                                </form>

                                <form method="POST" action="{{ route('agenda.cancelar', $tarea) }}">
                                    @csrf
                                    @method('PATCH')

                                    <button class="btn" type="submit">
                                        Cancelar
                                    </button>

                                </form>

                            </div>
                        @endif

                        @if (in_array($tarea->estado, ['vencida', 'cancelada']))
                            <div class="agenda-actions">

                                <form method="POST" action="{{ route('agenda.destroy', $tarea) }}"
                                    onsubmit="return confirm('¿Estás segur@ de eliminar esta tarea? Esta acción no se puede deshacer.');">
                                    @csrf
                                    @method('DELETE')

                                    <button class="btn" type="submit">
                                        Eliminar tarea
                                    </button>

                                </form>

                            </div>
                        @endif
                    </div>

                @empty

                    <div class="dashboard-message">
                        No hay tareas registradas.
                    </div>
                @endforelse

                @if ($tareas->hasPages())
                    <div class="agenda-pagination">
                        @if ($tareas->hasPages())
                            <div class="gantek-pagination">

                                <div class="pagination-info">
                                    Mostrando
                                    <strong>{{ $tareas->firstItem() }}</strong>
                                    a
                                    <strong>{{ $tareas->lastItem() }}</strong>
                                    de
                                    <strong>{{ $tareas->total() }}</strong>
                                    resultados
                                </div>

                                <div class="pagination-controls">

                                    {{-- Anterior --}}
                                    @if ($tareas->onFirstPage())
                                        <span class="pagination-btn disabled">
                                            ‹ Anterior
                                        </span>
                                    @else
                                        <a href="{{ $tareas->previousPageUrl() }}" class="pagination-btn">
                                            ‹ Anterior
                                        </a>
                                    @endif

                                    {{-- Números --}}
                                    @foreach ($tareas->getUrlRange(1, $tareas->lastPage()) as $page => $url)
                                        @if ($page == $tareas->currentPage())
                                            <span class="pagination-number active">
                                                {{ $page }}
                                            </span>
                                        @else
                                            <a href="{{ $url }}" class="pagination-number">
                                                {{ $page }}
                                            </a>
                                        @endif
                                    @endforeach

                                    {{-- Siguiente --}}
                                    @if ($tareas->hasMorePages())
                                        <a href="{{ $tareas->nextPageUrl() }}" class="pagination-btn">
                                            Siguiente ›
                                        </a>
                                    @else
                                        <span class="pagination-btn disabled">
                                            Siguiente ›
                                        </span>
                                    @endif

                                </div>
                            </div>
                        @endif
                    </div>
                @endif

            </section>

        </div>

    </div>

@endsection
