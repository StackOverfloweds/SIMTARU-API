<?php

use App\Http\Controllers\Api\V1\Access\ActivityLogController;
use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Access\RoleController;
use App\Http\Controllers\Api\V1\Access\PermissionController;
use App\Http\Controllers\Api\V1\Access\UserManagementController;
use App\Http\Controllers\Api\V1\Auth\MyProfileController;
use App\Http\Controllers\Api\V1\Complaints\AdminComplaintController;
use App\Http\Controllers\Api\V1\Complaints\ComplaintWordFilterController;
use App\Http\Controllers\Api\V1\Complaints\PublicComplaintController;
use App\Http\Controllers\Api\V1\Documents\DocumentController;
use App\Http\Controllers\Api\V1\Documents\DocumentCategoryController;
use App\Http\Controllers\Api\V1\News\NewsController;
use App\Http\Controllers\Api\V1\News\NewsCategoryController;
use App\Http\Controllers\Api\V1\News\PublicNewsController;
use App\Http\Controllers\Api\V1\Gallery\GalleryController;
use App\Http\Controllers\Api\V1\SiteContentController;
use App\Http\Controllers\Api\V1\PermitApplicationController;
use App\Http\Controllers\Api\V1\HeroSlideController;
use App\Http\Controllers\Api\V1\PublicHeroSlideController;
use App\Http\Controllers\Api\V1\PublicStatisticsController;
use App\Http\Controllers\Api\V1\GIS\SpatialDatasetController;
use App\Http\Controllers\Api\V1\GIS\SpatialCategoryController;
use App\Http\Controllers\Api\V1\GIS\SpatialStyleController;
use App\Http\Controllers\Api\V1\GIS\SpatialFeatureController;
use App\Http\Controllers\Api\V1\GIS\SpatialLayerController;
use App\Http\Controllers\Api\V1\GIS\SpatialPlanController;
use App\Http\Controllers\Api\V1\GIS\SpatialThematicDataController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API V1 Routes
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Authentication
    |--------------------------------------------------------------------------
    */

    Route::prefix('auth')
        ->name('auth.')
        ->controller(AuthController::class)
        ->group(function () {
            // Public routes
            Route::post('/register', 'register')->name('register');
            Route::post('/login', 'login')->name('login');

            // Protected routes
            Route::middleware(['auth:api', 'active.session'])->group(function () {


        /* Role & Access Control */
        Route::prefix('roles')->name('roles.')->controller(RoleController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:roles.view')->name('index');
            Route::post('/', 'store')->middleware('permission:roles.create')->name('store');
            Route::get('/{role}', 'show')->middleware('permission:roles.view')->name('show');
            Route::put('/{role}', 'update')->middleware('permission:roles.update')->name('update');
            Route::delete('/{role}', 'destroy')->middleware('permission:roles.delete')->name('destroy');
            Route::put('/{role}/permissions', 'syncPermissions')->middleware('permission:roles.update')->name('permissions.sync');
        });

        Route::prefix('permissions')->name('permissions.')->controller(PermissionController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:permissions.view')->name('index');
            Route::post('/', 'store')->middleware('permission:permissions.create')->name('store');
            Route::put('/{permission}', 'update')->middleware('permission:permissions.update')->name('update');
            Route::delete('/{permission}', 'destroy')->middleware('permission:permissions.delete')->name('destroy');
        });

        Route::prefix('users')->name('users.')->controller(UserManagementController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:users.view')->name('index');
            Route::post('/', 'store')->middleware('permission:users.create')->name('store');
            Route::get('/{user}', 'show')->middleware('permission:users.view')->name('show');
            Route::put('/{user}', 'update')->middleware('permission:users.update')->name('update');
            Route::delete('/{user}', 'destroy')->middleware('permission:users.delete')->name('destroy');
            Route::put('/{user}/roles', 'syncRoles')->middleware('permission:users.roles.manage')->name('roles.sync');
        });

        /* Audit & Integration Logs (Super Admin only) */
        Route::prefix('activity-logs')->name('activity-logs.')->controller(ActivityLogController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:activity-logs.view')->name('index');
            Route::get('/integrations', 'integrations')->middleware('permission:activity-logs.view')->name('integrations');
        });

        Route::get('/auth/permissions', function (\Illuminate\Http\Request $request) {
            $user = $request->user('api');
            return \App\Helpers\ApiResponse::success('Hak akses pengguna aktif.', [
                'roles' => $user->roles()->select('roles.id', 'roles.name', 'roles.slug')->get(),
                'permissions' => $user->hasRole('super-admin')
                    ? \App\Models\Permission::query()->orderBy('module')->orderBy('slug')->pluck('slug')->values()
                    : $user->roles()->with('permissions:id,slug')->get()->pluck('permissions')->flatten()->pluck('slug')->unique()->values(),
            ]);
        })->name('auth.permissions');

        /* News Management */
        Route::prefix('news-categories')->name('news-categories.')->controller(NewsCategoryController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:news-categories.view')->name('index');
            Route::post('/', 'store')->middleware('permission:news-categories.manage')->name('store');
            Route::get('/{category}', 'show')->middleware('permission:news-categories.view')->name('show');
            Route::put('/{category}', 'update')->middleware('permission:news-categories.manage')->name('update');
            Route::delete('/{category}', 'destroy')->middleware('permission:news-categories.manage')->name('destroy');
        });
        Route::prefix('news')->name('news.')->controller(NewsController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:news.view')->name('index');
            Route::post('/', 'store')->middleware('permission:news.create')->name('store');
            Route::get('/{news}', 'show')->middleware('permission:news.view')->name('show');
            Route::put('/{news}', 'update')->middleware('permission:news.update')->name('update');
            Route::delete('/{news}', 'destroy')->middleware('permission:news.delete')->name('destroy');
            Route::post('/{news}/submit', 'submit')->middleware('permission:news.submit')->name('submit');
            Route::post('/{news}/approve', 'approve')->middleware('permission:news.review')->name('approve');
            Route::post('/{news}/request-revision', 'requestRevision')->middleware('permission:news.review')->name('request-revision');
            Route::post('/{news}/publish', 'publish')->middleware('permission:news.publish')->name('publish');
            Route::patch('/{news}/enabled', 'toggleEnabled')->middleware('permission:news.publish')->name('enabled');
            Route::post('/{news}/archive', 'archive')->middleware('permission:news.publish')->name('archive');
        });
                Route::post('/logout', 'logout')->name('logout');
                Route::get('/me', 'me')->name('me');

                // Self-service account profile: users can only modify their own account.
                Route::get('/profile', [MyProfileController::class, 'show'])->name('profile.show');
                Route::put('/profile', [MyProfileController::class, 'update'])->name('profile.update');
                Route::put('/profile/password', [MyProfileController::class, 'updatePassword'])->name('profile.password.update');
            });
        });

    /*
    |--------------------------------------------------------------------------
    | Public GIS API (read-only)
    |--------------------------------------------------------------------------
    | Semua endpoint di bawah hanya GET dan tidak memakai middleware auth.
    | Endpoint tulis tetap berada di grup protected dengan permission masing-masing.
    */
    Route::prefix('public/gis')->name('public.gis.')->group(function () {
        // Data Tematik dinonaktifkan sementara atas keputusan produk; implementasi backend dipertahankan.
        // Route::get('/thematic-data', [SpatialThematicDataController::class, 'publicIndex'])->name('thematic-data.index');
        Route::get('/plans', [SpatialPlanController::class, 'publicIndex'])->name('plans.index');
        Route::get('/datasets', [SpatialDatasetController::class, 'index'])->name('datasets.index');
        Route::get('/datasets/{dataset}', [SpatialDatasetController::class, 'show'])->name('datasets.show');
        Route::get('/datasets/{dataset}/layers', [SpatialLayerController::class, 'publicIndex'])->name('datasets.layers.index');

        Route::get('/layers/{layer}', [SpatialLayerController::class, 'show'])->name('layers.show');
        Route::get('/layers/{layer}/fields', [SpatialLayerController::class, 'fields'])->name('layers.fields');
        Route::get('/layers/{layer}/statistics', [SpatialLayerController::class, 'statistics'])->name('layers.statistics');
        Route::get('/layers/{layer}/styles', [SpatialStyleController::class, 'index'])->name('layers.styles.index');
        Route::get('/layers/{layer}/styles/{style}', [SpatialStyleController::class, 'show'])->name('layers.styles.show');

        Route::get('/layers/{layer}/features/geojson', [SpatialFeatureController::class, 'geojson'])->name('layers.features.geojson');
        Route::get('/layers/{layer}/features/count', [SpatialFeatureController::class, 'count'])->name('layers.features.count');
        Route::get('/layers/{layer}/features', [SpatialFeatureController::class, 'index'])->name('layers.features.index');
        Route::get('/layers/{layer}/features/{feature}', [SpatialFeatureController::class, 'show'])->name('layers.features.show');
    });

    /*
    |--------------------------------------------------------------------------
    | Public Documents API
    |--------------------------------------------------------------------------
    | Hanya dokumen berstatus published dan visibility public yang dapat
    | ditemukan atau diunduh tanpa autentikasi.
    */
    Route::get('/public/site-content', [SiteContentController::class, 'publicIndex'])->name('public.site-content');

    // Public gallery catalogue: only published media is exposed.
    Route::prefix('public/gallery')->name('public.gallery.')->controller(GalleryController::class)->group(function () {
        Route::get('/categories', 'publicCategories')->name('categories');
        Route::get('/', 'publicIndex')->name('index');
        Route::get('/media/{media}/file', 'file')->name('media.file');
        Route::get('/media/{media}/thumbnail', 'thumbnail')->name('media.thumbnail');
    });

    Route::prefix('public/documents')->name('public.documents.')->controller(DocumentController::class)->group(function () {
        Route::get('/', 'publicIndex')->name('index');
        Route::get('/{document}/download', 'download')->name('download');
        Route::get('/{document}/versions/{version}/download', 'downloadVersion')->name('versions.download');
    });

    /*
    |--------------------------------------------------------------------------
    | Public News API
    |--------------------------------------------------------------------------
    */
    Route::get('/public/hero-slides', [PublicHeroSlideController::class, 'index'])->name('public.hero-slides.index');

    Route::prefix('public')->name('public.statistics.')->controller(PublicStatisticsController::class)->group(function () {
        Route::get('/statistics', 'summary')->name('summary');
        Route::post('/visits', 'visit')->middleware('throttle:120,1')->name('visit');
    });

    Route::prefix('public/news')->name('public.news.')->controller(PublicNewsController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/categories', 'categories')->name('categories');
        Route::get('/{slug}', 'show')->name('show');
    });

    /*
    |--------------------------------------------------------------------------
    | Public Complaint API
    |--------------------------------------------------------------------------
    */
    Route::prefix('public/complaints')->name('public.complaints.')->middleware('throttle:10,1')->controller(PublicComplaintController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::post('/spatial-reports', 'storeSpatialReport')->name('spatial-reports.store');
        Route::post('/track', 'track')->name('track');
    });

    /*
    |--------------------------------------------------------------------------
    | Protected API Routes
    |--------------------------------------------------------------------------
    */

    Route::middleware(['auth:api', 'active.session'])->group(function () {

        Route::get('/notifications', [\App\Http\Controllers\Api\V1\AdminNotificationController::class, 'index'])->name('notifications.index');

        Route::get('/site-content', [SiteContentController::class, 'index'])->middleware('permission:settings.view')->name('site-content.index');
        Route::put('/site-content', [SiteContentController::class, 'update'])->middleware('permission:settings.manage')->name('site-content.update');
        Route::post('/site-content/organization/{memberId}/photo', [SiteContentController::class, 'uploadOrganizationPhoto'])->middleware('permission:settings.manage')->name('site-content.organization.photo');
        Route::post('/site-content/logo', [SiteContentController::class, 'uploadLogo'])->middleware('permission:settings.manage')->name('site-content.logo.upload');
        Route::delete('/site-content/logo', [SiteContentController::class, 'removeLogo'])->middleware('permission:settings.manage')->name('site-content.logo.remove');

        Route::prefix('permit-applications')->name('permit-applications.')->controller(PermitApplicationController::class)->group(function () {
            Route::get('/mine', 'mine')->name('mine');
            Route::post('/', 'store')->name('store');
            Route::get('/', 'adminIndex')->middleware('permission:permits.view')->name('index');
            Route::put('/{application}/status', 'updateStatus')->middleware('permission:permits.review')->name('status');
            Route::get('/{application}/attachments/{type}/{index?}', 'downloadAttachment')->whereNumber('index')->middleware('permission:permits.view')->name('attachments.download');
            Route::get('/{application}/download', 'download')->middleware('permission:permits.view')->name('download');
        });

        Route::prefix('gallery')->name('gallery.')->controller(GalleryController::class)->group(function () {
            Route::get('/categories', 'categories')->middleware('permission:gallery.view')->name('categories.index');
            Route::get('/', 'index')->middleware('permission:gallery.view')->name('index');
            Route::post('/categories', 'storeCategory')->middleware('permission:gallery.manage')->name('categories.store');
            Route::put('/categories/{category}', 'updateCategory')->middleware('permission:gallery.manage')->name('categories.update');
            Route::delete('/categories/{category}', 'destroyCategory')->middleware('permission:gallery.manage')->name('categories.destroy');
            Route::post('/media', 'store')->middleware('permission:gallery.manage')->name('media.store');
            Route::put('/media/{media}', 'update')->middleware('permission:gallery.manage')->name('media.update');
            Route::post('/media/{media}', 'update')->middleware('permission:gallery.manage')->name('media.update.upload');
            Route::delete('/media/{media}', 'destroy')->middleware('permission:gallery.manage')->name('media.destroy');
        });

        Route::prefix('hero-slides')->name('hero-slides.')->controller(HeroSlideController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:hero-slides.view')->name('index');
            Route::post('/', 'store')->middleware('permission:hero-slides.manage')->name('store');
            Route::put('/{heroSlide}', 'update')->middleware('permission:hero-slides.manage')->name('update');
            Route::post('/{heroSlide}', 'update')->middleware('permission:hero-slides.manage')->name('update.upload');
            Route::delete('/{heroSlide}', 'destroy')->middleware('permission:hero-slides.manage')->name('destroy');
        });

        /* News Management */
        Route::prefix('news-categories')->name('news-categories.')->controller(NewsCategoryController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:news-categories.view')->name('index');
            Route::post('/', 'store')->middleware('permission:news-categories.manage')->name('store');
            Route::get('/{category}', 'show')->middleware('permission:news-categories.view')->name('show');
            Route::put('/{category}', 'update')->middleware('permission:news-categories.manage')->name('update');
            Route::delete('/{category}', 'destroy')->middleware('permission:news-categories.manage')->name('destroy');
        });
        Route::prefix('news')->name('news.')->controller(NewsController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:news.view')->name('index');
            Route::post('/', 'store')->middleware('permission:news.create')->name('store');
            Route::get('/{news}', 'show')->middleware('permission:news.view')->name('show');
            Route::put('/{news}', 'update')->middleware('permission:news.update')->name('update');
            Route::delete('/{news}', 'destroy')->middleware('permission:news.delete')->name('destroy');
            Route::post('/{news}/submit', 'submit')->middleware('permission:news.submit')->name('submit');
            Route::post('/{news}/approve', 'approve')->middleware('permission:news.review')->name('approve');
            Route::post('/{news}/request-revision', 'requestRevision')->middleware('permission:news.review')->name('request-revision');
            Route::post('/{news}/publish', 'publish')->middleware('permission:news.publish')->name('publish');
            Route::patch('/{news}/enabled', 'toggleEnabled')->middleware('permission:news.publish')->name('enabled');
            Route::post('/{news}/archive', 'archive')->middleware('permission:news.publish')->name('archive');
        });

        /*
        |--------------------------------------------------------------------------
        | Document Management
        |--------------------------------------------------------------------------
        */
        Route::prefix('document-categories')->name('document-categories.')->controller(DocumentCategoryController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:document-categories.view')->name('index');
            Route::post('/', 'store')->middleware('permission:document-categories.manage')->name('store');
            Route::get('/{category}', 'show')->middleware('permission:document-categories.view')->name('show');
            Route::put('/{category}', 'update')->middleware('permission:document-categories.manage')->name('update');
            Route::delete('/{category}', 'destroy')->middleware('permission:document-categories.manage')->name('destroy');
        });

        Route::prefix('documents')->name('documents.')->controller(DocumentController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:documents.view')->name('index');
            Route::post('/', 'store')->middleware('permission:documents.create')->name('store');
            Route::get('/{document}/download', 'download')->middleware('permission:documents.view')->name('download');
            Route::get('/{document}/versions/{version}/download', 'downloadVersion')->middleware('permission:documents.view')->name('versions.download');
            Route::get('/{document}', 'show')->middleware('permission:documents.view')->name('show');
            Route::put('/{document}', 'update')->middleware('permission:documents.update')->name('update');
            Route::delete('/{document}', 'destroy')->middleware('permission:documents.delete')->name('destroy');
        });

        
        /*
        |--------------------------------------------------------------------------
        | Complaint Management
        |--------------------------------------------------------------------------
        */
        Route::prefix('complaints')->name('complaints.')->controller(AdminComplaintController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:complaints.view')->name('index');
            Route::get('/{complaint}', 'show')->middleware('permission:complaints.view')->name('show');
            Route::patch('/{complaint}/handling-status', 'updateHandlingStatus')->middleware('permission:complaints.handle')->name('handling-status');
            Route::get('/{complaint}/attachments/{attachment}', 'downloadAttachment')->middleware('permission:complaints.view')->name('attachments.download');
            Route::patch('/{complaint}/hide', 'hide')->middleware('permission:complaints.moderate')->name('hide');
            Route::patch('/{complaint}/restore', 'restore')->middleware('permission:complaints.moderate')->name('restore');
            Route::delete('/{complaint}', 'destroy')->middleware('permission:complaints.delete')->name('destroy');
        });
        Route::prefix('complaint-word-filters')->name('complaint-word-filters.')->controller(ComplaintWordFilterController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:complaint-filters.view')->name('index');
            Route::post('/', 'store')->middleware('permission:complaint-filters.manage')->name('store');
            Route::put('/{filter}', 'update')->middleware('permission:complaint-filters.manage')->name('update');
            Route::delete('/{filter}', 'destroy')->middleware('permission:complaint-filters.manage')->name('destroy');
        });

        /*
        |--------------------------------------------------------------------------
        | GIS Module
        |--------------------------------------------------------------------------
        */

        Route::prefix('gis')
            ->name('gis.')
            ->group(function () {

                /*
                |--------------------------------------------------------------------------
                | Spatial Datasets
                |--------------------------------------------------------------------------
                */

                Route::prefix('datasets')
                    ->name('datasets.')
                    ->controller(SpatialDatasetController::class)
                    ->group(function () {
                        Route::get('/', 'index')
                            ->middleware('permission:gis.datasets.view')
                            ->name('index');

                        Route::post('/', 'store')
                            ->middleware('permission:gis.datasets.import')
                            ->name('store');

                        Route::get('/{dataset}', 'show')
                            ->middleware('permission:gis.datasets.view')
                            ->name('show');

                        Route::delete('/{dataset}', 'destroy')
                            ->middleware('permission:gis.datasets.delete')
                            ->name('destroy');
                    });

                /*
                |--------------------------------------------------------------------------
                | Thematic Data Management
                |--------------------------------------------------------------------------
                */
                /*
                 * Data Tematik dinonaktifkan sementara atas keputusan produk.
                 * Controller, model, migration, dan data database dipertahankan.
                 * Untuk mengaktifkan kembali, buka komentar route berikut.
                 *
                 *                 Route::prefix('thematic-data')->name('thematic-data.')->controller(SpatialThematicDataController::class)->group(function () {
                 *                     Route::get('/', 'index')->middleware('permission:gis.thematic-data.view')->name('index');
                 *                     Route::post('/', 'store')->middleware('permission:gis.thematic-data.create')->name('store');
                 *                     Route::get('/{thematicData}', 'show')->middleware('permission:gis.thematic-data.view')->name('show');
                 *                     Route::put('/{thematicData}', 'update')->middleware('permission:gis.thematic-data.update')->name('update');
                 *                     Route::delete('/{thematicData}', 'destroy')->middleware('permission:gis.thematic-data.delete')->name('destroy');
                 *                 });
                 */

                /*
                |--------------------------------------------------------------------------
                | RTRW & RDTR Plan Management
                |--------------------------------------------------------------------------
                */
                Route::prefix('plans')->name('plans.')->controller(SpatialPlanController::class)->group(function () {
                    Route::get('/', 'index')->middleware('permission:gis.plans.view')->name('index');
                    Route::post('/', 'store')->middleware('permission:gis.plans.create')->name('store');
                    Route::get('/{plan}', 'show')->middleware('permission:gis.plans.view')->name('show');
                    Route::put('/{plan}', 'update')->middleware('permission:gis.plans.update')->name('update');
                    Route::delete('/{plan}', 'destroy')->middleware('permission:gis.plans.delete')->name('destroy');
                });

                /*
                |--------------------------------------------------------------------------
                | Spatial Layers
                |--------------------------------------------------------------------------
                */

                Route::prefix('layers')
                    ->name('layers.')
                    ->controller(SpatialLayerController::class)
                    ->group(function () {
                        Route::put('/{layer}', 'update')
                            ->middleware('permission:gis.layers.update')
                            ->name('update');

                        Route::get('/{layer}/fields', 'fields')
                            ->middleware('permission:gis.layers.view')
                            ->name('fields');

                        Route::get('/{layer}/statistics', 'statistics')
                            ->middleware('permission:gis.layers.view')
                            ->name('statistics');

                        Route::get('/{layer}', 'show')
                            ->middleware('permission:gis.layers.view')
                            ->name('show');
                    });

                /*
                |--------------------------------------------------------------------------
                | Spatial Categories
                |--------------------------------------------------------------------------
                */

                Route::prefix('categories')
                    ->name('categories.')
                    ->controller(SpatialCategoryController::class)
                    ->group(function () {
                        Route::get('/', 'index')
                            ->middleware('permission:gis.categories.view')
                            ->name('index');

                        Route::get('/{category}', 'show')
                            ->middleware('permission:gis.categories.view')
                            ->name('show');

                        Route::post('/', 'store')
                            ->middleware('permission:gis.categories.manage')
                            ->name('store');

                        Route::put('/{category}', 'update')
                            ->middleware('permission:gis.categories.manage')
                            ->name('update');

                        Route::delete('/{category}', 'destroy')
                            ->middleware('permission:gis.categories.manage')
                            ->name('destroy');
                    });

                /*
                |--------------------------------------------------------------------------
                | Spatial Styles
                |--------------------------------------------------------------------------
                */

                Route::prefix('layers/{layer}/styles')
                    ->name('layers.styles.')
                    ->controller(SpatialStyleController::class)
                    ->group(function () {
                        Route::get('/', 'index')
                            ->middleware('permission:gis.styles.view')
                            ->name('index');

                        Route::post('/', 'store')
                            ->middleware('permission:gis.styles.manage')
                            ->name('store');

                        Route::put('/{style}', 'update')
                            ->middleware('permission:gis.styles.manage')
                            ->name('update');

                        Route::delete('/{style}', 'destroy')
                            ->middleware('permission:gis.styles.manage')
                            ->name('destroy');

                        Route::get('/{style}', 'show')
                            ->middleware('permission:gis.styles.view')
                            ->name('show');
                    });

                /*
                |--------------------------------------------------------------------------
                | Dataset Layers
                |--------------------------------------------------------------------------
                */

                Route::get(
                    '/datasets/{dataset}/layers',
                    [SpatialLayerController::class, 'index']
                )
                    ->middleware('permission:gis.layers.view')
                    ->name('datasets.layers.index');
            });

        
        /*
        |--------------------------------------------------------------------------
        | Spatial Features
        |--------------------------------------------------------------------------
        */

        Route::prefix('layers/{layer}/features')
        ->name('layers.features.')
        ->controller(SpatialFeatureController::class)
        ->group(function () {
            // GeoJSON harus didaftarkan sebelum parameter {feature}.
            Route::get('/geojson', 'geojson')
                ->middleware('permission:gis.features.view')
                ->name('geojson');

            Route::get('/count', 'count')
                ->middleware('permission:gis.features.view')
                ->name('count');

            Route::get('/', 'index')
                ->middleware('permission:gis.features.view')
                ->name('index');

            Route::get('/{feature}', 'show')
                ->middleware('permission:gis.features.view')
                ->name('show');
        });
    });
});
