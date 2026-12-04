<?php

namespace Tests\Feature;

use App\Models\Perfil;
use App\Models\PuntoEmision;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Módulo 5 · Santiago. Verifica que las pantallas de permisos y caja cargan y respetan los roles.
 */
class CajaPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_collector_can_open_the_module_five_screens(): void
    {
        $recaudador = $this->crearUsuario('RECAUDADOR');

        $this->actingAs($recaudador);

        $this->get('/admin/permisos-funcionamiento')->assertOk();
        $this->get('/admin/permisos-funcionamiento/emitir')->assertOk();
        $this->get('/admin/arqueos-caja')->assertOk();
        $this->get('/admin/arqueos-caja/registrar')->assertOk()->assertSeeText('Billete de $100');
        $this->get('/admin/corte-caja-diario')->assertOk()->assertSeeText('Total recaudado');
    }

    public function test_a_collector_cannot_open_the_consolidated_cut(): void
    {
        $this->actingAs($this->crearUsuario('RECAUDADOR'))
            ->get('/admin/corte-caja-consolidado')
            ->assertForbidden();
    }

    /**
     * Prueba separada: Filament (AuthenticateSession) cierra la sesión si se cambia de usuario
     * dentro de la misma prueba, y respondería 302 en lugar de 200.
     */
    public function test_an_administrator_can_open_the_consolidated_cut(): void
    {
        $this->actingAs($this->crearUsuario('ADMINISTRADOR'))
            ->get('/admin/corte-caja-consolidado')
            ->assertOk()
            ->assertSeeText('Total neto recaudado');
    }

    private function crearUsuario(string $perfil): User
    {
        $punto = PuntoEmision::query()->firstOrCreate(
            ['establecimiento_codigo' => '001', 'punto_codigo' => '001'],
            ['secuencia_actual' => 0],
        );

        return User::query()->create([
            'perfil_id' => Perfil::query()->firstOrCreate(['nombre' => $perfil])->id,
            'nombres' => "Usuario {$perfil}",
            'correo' => strtolower($perfil).'@example.test',
            'password_hash' => 'Password1!',
            'punto_emision_id' => $punto->id,
            'estado' => 'ACTIVO',
        ]);
    }
}
