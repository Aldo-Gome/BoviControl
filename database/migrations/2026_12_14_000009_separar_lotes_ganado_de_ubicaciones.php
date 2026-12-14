<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lotes_ganado', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->string('nombre', 80)->unique();
            $tabla->boolean('estado')->default(true);
            $tabla->timestamps(6);
        });

        Schema::create('lote_ganado_animal', function (Blueprint $tabla) {
            $tabla->foreignId('lote_ganado_id')->constrained('lotes_ganado');
            $tabla->foreignId('animal_id')->constrained('animales');
            $tabla->primary(['lote_ganado_id', 'animal_id']);
        });

        Schema::table('entregas_leche', function (Blueprint $tabla) {
            $tabla->dropForeign('fk_entregas_leche_lote_id');
        });

        Schema::table('entregas_leche', function (Blueprint $tabla) {
            $tabla->unsignedBigInteger('lote_id')->nullable()->change();
            $tabla->foreignId('lote_ganado_id')->nullable()->constrained('lotes_ganado');
            $tabla->foreign('lote_id', 'fk_entregas_leche_lote_id')->references('id')->on('lotes');
            $tabla->unique(['lote_ganado_id', 'fecha', 'turno', 'vigente'], 'uq_leche_lote_ganado_turno');
        });

        // Schema Builder no ofrece un CHECK entre dos columnas.
        DB::statement('ALTER TABLE entregas_leche ADD CONSTRAINT ck_leche_origen_unico CHECK ((lote_id IS NULL) <> (lote_ganado_id IS NULL))');
    }

    public function down(): void
    {
        if (DB::table('entregas_leche')->whereNotNull('lote_ganado_id')->exists()
            || DB::table('lotes_ganado')->exists()) {
            throw new LogicException('La reversión eliminaría clasificaciones o registros de ordeño.');
        }

        DB::statement('ALTER TABLE entregas_leche DROP CHECK ck_leche_origen_unico');
        Schema::table('entregas_leche', function (Blueprint $tabla) {
            $tabla->dropForeign('fk_entregas_leche_lote_id');
            $tabla->dropForeign(['lote_ganado_id']);
            $tabla->dropUnique('uq_leche_lote_ganado_turno');
            $tabla->dropColumn('lote_ganado_id');
        });
        Schema::table('entregas_leche', function (Blueprint $tabla) {
            $tabla->unsignedBigInteger('lote_id')->change();
            $tabla->foreign('lote_id', 'fk_entregas_leche_lote_id')->references('id')->on('lotes');
        });
        Schema::drop('lote_ganado_animal');
        Schema::drop('lotes_ganado');
    }
};
