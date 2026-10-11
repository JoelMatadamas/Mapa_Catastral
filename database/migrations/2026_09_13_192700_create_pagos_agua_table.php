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
    Schema::create('pagos_agua', function (Blueprint $table) {
        $table->id();
        $table->foreignId('toma_id')
              ->constrained('toma_agua')
              ->onDelete('cascade');
        $table->integer('anio');
        $table->integer('mes'); // 1-12
        $table->decimal('monto', 10, 2);
        $table->enum('estado', [
            'pagado',
            'pendiente',
            'vencido'
        ])->default('pendiente');
        $table->date('fecha_pago')->nullable();
        $table->date('fecha_vencimiento');
        $table->string('referencia_pago')->nullable();
        $table->timestamps();

        // Un pago por mes por toma
        $table->unique(['toma_id', 'anio', 'mes']);
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pagos_agua');
    }
};
