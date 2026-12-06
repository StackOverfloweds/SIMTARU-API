<?php

use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\GIS\SpatialDatasetController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    /*
    |--------------------------------------------------------------------------
    | Auth Routes
    |--------------------------------------------------------------------------
    */
    Route::prefix('auth')
        ->name('auth.')
        ->controller(AuthController::class)
        ->group(function () {
            Route::post('/register', 'register')->name('register');
            Route::post('/login', 'login')->name('login');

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
        // GIS Module
        Route::prefix('gis')
            ->name('gis.')
            ->group(function () {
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
            });
    });
});