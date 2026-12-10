<?php

namespace App\Http\Controllers\Api\V1\Access;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Role::query()->withCount(['users', 'permissions'])->with('permissions:id,name,slug,module');
        if ($search = trim((string) $request->query('search'))) {
            $query->where(fn ($q) => $q->where('name', 'ilike', "%{$search}%")->orWhere('slug', 'ilike', "%{$search}%"));
        }
        return ApiResponse::success('Daftar role.', $query->orderBy('name')->paginate(min(max((int) $request->query('per_page', 15), 1), 100)));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['required', 'string', 'max:100', 'alpha_dash', 'unique:roles,slug'],
            'description' => ['nullable', 'string', 'max:2000'],
            'permission_ids' => ['sometimes', 'array'],
            'permission_ids.*' => ['uuid', 'distinct', 'exists:permissions,id'],
        ]);
        $role = DB::transaction(function () use ($data, $request) {
            $role = Role::create(collect($data)->only(['name', 'slug', 'description'])->all());
            $role->permissions()->sync($data['permission_ids'] ?? []);
            $this->audit($request, 'created', $role, ['permissions' => $data['permission_ids'] ?? []]);
            return $role->load('permissions:id,name,slug,module');
        });
        return ApiResponse::success('Role berhasil dibuat.', $role, 201);
    }

    public function show(Role $role): JsonResponse
    {
        return ApiResponse::success('Detail role.', $role->load(['permissions:id,name,slug,module'])->loadCount(['users', 'permissions']));
    }

    public function update(Request $request, Role $role): JsonResponse
    {
        if ($role->slug === 'super-admin' && !$request->user('api')->hasRole('super-admin')) {
            return ApiResponse::forbidden('Hanya super-admin yang dapat mengubah role super-admin.');
        }
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'slug' => ['sometimes', 'required', 'string', 'max:100', 'alpha_dash', Rule::unique('roles', 'slug')->ignore($role->id)],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'permission_ids' => ['sometimes', 'array'],
            'permission_ids.*' => ['uuid', 'distinct', 'exists:permissions,id'],
        ]);
        if ($role->slug === 'super-admin' && isset($data['slug']) && $data['slug'] !== 'super-admin') {
            return ApiResponse::error('Slug role super-admin tidak boleh diubah.', null, 422);
        }
        DB::transaction(function () use ($role, $data, $request) {
            $role->update(collect($data)->only(['name', 'slug', 'description'])->all());
            if (array_key_exists('permission_ids', $data)) $role->permissions()->sync($data['permission_ids']);
            $this->audit($request, 'updated', $role, ['changed_fields' => array_keys($data)]);
        });
        return ApiResponse::success('Role berhasil diperbarui.', $role->refresh()->load('permissions:id,name,slug,module'));
    }

    public function destroy(Request $request, Role $role): JsonResponse
    {
        if (in_array($role->slug, ['super-admin', 'admin', 'operator', 'public'], true)) {
            return ApiResponse::error('Role bawaan sistem tidak dapat dihapus.', null, 409);
        }
        if ($role->users()->exists()) return ApiResponse::error('Role masih digunakan oleh pengguna.', null, 409);
        $this->audit($request, 'deleted', $role);
        $role->delete();
        return ApiResponse::success('Role berhasil dihapus.');
    }

    public function syncPermissions(Request $request, Role $role): JsonResponse
    {
        if ($role->slug === 'super-admin') return ApiResponse::error('Permission super-admin dikelola otomatis dan tidak dapat dibatasi.', null, 409);
        $data = $request->validate(['permission_ids' => ['required', 'array'], 'permission_ids.*' => ['required', 'uuid', 'distinct', 'exists:permissions,id']]);
        $requester = $request->user('api');
        if (!$requester->hasRole('super-admin')) {
            $superAdminPermissionIds = Permission::whereIn('slug', ['roles.view', 'roles.create', 'roles.update', 'roles.delete'])->pluck('id')->all();
            if (array_intersect($data['permission_ids'], $superAdminPermissionIds)) return ApiResponse::forbidden('Role ini tidak dapat diberikan permission pengelolaan role.');
        }
        $role->permissions()->sync($data['permission_ids']);
        $this->audit($request, 'permissions_synced', $role, ['permission_ids' => $data['permission_ids']]);
        return ApiResponse::success('Permission role berhasil diperbarui.', $role->load('permissions:id,name,slug,module'));
    }

    private function audit(Request $request, string $action, Role $role, array $properties = []): void
    {
        ActivityLog::create(['user_id' => $request->user('api')?->id, 'action' => "role.{$action}", 'module' => 'access-control', 'description' => "Role {$role->slug} {$action}.", 'subject_type' => Role::class, 'subject_id' => $role->id, 'ip_address' => $request->ip(), 'properties' => $properties, 'created_at' => now()]);
    }
}
