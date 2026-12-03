<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CreaEscenarioElectoral;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use CreaEscenarioElectoral, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearEscenario();

        Passport::actingAs($this->usuarioConRol('digitador'));
        $this->postJson('/api/actas', $this->acta('000001', 100, 150))->assertCreated();
        $this->postJson('/api/actas', $this->acta('000002', 80, 60))->assertCreated();
        $this->postJson('/api/actas', $this->acta('000003', 500, 0, ['estado' => 'Observada']))->assertCreated();
        $this->postJson('/api/actas', $this->acta('000100', 40, 10))->assertCreated();
    }

    #[Test]
    public function solo_suma_las_actas_que_computan(): void
    {
        Passport::actingAs($this->usuarioConRol('supervisor'));

        $this->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('totales.actas_registradas', 4)
            ->assertJsonPath('totales.actas_computadas', 3)
            ->assertJsonPath('totales.observadas_anuladas', 1)
            ->assertJsonPath('totales.votos.C1', 220)
            ->assertJsonPath('totales.votos.C2', 220)
            ->assertJsonPath('totales.validos', 440)
            ->assertJsonPath('totales.emitidos', 440 + 3 * 8)
            ->assertJsonPath('totales.ganador', null)
            ->assertJsonPath('totales.mesas_onpe', 639);
    }

    #[Test]
    public function filtra_por_distrito(): void
    {
        Passport::actingAs($this->usuarioConRol('supervisor'));
        $puno = $this->distrito('PUNO');

        $respuesta = $this->getJson('/api/dashboard?distrito_id='.$puno->id)
            ->assertOk()
            ->assertJsonPath('totales.votos.C1', 180)
            ->assertJsonPath('totales.votos.C2', 210)
            ->assertJsonPath('totales.ganador', 'C2')
            ->assertJsonPath('totales.ventaja', 30)
            ->assertJsonPath('totales.mesas_onpe', 348);

        $this->assertSame(round(390 / 2 / 300 * 100 + 8 * 2 / 600 * 100, 2), $respuesta->json('totales.pct_participacion'));
        $this->assertCount(15, $respuesta->json('distritos'));
        $this->assertTrue(collect($respuesta->json('locales'))->every(fn ($l) => $l['distrito_id'] === $puno->id));
    }

    #[Test]
    public function un_personero_no_ve_el_dashboard(): void
    {
        Passport::actingAs($this->personeroDe('000001'));

        $this->getJson('/api/dashboard')->assertForbidden();
    }
}
