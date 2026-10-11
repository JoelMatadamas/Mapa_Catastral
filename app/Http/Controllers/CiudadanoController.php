<?php

namespace App\Http\Controllers;

use App\Models\Ciudadano;
use Illuminate\Http\Request;

class CiudadanoController extends Controller
{
    // Listar todos los ciudadanos
    public function index()
    {
        $ciudadanos = Ciudadano::with(['terrenos', 'tomaAgua'])->get();
        return response()->json($ciudadanos);
    }

    // Ver un ciudadano específico
    public function show($id)
    {
        $ciudadano = Ciudadano::with([
            'terrenos.predialActual',
            'tomaAgua.pagoActual',
        ])->findOrFail($id);

        return response()->json($ciudadano);
    }

    // Crear ciudadano
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre'    => 'required|string|max:255',
            'apellidos' => 'required|string|max:255',
            'curp'      => 'nullable|string|max:18|unique:ciudadanos',
            'telefono'  => 'nullable|string|max:20',
            'email'     => 'nullable|email|unique:ciudadanos',
            'direccion' => 'nullable|string',
        ]);

        $ciudadano = Ciudadano::create($validated);
        return response()->json($ciudadano, 201);
    }

    // Actualizar ciudadano
    public function update(Request $request, $id)
    {
        $ciudadano = Ciudadano::findOrFail($id);

        $validated = $request->validate([
            'nombre'    => 'string|max:255',
            'apellidos' => 'string|max:255',
            'curp'      => 'nullable|string|max:18|unique:ciudadanos,curp,' . $id,
            'telefono'  => 'nullable|string|max:20',
            'email'     => 'nullable|email|unique:ciudadanos,email,' . $id,
            'direccion' => 'nullable|string',
        ]);

        $ciudadano->update($validated);
        return response()->json($ciudadano);
    }

    // Eliminar ciudadano
    public function destroy($id)
    {
        $ciudadano = Ciudadano::findOrFail($id);

        // Verifica que no tenga terrenos activos
        if ($ciudadano->terrenos()->count() > 0) {
            return response()->json([
                'message' => 'No se puede eliminar un ciudadano con terrenos registrados'
            ], 422);
        }

        $ciudadano->delete();
        return response()->json(['message' => 'Ciudadano eliminado']);
    }

    // Buscar ciudadano por nombre (para el autocomplete del mapa)
    public function buscar(Request $request)
    {
        $query = $request->get('q', '');

        $ciudadanos = Ciudadano::where('nombre', 'ILIKE', "%{$query}%")
            ->orWhere('apellidos', 'ILIKE', "%{$query}%")
            ->orWhere('curp', 'ILIKE', "%{$query}%")
            ->limit(10)
            ->get(['id', 'nombre', 'apellidos', 'curp', 'telefono']);

        return response()->json($ciudadanos);
    }
}