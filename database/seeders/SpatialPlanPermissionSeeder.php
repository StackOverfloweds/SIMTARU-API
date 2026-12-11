<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SpatialPlanPermissionSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $permissions = [
                ['name' => 'View Spatial Plans', 'slug' => 'gis.plans.view'],
                ['name' => 'Create Spatial Plans', 'slug' => 'gis.plans.create'],
                ['name' => 'Update Spatial Plans', 'slug' => 'gis.plans.update'],
                ['name' => 'Delete Spatial Plans', 'slug' => 'gis.plans.delete'],
            ];

            $permissionIds = [];
            foreach ($permissions as $permission) {
                $record = Permission::updateOrCreate(
                    ['slug' => $permission['slug']],
                    [
                        'name' => $permission['name'],
                        'module' => 'gis',
                        'description' => 'Mengelola data rencana RTRW dan RDTR.',
                    ]
                );
                $permissionIds[] = $record->getKey();
            }

            foreach (['super-admin', 'admin'] as $roleSlug) {
                $role = Role::where('slug', $roleSlug)->first();
                $role?->permissions()->syncWithoutDetaching($permissionIds);
            }
        });
    }
}
