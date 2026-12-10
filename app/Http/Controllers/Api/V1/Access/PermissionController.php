<?php

namespace App\Http\Controllers\Api\V1\Access;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Permission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PermissionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Permission::query()->withCount('roles');
        if ($module = trim((string) $request->query('module'))) $query->where('module', $module);
        if ($search = trim((string) $request->query('search'))) $query->where(fn ($q) => $q->where('name', 'ilike', "%{$search}%")->orWhere('slug', 'ilike', "%{$search}%"));
        return ApiResponse::success('Daftar permission.', $query->orderBy('module')->orderBy('name')->get()->groupBy('module'));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:150'], 'slug' => ['required', 'string', 'max:150', 'regex:/^[a-z0-9]+(?:[.-][a-z0-9]+)*$/', 'unique:permissions,slug'], 'module' => ['required', 'string', 'max:100', 'alpha_dash:ascii'], 'description' => ['nullable', 'string', 'max:2000']]);
        $permission = Permission::create($data);
        return ApiResponse::success('Permission berhasil dibuat.', $permission, 201);
    }

    public function update(Request $request, Permission $permission): JsonResponse
    {
        $data = $request->validate(['name' => ['sometimes', 'required', 'string', 'max:150'], 'slug' => ['sometimes', 'required', 'string', 'max:150', 'regex:/^[a-z0-9]+(?:[.-][a-z0-9]+)*$/', Rule::unique('permissions', 'slug')->ignore($permission->id)], 'module' => ['sometimes', 'required', 'string', 'max:100', 'alpha_dash:ascii'], 'description' => ['sometimes', 'nullable', 'string', 'max:2000']]);
        $permission->update($data);
        return ApiResponse::success('Permission berhasil diperbarui.', $permission->refresh());
    }

    public function destroy(Permission $permission): JsonResponse
    {
        if ($permission->roles()->exists()) return ApiResponse::error('Permission masih terhubung dengan role. Lepaskan dari seluruh role terlebih dahulu.', null, 409);
        $permission->delete();
        return ApiResponse::success('Permission berhasil dihapus.');
    }
}
