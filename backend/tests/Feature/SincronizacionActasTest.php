<?php

namespace Tests\Feature;

use App\Models\Acta;
use App\Models\ActaHistorial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CreaEscenarioElectoral;
use Tests\TestCase;

class SincronizacionActasTest extends TestCase
{
    use CreaEscenarioElectoral, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearEscenario();
    }

    #[Test]
    public function reenviar_la_misma_acta_desde_la_cola_no_la_duplica(): void
    {
        Passport::actingAs($this->personeroDe('000001'));
        $acta = $this->acta('000001', 120, 140);

        $this->postJson('/api/actas/sincronizar', ['actas' => [$acta]])
            ->assertOk()
            ->assertJsonPath('resultados.0.resultado', 'ok')
            ->assertJsonPath('resultados.0.acta.votos.C2', 140)
            ->assertJsonPath('resultados.0.acta.total_emitidos', 268);

        $this->postJson('/api/actas/sincronizar', ['actas' => [$acta]])
            ->assertOk()
            ->assertJsonPath('resultados.0.resultado', 'sin_cambios');

        $this->assertSame(1, Acta::query()->count());
        $this->assertSame(1, ActaHistorial::query()->count());
    }

    #[Test]
    public function un_lote_con_un_acta_invalida_guarda_las_demas(): void
    {
        Passport::actingAs($this->coordinadorDe('000001'));

        $this->postJson('/api/actas/sincronizar', ['actas' => [
            $this->acta('000001', 100, 100),
            $this->acta('000002', 290, 100), // 398 emitidos > 300 electores
            $this->acta('000003', 50, 60),
        ]])
            ->assertOk()
            ->assertJsonPath('resultados.0.resultado', 'ok')
            ->assertJsonPath('resultados.1.resultado', 'invalido')
            ->assertJsonPath('resultados.2.resultado', 'ok');

        $this->assertSame(2, Acta::query()->count());
    }

    #[Test]
    public function un_acta_observada_puede_superar_a_los_electores(): void
    {
        Passport::actingAs($this->personeroDe('000001'));

        $this->postJson('/api/actas/sincronizar', ['actas' => [$this->acta('000001', 290, 100, ['estado' => 'Observada'])]])
            ->assertJsonPath('resultados.0.resultado', 'ok');
    }

    #[Test]
    public function el_personero_solo_registra_sus_mesas(): void
    {
        Passport::actingAs($this->personeroDe('000001'));

        $this->postJson('/api/actas/sincronizar', ['actas' => [$this->acta('000002', 10, 10)]])
            ->assertJsonPath('resultados.0.resultado', 'no_autorizado');

        $this->assertSame(0, Acta::query()->count());
    }

    #[Test]
    public function el_coordinador_solo_registra_mesas_de_su_local(): void
    {
        Passport::actingAs($this->coordinadorDe('000001'));

        $this->postJson('/api/actas/sincronizar', ['actas' => [
            $this->acta('000003', 10, 10),
            $this->acta('000100', 10, 10),
        ]])
            ->assertJsonPath('resultados.0.resultado', 'ok')
            ->assertJsonPath('resultados.1.resultado', 'no_autorizado');
    }

    #[Test]
    public function otro_usuario_de_campo_no_pisa_un_acta_ajena_pero_la_oficina_si(): void
    {
        Passport::actingAs($this->personeroDe('000001'));
        $this->postJson('/api/actas/sincronizar', ['actas' => [$this->acta('000001', 100, 120)]])
            ->assertJsonPath('resultados.0.resultado', 'ok');

        Passport::actingAs($this->coordinadorDe('000001'));
        $this->postJson('/api/actas/sincronizar', ['actas' => [$this->acta('000001', 110, 100)]])
            ->assertJsonPath('resultados.0.resultado', 'conflicto');

        Passport::actingAs($this->usuarioConRol('digitador'));
        $this->postJson('/api/actas', $this->acta('000001', 101, 120))
            ->assertCreated()
            ->assertJsonPath('acta.votos.C1', 101)
            ->assertJsonPath('acta.version', 2)
            ->assertJsonPath('acta.origen', 'oficina');

        $historial = ActaHistorial::query()->orderBy('id')->get();
        $this->assertCount(2, $historial);
        $this->assertSame(100, $historial[1]->datos_anteriores['votos']['C1']);
        $this->assertSame(101, $historial[1]->datos_nuevos['votos']['C1']);
    }

    #[Test]
    public function rechaza_actas_sin_todos_los_candidatos_o_mesa_inexistente(): void
    {
        Passport::actingAs($this->usuarioConRol('digitador'));

        $this->postJson('/api/actas', $this->acta('000001', 10, 10, ['votos' => ['C1' => 10]]))
            ->assertUnprocessable()
            ->assertJsonPath('resultado', 'invalido');

        $this->postJson('/api/actas', $this->acta('999999', 10, 10))
            ->assertUnprocessable()
            ->assertJsonPath('mensaje', 'La mesa 999999 no existe en el catálogo.');
    }

    #[Test]
    public function un_supervisor_no_puede_registrar_actas(): void
    {
        Passport::actingAs($this->usuarioConRol('supervisor'));

        $this->postJson('/api/actas', $this->acta('000001', 10, 10))->assertForbidden();
    }
}
