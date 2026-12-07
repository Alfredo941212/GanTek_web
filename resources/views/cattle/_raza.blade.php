@php
    $categoriasRaza = config('razas.categorias');
    $razasCatalogo = collect($categoriasRaza)->pluck('razas')->flatten()->all();
    $razaSeleccionada = old('raza_seleccion', old('raza', $razaActual ?? ''));
@endphp
<div data-field data-raza-selector>
    <label for="raza">Raza</label>
    <input type="hidden" name="raza_catalogo" value="1">
    <label for="raza-busqueda" class="field-hint">Buscar en el catálogo</label>
    <input type="search" id="raza-busqueda" placeholder="Buscar raza" autocomplete="off" aria-controls="raza" aria-describedby="raza-sin-resultados">
    <select id="raza" name="raza" aria-describedby="raza-error" aria-invalid="{{ $errors->has('raza') ? 'true' : 'false' }}">
        <option value="">Sin especificar</option>
        @if($razaSeleccionada && !in_array($razaSeleccionada, $razasCatalogo, true))
            <optgroup label="Valor anterior"><option value="{{ $razaSeleccionada }}" selected>{{ $razaSeleccionada }}</option></optgroup>
        @endif
        @foreach($categoriasRaza as $categoria)
            <optgroup label="{{ $categoria['categoria'] }}">
                @foreach($categoria['razas'] as $raza)
                    <option value="{{ $raza }}" @selected($razaSeleccionada === $raza)>{{ $raza }}</option>
                @endforeach
            </optgroup>
        @endforeach
    </select>
    <small id="raza-sin-resultados" class="field-hint" hidden>No hay coincidencias.</small>
    <div data-raza-personalizada @if($razaSeleccionada !== 'Otra raza') hidden @endif>
        <label for="raza-personalizada">Especifica la raza</label>
        <input id="raza-personalizada" name="raza_personalizada" type="text" maxlength="100" value="{{ old('raza_personalizada', '') }}" @if($razaSeleccionada === 'Otra raza') required @else disabled @endif>
    </div>
    <span id="raza-error" class="field-error" data-field-error aria-live="polite" @if(!$errors->has('raza')) hidden @endif>{{ $errors->first('raza') }}</span>
</div>
@once
    @push('scripts')
        <script defer src="{{ asset('js/razas.js') }}?v={{ filemtime(public_path('js/razas.js')) }}"></script>
    @endpush
@endonce
