<?php

namespace App\Http\Controllers;

use App\Models\Terreno;
use App\Models\HistorialPredial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TerrenoController extends Controller
{
    // Obtener todos los terrenos como GeoJSON
    public function index()
    {
        $terrenos = DB::select("
            SELECT
                t.id,
                t.clave_catastral,
                t.nombre_lote,
                t.area_m2,
                t.uso_suelo,
                t.notas,
                t.color,
                t.color_relleno,
                c.id   as ciudadano_id,
                c.nombre   as ciudadano_nombre,
                c.apellidos as ciudadano_apellidos,
                c.telefono  as ciudadano_telefono,
                hp.estado       as predial_estado,
                hp.monto_total  as predial_monto,
                hp.fecha_vencimiento as predial_vencimiento,
                ST_AsGeoJSON(t.geometria) as geometria
            FROM terrenos t
            JOIN ciudadanos c ON t.ciudadano_id = c.id
            LEFT JOIN historial_predials hp
                ON hp.terreno_id = t.id
                AND hp.anio = EXTRACT(YEAR FROM NOW())
        ");

        $features = array_map(function ($terreno) {
            return [
                'type' => 'Feature',
                'properties' => [
                    'id'                    => $terreno->id,
                    'clave_catastral'       => $terreno->clave_catastral,
                    'nombre_lote'           => $terreno->nombre_lote,
                    'area_m2'               => $terreno->area_m2,
                    'uso_suelo'             => $terreno->uso_suelo,
                    'notas'                 => $terreno->notas,
                    'color'                 => $terreno->color,
                    'color_relleno'         => $terreno->color_relleno,
                    'ciudadano_id'          => $terreno->ciudadano_id,
                    'ciudadano_nombre'      => $terreno->ciudadano_nombre,
                    'ciudadano_apellidos'   => $terreno->ciudadano_apellidos,
                    'ciudadano_telefono'    => $terreno->ciudadano_telefono,
                    'predial_estado'        => $terreno->predial_estado ?? 'sin_registro',
                    'predial_monto'         => $terreno->predial_monto,
                    'predial_vencimiento'   => $terreno->predial_vencimiento,
                ],
                'geometry' => json_decode($terreno->geometria),
            ];
        }, $terrenos);

        return response()->json([
            'type'     => 'FeatureCollection',
            'features' => $features,
        ]);
    }

    // Guardar nuevo terreno
    public function store(Request $request)
{
    $validated = $request->validate([
        'ciudadano_id'    => 'required|exists:ciudadanos,id',
        'clave_catastral' => 'required|string|unique:terrenos',
        'nombre_lote'     => 'nullable|string',
        'area_m2'         => 'required|numeric|min:0',
        'uso_suelo'       => 'in:habitacional,comercial,industrial,agricola,otro',
        'notas'           => 'nullable|string',
        'color'           => 'string|max:7',
        'color_relleno'   => 'string|max:7',
        'geometry'        => 'required|string',
    ]);

    DB::transaction(function () use ($validated) {
        // ← RETURNING id obtiene el ID directamente en PostgreSQL
        $resultado = DB::selectOne("
            INSERT INTO terrenos
                (ciudadano_id, clave_catastral, nombre_lote, area_m2,
                 uso_suelo, notas, color, color_relleno, geometria, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ST_GeomFromGeoJSON(?), NOW(), NOW())
            RETURNING id
        ", [
            $validated['ciudadano_id'],
            $validated['clave_catastral'],
            $validated['nombre_lote'] ?? null,
            $validated['area_m2'],
            $validated['uso_suelo'] ?? 'habitacional',
            $validated['notas'] ?? null,
            $validated['color'] ?? '#b45309',
            $validated['color_relleno'] ?? '#fbbf24',
            $validated['geometry'],
        ]);

        // ← Ahora sí tenemos el ID correcto
        HistorialPredial::create([
            'terreno_id'        => $resultado->id,
            'anio'              => now()->year,
            'monto_total'       => 0,
            'monto_pagado'      => 0,
            'estado'            => 'pendiente',
            'fecha_vencimiento' => now()->endOfYear()->format('Y-m-d'),
        ]);
    });

    return response()->json(['message' => 'Terreno guardado correctamente'], 201);
}

    // Actualizar datos del terreno
    public function update(Request $request, $id)
    {
        $terreno = Terreno::findOrFail($id);

        $validated = $request->validate([
            'ciudadano_id' => 'exists:ciudadanos,id', // ← Corregido
            'nombre_lote'  => 'nullable|string',
            'area_m2'      => 'numeric|min:0',
            'uso_suelo'    => 'in:habitacional,comercial,industrial,agricola,otro',
            'notas'        => 'nullable|string',
        ]);

        $terreno->update($validated);
        return response()->json(['message' => 'Terreno actualizado']);
    }

    // Eliminar terreno
    public function destroy($id)
    {
        Terreno::findOrFail($id)->delete();
        return response()->json(['message' => 'Terreno eliminado']);
    }
}