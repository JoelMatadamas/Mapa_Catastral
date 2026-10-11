<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Terreno extends Model
{
    protected $fillable = [
        'ciudadano_id',
        'clave_catastral',
        'nombre_lote',
        'area_m2',
        'uso_suelo',
        'notas',
        'color',
        'color_relleno',
    ];

    // Pertenece a un ciudadano
    public function ciudadano()
    {
        return $this->belongsTo(Ciudadano::class);
    }

    // Historial de pagos prediales
    public function historialPredial()
    {
        return $this->hasMany(HistorialPredial::class);
    }

    // Predial del año actual
    public function predialActual()
    {
        return $this->hasOne(HistorialPredial::class)
            ->where('anio', now()->year)
            ->latest();
    }
}