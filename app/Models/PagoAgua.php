<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PagoAgua extends Model
{
    protected $fillable = [
        'toma_id',
        'anio',
        'mes',
        'monto',
        'estado',
        'fecha_pago',
        'fecha_vencimiento',
        'referencia_pago',
    ];

    protected $casts = [
        'fecha_pago'        => 'date',
        'fecha_vencimiento' => 'date',
    ];

    public function toma()
    {
        return $this->belongsTo(TomaAgua::class, 'toma_id');
    }
}