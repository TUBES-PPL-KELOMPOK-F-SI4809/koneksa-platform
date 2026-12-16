<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Mengisi slug jenis kerja sama agar alur proposal/kebutuhan (referensi koneksa-app) dapat
 * memetakan tipe berdasarkan slug. Baris lama dipetakan berdasarkan nama.
 */
return new class extends Migration
{
    /** @var array<string, array{name: string, match: array<int, string>}> */
    private array $types = [
        'pendanaan' => ['name' => 'Pendanaan', 'match' => ['%modal%', '%biaya%', '%dana%']],
        'pendampingan' => ['name' => 'Pendampingan', 'match' => ['%latih%', '%mentor%', '%damping%']],
        'distribusi' => ['name' => 'Distribusi', 'match' => ['%distribusi%', '%pasar%']],
        'reseller' => ['name' => 'Reseller', 'match' => ['%reseller%']],
        'private_label' => ['name' => 'Private label', 'match' => ['%private%']],
        'lainnya' => ['name' => 'Lainnya', 'match' => ['%digital%', '%lain%']],
    ];

    public function up(): void
    {
        foreach ($this->types as $slug => $def) {
            if (DB::table('cooperation_types')->where('slug', $slug)->exists()) {
                continue;
            }
            $id = DB::table('cooperation_types')->whereNull('slug')
                ->where(function ($q) use ($def) {
                    foreach ($def['match'] as $pattern) {
                        $q->orWhere('name', 'like', $pattern);
                    }
                })
                ->orderBy('id')->value('id');

            // Tipe tanpa padanan dibuat saat dibutuhkan oleh CooperationType::idForSlug().
            if ($id) {
                DB::table('cooperation_types')->where('id', $id)->update(['slug' => $slug]);
            }
        }
    }

    public function down(): void
    {
        DB::table('cooperation_types')->whereIn('slug', array_keys($this->types))->update(['slug' => null]);
    }
};
