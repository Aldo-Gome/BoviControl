<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('entregas_semanales_leche', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->date('fecha_cierre')->unique();
            $tabla->decimal('litros_entregados', 18, 6);
            $tabla->string('observacion', 500)->nullable();
            $tabla->foreignId('created_by')->constrained('users');
            $tabla->timestamps(6);
        });

        Schema::create('entrega_semanal_origenes', function (Blueprint $tabla) {
            $tabla->foreignId('entrega_semanal_leche_id')->constrained('entregas_semanales_leche', indexName: 'fk_origen_semanal');
            $tabla->foreignId('entrega_leche_id')->unique()->constrained('entregas_leche', indexName: 'fk_origen_ordeno');
            $tabla->decimal('litros', 18, 6);
            $tabla->primary(['entrega_semanal_leche_id', 'entrega_leche_id'], 'pk_origen_semanal');
        });

        Schema::table('facturas', function (Blueprint $tabla) {
            $tabla->foreignId('entrega_semanal_leche_id')->nullable()->constrained('entregas_semanales_leche', indexName: 'fk_factura_entrega_semanal');
            $tabla->unsignedBigInteger('entrega_semanal_vigente_id')
                ->storedAs("IF(estado = 'ANULADA', NULL, entrega_semanal_leche_id)");
            $tabla->unique('entrega_semanal_vigente_id', 'uq_factura_entrega_semanal_vigente');
        });

        // Schema Builder no declara CHECK para magnitudes y día de cierre.
        DB::statement('ALTER TABLE entregas_semanales_leche ADD CONSTRAINT ck_entrega_semanal CHECK (litros_entregados > 0 AND DAYOFWEEK(fecha_cierre) = 7)');
        DB::statement('ALTER TABLE entrega_semanal_origenes ADD CONSTRAINT ck_origen_semanal_litros CHECK (litros > 0)');
    }

    public function down(): void
    {
        if (DB::table('entregas_semanales_leche')->exists()) {
            throw new LogicException('La reversión eliminaría el historial de entregas semanales.');
        }

        Schema::table('facturas', function (Blueprint $tabla) {
            $tabla->dropUnique('uq_factura_entrega_semanal_vigente');
            $tabla->dropColumn('entrega_semanal_vigente_id');
        });
        Schema::table('facturas', function (Blueprint $tabla) {
            $tabla->dropForeign('fk_factura_entrega_semanal');
            $tabla->dropColumn('entrega_semanal_leche_id');
        });
        Schema::drop('entrega_semanal_origenes');
        Schema::drop('entregas_semanales_leche');
    }
};
