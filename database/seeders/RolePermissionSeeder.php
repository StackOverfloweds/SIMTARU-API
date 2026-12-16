<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\User;
class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {

            $permissions = [
                // Users
                ['name' => 'View Users', 'slug' => 'users.view', 'module' => 'users'],
                ['name' => 'Create Users', 'slug' => 'users.create', 'module' => 'users'],
                ['name' => 'Update Users', 'slug' => 'users.update', 'module' => 'users'],
                ['name' => 'Delete Users', 'slug' => 'users.delete', 'module' => 'users'],
                ['name' => 'Manage User Roles', 'slug' => 'users.roles.manage', 'module' => 'users'],

                // Permission Catalog
                ['name' => 'View Permissions', 'slug' => 'permissions.view', 'module' => 'permissions'],
                ['name' => 'Create Permissions', 'slug' => 'permissions.create', 'module' => 'permissions'],
                ['name' => 'Update Permissions', 'slug' => 'permissions.update', 'module' => 'permissions'],
                ['name' => 'Delete Permissions', 'slug' => 'permissions.delete', 'module' => 'permissions'],

                // Audit & Activity Logs
                ['name' => 'View Activity Logs', 'slug' => 'activity-logs.view', 'module' => 'activity-logs'],

                // Roles
                ['name' => 'View Roles', 'slug' => 'roles.view', 'module' => 'roles'],
                ['name' => 'Create Roles', 'slug' => 'roles.create', 'module' => 'roles'],
                ['name' => 'Update Roles', 'slug' => 'roles.update', 'module' => 'roles'],
                ['name' => 'Delete Roles', 'slug' => 'roles.delete', 'module' => 'roles'],
                // Document Management
                ['name' => 'View Documents', 'slug' => 'documents.view', 'module' => 'documents'],
                ['name' => 'Create Documents', 'slug' => 'documents.create', 'module' => 'documents'],
                ['name' => 'Update Documents', 'slug' => 'documents.update', 'module' => 'documents'],
                ['name' => 'Delete Documents', 'slug' => 'documents.delete', 'module' => 'documents'],
                ['name' => 'Download Documents', 'slug' => 'documents.download', 'module' => 'documents'],
                ['name' => 'View Document Categories', 'slug' => 'document-categories.view', 'module' => 'documents'],
                ['name' => 'Manage Document Categories', 'slug' => 'document-categories.manage', 'module' => 'documents'],
                // Site content and system appearance
                ['name' => 'View Site Settings', 'slug' => 'settings.view', 'module' => 'settings'],
                ['name' => 'Manage Site Settings', 'slug' => 'settings.manage', 'module' => 'settings'],
                // Business permit applications (SHP workflow)
                ['name' => 'View Permit Applications', 'slug' => 'permits.view', 'module' => 'permits'],
                ['name' => 'Review Permit Applications', 'slug' => 'permits.review', 'module' => 'permits'],
                // Gallery photo and video management
                ['name' => 'View Gallery', 'slug' => 'gallery.view', 'module' => 'gallery'],
                ['name' => 'Manage Gallery', 'slug' => 'gallery.manage', 'module' => 'gallery'],
                // Homepage hero background management
                ['name' => 'View Hero Slides', 'slug' => 'hero-slides.view', 'module' => 'hero-slides'],
                ['name' => 'Manage Hero Slides', 'slug' => 'hero-slides.manage', 'module' => 'hero-slides'],
                // News Management
                ['name' => 'View News', 'slug' => 'news.view', 'module' => 'news'],
                ['name' => 'Create News', 'slug' => 'news.create', 'module' => 'news'],
                ['name' => 'Update News', 'slug' => 'news.update', 'module' => 'news'],
                ['name' => 'Delete News', 'slug' => 'news.delete', 'module' => 'news'],
                ['name' => 'Submit News for Review', 'slug' => 'news.submit', 'module' => 'news'],
                ['name' => 'Review News', 'slug' => 'news.review', 'module' => 'news'],
                ['name' => 'Publish News', 'slug' => 'news.publish', 'module' => 'news'],
                ['name' => 'View News Categories', 'slug' => 'news-categories.view', 'module' => 'news'],
                ['name' => 'Manage News Categories', 'slug' => 'news-categories.manage', 'module' => 'news'],

                // GIS - Spatial Datasets
                [
                    'name' => 'View GIS Datasets',
                    'slug' => 'gis.datasets.view',
                    'module' => 'gis',
                ],
                [
                    'name' => 'Import GIS Datasets',
                    'slug' => 'gis.datasets.import',
                    'module' => 'gis',
                ],
                [
                    'name' => 'Delete GIS Datasets',
                    'slug' => 'gis.datasets.delete',
                    'module' => 'gis',
                ],

                [
                    'name' => 'View GIS Layers',
                    'slug' => 'gis.layers.view',
                    'module' => 'gis',
                ],
                [
                    'name' => 'View GIS Features',
                    'slug' => 'gis.features.view',
                    'module' => 'gis',
                ],
                [
                    'name' => 'View GIS Categories',
                    'slug' => 'gis.categories.view',
                    'module' => 'gis',
                ],
                [
                    'name' => 'Manage GIS Categories',
                    'slug' => 'gis.categories.manage',
                    'module' => 'gis',
                ],
                [
                    'name' => 'View GIS Styles',
                    'slug' => 'gis.styles.view',
                    'module' => 'gis',
                ],
                // Complaint Management
                [
                    'name' => 'View Complaints',
                    'slug' => 'complaints.view',
                    'module' => 'complaints',
                ],
                [
                    'name' => 'Moderate Complaints',
                    'slug' => 'complaints.moderate',
                    'module' => 'complaints',
                ],
                [
                    'name' => 'Delete Complaints',
                    'slug' => 'complaints.delete',
                    'module' => 'complaints',
                ],
                [
                    'name' => 'Handle Spatial Complaints',
                    'slug' => 'complaints.handle',
                    'module' => 'complaints',
                ],
                [
                    'name' => 'View Complaint Filters',
                    'slug' => 'complaint-filters.view',
                    'module' => 'complaints',
                ],
                [
                    'name' => 'Manage Complaint Filters',
                    'slug' => 'complaint-filters.manage',
                    'module' => 'complaints',
                ],

            ];

            foreach ($permissions as $permission) {
                Permission::updateOrCreate(
                    ['slug' => $permission['slug']],
                    [
                        'name' => $permission['name'],
                        'module' => $permission['module'],
                        'description' => $permission['description'] ?? null,
                    ]
                );
            }

            $roles = [
                [
                    'name' => 'Super Administrator',
                    'slug' => 'super-admin',
                    'description' => 'Memiliki akses penuh terhadap seluruh sistem.',
                ],
                [
                    'name' => 'Administrator',
                    'slug' => 'admin',
                    'description' => 'Mengelola konfigurasi dan data sistem.',
                ],
                [
                    'name' => 'Operator',
                    'slug' => 'operator',
                    'description' => 'Mengelola data operasional sesuai kewenangan.',
                ],
                [
                    'name' => 'Public',
                    'slug' => 'public',
                    'description' => 'Pengguna umum dengan akses terbatas.',
                ],
            ];

            foreach ($roles as $role) {
                Role::firstOrCreate(
                    ['slug' => $role['slug']],
                    [
                        'name' => $role['name'],
                        'description' => $role['description'],
                    ]
                );
            }
            // Remove retired Region permissions from roles and permission records.
            $obsolete = Permission::where('module', 'regions')
            ->orWhere('module', 'regional-profiles')
            ->get();
            foreach ($obsolete as $permission) {
                $permission->roles()->detach();
                $permission->delete();
            }
            $allPermissions = Permission::all();

            $superAdmin = Role::where('slug', 'super-admin')->firstOrFail();
            $admin = Role::where('slug', 'admin')->firstOrFail();
            $operator = Role::where('slug', 'operator')->firstOrFail();


            // Public: hanya dapat melihat dataset GIS.
            $public = Role::where('slug', 'public')->firstOrFail();

            $public->permissions()->sync(
                Permission::whereIn('slug', [
                    'gis.datasets.view',
                    'documents.view',
                ])->pluck('id')->all()
            );

            // Berikan role Public kepada user lama yang belum memiliki role.
            // User yang sudah memiliki role tidak akan diubah.
            $usersWithoutRole = User::query()
            ->whereDoesntHave('roles')
            ->get();

            foreach ($usersWithoutRole as $user) {
                $user->roles()->syncWithoutDetaching([
                    $public->id,
                ]);
            }


            // Super Admin: seluruh permission
            $superAdmin->permissions()->sync(
                $allPermissions->modelKeys()
            );

            // Admin: seluruh permission kecuali pengelolaan role
            $admin->permissions()->sync(
                $allPermissions
                ->reject(fn ($permission) =>
                str_starts_with($permission->slug, 'roles.') || str_starts_with($permission->slug, 'permissions.')
                )
                ->modelKeys()
            );

            // Operator: akses operasional
            $operator->permissions()->sync(
                Permission::whereIn('slug', [
                    'documents.view',
                    'documents.create',
                    'documents.update',
                    'documents.download',
                    'document-categories.view',
                    'news.view',
                    'news.create',
                    'news.update',
                    'news.submit',
                    'news-categories.view',
                ])->pluck('id')->all()
            );

        });
    }
}
