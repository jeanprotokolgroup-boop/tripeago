<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_me_and_logout_use_a_revocable_bearer_token(): void
    {
        $registration = $this->postJson('/api/auth/register', [
            'name' => 'Ana Pérez',
            'email' => 'ANA@example.com',
            'password' => 'password-segura',
        ]);

        $registration
            ->assertCreated()
            ->assertJsonPath('user.email', 'ana@example.com')
            ->assertJsonPath('user.is_admin', false);

        $token = $registration->json('token');

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.name', 'Ana Pérez');

        $this->withToken($token)
            ->postJson('/api/auth/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Sesión cerrada correctamente.');

        $this->assertDatabaseCount('personal_access_tokens', 0);

        Auth::forgetGuards();

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'INVALID_TOKEN');
    }

    public function test_regular_users_can_only_manage_their_own_accounts(): void
    {
        $first = $this->postJson('/api/auth/register', [
            'name' => 'Usuario Uno',
            'email' => 'uno@example.com',
            'password' => 'password-segura',
        ])->assertCreated();

        $second = $this->postJson('/api/auth/register', [
            'name' => 'Usuario Dos',
            'email' => 'dos@example.com',
            'password' => 'password-segura',
        ])->assertCreated();

        $firstToken = $first->json('token');
        $secondId = $second->json('user.id');

        $this->withToken($firstToken)
            ->getJson('/api/users')
            ->assertOk()
            ->assertJsonCount(2, 'users')
            ->assertJsonPath('users.0.email', 'uno@example.com');

        $this->withToken($firstToken)
            ->deleteJson("/api/users/{$secondId}")
            ->assertForbidden()
            ->assertJsonPath('error.code', 'FORBIDDEN');

        $this->withToken($firstToken)
            ->putJson('/api/users/1', ['name' => 'Nombre actualizado'])
            ->assertOk()
            ->assertJsonPath('user.name', 'Nombre actualizado');
    }

    public function test_duplicate_email_returns_a_conflict(): void
    {
        $payload = [
            'name' => 'Usuario',
            'email' => 'duplicado@example.com',
            'password' => 'password-segura',
        ];

        $this->postJson('/api/auth/register', $payload)->assertCreated();

        $this->postJson('/api/auth/register', $payload)
            ->assertConflict()
            ->assertJsonPath('error.code', 'EMAIL_EXISTS');
    }

    public function test_login_issues_a_token_and_rejects_invalid_credentials(): void
    {
        $this->postJson('/api/auth/register', [
            'name' => 'Usuario',
            'email' => 'login@example.com',
            'password' => 'password-segura',
        ])->assertCreated();

        $this->postJson('/api/auth/login', [
            'email' => 'LOGIN@example.com',
            'password' => 'password-segura',
        ])->assertOk()
            ->assertJsonPath('user.email', 'login@example.com')
            ->assertJsonStructure(['token', 'user']);

        $this->postJson('/api/auth/login', [
            'email' => 'login@example.com',
            'password' => 'incorrecta',
        ])->assertUnauthorized()
            ->assertJsonPath('error.code', 'INVALID_CREDENTIALS');
    }

    public function test_administrator_can_create_update_and_delete_users(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@example.com',
            'is_admin' => true,
        ]);
        $token = $admin->createToken('test')->plainTextToken;

        $created = $this->withToken($token)
            ->postJson('/api/users', [
                'name' => 'Nuevo usuario',
                'email' => 'nuevo@example.com',
                'password' => 'password-segura',
            ])
            ->assertCreated()
            ->assertJsonPath('user.is_admin', false);

        $id = $created->json('user.id');

        $this->withToken($token)
            ->putJson("/api/users/{$id}", [
                'name' => 'Usuario editado',
                'is_admin' => true,
            ])
            ->assertOk()
            ->assertJsonPath('user.name', 'Usuario editado')
            ->assertJsonPath('user.is_admin', true);

        $this->withToken($token)
            ->deleteJson("/api/users/{$id}")
            ->assertOk();

        $this->assertDatabaseMissing('users', ['id' => $id]);
    }

    public function test_last_administrator_cannot_be_removed_or_demoted(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@example.com',
            'is_admin' => true,
        ]);
        $token = $admin->createToken('test')->plainTextToken;

        $this->withToken($token)
            ->putJson("/api/users/{$admin->id}", ['is_admin' => false])
            ->assertConflict()
            ->assertJsonPath('error.code', 'LAST_ADMIN');

        $this->withToken($token)
            ->deleteJson("/api/users/{$admin->id}")
            ->assertConflict()
            ->assertJsonPath('error.code', 'LAST_ADMIN');
    }
}
