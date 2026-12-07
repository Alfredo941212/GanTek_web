<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\GanadoRequest;
use App\Models\Ganado;
use App\Services\PlanLimitsService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class GanadoController extends Controller
{
    // =========================================================
    // LISTAR GANADO
    // =========================================================

    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
        ]);

        $query = Ganado::forUser($request->user())
            ->with('lote.finca');

        if ($request->filled('search')) {
            $search = '%' . $request->string('search') . '%';

            $query->where(function (Builder $query) use ($search): void {
                $query->where('arete_siniiga', 'like', $search)
                    ->orWhere('nombre', 'like', $search)
                    ->orWhere('raza', 'like', $search);
            });
        }

        $ganado = $query->latest()->get();

        return response()->json([
            'data' => $ganado->map(
                fn (Ganado $animal) => $this->ganadoConFoto($animal)
            )->values(),
        ]);
    }

    // =========================================================
    // REGISTRAR GANADO CON LÍMITES DEL PLAN Y FOTOGRAFÍA
    // =========================================================

    public function store(
        GanadoRequest $request,
        PlanLimitsService $plans
    ): JsonResponse {
        $datos = $request->validated();

        $request->validate([
            'foto' => [
                'nullable',
                'image',
                'mimes:jpeg,png,webp',
                'max:5120',
            ],
        ]);

        $rutaFoto = null;

        try {
            // Almacenar fotografía si el usuario la envía.
            if ($request->hasFile('foto')) {
                $rutaFoto = $request->file('foto')->store(
                    'ganado',
                    'public'
                );

                if ($rutaFoto === false) {
                    throw new \RuntimeException(
                        'No fue posible almacenar la fotografía.'
                    );
                }

                $datos['foto_path'] = $rutaFoto;
            }

            // Respetar las restricciones del plan contratado.
            $ganado = $plans->create(
                $request->user(),
                Ganado::class,
                fn (): Ganado => Ganado::create($datos),
            );
        } catch (\Throwable $e) {
            // Evitar archivos huérfanos si falla el registro.
            if ($rutaFoto !== null) {
                Storage::disk('public')->delete($rutaFoto);
            }

            throw $e;
        }

        return response()->json([
            'message' => 'Animal registrado correctamente.',
            'data' => $this->ganadoConFoto(
                $ganado->load('lote.finca')
            ),
        ], 201);
    }

    // =========================================================
    // CONSULTAR GANADO POR ID
    // =========================================================

    public function show(Ganado $ganado): JsonResponse
    {
        Gate::authorize('view', $ganado);

        return response()->json([
            'data' => $this->ganadoConFoto(
                $ganado->load('lote.finca')
            ),
        ]);
    }

    // =========================================================
    // ACTUALIZAR GANADO Y FOTOGRAFÍA
    // =========================================================

    public function update(
        GanadoRequest $request,
        Ganado $ganado
    ): JsonResponse {
        $request->validate([
            'foto' => [
                'nullable',
                'image',
                'mimes:jpeg,png,webp',
                'max:5120',
            ],
            'eliminar_foto' => [
                'sometimes',
                'boolean',
            ],
        ]);

        $datos = $request->validated();
        $eliminarFoto = $request->boolean('eliminar_foto');

        // No permitir subir y eliminar una foto al mismo tiempo.
        if ($eliminarFoto && $request->hasFile('foto')) {
            throw ValidationException::withMessages([
                'foto' => 'No puedes subir y eliminar la fotografía en la misma solicitud.',
            ]);
        }

        $rutaFotoNueva = null;
        $rutaFotoAnterior = null;

        try {
            $animal = DB::transaction(function () use (
                $request,
                $ganado,
                $datos,
                $eliminarFoto,
                &$rutaFotoNueva,
                &$rutaFotoAnterior
            ): Ganado {
                $animal = Ganado::whereKey($ganado->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                // Verificar los permisos del usuario.
                Gate::authorize('update', $animal);

                // Mantener la restricción de sexo cuando
                // existen registros de ordeño asociados.
                if (
                    $request->input('sexo') !== 'Hembra'
                    && $animal->registrosOrdenio()->exists()
                ) {
                    throw ValidationException::withMessages([
                        'sexo' => 'Un animal con ordeños registrados debe conservar el sexo Hembra.',
                    ]);
                }

                // La fecha de ingreso no puede ser posterior
                // a las fechas del historial existente.
                if (
                    $animal->registrosOrdenio()
                        ->where(
                            'fecha',
                            '<',
                            $request->input('fecha_ingreso')
                        )
                        ->exists()
                    ||
                    $animal->vacunaciones()
                        ->where(
                            'fecha_aplicacion',
                            '<',
                            $request->input('fecha_ingreso')
                        )
                        ->exists()
                ) {
                    throw ValidationException::withMessages([
                        'fecha_ingreso' => 'La fecha de ingreso no puede ser posterior a su historial.',
                    ]);
                }

                $rutaFotoAnterior = $animal->foto_path;

                // Guardar una fotografía nueva.
                if ($request->hasFile('foto')) {
                    $rutaFotoNueva = $request->file('foto')->store(
                        'ganado',
                        'public'
                    );

                    if ($rutaFotoNueva === false) {
                        throw new \RuntimeException(
                            'No fue posible almacenar la fotografía.'
                        );
                    }

                    $datos['foto_path'] = $rutaFotoNueva;
                }

                // Eliminar fotografía únicamente si se solicita.
                if ($eliminarFoto) {
                    $datos['foto_path'] = null;
                }

                // Conservar fotografía anterior cuando no
                // se envía una nueva ni se solicita eliminarla.
                $animal->update($datos);

                return $animal;
            });
        } catch (\Throwable $e) {
            // Si falla la actualización, eliminar únicamente
            // el nuevo archivo para evitar fotografías huérfanas.
            if ($rutaFotoNueva !== null) {
                Storage::disk('public')->delete($rutaFotoNueva);
            }

            throw $e;
        }

        // Eliminar la foto anterior después de confirmar
        // que la base de datos se actualizó correctamente.
        if (
            ($rutaFotoNueva !== null || $eliminarFoto)
            && $rutaFotoAnterior !== null
            && $rutaFotoAnterior !== $rutaFotoNueva
        ) {
            Storage::disk('public')->delete($rutaFotoAnterior);
        }

        return response()->json([
            'message' => 'Animal actualizado correctamente. Su historial se conserva.',
            'data' => $this->ganadoConFoto(
                $animal->fresh()->load('lote.finca')
            ),
        ]);
    }

    // =========================================================
    // DAR DE BAJA GANADO
    // =========================================================

    public function destroy(Ganado $ganado): JsonResponse
    {
        Gate::authorize('delete', $ganado);

        // Baja lógica: conservar el registro y su fotografía.
        $ganado->update([
            'estado' => 'Baja',
        ]);

        return response()->json([
            'message' => 'Animal dado de baja correctamente. Su historial se conserva.',
        ]);
    }

    // =========================================================
    // PREPARAR RESPUESTA JSON CON FOTOGRAFÍA
    // =========================================================

    private function ganadoConFoto(Ganado $ganado): array
    {
        $datos = $ganado->toArray();

        $datos['foto_url'] = $ganado->foto_path
            ? asset('storage/' . $ganado->foto_path)
            : null;

        return $datos;
    }
}
