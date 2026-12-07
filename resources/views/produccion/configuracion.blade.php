@extends('layouts.app')

@section('title', 'Configuración de producción | GanTek')

@section('heading', 'Configuración de producción')

@section('subheading')
    Define la meta diaria y el precio vigente de la leche.
@endsection

@section('content')

<div class="config-produccion">

    @if (session('success'))
        <div class="alerta-exito">
            {{ session('success') }}
        </div>
    @endif

    <div class="config-card">

        <div class="config-header">
            <h2>Parámetros de producción</h2>

            <p>
                Estos valores se utilizan para calcular el cumplimiento
                de metas y los ingresos estimados.
            </p>
        </div>

        <form
            method="POST"
            action="{{ route('produccion.configuracion.update') }}"
        >
            @csrf
            @method('PUT')

            <div class="campo">
                <label for="meta_diaria_litros">
                    Meta diaria de producción
                </label>

                <div class="input-unidad">
                    <input
                        type="number"
                        step="0.01"
                        min="0.01"
                        id="meta_diaria_litros"
                        name="meta_diaria_litros"
                        value="{{ old(
                            'meta_diaria_litros',
                            $config->meta_diaria_litros
                        ) }}"
                        required
                    >

                    <span>L/día</span>
                </div>

                @error('meta_diaria_litros')
                    <small class="error">
                        {{ $message }}
                    </small>
                @enderror
            </div>

            <div class="campo">
                <label for="precio_litro">
                    Precio vigente por litro
                </label>

                <div class="input-unidad">
                    <input
                        type="number"
                        step="0.01"
                        min="0.01"
                        id="precio_litro"
                        name="precio_litro"
                        value="{{ old(
                            'precio_litro',
                            $precioActual?->precio_litro
                                ?? $config->precio_litro
                        ) }}"
                        required
                    >

                    <span>MXN/L</span>
                </div>

                @error('precio_litro')
                    <small class="error">
                        {{ $message }}
                    </small>
                @enderror
            </div>

            <div class="nota-precio">
                <strong>Importante:</strong>
                cuando el precio cambia, GanTek conserva el precio anterior
                para mantener correctamente los cálculos históricos.
            </div>

            <div class="acciones">
                <a
                    href="{{ route('produccion.analisis') }}"
                    class="btn-secundario"
                >
                    Volver al análisis
                </a>

                <button
                    type="submit"
                    class="btn-principal"
                >
                    Guardar configuración
                </button>
            </div>

        </form>

    </div>

</div>

<style>

    .config-produccion {
        max-width: 760px;
        margin: 0 auto;
        padding: 20px;
    }

    .config-card {
        background: rgba(255, 255, 255, .95);
        border: 1px solid #cbded5;
        border-radius: 18px;
        padding: 28px;
        box-shadow: 0 5px 18px rgba(0, 0, 0, .07);
    }

    .config-header {
        margin-bottom: 25px;
    }

    .config-header h2 {
        margin: 0;
        color: #123f32;
    }

    .config-header p {
        margin-top: 7px;
        color: #64776f;
    }

    .campo {
        margin-bottom: 22px;
    }

    .campo label {
        display: block;
        margin-bottom: 8px;
        font-weight: 700;
        color: #164a39;
    }

    .input-unidad {
        display: flex;
        align-items: center;
        border: 1px solid #aac5b8;
        border-radius: 10px;
        overflow: hidden;
        background: white;
    }

    .input-unidad input {
        flex: 1;
        border: none;
        padding: 13px;
        font-size: 16px;
        outline: none;
    }

    .input-unidad span {
        padding: 13px 16px;
        background: #e6f3ea;
        color: #175c3d;
        font-weight: 700;
    }

    .nota-precio {
        background: #edf7ef;
        border: 1px solid #bcd8c4;
        border-radius: 10px;
        padding: 14px;
        color: #315e4d;
        margin-bottom: 24px;
    }

    .acciones {
        display: flex;
        justify-content: flex-end;
        gap: 12px;
    }

    .btn-principal,
    .btn-secundario {
        padding: 11px 20px;
        border-radius: 9px;
        font-weight: 700;
        text-decoration: none;
        cursor: pointer;
    }

    .btn-principal {
        background: #0e6243;
        color: white;
        border: 1px solid #0e6243;
    }

    .btn-secundario {
        background: white;
        color: #0e6243;
        border: 1px solid #0e6243;
    }

    .alerta-exito {
        background: #def4e5;
        color: #176b40;
        border: 1px solid #a7d6b7;
        padding: 12px 15px;
        border-radius: 10px;
        margin-bottom: 15px;
    }

    .error {
        display: block;
        margin-top: 6px;
        color: #c33d35;
    }

</style>

@endsection