<?php

namespace App\Observers;

use App\Models\AdminActivityNotification;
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
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AdminActivityNotificationObserver
{
    private const MODULES = [
        SpatialDataset::class => 'Data Spasial',
        SpatialLayer::class => 'Peta & Layer',
        SpatialCategory::class => 'Kategori Spasial',
        SpatialPlan::class => 'RTRW/RDTR',
        SpatialThematicData::class => 'Data Tematik',
        SpatialStyle::class => 'Gaya Layer',
        Complaint::class => 'Pengaduan',
        Document::class => 'Dokumen',
        DocumentCategory::class => 'Kategori Dokumen',
        News::class => 'Berita',
        NewsCategory::class => 'Kategori Berita',
        HeroSlide::class => 'Background Beranda',
    ];

    public function created(Model $model): void { $this->record($model, 'created'); }
    public function updated(Model $model): void
    {
        $changes = array_diff(array_keys($model->getChanges()), ['updated_at']);
        if ($changes) $this->record($model, 'updated');
    }
    public function deleted(Model $model): void { $this->record($model, 'deleted'); }

    private function record(Model $model, string $action): void
    {
        $module = self::MODULES[$model::class] ?? null;
        if (!$module) return;

        $name = $model->getAttribute('name')
            ?: $model->getAttribute('title')
            ?: $model->getAttribute('code')
            ?: class_basename($model);
        $verb = match ($action) {
            'created' => 'ditambahkan',
            'updated' => 'diperbarui',
            'deleted' => 'dihapus',
        };
        $actor = Auth::user();
        $actorName = $actor?->profile?->full_name ?: $actor?->username ?: 'Administrator';

        AdminActivityNotification::create([
            'actor_id' => $actor?->getKey(),
            'actor_name' => $actorName,
            'module' => $module,
            'action' => $action,
            'title' => $module . ' ' . $verb,
            'message' => $actorName . ' ' . $verb . ' "' . mb_substr((string) $name, 0, 180) . '".',
            'subject_type' => $model->getMorphClass(),
            'subject_id' => (string) $model->getKey(),
            'expires_at' => now()->addMinutes(5),
        ]);
    }
}
