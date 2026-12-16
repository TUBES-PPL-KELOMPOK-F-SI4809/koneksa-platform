<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug'])]
class CooperationType extends Model
{
    use HasFactory;

    public const LABELS = [
        'distribusi' => 'Distribusi',
        'reseller' => 'Reseller',
        'private_label' => 'Private Label',
        'pendanaan' => 'Pendanaan',
        'pendampingan' => 'Pendampingan',
        'lainnya' => 'Lainnya',
    ];

    /** ID jenis kerja sama untuk slug referensi; dibuat bila belum ada (kolom FK wajib terisi). */
    public static function idForSlug(string $slug): int
    {
        $existing = static::query()->where('slug', $slug)->value('id');
        if ($existing) {
            return (int) $existing;
        }
        $name = self::LABELS[$slug] ?? ucfirst($slug);
        // Nama bersifat unik: pakai baris bernama sama bila ada, lalu beri slug.
        $type = static::query()->where('name', $name)->whereNull('slug')->first()
            ?? new static(['name' => $name]);
        $type->slug = $slug;
        $type->save();

        return (int) $type->id;
    }

    public function proposals(): HasMany
    {
        return $this->hasMany(CollaborationProposal::class);
    }
}
