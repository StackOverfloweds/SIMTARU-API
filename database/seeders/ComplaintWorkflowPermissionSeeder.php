<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ComplaintWorkflowPermissionSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $permission = Permission::updateOrCreate(
                ['slug' => 'complaints.handle'],
                [
                    'name' => 'Handle Spatial Complaints',
                    'module' => 'complaints',
                    'description' => 'Memperbarui status tindak lanjut aduan tata ruang.',
                ]
            );

            foreach (['super-admin', 'admin'] as $slug) {
                Role::where('slug', $slug)->first()?->permissions()->syncWithoutDetaching([$permission->id]);
            }
        });
    }
}
