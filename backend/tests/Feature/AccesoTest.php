<?php

namespace Tests\Feature;

use App\Models\Persona;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Passport\Passport;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CreaEscenarioElectoral;
use Tests\TestCase;

class AccesoTest extends TestCase
{
    use CreaEscenarioElectoral, RefreshDatabase;

    private const PERSONA = ['dni' => '41234567', 'nombres' => 'Rosa', 'apellidos' => 'Ccama', 'celular' => '951234567'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearEscenario();
        Passport::actingAs($this->usuarioConRol('digitador'));
    }

    #[Test]
    public function asignar_coordinador_crea_su_cuenta_con_el_dni(): void
    {
        $local = $this->mesas['000001']->local_votacion_id;

        $respuesta = $this->putJson("/api/locales/{$local}/coordinador", self::PERSONA)
            ->assertOk()
            ->assertJsonPath('acceso.usuario', '41234567')
            ->assertJsonPath('acceso.activo', true);

        $clave = $respuesta->json('acceso.clave');
        $this->assertMatchesRegularExpression('/^[a-z]{4}\d{4}$/', $clave);

        $user = User::query()->where('usuario', '41234567')->firstOrFail();
        $this->assertTrue($user->hasRole('coordinador'));
        $this->assertTrue(Hash::check($clave, $user->password));
        $this->assertArrayNotHasKey('clave_inicial', $user->toArray());
    }

    #[Test]
    public function ver_el_acceso_devuelve_la_misma_clave_y_restablecer_la_cambia(): void
    {
        $this->putJson("/api/mesas/{$this->mesas['000002']->id}/personero", self::PERSONA)->assertOk();
        $persona = Persona::query()->where('dni', '41234567')->firstOrFail();

        $clave = $this->postJson("/api/personas/{$persona->id}/acceso")
            ->assertOk()
            ->assertJsonPath('asignaciones.personero', ['000002'])
            ->json('clave');

        $nueva = $this->postJson("/api/personas/{$persona->id}/acceso/restablecer")->assertOk()->json('clave');

        $this->assertNotSame($clave, $nueva);
        $this->assertTrue(Hash::check($nueva, User::query()->where('usuario', '41234567')->value('password')));
    }

    #[Test]
    public function quitar_la_ultima_asignacion_desactiva_la_cuenta(): void
    {
        $mesa = $this->mesas['000003']->id;
        $this->putJson("/api/mesas/{$mesa}/personero", self::PERSONA)->assertOk();

        $this->deleteJson("/api/mesas/{$mesa}/personero")->assertNoContent();

        $user = User::query()->where('usuario', '41234567')->firstOrFail();
        $this->assertFalse($user->activo);
        $this->assertFalse($user->hasRole('personero'));
    }

    #[Test]
    public function reemplazar_al_coordinador_desactiva_al_anterior(): void
    {
        $local = $this->mesas['000001']->local_votacion_id;
        $this->putJson("/api/locales/{$local}/coordinador", self::PERSONA)->assertOk();

        $this->putJson("/api/locales/{$local}/coordinador", ['dni' => '49876543', 'nombres' => 'Juan', 'apellidos' => 'Apaza'])
            ->assertOk()->assertJsonPath('acceso.usuario', '49876543');

        $this->assertFalse(User::query()->where('usuario', '41234567')->value('activo'));
    }

    #[Test]
    public function sin_asignaciones_no_hay_acceso_que_ver(): void
    {
        $persona = Persona::query()->create(['dni' => '40000001', 'nombres' => 'Sin', 'apellidos' => 'Cargo']);

        $this->postJson("/api/personas/{$persona->id}/acceso")->assertUnprocessable();
    }

    #[Test]
    public function un_supervisor_no_puede_ver_claves(): void
    {
        $this->putJson("/api/mesas/{$this->mesas['000002']->id}/personero", self::PERSONA)->assertOk();
        $persona = Persona::query()->where('dni', '41234567')->firstOrFail();

        Passport::actingAs($this->usuarioConRol('supervisor'));
        $this->postJson("/api/personas/{$persona->id}/acceso")->assertForbidden();
    }
}
