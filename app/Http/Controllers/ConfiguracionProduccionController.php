<?php

namespace App\Http\Controllers;

use App\Models\ConfiguracionProduccion;
use App\Models\PrecioLeche;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ConfiguracionProduccionController extends Controller
{
    public function edit(Request $request)
    {
        $user = $request->user();

        $config = ConfiguracionProduccion::firstOrCreate(
            ['user_id' => $user->id],
            [
                'meta_diaria_litros' => 120,
                'precio_litro' => 12,
            ]
        );

        $precioActual = PrecioLeche::query()
            ->where('user_id', $user->id)
            ->whereNull('fecha_fin')
            ->latest('fecha_inicio')
            ->first();

        return view('produccion.configuracion', [
            'config' => $config,
            'precioActual' => $precioActual,
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'meta_diaria_litros' => [
                'required',
                'numeric',
                'min:0.01',
            ],
            'precio_litro' => [
                'required',
                'numeric',
                'min:0.01',
            ],
        ]);

        $config = ConfiguracionProduccion::firstOrCreate(
            ['user_id' => $user->id],
            [
                'meta_diaria_litros' => 120,
                'precio_litro' => 12,
            ]
        );

        $config->update([
            'meta_diaria_litros' => $validated['meta_diaria_litros'],
            'precio_litro' => $validated['precio_litro'],
        ]);

        $precioActual = PrecioLeche::query()
            ->where('user_id', $user->id)
            ->whereNull('fecha_fin')
            ->latest('fecha_inicio')
            ->first();

        $nuevoPrecio = (float) $validated['precio_litro'];

        if (
            !$precioActual ||
            (float) $precioActual->precio_litro !== $nuevoPrecio
        ) {
            if ($precioActual) {
                $precioActual->update([
                    'fecha_fin' => Carbon::today()
                        ->subDay()
                        ->toDateString(),
                ]);
            }

            PrecioLeche::create([
                'user_id' => $user->id,
                'precio_litro' => $nuevoPrecio,
                'fecha_inicio' => Carbon::today()
                    ->toDateString(),
            ]);
        }

        return redirect()
            ->route('produccion.configuracion.edit')
            ->with(
                'success',
                'Configuración de producción actualizada correctamente.'
            );
    }
}