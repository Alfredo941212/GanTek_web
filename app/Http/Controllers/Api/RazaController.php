<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class RazaController extends Controller
{
    public function index(): JsonResponse
    {
        $categorias = config('razas.categorias');

        return response()->json([
            'success' => true,
            'version' => config('razas.version'),
            'total' => collect($categorias)->sum(fn (array $categoria): int => count($categoria['razas'])),
            'data' => $categorias,
        ]);
    }
}
