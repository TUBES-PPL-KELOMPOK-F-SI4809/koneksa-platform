<?php

namespace App\Http\Requests\Koneksa;

use Illuminate\Foundation\Http\FormRequest;

class ProductRequest extends FormRequest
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
            'priceIdr' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'unit' => ['nullable', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:1000'],
            'imageUrl' => ['nullable', 'string', 'max:500', 'regex:/^(https:\/\/|\/storage\/)/'],
            'minOrderQty' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'wholesalePriceIdr' => ['nullable', 'integer', 'min:0', 'lte:priceIdr'],
            'netContent' => ['nullable', 'string', 'max:40'],
            'shelfLife' => ['nullable', 'string', 'max:40'],
            'leadTimeDays' => ['nullable', 'integer', 'min:0', 'max:365'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['wholesalePriceIdr.lte' => 'Harga grosir tidak boleh lebih tinggi dari harga eceran'];
    }
}
