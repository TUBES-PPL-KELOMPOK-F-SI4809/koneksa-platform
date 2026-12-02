<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BusinessDirectoryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:150'],
            'category_id' => ['nullable', 'integer', Rule::exists('business_categories', 'id')],
            'need' => ['nullable', Rule::in(['distribusi', 'modal', 'produksi', 'pasar'])],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'search.string' => 'Pencarian nama usaha harus berupa teks.',
            'search.max' => 'Pencarian nama usaha maksimal 150 karakter.',
            'category_id.integer' => 'Kategori usaha tidak valid.',
            'category_id.exists' => 'Kategori usaha tidak tersedia.',
            'need.in' => 'Pilih kebutuhan distribusi, modal, produksi, atau pasar.',
            'page.integer' => 'Nomor halaman harus berupa bilangan bulat.',
            'page.min' => 'Nomor halaman minimal 1.',
        ];
    }
}
