<?php

namespace Database\Seeders;

use App\Models\ComplaintWordFilter;
use App\Services\ComplaintProfanityFilter;
use Illuminate\Database\Seeder;

class ComplaintWordFilterSeeder extends Seeder
{
    public function run(): void
    {
        $normalizer = app(ComplaintProfanityFilter::class);
        // Starter dictionary. Admin can extend, deactivate, or remove terms via API.
        foreach (['anjing', 'bangsat', 'bajingan', 'brengsek', 'goblok', 'tolol', 'asu', 'kontol', 'memek', 'ngentot'] as $word) {
            ComplaintWordFilter::updateOrCreate(
                ['word' => $word],
                ['normalized_word' => $normalizer->normalize($word), 'is_active' => true]
            );
        }
    }
}
