@csrf
<p class="form-intro">Los campos con * son obligatorios. Revisa los datos antes de guardar.</p>
@php($registro = $lote ?? null)
<div class="form-grid">
@if(!$registro)
@include('partials.field', ['name' => 'finca_id', 'label' => 'Finca', 'type' => 'select', 'required' => true, 'value' => $registro?->finca_id ?? '', 'options' => $fincas->pluck('nombre', 'id')])
@else
<p>Finca: {{ $registro->finca->nombre }}. La finca del lote se conserva.</p>
@endif
@include('partials.field', ['name' => 'nombre', 'label' => 'Nombre', 'type' => 'text', 'required' => true, 'value' => $registro?->nombre ?? ''])
@include('partials.field', ['name' => 'descripcion', 'label' => 'Descripción', 'type' => 'textarea', 'required' => false, 'value' => $registro?->descripcion ?? ''])
@include('partials.field', [
    'name' => 'produccion_minima_por_vaca',
    'label' => 'Producción mínima por vaca (L/día)',
    'type' => 'number',
    'required' => true,
    'value' => $registro?->produccion_minima_por_vaca ?? '4.00',
    'step' => '0.01',
    'min' => '0.01'
])
@include('partials.field', ['name' => 'estado', 'label' => 'Estado', 'type' => 'select', 'required' => true, 'value' => $registro?->estado ?? 'Activo', 'options' => ['Activo' => 'Activo', 'Inactivo' => 'Inactivo']])
</div>
<div class="form-actions"><button class="btn primary" type="submit">{{ $registro ? 'Guardar cambios' : 'Guardar registro' }}</button>
<a class="btn" href="{{ route('lotes.index') }}">Cancelar</a>
</div>
