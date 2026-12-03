<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CreaEscenarioElectoral;
use Tests\TestCase;

class MesasTest extends TestCase
{
    use CreaEscenarioElectoral, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearEscenario();
    }

    #[Test]
    public function buscar_por_dni_encuentra_las_mesas_como_personero_y_como_coordinador(): void
    {
        $coordinador = $this->coordinadorDe('000001')->persona;   // local de PUNO: mesas 000001-000003
        $personero = $this->personeroDe('000100')->persona;      // ACORA

        Passport::actingAs($this->usuarioConRol('digitador'));

        $numeros = fn (string $q) => collect($this->getJson('/api/mesas?q='.$q)->assertOk()->json('data'))->pluck('numero')->all();

        $this->assertSame(['000001', '000002', '000003'], $numeros($coordinador->dni));
        $this->assertSame(['000100'], $numeros($personero->dni));
        $this->assertSame(['000001', '000002', '000003'], $numeros('Luis Mamani'));
    }
}
