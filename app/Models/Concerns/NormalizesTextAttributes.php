<?php

namespace App\Models\Concerns;

use App\Support\TextNormalizer;

/**
 * Trait otomatis untuk menyeragamkan kapitalisasi kolom teks pada model Eloquent saat saving:
 * - property $titleCaseAttributes    : array nama kolom yang diformat Title Case (Awal Kata Kapital).
 * - property $sentenceCaseAttributes : array nama kolom yang diformat Sentence Case (Awal Kalimat Kapital).
 */
trait NormalizesTextAttributes
{
    public static function bootNormalizesTextAttributes(): void
    {
        static::saving(function ($model): void {
            $model->normalizeTextAttributes();
        });
    }

    /**
     * Terapkan normalisasi teks ke atribut yang terdaftar pada model ini.
     * Mengembalikan true jika ada nilai atribut yang berubah.
     */
    public function normalizeTextAttributes(): bool
    {
        $changed = false;

        foreach ($this->getTitleCaseAttributes() as $attribute) {
            if (!array_key_exists($attribute, $this->attributes)) {
                continue;
            }
            $raw = $this->attributes[$attribute];
            if (!is_string($raw) || trim($raw) === '') {
                continue;
            }
            $normalized = TextNormalizer::titleCase($raw);
            if ($normalized !== $raw) {
                $this->attributes[$attribute] = $normalized;
                $changed = true;
            }
        }

        foreach ($this->getSentenceCaseAttributes() as $attribute) {
            if (!array_key_exists($attribute, $this->attributes)) {
                continue;
            }
            $raw = $this->attributes[$attribute];
            if (!is_string($raw) || trim($raw) === '') {
                continue;
            }
            $normalized = TextNormalizer::sentenceCase($raw);
            if ($normalized !== $raw) {
                $this->attributes[$attribute] = $normalized;
                $changed = true;
            }
        }

        return $changed;
    }

    /**
     * @return array<int, string>
     */
    public function getTitleCaseAttributes(): array
    {
        return property_exists($this, 'titleCaseAttributes') ? $this->titleCaseAttributes : [];
    }

    /**
     * @return array<int, string>
     */
    public function getSentenceCaseAttributes(): array
    {
        return property_exists($this, 'sentenceCaseAttributes') ? $this->sentenceCaseAttributes : [];
    }
}
