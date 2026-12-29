<?php

namespace App\Http\Requests\Koneksa;

use App\Models\BusinessCategory;
use App\Models\User;
use App\Rules\ProfileImageUrl;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrgProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'published' => ['sometimes', 'boolean'],
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'category' => ['bail', 'required', 'string', 'max:100',
                Rule::when($this->user()?->role === User::ROLE_UMKM, [Rule::exists(BusinessCategory::class, 'name')]),
            ],
            'city' => ['required', 'string', 'min:3', 'max:60'],
            'address' => ['nullable', 'string', 'max:200'],
            'description' => ['required', 'string', 'min:20', 'max:1500'],
            'contactPhone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9]{8,20}$/D'],
            'logoUrl' => ['bail', 'nullable', 'string', 'max:500', new ProfileImageUrl],
            'productionCapacity' => ['nullable', 'string', 'max:100'],
            'foundedYear' => ['nullable', 'integer', 'min:1950', 'max:'.now()->year],
            'partnerKind' => [Rule::requiredIf($this->user()?->role === 'mitra'), 'nullable', Rule::in(['distributor', 'ritel', 'investor', 'penyedia_layanan'])],
            'supportTypes' => ['array'],
            'supportTypes.*' => [Rule::in(['distribusi', 'reseller', 'private_label', 'pendanaan', 'pendampingan', 'lainnya'])],
            'supportOffered' => ['nullable', 'string', 'max:600'],
            // FR-22.1: UMKM memilih indikator performa yang boleh tampil di publik.
            'performance' => ['nullable', 'array'],
            'performance.showStats' => ['boolean'],
            'performance.showSales' => ['boolean'],
            'performance.showProducts' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category.exists' => 'Pilih kategori usaha yang tersedia.',
            'contactPhone.regex' => 'Telepon harus berisi 8–20 digit angka, dengan awalan + jika menggunakan kode negara.',
            'foundedYear.max' => 'Tahun berdiri tidak boleh melebihi tahun berjalan ('.now()->year.').',
            'foundedYear.min' => 'Tahun berdiri minimal 1950.',
            'partnerKind.required' => 'Pilih jenis organisasi Mitra.',
            'description.min' => 'Deskripsi minimal 20 karakter',
        ];
    }
}
