<?php

namespace Tests\Feature;

use App\Filament\Pages\RecaudacionPredial;
use App\Models\Perfil;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecaudacionPredialPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_recaudador_can_open_the_predial_collection_page(): void
    {
        $usuario = $this->crearUsuario('RECAUDADOR', 'ACTIVO');

        $this->actingAs($usuario)
            ->get('/admin/recaudacion-predial')
            ->assertOk()
            ->assertSeeText('Buscar contribuyente');
    }

    public function test_contributor_profiles_cannot_access_the_predial_collection_page(): void
    {
        $usuario = $this->crearUsuario('CONTRIBUYENTE', 'ACTIVO');

        $this->actingAs($usuario);

        $this->assertFalse(RecaudacionPredial::canAccess());
    }

    private function crearUsuario(string $nombrePerfil, string $estado): User
    {
        $perfil = Perfil::query()->create(['nombre' => $nombrePerfil]);

        return User::query()->create([
            'perfil_id' => $perfil->getKey(),
            'nombres' => 'Usuario ficticio',
            'correo' => strtolower($nombrePerfil).'@example.test',
            'password_hash' => 'clave-de-prueba',
            'estado' => $estado,
        ]);
    }
}
