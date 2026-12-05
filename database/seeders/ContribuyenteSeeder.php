<?php

namespace Database\Seeders;

use App\Models\Contribuyente;
use Illuminate\Database\Seeder;

class ContribuyenteSeeder extends Seeder
{
    public function run(): void
    {
        for ($indice = 1; $indice <= 30; $indice++) {
            $tipoIdentificacion = $indice % 3 === 0 ? 'RUC' : 'CEDULA';
            $identificacion = $tipoIdentificacion === 'RUC'
                ? '139000000'.str_pad((string) $indice, 3, '0', STR_PAD_LEFT).'001'
                : '130000'.str_pad((string) $indice, 4, '0', STR_PAD_LEFT);

            Contribuyente::query()->updateOrCreate(
                ['identificacion' => $identificacion],
                [
                    'pais_origen' => 'ECUADOR',
                    'tipo_contribuyente' => $indice % 3 === 0 ? 'JURIDICA' : 'NATURAL',
                    'tipo_identificacion' => $tipoIdentificacion,
                    'razon_social' => "CONTRIBUYENTE DE PRUEBA {$indice}",
                    'representante_legal' => $tipoIdentificacion === 'RUC'
                        ? "REPRESENTANTE DE PRUEBA {$indice}"
                        : null,
                    'direccion' => "Calle de prueba N.° {$indice}, Montecristi",
                    'zona' => $indice % 2 === 0 ? 'RURAL' : 'URBANA',
                    'correo' => "contribuyente{$indice}@example.test",
                    'telefono_domicilio' => '052300'.str_pad((string) $indice, 3, '0', STR_PAD_LEFT),
                    'celular' => '099000'.str_pad((string) $indice, 4, '0', STR_PAD_LEFT),
                    'telefono' => '052300'.str_pad((string) $indice, 3, '0', STR_PAD_LEFT),
                    'fecha_nacimiento' => now()->subYears(25 + ($indice % 35))->subDays($indice)->toDateString(),
                    'estado' => $indice === 30 ? 'INACTIVO' : 'ACTIVO',
                ],
            );
        }
    }
}
