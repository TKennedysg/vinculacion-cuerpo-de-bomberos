<?php

namespace Tests\Unit;

use App\Models\Comprobante;
use App\Models\Perfil;
use App\Models\User;
use App\Policies\ComprobantePolicy;
use PHPUnit\Framework\TestCase;

class ComprobantePolicyTest extends TestCase
{
    public function test_administrator_and_collector_can_view_history(): void
    {
        $policy = new ComprobantePolicy;
        $comprobante = new Comprobante(['estado' => 'A']);

        $this->assertTrue($policy->viewAny($this->usuarioConPerfil('ADMINISTRADOR')));
        $this->assertTrue($policy->viewAny($this->usuarioConPerfil('RECAUDADOR')));
        $this->assertFalse($policy->viewAny($this->usuarioConPerfil('CONTRIBUYENTE')));
        $this->assertTrue($policy->view($this->usuarioConPerfil('RECAUDADOR'), $comprobante));
    }

    public function test_only_administrator_can_cancel_active_receipt_while_rule_is_pending(): void
    {
        $policy = new ComprobantePolicy;
        $activo = new Comprobante(['estado' => 'A']);
        $anulado = new Comprobante(['estado' => 'X']);

        $this->assertTrue($policy->anular($this->usuarioConPerfil('ADMINISTRADOR'), $activo));
        $this->assertFalse($policy->anular($this->usuarioConPerfil('RECAUDADOR'), $activo));
        $this->assertFalse($policy->anular($this->usuarioConPerfil('ADMINISTRADOR'), $anulado));
    }

    private function usuarioConPerfil(string $nombre): User
    {
        $usuario = new User;
        $usuario->setRelation('perfil', new Perfil(['nombre' => $nombre]));

        return $usuario;
    }
}
