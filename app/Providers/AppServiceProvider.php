<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Models\Document;
use App\Models\DocumentCategory;
use App\Models\Complaint;
use App\Models\SpatialStyle;
use App\Models\HeroSlide;
use App\Models\News;
use App\Models\NewsCategory;
use App\Models\SpatialCategory;
use App\Models\SpatialDataset;
use App\Models\SpatialLayer;
use App\Models\SpatialPlan;
use App\Models\SpatialThematicData;
use App\Observers\AdminActivityNotificationObserver;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $observer = AdminActivityNotificationObserver::class;
        foreach ([
            SpatialDataset::class, SpatialLayer::class, SpatialCategory::class,
            SpatialPlan::class, SpatialThematicData::class, SpatialStyle::class, Complaint::class, Document::class,
            DocumentCategory::class, News::class, NewsCategory::class, HeroSlide::class,
        ] as $model) {
            $model::observe($observer);
        }
    }
}
