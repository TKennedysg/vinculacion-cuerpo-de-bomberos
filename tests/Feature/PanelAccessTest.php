<?php

namespace Tests\Feature;

use App\Models\Perfil;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_administrator_can_access_the_panel(): void
    {
        $usuario = $this->usuarioConPerfil('ADMINISTRADOR');

        $this->actingAs($usuario)
            ->get('/admin')
            ->assertOk();
    }

    public function test_active_collector_can_access_the_panel(): void
    {
        $usuario = $this->usuarioConPerfil('RECAUDADOR');

        $this->actingAs($usuario)
            ->get('/admin')
            ->assertOk();
    }

    public function test_contributor_cannot_access_the_panel(): void
    {
        $usuario = $this->usuarioConPerfil('CONTRIBUYENTE');

        $this->actingAs($usuario)
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_inactive_administrator_cannot_access_the_panel(): void
    {
        $usuario = $this->usuarioConPerfil('ADMINISTRADOR', 'INACTIVO');

        $this->actingAs($usuario)
            ->get('/admin')
            ->assertForbidden();
    }

    private function usuarioConPerfil(string $nombrePerfil, string $estado = 'ACTIVO'): User
    {
        $perfil = Perfil::query()->create([
            'nombre' => $nombrePerfil,
        ]);

        return User::factory()
            ->for($perfil, 'perfil')
            ->create(['estado' => $estado]);
    }
}
