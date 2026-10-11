<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('terrenos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ciudadano_id')       // ← Ya con ciudadano
                  ->constrained('ciudadanos')
                  ->onDelete('restrict');
            $table->string('clave_catastral')->unique();
            $table->string('nombre_lote')->nullable();
            $table->decimal('area_m2', 12, 2);
            $table->enum('uso_suelo', [
                'habitacional',
                'comercial',
                'industrial',
                'agricola',
                'otro'
            ])->default('habitacional');
            $table->text('notas')->nullable();
            $table->string('color', 7)->default('#b45309');         // ← Incluido aquí
            $table->string('color_relleno', 7)->default('#fbbf24'); // ← Incluido aquí
            $table->timestamps();
        });

        DB::statement('ALTER TABLE terrenos ADD COLUMN geometria geometry(Polygon, 4326)');
        DB::statement('CREATE INDEX terrenos_geometria_idx ON terrenos USING GIST(geometria)');
    }

    public function down(): void
    {
        Schema::dropIfExists('terrenos');
    }
};