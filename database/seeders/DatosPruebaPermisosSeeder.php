<?php

namespace Database\Seeders;

use App\Models\Contribuyente;
use App\Models\Establecimiento;
use Illuminate\Database\Seeder;

/**
 * Datos ficticios mínimos para probar el Módulo 5 (permisos de funcionamiento) en local.
 *
 * TODO(Karpite): eliminar cuando estén los seeders oficiales del Módulo 2.
 * No se llama desde DatabaseSeeder. Uso: php artisan db:seed --class=DatosPruebaPermisosSeeder
 */
class DatosPruebaPermisosSeeder extends Seeder
{
    public function run(): void
    {
        $datos = [
            ['RUC', '1391700001001', 'Ferretería La Manguera S.A.', 'JURIDICA', 'Carlos Pérez', [['Ferretería La Manguera', 'Av. 4 de Noviembre y Calle 10']]],
            ['RUC', '1391700002001', 'Restaurante El Hidrante', 'NATURAL', null, [['Restaurante El Hidrante', 'Calle Sucre y Bolívar'], ['Hidrante Express', 'Malecón, local 5']]],
            ['CEDULA', '1300000001', 'María López', 'NATURAL', null, [['Tienda Doña María', 'Barrio Centro, calle 9 de Julio']]],
            ['PASAPORTE', 'P1234567', 'John Smith', 'NATURAL', null, [['Surf Shop', 'Playa, sector norte']]],
        ];

        foreach ($datos as [$tipo, $identificacion, $nombre, $tipoContribuyente, $representante, $locales]) {
            $contribuyente = Contribuyente::query()->firstOrCreate(
                ['identificacion' => $identificacion],
                [
                    'pais_origen' => $tipo === 'PASAPORTE' ? 'Estados Unidos' : 'Ecuador',
                    'tipo_contribuyente' => $tipoContribuyente,
                    'tipo_identificacion' => $tipo,
                    'razon_social' => $nombre,
                    'representante_legal' => $representante,
                    'direccion' => $locales[0][1],
                    'zona' => 'URBANA',
                    'telefono' => '05'.substr($identificacion, -7),
                    'estado' => 'ACTIVO',
                ],
            );

            foreach ($locales as [$nombreLocal, $direccion]) {
                Establecimiento::query()->firstOrCreate(
                    ['contribuyente_id' => $contribuyente->id, 'nombre' => $nombreLocal],
                    ['tipo' => 'FIJO', 'direccion' => $direccion, 'estado' => 'ACTIVO'],
                );
            }
        }
    }
}
