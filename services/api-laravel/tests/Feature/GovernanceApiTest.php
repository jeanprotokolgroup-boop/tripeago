<?php

namespace Tests\Feature;

use App\Models\PolicyVersion;
use App\Models\Role;
use App\Models\User;
use App\Events\GovernanceUpdated;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class GovernanceApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_publish_versioned_terms_and_user_acceptance_is_immutable(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $user = User::factory()->create();
        Sanctum::actingAs($admin, ['*']);

        $first = $this->postJson('/api/admin/policies', [
            'version' => '2026.1',
            'title' => 'Términos iniciales',
            'body' => 'Términos del servicio ProjectTrip versión inicial.',
        ])->assertCreated();
        $checksum = hash('sha256', 'Términos del servicio ProjectTrip versión inicial.');
        $first->assertJsonPath('policy.checksum', $checksum);

        Sanctum::actingAs($user, ['*']);
        $this->getJson('/api/policies/current')
            ->assertOk()->assertJsonPath('policy.version', '2026.1');
        $this->postJson('/api/policies/current/accept')
            ->assertCreated()->assertJsonPath('accepted', true);

        Sanctum::actingAs($admin, ['*']);
        $this->postJson('/api/admin/policies', [
            'version' => '2026.2',
            'title' => 'Términos actualizados',
            'body' => 'Términos del servicio ProjectTrip, revisión dos.',
        ])->assertCreated();

        Sanctum::actingAs($user, ['*']);
        $this->getJson('/api/auth/me')
            ->assertOk()->assertJsonPath('user.current_terms_accepted', false);
        $this->assertDatabaseHas('policy_acceptances', [
            'user_id' => $user->id,
            'policy_version_id' => PolicyVersion::query()->where('version', '2026.1')->value('id'),
            'document_checksum' => $checksum,
        ]);
        $this->assertDatabaseCount('policy_acceptances', 1);
    }

    public function test_regular_user_cannot_publish_policies_or_assign_roles(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)->postJson('/api/admin/policies', [
            'version' => '1',
            'title' => 'Unauthorized',
            'body' => 'This should not be published.',
        ])->assertForbidden();

        $this->withToken($token)->getJson('/api/admin/roles')->assertForbidden();
    }

    public function test_permissions_can_be_granted_through_roles_and_audit_is_append_only(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $member = User::factory()->create();
        $token = $admin->createToken('test')->plainTextToken;

        $permission = $this->withToken($token)->postJson('/api/admin/permissions', [
            'name' => 'users.manage',
            'description' => 'Manage global user accounts.',
        ])->assertCreated()->json('permission');
        $this->withToken($token)->postJson('/api/admin/roles', [
            'name' => 'support',
            'description' => 'Support staff',
            'permissions' => ['users.manage'],
        ])->assertCreated();
        $role = Role::query()->where('name', 'support')->firstOrFail();
        $this->withToken($token)->putJson("/api/admin/users/{$member->id}/roles", [
            'roles' => ['support'],
        ])->assertOk();

        $member->refresh();
        $this->assertTrue($member->hasPermission('users.manage'));
        $this->withToken($member->createToken('member')->plainTextToken)
            ->postJson('/api/users', [
                'name' => 'Created by support',
                'email' => 'support-created@example.com',
                'password' => 'password-segura',
            ])->assertCreated();

        $event = \App\Models\AuditEvent::query()->firstOrFail();
        try {
            $event->update(['action' => 'tampered']);
            $this->fail('Audit events must reject updates.');
        } catch (\LogicException) {
            $this->assertNotSame('tampered', $event->fresh()->action);
        }
        $this->assertDatabaseHas('permissions', ['id' => $permission['id'], 'name' => 'users.manage']);
        $this->assertDatabaseCount('audit_events', 4);
    }

    public function test_administrator_can_remove_all_user_roles_and_role_permissions(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $member = User::factory()->create();
        $token = $admin->createToken('test')->plainTextToken;
        $this->withToken($token)->postJson('/api/admin/permissions', [
            'name' => 'reports.view',
        ])->assertCreated();
        $this->withToken($token)->postJson('/api/admin/roles', [
            'name' => 'analyst',
            'permissions' => ['reports.view'],
        ])->assertCreated();
        $this->withToken($token)->putJson("/api/admin/users/{$member->id}/roles", [
            'roles' => ['analyst'],
        ])->assertOk();

        $this->withToken($token)->putJson("/api/admin/users/{$member->id}/roles", [
            'roles' => [],
        ])->assertOk()->assertExactJson(['userId' => $member->id, 'roles' => []]);
        $role = Role::query()->where('name', 'analyst')->firstOrFail();
        $this->withToken($token)->putJson("/api/admin/roles/{$role->id}/permissions", [
            'permissions' => [],
        ])->assertOk();

        $this->assertSame(0, $member->fresh()->roles()->count());
        $this->assertSame(0, $role->fresh()->permissions()->count());
    }

    public function test_administrator_can_update_and_safely_delete_unused_roles_and_permissions(): void
    {
        Event::fake([GovernanceUpdated::class]);
        $admin = User::factory()->create(['is_admin' => true]);
        $member = User::factory()->create();
        $token = $admin->createToken('test')->plainTextToken;
        $permission = $this->withToken($token)->postJson('/api/admin/permissions', [
            'name' => 'reports.view',
            'description' => 'Read reports.',
        ])->assertCreated()->json('permission');
        $this->withToken($token)->postJson('/api/admin/roles', [
            'name' => 'analyst',
            'description' => 'Initial description',
            'permissions' => ['reports.view'],
        ])->assertCreated();
        $role = Role::query()->where('name', 'analyst')->firstOrFail();
        $this->withToken($token)->putJson("/api/admin/users/{$member->id}/roles", [
            'roles' => ['analyst'],
        ])->assertOk();

        $this->withToken($token)->putJson("/api/admin/roles/{$role->id}", [
            'name' => 'report_analyst',
            'description' => 'Updated description',
        ])->assertOk()
            ->assertJsonPath('role.name', 'report_analyst')
            ->assertJsonPath('role.description', 'Updated description');
        $this->withToken($token)->putJson("/api/admin/permissions/{$permission['id']}", [
            'description' => 'Updated permission description.',
        ])->assertOk()->assertJsonPath('permission.description', 'Updated permission description.');

        $this->withToken($token)->deleteJson("/api/admin/roles/{$role->id}")
            ->assertConflict()->assertJsonPath('error.code', 'ROLE_IN_USE');
        $this->withToken($token)->deleteJson("/api/admin/permissions/{$permission['id']}")
            ->assertConflict()->assertJsonPath('error.code', 'PERMISSION_IN_USE');

        $this->withToken($token)->putJson("/api/admin/users/{$member->id}/roles", [
            'roles' => [],
        ])->assertOk();
        $this->withToken($token)->putJson("/api/admin/roles/{$role->id}/permissions", [
            'permissions' => [],
        ])->assertOk();
        $this->withToken($token)->deleteJson("/api/admin/roles/{$role->id}")->assertOk();
        $this->withToken($token)->deleteJson("/api/admin/permissions/{$permission['id']}")->assertOk();
        $this->assertDatabaseMissing('roles', ['id' => $role->id]);
        $this->assertDatabaseMissing('permissions', ['id' => $permission['id']]);
    }

    public function test_administrator_role_cannot_be_renamed_or_deleted(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $token = $admin->createToken('test')->plainTextToken;
        $role = Role::query()->create(['name' => 'admin', 'description' => 'Administrator']);

        $this->withToken($token)->putJson("/api/admin/roles/{$role->id}", [
            'name' => 'owner',
            'description' => 'Renamed administrator',
        ])->assertConflict()->assertJsonPath('error.code', 'PROTECTED_ROLE');
        $this->withToken($token)->deleteJson("/api/admin/roles/{$role->id}")
            ->assertConflict()->assertJsonPath('error.code', 'PROTECTED_ROLE');
    }
}
