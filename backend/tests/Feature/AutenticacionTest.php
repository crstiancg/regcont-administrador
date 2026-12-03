<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\ClientTokenSeeder;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AutenticacionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([ClientTokenSeeder::class, PermissionSeeder::class]);
    }

    private function login(string $usuario, string $password): TestResponse
    {
        return $this->postJson('/oauth/token', [
            'grant_type' => 'password',
            'client_id' => config('passport.password_client.id'),
            'client_secret' => config('passport.password_client.secret'),
            'username' => $usuario,
            'password' => $password,
        ]);
    }

    #[Test]
    public function inicia_sesion_con_usuario_y_obtiene_roles_y_permisos(): void
    {
        User::factory()->create(['usuario' => '45678912', 'password' => 'secreto123'])->assignRole('personero');

        $token = $this->login('45678912', 'secreto123')->assertOk()->json('access_token');

        $this->withToken($token)->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('roles.0', 'personero')
            ->assertJsonPath('permisos', ['actas.registrar']);
    }

    #[Test]
    public function un_usuario_inactivo_no_puede_ingresar(): void
    {
        User::factory()->inactivo()->create(['usuario' => 'juan', 'password' => 'secreto123']);

        $this->login('juan', 'secreto123')->assertStatus(400);
    }
}
