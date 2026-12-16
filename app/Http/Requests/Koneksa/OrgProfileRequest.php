<?php

namespace App\Http\Requests\Koneksa;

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
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'category' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'min:3', 'max:60'],
            'address' => ['nullable', 'string', 'max:200'],
            'description' => ['required', 'string', 'min:20', 'max:1500'],
            'contactPhone' => ['nullable', 'string', 'max:30'],
            'logoUrl' => ['nullable', 'string', 'max:500', 'regex:/^(https:\/\/|\/storage\/)/'],
            'productionCapacity' => ['nullable', 'string', 'max:100'],
            'foundedYear' => ['nullable', 'integer', 'min:1950', 'max:2100'],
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
            'logoUrl.regex' => 'URL gambar harus diawali https:// atau berasal dari unggahan',
            'partnerKind.required' => 'Pilih jenis organisasi Mitra.',
            'description.min' => 'Deskripsi minimal 20 karakter',
        ];
    }
}
