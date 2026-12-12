<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BoviControlCatalogosSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $roles = [
                ['codigo' => 'administrador', 'nombre' => 'Administrador'],
                ['codigo' => 'operador', 'nombre' => 'Operador de finca'],
                ['codigo' => 'facturador', 'nombre' => 'Facturador'],
            ];

            $units = [
                ['codigo' => 'KG', 'nombre' => 'Kilogramo', 'dimension' => 'MASA', 'factor_base' => '1'],
                ['codigo' => 'G', 'nombre' => 'Gramo', 'dimension' => 'MASA', 'factor_base' => '0.001'],
                ['codigo' => 'L', 'nombre' => 'Litro', 'dimension' => 'VOLUMEN', 'factor_base' => '1'],
                ['codigo' => 'ML', 'nombre' => 'Mililitro', 'dimension' => 'VOLUMEN', 'factor_base' => '0.001'],
                ['codigo' => 'UND', 'nombre' => 'Unidad', 'dimension' => 'CONTEO', 'factor_base' => '1'],
            ];

            foreach (['roles' => $roles, 'unidades_medida' => $units] as $table => $entries) {
                foreach ($entries as $entry) {
                    DB::table($table)->updateOrInsert(
                        ['codigo' => $entry['codigo']],
                        static fn (bool $exists): array => $exists ? [] : $entry,
                    );
                }
            }
        });
    }
}
