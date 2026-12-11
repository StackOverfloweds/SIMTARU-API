<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SpatialThematicDataPermissionSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $permissions = [
                ['name' => 'View Thematic Data', 'slug' => 'gis.thematic-data.view'],
                ['name' => 'Create Thematic Data', 'slug' => 'gis.thematic-data.create'],
                ['name' => 'Update Thematic Data', 'slug' => 'gis.thematic-data.update'],
                ['name' => 'Delete Thematic Data', 'slug' => 'gis.thematic-data.delete'],
            ];
            $ids = [];
            foreach ($permissions as $permission) {
                $record = Permission::updateOrCreate(
                    ['slug' => $permission['slug']],
                    ['name' => $permission['name'], 'module' => 'gis', 'description' => 'Mengelola katalog data tematik GIS.']
                );
                $ids[] = $record->getKey();
            }
            foreach (['super-admin', 'admin'] as $roleSlug) {
                Role::where('slug', $roleSlug)->first()?->permissions()->syncWithoutDetaching($ids);
            }
        });
    }
}
