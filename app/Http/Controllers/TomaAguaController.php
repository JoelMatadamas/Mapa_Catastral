<?php

namespace App\Http\Controllers;

use App\Models\TomaAgua;
use App\Models\PagoAgua;
use Illuminate\Http\Request;

class TomaAguaController extends Controller
{
    // Listar todas las tomas
    public function index()
    {
        $tomas = TomaAgua::with([
            'ciudadano',
            'pagoActual',
        ])->get();

        return response()->json($tomas);
    }

    // Ver una toma específica
    public function show($id)
    {
        $toma = TomaAgua::with([
            'ciudadano',
            'pagos' => fn($q) => $q->orderBy('anio', 'desc')->orderBy('mes', 'desc'),
        ])->findOrFail($id);

        return response()->json($toma);
    }

    // Crear toma de agua
    public function store(Request $request)
    {
        $validated = $request->validate([
            'ciudadano_id'      => 'required|exists:ciudadanos,id',
            'numero_toma'       => 'required|string|unique:tomas_agua',
            'estado'            => 'in:activa,inactiva,suspendida',
            'fecha_instalacion' => 'nullable|date',
            'notas'             => 'nullable|string',
        ]);

        // Verifica que el ciudadano no tenga ya una toma
        $existente = TomaAgua::where('ciudadano_id', $validated['ciudadano_id'])->first();
        if ($existente) {
            return response()->json([
                'message' => 'Este ciudadano ya tiene una toma de agua registrada'
            ], 422);
        }

        $toma = TomaAgua::create($validated);
        return response()->json($toma, 201);
    }

    // Actualizar toma
    public function update(Request $request, $id)
    {
        $toma = TomaAgua::findOrFail($id);

        $validated = $request->validate([
            'numero_toma'       => 'string|unique:tomas_agua,numero_toma,' . $id,
            'estado'            => 'in:activa,inactiva,suspendida',
            'fecha_instalacion' => 'nullable|date',
            'notas'             => 'nullable|string',
        ]);

        $toma->update($validated);
        return response()->json($toma);
    }

    // Registrar pago de agua
    public function registrarPago(Request $request, $id)
    {
        $toma = TomaAgua::findOrFail($id);

        $validated = $request->validate([
            'anio'             => 'required|integer|min:2000|max:2100',
            'mes'              => 'required|integer|min:1|max:12',
            'monto'            => 'required|numeric|min:0',
            'estado'           => 'in:pagado,pendiente,vencido',
            'fecha_pago'       => 'nullable|date',
            'fecha_vencimiento'=> 'required|date',
            'referencia_pago'  => 'nullable|string',
        ]);

        // Actualiza o crea el pago
        $pago = PagoAgua::updateOrCreate(
            [
                'toma_id' => $toma->id,
                'anio'    => $validated['anio'],
                'mes'     => $validated['mes'],
            ],
            $validated + ['toma_id' => $toma->id]
        );

        return response()->json($pago, 201);
    }

    // Eliminar toma
    public function destroy($id)
    {
        TomaAgua::findOrFail($id)->delete();
        return response()->json(['message' => 'Toma eliminada']);
    }
}