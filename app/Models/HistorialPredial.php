<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HistorialPredial extends Model
{
    protected $fillable = [
        'terreno_id',
        'anio',
        'monto_total',
        'monto_pagado',
        'estado',
        'fecha_pago',
        'fecha_vencimiento',
        'referencia_pago',
        'observaciones',
    ];

    protected $casts = [
        'fecha_pago' => 'date',
        'fecha_vencimiento' => 'date',
    ];

    public function terreno()
    {
        return $this->belongsTo(Terreno::class);
    }
}