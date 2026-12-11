<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SpatialWebGisPermissionSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $definitions = [
                ['name' => 'Update GIS Layer Metadata', 'slug' => 'gis.layers.update'],
                ['name' => 'Manage GIS Layer Styles', 'slug' => 'gis.styles.manage'],
            ];

            $ids = [];
            foreach ($definitions as $definition) {
                $permission = Permission::updateOrCreate(
                    ['slug' => $definition['slug']],
                    [
                        'name' => $definition['name'],
                        'module' => 'gis',
                        'description' => 'Mengelola konfigurasi layer dan style WebGIS.',
                    ]
                );
                $ids[] = $permission->getKey();
            }

            foreach (['admin', 'super-admin'] as $roleSlug) {
                Role::where('slug', $roleSlug)
                    ->first()
                    ?->permissions()
                    ->syncWithoutDetaching($ids);
            }
        });
    }
}
