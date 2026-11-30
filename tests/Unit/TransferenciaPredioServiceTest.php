<?php

namespace Tests\Unit;

use App\Models\Contribuyente;
use App\Models\Perfil;
use App\Models\Predio;
use App\Models\PredioTransferencia;
use App\Models\User;
use App\Services\TransferenciaPredioService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use LogicException;
use Tests\TestCase;

class TransferenciaPredioServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_transfers_a_predio_and_records_its_history(): void
    {
        [$usuario, $origen, $destino] = $this->crearContexto();
        $predio = Predio::query()->create([
            'contribuyente_id' => $origen->id,
            'codigo_catastral' => '130900000000000001',
            'zona' => 'URBANA',
            'ubicacion' => 'Sector de prueba',
            'avaluo_actual' => 5000,
            'estado' => 'ACTIVO',
        ]);

        $resultado = app(TransferenciaPredioService::class)->transferir(
            $predio,
            $destino,
            $usuario,
            'Transferencia por compraventa',
        );

        $this->assertSame($destino->id, $resultado->contribuyente_id);
        $this->assertSame('ACTIVO', $resultado->estado);
        $this->assertDatabaseHas('predio_transferencia', [
            'predio_id' => $predio->id,
            'contribuyente_origen_id' => $origen->id,
            'contribuyente_destino_id' => $destino->id,
            'usuario_id' => $usuario->id,
            'motivo' => 'Transferencia por compraventa',
        ]);
    }

    public function test_rejects_transfer_of_an_inactive_predio(): void
    {
        [$usuario, $origen, $destino] = $this->crearContexto();
        $predio = Predio::query()->create([
            'contribuyente_id' => $origen->id,
            'codigo_catastral' => '130900000000000002',
            'zona' => 'RURAL',
            'ubicacion' => 'Sector de prueba',
            'avaluo_actual' => 5000,
            'estado' => 'INACTIVO',
        ]);

        $this->expectException(LogicException::class);

        app(TransferenciaPredioService::class)->transferir($predio, $destino, $usuario, 'Motivo válido');
    }

    public function test_requires_a_reason(): void
    {
        [$usuario, $origen, $destino] = $this->crearContexto();
        $predio = Predio::query()->create([
            'contribuyente_id' => $origen->id,
            'codigo_catastral' => '130900000000000003',
            'zona' => 'URBANA',
            'ubicacion' => 'Sector de prueba',
            'avaluo_actual' => 5000,
            'estado' => 'ACTIVO',
        ]);

        $this->expectException(InvalidArgumentException::class);

        app(TransferenciaPredioService::class)->transferir($predio, $destino, $usuario, ' ');
    }

    /**
     * @return array{0: User, 1: Contribuyente, 2: Contribuyente}
     */
    private function crearContexto(): array
    {
        $perfil = Perfil::query()->create(['nombre' => 'ADMINISTRADOR']);
        $usuario = User::query()->create([
            'perfil_id' => $perfil->id,
            'nombres' => 'Administrador de prueba',
            'correo' => 'transferencia@example.test',
            'password_hash' => 'password',
            'estado' => 'ACTIVO',
        ]);
        $origen = Contribuyente::query()->create($this->datosContribuyente('1300000001'));
        $destino = Contribuyente::query()->create($this->datosContribuyente('1300000002'));

        return [$usuario, $origen, $destino];
    }

    /**
     * @return array<string, string>
     */
    private function datosContribuyente(string $identificacion): array
    {
        return [
            'pais_origen' => 'ECUADOR',
            'tipo_contribuyente' => 'NATURAL',
            'tipo_identificacion' => 'CEDULA',
            'identificacion' => $identificacion,
            'razon_social' => 'Contribuyente de prueba',
            'telefono' => '052300000',
            'estado' => 'ACTIVO',
        ];
    }
}
