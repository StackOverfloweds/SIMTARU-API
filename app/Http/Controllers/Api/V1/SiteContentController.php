<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use App\Models\SpatialLayer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SiteContentController extends Controller
{
    private const PUBLIC_KEYS = [
        'theme.active',
        'theme.custom',
        'branding.logo',
        'profile.vision_mission',
        'profile.organization',
        'service.guides',
        'contact.social',
    ];

    public function publicIndex()
    {
        $settings = SystemSetting::query()->where('is_public', true)
            ->whereIn('key', self::PUBLIC_KEYS)->get()->keyBy('key');

        $defaults = [
            'theme.active' => 'samudra',
            'theme.custom' => null,
            'branding.logo' => ['url' => null],
            'profile.vision_mission' => ['vision' => '', 'mission' => []],
            'profile.organization' => [],
            'service.guides' => [],
            'contact.social' => ['instagram' => '', 'tiktok' => ''],
        ];

        foreach ($defaults as $key => $value) {
            $defaults[$key] = $settings->get($key)?->value ?? $value;
        }

        $defaults['branding.logo'] = [
            'url' => $defaults['branding.logo']['url'] ?? null,
        ];

        return ApiResponse::success('Konten publik SIMTARU berhasil dimuat.', $defaults);
    }

    public function index()
    {
        return ApiResponse::success('Pengaturan situs berhasil dimuat.',
            SystemSetting::query()->orderBy('group')->orderBy('key')->get());
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'in:theme.active,theme.custom,profile.vision_mission,profile.organization,service.guides,contact.social,permit.boundary_layer_id'],
            'value' => ['present'],
        ]);

        $key = $data['key'];
        $value = $data['value'];
        $isPublic = in_array($key, self::PUBLIC_KEYS, true);

        if ($key === 'theme.active') {
            validator(['value' => $value], ['value' => ['required', 'in:samudra,rimba,emas,minimal,terang,custom']])->validate();
        } elseif ($key === 'theme.custom') {
            validator(['value' => $value], [
                'value' => ['required', 'array'],
                'value.primary' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
                'value.dark' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
                'value.light' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
                'value.accent' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
                'value.accentHover' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
                'value.background' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
                'value.surface' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            ])->validate();
        } elseif ($key === 'profile.vision_mission') {
            validator(['value' => $value], [
                'value' => ['required', 'array'],
                'value.vision' => ['required', 'string', 'max:5000'],
                'value.mission' => ['required', 'array', 'min:1', 'max:20'],
                'value.mission.*' => ['required', 'string', 'max:1000'],
            ])->validate();
        } elseif ($key === 'profile.organization') {
            validator(['value' => $value], [
                'value' => ['present', 'array', 'max:100'],
                'value.*.id' => ['required', 'string', 'max:80', 'distinct'],
                'value.*.name' => ['required', 'string', 'max:200'],
                'value.*.position' => ['required', 'string', 'max:200'],
                'value.*.parent_id' => ['nullable', 'string', 'max:80'],
                'value.*.sort_order' => ['nullable', 'integer', 'min:0'],
                'value.*.photo_path' => ['nullable', 'string', 'max:1024'],
                'value.*.is_active' => ['sometimes', 'boolean'],
            ])->validate();

            $members = $value;
            $parents = collect($members)->keyBy('id')->map(fn ($member) => $member['parent_id'] ?? null)->all();
            foreach ($parents as $memberId => $parentId) {
                $visited = [$memberId => true];
                while ($parentId) {
                    if (!array_key_exists($parentId, $parents)) {
                        abort(422, 'Atasan langsung harus merujuk anggota organisasi yang tersedia.');
                    }
                    if (isset($visited[$parentId])) {
                        abort(422, 'Hubungan atasan organisasi tidak boleh membentuk siklus.');
                    }
                    $visited[$parentId] = true;
                    $parentId = $parents[$parentId] ?? null;
                }
            }
        } elseif ($key === 'permit.boundary_layer_id') {
            validator(['value' => $value], ['value' => ['nullable', 'uuid', 'exists:spatial_layers,id']])->validate();
            if ($value !== null) {
                $layer = SpatialLayer::query()->findOrFail($value);
                abort_unless($layer->is_active && str_contains(strtolower((string) $layer->geometry_type), 'polygon'), 422, 'Layer batas wilayah harus berupa Polygon atau MultiPolygon.');
            }
        } elseif ($key === 'contact.social') {
            validator(['value' => $value], [
                'value' => ['required', 'array'],
                'value.instagram' => ['nullable', 'string', 'url', 'max:500'],
                'value.tiktok' => ['nullable', 'string', 'url', 'max:500'],
            ])->validate();
        } elseif ($key === 'service.guides') {
            validator(['value' => $value], [
                'value' => ['present', 'array', 'max:50'],
                'value.*.id' => ['required', 'string', 'max:80', 'distinct'],
                'value.*.title' => ['required', 'string', 'max:200'],
                'value.*.description' => ['required', 'string', 'max:3000'],
                'value.*.steps' => ['nullable', 'array', 'max:30'],
                'value.*.steps.*' => ['string', 'max:1000'],
                'value.*.type' => ['required', 'in:webgis-rtrw,webgis-rdtr,shp,non-shp'],
                'value.*.enabled' => ['sometimes', 'boolean'],
            ])->validate();
        }

        $group = Str::before($key, '.');
        $setting = SystemSetting::updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'group' => $group, 'is_public' => $isPublic]
        );

        return ApiResponse::success('Pengaturan situs berhasil disimpan.', $setting);
    }

    public function uploadLogo(Request $request)
    {
        $request->validate([
            'logo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $oldSetting = SystemSetting::query()->where('key', 'branding.logo')->first();
        $oldPath = $oldSetting?->value['path'] ?? null;
        $path = $request->file('logo')->store('branding', 'public');
        $url = Storage::disk('public')->url($path);
        $setting = SystemSetting::updateOrCreate(
            ['key' => 'branding.logo'],
            [
                'value' => ['path' => $path, 'url' => $url],
                'group' => 'branding',
                'is_public' => true,
            ]
        );

        if ($oldPath) {
            Storage::disk('public')->delete($oldPath);
        }

        return ApiResponse::success('Logo SIMTARU berhasil diperbarui.', $setting);
    }

    public function removeLogo()
    {
        $setting = SystemSetting::query()->where('key', 'branding.logo')->first();

        if ($setting) {
            $path = $setting->value['path'] ?? null;

            if ($path) {
                Storage::disk('public')->delete($path);
            }

            $setting->value = ['url' => null];
            $setting->save();
        }

        return ApiResponse::success('Logo SIMTARU berhasil dikembalikan ke logo bawaan.', [
            'url' => null,
        ]);
    }

    public function uploadOrganizationPhoto(Request $request, string $memberId)
    {
        $request->validate(['photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120']]);
        $setting = SystemSetting::query()->where('key', 'profile.organization')->first();
        $members = $setting?->value ?? [];
        $index = collect($members)->search(fn ($member) => ($member['id'] ?? null) === $memberId);
        abort_if($index === false, 404, 'Anggota organisasi tidak ditemukan.');

        $path = $request->file('photo')->store('organization', 'public');
        $old = $members[$index]['photo_path'] ?? null;
        $members[$index]['photo_path'] = $path;
        $members[$index]['photo_url'] = Storage::disk('public')->url($path);
        $setting->value = $members;
        $setting->save();
        if ($old) Storage::disk('public')->delete($old);

        return ApiResponse::success('Foto anggota organisasi berhasil diperbarui.', $members[$index]);
    }
}
