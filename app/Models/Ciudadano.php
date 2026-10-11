<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ciudadano extends Model
{
    protected $fillable = [
        'nombre',
        'apellidos',
        'curp',
        'telefono',
        'email',
        'direccion',
    ];

    // Un ciudadano puede tener varios terrenos
    public function terrenos()
    {
        return $this->hasMany(Terreno::class);
    }

    // Un ciudadano tiene una sola toma de agua
    public function tomaAgua()
    {
        return $this->hasOne(TomaAgua::class);
    }

    // Nombre completo
    public function getNombreCompletoAttribute(): string
    {
        return "{$this->nombre} {$this->apellidos}";
    }
}