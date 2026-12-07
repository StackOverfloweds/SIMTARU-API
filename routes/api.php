<?php

use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Documents\DocumentController;
use App\Http\Controllers\Api\V1\Documents\DocumentCategoryController;
use App\Http\Controllers\Api\V1\GIS\SpatialDatasetController;
use App\Http\Controllers\Api\V1\GIS\SpatialCategoryController;
use App\Http\Controllers\Api\V1\GIS\SpatialStyleController;
use App\Http\Controllers\Api\V1\GIS\SpatialFeatureController;
use App\Http\Controllers\Api\V1\GIS\SpatialLayerController;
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
                Route::post('/logout', 'logout')->name('logout');
                Route::get('/me', 'me')->name('me');
            });
        });

    /*
    |--------------------------------------------------------------------------
    | Protected API Routes
    |--------------------------------------------------------------------------
    */

    Route::middleware(['auth:api', 'active.session'])->group(function () {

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
            Route::get('/{document}', 'show')->middleware('permission:documents.view')->name('show');
            Route::put('/{document}', 'update')->middleware('permission:documents.update')->name('update');
            Route::delete('/{document}', 'destroy')->middleware('permission:documents.delete')->name('destroy');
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
                | Spatial Layers
                |--------------------------------------------------------------------------
                */

                Route::prefix('layers')
                    ->name('layers.')
                    ->controller(SpatialLayerController::class)
                    ->group(function () {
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
