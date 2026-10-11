<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
{
    Schema::create('historial_predials', function (Blueprint $table) {
        $table->id();
        $table->foreignId('terreno_id')
              ->constrained('terrenos')
              ->onDelete('cascade');
        $table->integer('anio');
        $table->decimal('monto_total', 10, 2);
        $table->decimal('monto_pagado', 10, 2)->default(0);
        $table->enum('estado', [
            'pagado',
            'pendiente',
            'parcial',
            'vencido'
        ])->default('pendiente');
        $table->date('fecha_pago')->nullable();
        $table->date('fecha_vencimiento');
        $table->string('referencia_pago')->nullable(); // Número de recibo
        $table->text('observaciones')->nullable();
        $table->timestamps();

        // Un terreno solo puede tener un registro por año
        $table->unique(['terreno_id', 'anio']);
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('historial_predials');
    }
};
