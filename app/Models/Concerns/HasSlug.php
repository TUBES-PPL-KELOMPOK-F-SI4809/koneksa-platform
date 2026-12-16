<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/**
 * Slug unik untuk URL profil publik (/umkm/{slug}) yang diisi otomatis dari nama.
 */
trait HasSlug
{
    public static function bootHasSlug(): void
    {
        static::saving(function ($model): void {
            if (! $model->slug || $model->isDirty($model->slugSourceColumn())) {
                $model->slug = $model->uniqueSlug($model->slugSource());
            }
        });
    }

    protected function slugSourceColumn(): string
    {
        return 'name';
    }

    protected function slugSource(): string
    {
        return (string) $this->getAttribute($this->slugSourceColumn());
    }

    private function uniqueSlug(string $source): string
    {
        $base = Str::slug($source) ?: 'organisasi';
        // Hindari bentrok dengan segmen rute modul UMKM (/umkm/inventory, dst).
        if (in_array($base, ['dashboard', 'inventory', 'sales', 'products', 'offerings', 'verification', 'business'], true)) {
            $base .= '-usaha';
        }
        $slug = $base;
        $i = 2;

        while (static::query()->where('slug', $slug)->whereKeyNot($this->getKey())->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
