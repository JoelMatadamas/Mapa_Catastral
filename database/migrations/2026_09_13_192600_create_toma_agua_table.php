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
    Schema::create('toma_agua', function (Blueprint $table) {
        $table->id();
        $table->foreignId('ciudadano_id')
              ->constrained('ciudadanos')
              ->onDelete('restrict');
        $table->string('numero_toma')->unique();
        $table->enum('estado', ['activa', 'inactiva', 'suspendida'])
              ->default('activa');
        $table->date('fecha_instalacion')->nullable();
        $table->text('notas')->nullable();
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('toma_agua');
    }
};
