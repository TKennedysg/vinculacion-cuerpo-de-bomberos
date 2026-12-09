<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(PerfilSeeder::class);
        $this->call(PuntoEmisionSeeder::class);
        $this->call(ContribuyenteSeeder::class);
        $this->call(EstablecimientoSeeder::class);
        $this->call(PredioSeeder::class);
        $this->call(TipoTramiteSeeder::class);
    }
}
