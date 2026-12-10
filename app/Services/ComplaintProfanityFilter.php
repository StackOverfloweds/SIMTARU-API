<?php

namespace App\Services;

use App\Models\ComplaintWordFilter;

class ComplaintProfanityFilter
{

    
    public function normalize(string $value): string
    {
        $value = mb_strtolower($value, 'UTF-8');

        // Normalisasi karakter yang umum digunakan untuk menyamarkan kata.
        $value = strtr($value, [
            '0' => 'o',
            '1' => 'i',
            '2' => 'e',
            '3' => 'e',
            '4' => 'a',
            '5' => 's',
            '7' => 't',
            '@' => 'a',
            '$' => 's',
            '!' => 'i',
            '|' => 'i',
            '€' => 'e',
        ]);

        // Hilangkan simbol, spasi, dan tanda baca.
        $value = preg_replace('/[^\p{L}\p{N}]+/u', '', $value) ?? '';

        // Kurangi huruf berulang berlebihan:
        // gooooblok -> gooblok
        $value = preg_replace('/(\p{L})\1{2,}/u', '$1$1', $value) ?? $value;

        return $value;
    }

    public function matches(string $message): array
    {
        $normalizedMessage = $this->normalize($message);

        if ($normalizedMessage === '') {
            return [];
        }

        $filters = ComplaintWordFilter::query()
            ->where('is_active', true)
            ->whereNotNull('normalized_word')
            ->get(['word', 'normalized_word']);

        $matched = [];

        foreach ($filters as $item) {
            $normalizedWord = $this->normalize($item->normalized_word);

            if (
                $normalizedWord !== '' &&
                str_contains($normalizedMessage, $normalizedWord)
            ) {
                $matched[] = $item->word;
            }
        }

        return array_values(array_unique($matched));
    }
}
