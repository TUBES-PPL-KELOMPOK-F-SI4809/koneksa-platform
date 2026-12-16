<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CooperationTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = now();

        $types = [
            ['id' => 1, 'name' => 'Permodalan & Pembiayaan Usaha', 'slug' => 'pendanaan'],
            ['id' => 2, 'name' => 'Pelatihan, Workshop & Mentoring', 'slug' => 'pendampingan'],
            ['id' => 3, 'name' => 'Digitalisasi & Adopsi Teknologi', 'slug' => 'lainnya'],
            ['id' => 4, 'name' => 'Akses Pasar, Distribusi & Ekspor', 'slug' => 'distribusi'],
            ['id' => 5, 'name' => 'Pasokan & Pengadaan Bahan Baku', 'slug' => null],
            ['id' => 6, 'name' => 'Fasilitasi Sertifikasi & Legalitas', 'slug' => null],
            // Jenis kerja sama referensi yang belum punya padanan.
            ['id' => 7, 'name' => 'Reseller', 'slug' => 'reseller'],
            ['id' => 8, 'name' => 'Private Label', 'slug' => 'private_label'],
        ];

        foreach ($types as $type) {
            DB::table('cooperation_types')->updateOrInsert(['id' => $type['id']], [...$type, 'created_at' => $now, 'updated_at' => $now]);
        }
    }
}
