<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Passport\Passport;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CreaEscenarioElectoral;
use Tests\TestCase;

class UsuariosTest extends TestCase
{
    use CreaEscenarioElectoral, RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearEscenario();
        $this->admin = $this->usuarioConRol('administrador');
        Passport::actingAs($this->admin);
    }

    #[Test]
    public function crea_un_digitador_con_clave_generada(): void
    {
        $r = $this->postJson('/api/usuarios', ['name' => 'Rosa Digita', 'usuario' => 'Rosa.Digita', 'celular' => '951111111', 'rol' => 'digitador'])
            ->assertCreated()
            ->assertJsonPath('usuario.usuario', 'rosa.digita')
            ->assertJsonPath('usuario.rol_oficina', 'digitador')
            ->assertJsonPath('acceso.celular', '951111111');

        $clave = $r->json('acceso.clave');
        $this->assertMatchesRegularExpression('/^[a-z]{6}\d{4}$/', $clave);
        $user = User::query()->where('usuario', 'rosa.digita')->firstOrFail();
        $this->assertTrue(Hash::check($clave, $user->password));
        $this->assertTrue($user->can('actas.editar'));
    }

    #[Test]
    public function no_acepta_usuario_repetido_ni_roles_de_campo(): void
    {
        $this->postJson('/api/usuarios', ['name' => 'X', 'usuario' => $this->admin->usuario, 'rol' => 'digitador'])
            ->assertJsonValidationErrors('usuario');
        $this->postJson('/api/usuarios', ['name' => 'X', 'usuario' => 'nuevo', 'rol' => 'personero'])
            ->assertJsonValidationErrors('rol');
    }

    #[Test]
    public function cambiar_rol_y_desactivar(): void
    {
        $user = $this->usuarioConRol('digitador');

        $this->putJson("/api/usuarios/{$user->id}", ['name' => 'Otro', 'rol' => 'supervisor', 'activo' => false])
            ->assertOk()
            ->assertJsonPath('rol_oficina', 'supervisor')
            ->assertJsonPath('activo', false);

        $this->assertFalse($user->fresh()->can('actas.editar'));
    }

    #[Test]
    public function el_admin_no_puede_bloquearse_a_si_mismo(): void
    {
        $this->putJson("/api/usuarios/{$this->admin->id}", ['name' => 'Yo', 'rol' => 'digitador'])->assertUnprocessable();
        $this->putJson("/api/usuarios/{$this->admin->id}", ['name' => 'Yo', 'rol' => 'administrador', 'activo' => false])->assertUnprocessable();
    }

    #[Test]
    public function lista_separando_oficina_y_campo(): void
    {
        $this->personeroDe('000001');

        $this->getJson('/api/usuarios?tipo=campo')->assertOk()->assertJsonPath('total', 1);
        $this->getJson('/api/usuarios?tipo=oficina')->assertOk()->assertJsonPath('total', 1);
    }

    #[Test]
    public function un_digitador_no_gestiona_usuarios(): void
    {
        Passport::actingAs($this->usuarioConRol('digitador'));
        $this->getJson('/api/usuarios')->assertForbidden();
    }
}
