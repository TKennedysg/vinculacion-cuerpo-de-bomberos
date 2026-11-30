<?php

namespace Tests\Unit;

use App\Models\Contribuyente;
use App\Models\Establecimiento;
use App\Models\Predio;
use Database\Seeders\ContribuyenteSeeder;
use Database\Seeders\EstablecimientoSeeder;
use Database\Seeders\PredioSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatosPruebaSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_the_expected_fictitious_catalogue(): void
    {
        $this->seed([
            ContribuyenteSeeder::class,
            EstablecimientoSeeder::class,
            PredioSeeder::class,
        ]);

        $this->assertSame(30, Contribuyente::query()->count());
        $this->assertSame(15, Establecimiento::query()->count());
        $this->assertSame(50, Predio::query()->count());
        $this->assertSame(1, Predio::query()->where('estado', 'ANULADO')->count());
        $this->assertSame(1, Predio::query()->where('estado', 'TRANSFERIDO')->count());
    }

    public function test_running_the_seeders_twice_does_not_duplicate_records(): void
    {
        $this->seed([
            ContribuyenteSeeder::class,
            EstablecimientoSeeder::class,
            PredioSeeder::class,
        ]);
        $this->seed([
            ContribuyenteSeeder::class,
            EstablecimientoSeeder::class,
            PredioSeeder::class,
        ]);

        $this->assertSame(30, Contribuyente::query()->count());
        $this->assertSame(15, Establecimiento::query()->count());
        $this->assertSame(50, Predio::query()->count());
    }
}
