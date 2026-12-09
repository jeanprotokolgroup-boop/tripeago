<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\PolicyAcceptance;
use App\Models\PolicyVersion;
use App\Models\Role;
use App\Models\User;
use App\Events\GovernanceUpdated;
use App\Models\AuditEvent;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class GovernanceController extends Controller
{
    public function currentPolicy(): JsonResponse
    {
        $policy = PolicyVersion::query()
            ->where('policy_key', 'terms')
            ->where('published', true)
            ->orderByDesc('published_at')
            ->first();

        return response()->json(['policy' => $policy ? $this->policyPayload($policy) : null]);
    }

    public function acceptPolicy(Request $request, AuditLogger $audit): JsonResponse
    {
        $policy = PolicyVersion::query()
            ->where('policy_key', 'terms')
            ->where('published', true)
            ->orderByDesc('published_at')
            ->firstOrFail();

        $acceptance = PolicyAcceptance::query()->firstOrCreate(
            ['user_id' => $request->user()->id, 'policy_version_id' => $policy->id],
            ['document_checksum' => $policy->checksum, 'accepted_at' => now()],
        );
        $audit->record($request, 'policy.accepted', 'policy_version', $policy->id);
        GovernanceUpdated::dispatch($request->user()->id, 'terms.accepted', $policy->version);

        return response()->json([
            'accepted' => true,
            'policyVersion' => $policy->version,
            'acceptedAt' => $acceptance->accepted_at->toIso8601String(),
        ], $acceptance->wasRecentlyCreated ? 201 : 200);
    }

    public function publishPolicy(Request $request, AuditLogger $audit): JsonResponse
    {
        Gate::authorize('manage-governance');
        $data = $request->validate([
            'version' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:policy_versions,version'],
            'title' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string', 'min:20', 'max:50000'],
        ]);
        $checksum = hash('sha256', $data['body']);
        $policy = PolicyVersion::query()->create([
            'policy_key' => 'terms',
            'version' => $data['version'],
            'title' => $data['title'],
            'body' => $data['body'],
            'checksum' => $checksum,
            'published' => true,
            'published_by' => $request->user()->id,
            'published_at' => now(),
        ]);
        $audit->record($request, 'policy.published', 'policy_version', $policy->id);
        User::query()->where('is_admin', true)->pluck('id')
            ->each(fn (int $id) => GovernanceUpdated::dispatch($id, 'terms.published', $policy->version));

        return response()->json(['policy' => $this->policyPayload($policy)], 201);
    }

    public function roles(Request $request): JsonResponse
    {
        Gate::authorize('manage-governance');

        return response()->json([
            'roles' => Role::query()->with('permissions:id,name')->orderBy('name')->get()
                ->map(fn (Role $role): array => [
                    'id' => $role->id,
                    'name' => $role->name,
                    'description' => $role->description,
                    'permissions' => $role->permissions->pluck('name')->values(),
                ]),
            'permissions' => Permission::query()->orderBy('name')->get(['id', 'name', 'description']),
        ]);
    }

    public function createRole(Request $request, AuditLogger $audit): JsonResponse
    {
        Gate::authorize('manage-governance');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', 'regex:/^[a-z][a-z0-9_-]*$/', 'unique:roles,name'],
            'description' => ['nullable', 'string', 'max:240'],
            'permissions' => ['sometimes', 'array', 'max:40'],
            'permissions.*' => ['string', 'distinct', 'max:120', Rule::exists('permissions', 'name')],
        ]);
        $role = DB::transaction(function () use ($data) {
            $role = Role::query()->create([
                'name' => $data['name'],
                'description' => $data['description'] ?? '',
            ]);
            $ids = Permission::query()->whereIn('name', $data['permissions'] ?? [])->pluck('id');
            $role->permissions()->sync($ids);

            return $role->load('permissions:id,name');
        });
        $audit->record($request, 'rbac.role.created', 'role', $role->id);

        return response()->json(['role' => ['id' => $role->id, 'name' => $role->name, 'permissions' => $role->permissions->pluck('name')]], 201);
    }

    public function updateRole(Request $request, int $roleId, AuditLogger $audit): JsonResponse
    {
        Gate::authorize('manage-governance');
        $role = Role::query()->findOrFail($roleId);
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:80', 'regex:/^[a-z][a-z0-9_-]*$/', Rule::unique('roles', 'name')->ignore($role->id)],
            'description' => ['sometimes', 'nullable', 'string', 'max:240'],
            'permissions' => ['sometimes', 'array', 'max:40'],
            'permissions.*' => ['string', 'distinct', 'max:120', Rule::exists('permissions', 'name')],
        ]);
        if ($data === []) {
            return response()->json([
                'error' => ['code' => 'VALIDATION_ERROR', 'message' => 'At least one role field is required.'],
            ], 422);
        }
        if ($role->name === 'admin' && isset($data['name']) && $data['name'] !== 'admin') {
            return response()->json([
                'error' => ['code' => 'PROTECTED_ROLE', 'message' => 'The administrator role identifier cannot be changed.'],
            ], 409);
        }
        if (array_key_exists('description', $data)) {
            $data['description'] = $data['description'] ?? '';
        }

        DB::transaction(function () use ($role, $data): void {
            $role->fill(collect($data)->only(['name', 'description'])->all())->save();
            if (array_key_exists('permissions', $data)) {
                $ids = Permission::query()->whereIn('name', $data['permissions'])->pluck('id');
                $role->permissions()->sync($ids);
            }
        });
        $role->refresh()->load('permissions:id,name');
        $audit->record($request, 'rbac.role.updated', 'role', $role->id);
        User::query()->whereHas('roles', fn ($query) => $query->where('roles.id', $role->id))
            ->pluck('id')
            ->each(fn (int $id) => GovernanceUpdated::dispatch($id, 'roles.updated', $role->name));

        return response()->json([
            'role' => [
                'id' => $role->id,
                'name' => $role->name,
                'description' => $role->description,
                'permissions' => $role->permissions->pluck('name')->values(),
            ],
        ]);
    }

    public function deleteRole(Request $request, int $roleId, AuditLogger $audit): JsonResponse
    {
        Gate::authorize('manage-governance');
        $role = Role::query()->findOrFail($roleId);
        if ($role->name === 'admin') {
            return response()->json([
                'error' => ['code' => 'PROTECTED_ROLE', 'message' => 'The administrator role cannot be deleted.'],
            ], 409);
        }
        if ($role->users()->exists()) {
            return response()->json([
                'error' => ['code' => 'ROLE_IN_USE', 'message' => 'Remove this role from users before deleting it.'],
            ], 409);
        }

        $audit->record($request, 'rbac.role.deleted', 'role', $role->id);
        $role->delete();

        return response()->json(['id' => $roleId, 'message' => 'Role deleted.']);
    }

    public function createPermission(Request $request, AuditLogger $audit): JsonResponse
    {
        Gate::authorize('manage-governance');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', 'regex:/^[a-z][a-z0-9._-]*$/', 'unique:permissions,name'],
            'description' => ['nullable', 'string', 'max:240'],
        ]);
        $permission = Permission::query()->create([
            'name' => $data['name'],
            'description' => $data['description'] ?? '',
        ]);
        $audit->record($request, 'rbac.permission.created', 'permission', $permission->id);

        return response()->json(['permission' => $permission], 201);
    }

    public function updatePermission(Request $request, int $permissionId, AuditLogger $audit): JsonResponse
    {
        Gate::authorize('manage-governance');
        $permission = Permission::query()->findOrFail($permissionId);
        $data = $request->validate([
            'description' => ['required', 'string', 'max:240'],
        ]);
        $permission->update(['description' => $data['description']]);
        $audit->record($request, 'rbac.permission.updated', 'permission', $permission->id);

        return response()->json(['permission' => $permission->fresh()]);
    }

    public function deletePermission(Request $request, int $permissionId, AuditLogger $audit): JsonResponse
    {
        Gate::authorize('manage-governance');
        $permission = Permission::query()->findOrFail($permissionId);
        if ($permission->roles()->exists()) {
            return response()->json([
                'error' => ['code' => 'PERMISSION_IN_USE', 'message' => 'Remove this permission from roles before deleting it.'],
            ], 409);
        }

        $audit->record($request, 'rbac.permission.deleted', 'permission', $permission->id);
        $permission->delete();

        return response()->json(['id' => $permissionId, 'message' => 'Permission deleted.']);
    }

    public function setRolePermissions(Request $request, int $roleId, AuditLogger $audit): JsonResponse
    {
        Gate::authorize('manage-governance');
        $data = $request->validate([
            'permissions' => ['present', 'array', 'max:40'],
            'permissions.*' => ['string', 'distinct', 'max:120', Rule::exists('permissions', 'name')],
        ]);
        $role = Role::query()->findOrFail($roleId);
        $ids = Permission::query()->whereIn('name', $data['permissions'])->pluck('id');
        $role->permissions()->sync($ids);
        $audit->record($request, 'rbac.role_permissions.updated', 'role', $role->id);

        return response()->json(['roleId' => $role->id, 'permissions' => $role->permissions()->pluck('name')->values()]);
    }

    public function assignRoles(Request $request, int $userId, AuditLogger $audit): JsonResponse
    {
        Gate::authorize('manage-governance');
        $data = $request->validate([
            'roles' => ['present', 'array', 'max:20'],
            'roles.*' => ['string', 'distinct', 'max:80', Rule::exists('roles', 'name')],
        ]);
        $user = User::query()->findOrFail($userId);
        $roles = Role::query()->whereIn('name', $data['roles'])->get();
        if (
            $user->isAdministrator()
            && ! $roles->contains('name', 'admin')
            && User::query()->where('is_admin', true)
                ->orWhereHas('roles', fn ($query) => $query->where('name', 'admin'))
                ->count() <= 1
        ) {
            return response()->json(['error' => ['code' => 'LAST_ADMIN', 'message' => 'At least one administrator must remain.']], 409);
        }
        $user->roles()->syncWithPivotValues($roles->modelKeys(), ['assigned_at' => now()]);
        $audit->record($request, 'rbac.user_roles.updated', 'user', $user->id);
        GovernanceUpdated::dispatch($user->id, 'roles.updated', 'current');

        return response()->json(['userId' => $user->id, 'roles' => $roles->pluck('name')->values()]);
    }

    public function auditEvents(Request $request): JsonResponse
    {
        Gate::authorize('manage-governance');
        $events = AuditEvent::query()->orderByDesc('occurred_at')->limit(100)->get([
            'id', 'actor_id', 'action', 'resource_type', 'resource_id',
            'request_id', 'outcome', 'occurred_at',
        ]);

        return response()->json(['events' => $events]);
    }

    private function policyPayload(PolicyVersion $policy): array
    {
        return [
            'id' => $policy->id,
            'key' => $policy->policy_key,
            'version' => $policy->version,
            'title' => $policy->title,
            'body' => $policy->body,
            'checksum' => $policy->checksum,
            'publishedAt' => $policy->published_at?->toIso8601String(),
        ];
    }
}
