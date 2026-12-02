<?php

namespace Tests\Feature;

use App\Models\Comprobante;
use App\Models\Perfil;
use App\Models\PuntoEmision;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ComprobanteHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_recaudador_can_download_a_pdf_copy_of_a_receipt(): void
    {
        $comprobante = $this->crearComprobante('RECAUDADOR');

        $respuesta = $this->actingAs($comprobante->usuario)
            ->get(route('comprobantes.pdf', $comprobante));

        $respuesta->assertOk();
        $respuesta->assertHeader('content-type', 'application/pdf');
        $respuesta->assertHeader('content-disposition');
    }

    public function test_contributor_cannot_download_an_internal_receipt_copy(): void
    {
        $comprobante = $this->crearComprobante('RECAUDADOR');
        $contribuyente = User::query()->create([
            'perfil_id' => Perfil::query()->create(['nombre' => 'CONTRIBUYENTE'])->id,
            'nombres' => 'Contribuyente de prueba',
            'correo' => 'contribuyente@example.test',
            'password_hash' => 'password',
            'estado' => 'ACTIVO',
        ]);

        $this->actingAs($contribuyente)
            ->get(route('comprobantes.pdf', $comprobante))
            ->assertForbidden();
    }

    public function test_guest_must_authenticate_before_downloading_a_receipt(): void
    {
        $comprobante = $this->crearComprobante('RECAUDADOR');

        $this->get(route('comprobantes.pdf', $comprobante))
            ->assertRedirect(route('login'));
    }

    private function crearComprobante(string $perfilNombre): Comprobante
    {
        $puntoEmision = PuntoEmision::query()->create([
            'establecimiento_codigo' => '001',
            'punto_codigo' => '007',
            'secuencia_actual' => 1,
        ]);
        $perfil = Perfil::query()->create(['nombre' => $perfilNombre]);
        $usuario = User::query()->create([
            'perfil_id' => $perfil->id,
            'nombres' => 'Usuario de prueba',
            'correo' => strtolower($perfilNombre).'@example.test',
            'password_hash' => 'password',
            'punto_emision_id' => $puntoEmision->id,
            'estado' => 'ACTIVO',
        ]);

        return Comprobante::query()->create([
            'tipo' => 'PREDIAL',
            'punto_emision_id' => $puntoEmision->id,
            'secuencial' => '000000001',
            'fecha_emision' => '2026-12-01',
            'usuario_id' => $usuario->id,
            'valor_total' => '1.00',
            'estado' => 'A',
        ]);
    }
}
