<?php

namespace App\Http\Controllers\Api\V1\Access;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserManagementController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = User::query()->with(['profile', 'roles:id,name,slug']);
        if ($search = trim((string) $request->query('search'))) $query->where(fn ($q) => $q->where('username', 'ilike', "%{$search}%")->orWhere('email', 'ilike', "%{$search}%"));
        if ($request->has('is_active')) $query->where('is_active', filter_var($request->query('is_active'), FILTER_VALIDATE_BOOLEAN));
        $users = $query->latest()->paginate(min(max((int) $request->query('per_page', 15), 1), 100));
        $users->getCollection()->makeHidden(['password', 'remember_token']);
        return ApiResponse::success('Daftar pengguna.', $users);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'], 'email' => ['required', 'email', 'max:150', 'unique:users,email'], 'password' => ['required', 'string', 'min:10', 'confirmed'], 'is_active' => ['sometimes', 'boolean'], 'role_ids' => ['sometimes', 'array'], 'role_ids.*' => ['uuid', 'distinct', 'exists:roles,id'], 'profile.full_name' => ['nullable', 'string', 'max:150'], 'profile.phone' => ['nullable', 'string', 'max:30'], 'profile.address' => ['nullable', 'string', 'max:1000']]);
        $this->validateAssignableRoles($request, $data['role_ids'] ?? []);
        $user = DB::transaction(function () use ($request, $data) {
            $user = User::create(['username' => $data['username'], 'email' => $data['email'], 'password' => Hash::make($data['password']), 'is_active' => $data['is_active'] ?? true]);
            $user->roles()->sync($data['role_ids'] ?? []);
            if (!empty($data['profile'])) $user->profile()->create($data['profile']);
            $this->audit($request, 'user.created', $user);
            return $user;
        });
        return ApiResponse::success('Pengguna berhasil dibuat.', $user->load(['profile', 'roles:id,name,slug']), 201);
    }

    public function show(User $user): JsonResponse
    {
        return ApiResponse::success('Detail pengguna.', $user->load(['profile', 'roles:id,name,slug'])->makeHidden(['password', 'remember_token']));
    }

    public function update(Request $request, User $user): JsonResponse
    {
        if ($user->hasRole('super-admin') && !$request->user('api')->hasRole('super-admin')) return ApiResponse::forbidden('Hanya super-admin yang dapat mengubah akun super-admin.');
        $data = $request->validate(['username' => ['sometimes', 'required', 'string', 'max:50', 'alpha_dash', Rule::unique('users', 'username')->ignore($user->id)], 'email' => ['sometimes', 'required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)], 'password' => ['sometimes', 'nullable', 'string', 'min:10', 'confirmed'], 'is_active' => ['sometimes', 'boolean'], 'profile.full_name' => ['sometimes', 'nullable', 'string', 'max:150'], 'profile.phone' => ['sometimes', 'nullable', 'string', 'max:30'], 'profile.address' => ['sometimes', 'nullable', 'string', 'max:1000']]);
        if ($user->id === $request->user('api')->id && array_key_exists('is_active', $data) && !$data['is_active']) return ApiResponse::error('Anda tidak dapat menonaktifkan akun sendiri.', null, 422);
        DB::transaction(function () use ($request, $user, $data) {
            $account = collect($data)->only(['username', 'email', 'is_active'])->all();
            if (!empty($data['password'])) $account['password'] = Hash::make($data['password']);
            $user->update($account);
            if (array_key_exists('profile', $data)) $user->profile()->updateOrCreate([], $data['profile']);
            $this->audit($request, 'user.updated', $user, ['fields' => array_keys($data)]);
        });
        return ApiResponse::success('Pengguna berhasil diperbarui.', $user->refresh()->load(['profile', 'roles:id,name,slug'])->makeHidden(['password', 'remember_token']));
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        if ($user->hasRole('super-admin')) return ApiResponse::error('Akun super-admin tidak dapat dihapus melalui endpoint ini.', null, 409);
        if ($user->id === $request->user('api')->id) return ApiResponse::error('Anda tidak dapat menghapus akun sendiri.', null, 422);
        $this->audit($request, 'user.deleted', $user);
        $user->delete();
        return ApiResponse::success('Pengguna berhasil dihapus.');
    }

    public function syncRoles(Request $request, User $user): JsonResponse
    {
        if ($user->hasRole('super-admin') && !$request->user('api')->hasRole('super-admin')) return ApiResponse::forbidden('Hanya super-admin yang dapat mengubah role akun super-admin.');
        $data = $request->validate(['role_ids' => ['required', 'array'], 'role_ids.*' => ['required', 'uuid', 'distinct', 'exists:roles,id']]);
        $this->validateAssignableRoles($request, $data['role_ids']);
        if ($user->id === $request->user('api')->id) return ApiResponse::error('Anda tidak dapat mengubah role akun sendiri.', null, 422);
        $user->roles()->sync($data['role_ids']);
        $this->audit($request, 'user.roles_synced', $user, ['role_ids' => $data['role_ids']]);
        return ApiResponse::success('Role pengguna berhasil diperbarui.', $user->load('roles:id,name,slug'));
    }

    private function validateAssignableRoles(Request $request, array $roleIds): void
    {
        if (!$request->user('api')->hasRole('super-admin') && Role::whereIn('id', $roleIds)->where('slug', 'super-admin')->exists()) abort(403, 'Hanya super-admin yang dapat memberikan role super-admin.');
    }

    private function audit(Request $request, string $action, User $user, array $properties = []): void
    {
        ActivityLog::create(['user_id' => $request->user('api')?->id, 'action' => $action, 'module' => 'access-control', 'description' => "{$action} untuk pengguna {$user->username}.", 'subject_type' => User::class, 'subject_id' => $user->id, 'ip_address' => $request->ip(), 'properties' => $properties, 'created_at' => now()]);
    }
}
