
<?php

use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\GIS\SpatialDatasetController;
use Illuminate\Support\Facades\Route;


Route::prefix('v1')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::post('/register', [AuthController::class, 'register'])
            ->name('auth.register');

        Route::post('/login', [AuthController::class, 'login'])
            ->name('auth.login');

        Route::middleware([
            'auth:api',
            'active.session',
        ])->group(function () {
            Route::post('/logout', [AuthController::class, 'logout'])
                ->name('auth.logout');

            Route::get('/me', [AuthController::class, 'me'])
                ->name('auth.me');
        });
    });

    Route::prefix('gis')
    ->middleware([
        'auth:api',
        'active.session',
    ])
        ->name('gis.')
        ->group(function () {
            Route::get('/datasets', [
                SpatialDatasetController::class,
                'index',
            ])
                ->middleware('permission:gis.datasets.view')
                ->name('datasets.index');

            Route::get('/datasets/{dataset}', [
                SpatialDatasetController::class,
                'show',
            ])
                ->middleware('permission:gis.datasets.view')
                ->name('datasets.show');

            Route::post('/datasets', [
                SpatialDatasetController::class,
                'store',
            ])
                ->middleware('permission:gis.datasets.import')
                ->name('datasets.store');

            Route::delete('/datasets/{dataset}', [
                SpatialDatasetController::class,
                'destroy',
            ])
                ->middleware('permission:gis.datasets.delete')
                ->name('datasets.destroy');
    });

    // // Region API example
    // Route::prefix('regions')
    //     ->middleware([
    //         'auth:api',
    //         'active.session',
    //     ])
    //     ->group(function () {
    //         Route::get('/', [RegionController::class, 'index'])
    //             ->middleware('permission:regions.view');

    //         Route::post('/', [RegionController::class, 'store'])
    //             ->middleware('permission:regions.create');

    //         Route::put('/{region}', [RegionController::class, 'update'])
    //             ->middleware('permission:regions.update');

    //         Route::delete('/{region}', [RegionController::class, 'destroy'])
    //             ->middleware('permission:regions.delete');
    //     });
});

