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
    Schema::create('terrenos', function (Blueprint $table) {
        $table->id();
        $table->foreignId('propietario_id')
              ->constrained('propietarios')
              ->onDelete('restrict'); // No borrar si tiene terrenos
        $table->string('clave_catastral')->unique(); // Identificador oficial
        $table->string('nombre_lote')->nullable();
        $table->decimal('area_m2', 12, 2);           // Área en metros cuadrados
        $table->enum('uso_suelo', [
            'habitacional',
            'comercial',
            'industrial',
            'agricola',
            'otro'
        ])->default('habitacional');
        $table->text('notas')->nullable();
        $table->timestamps();
    });

    // Columna geométrica (PostGIS)
    // Se agrega separada porque Blueprint no soporta geometry directamente
    DB::statement('ALTER TABLE terrenos ADD COLUMN geometria geometry(Polygon, 4326)');
    DB::statement('CREATE INDEX terrenos_geometria_idx ON terrenos USING GIST(geometria)');
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('terrenos');
    }
};
