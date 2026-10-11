<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TomaAgua extends Model
{
    protected $table = 'toma_agua';

    protected $fillable = [
        'ciudadano_id',
        'numero_toma',
        'estado',
        'fecha_instalacion',
        'notas',
    ];

    protected $casts = [
        'fecha_instalacion' => 'date',
    ];

    // Pertenece a un ciudadano
    public function ciudadano()
    {
        return $this->belongsTo(Ciudadano::class);
    }

    // Historial de pagos de agua
    public function pagos()
    {
        return $this->hasMany(PagoAgua::class, 'toma_id');
    }

    // Pago del mes actual
    public function pagoActual()
    {
        return $this->hasOne(PagoAgua::class, 'toma_id')
            ->where('anio', now()->year)
            ->where('mes', now()->month)
            ->latest();
    }
}