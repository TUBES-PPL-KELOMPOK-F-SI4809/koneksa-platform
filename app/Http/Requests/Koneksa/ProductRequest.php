<?php

namespace App\Http\Requests\Koneksa;

use App\Rules\ProfileImageUrl;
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
            'priceIdr' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:1000000000'],
            'unit' => ['nullable', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:1000'],
            'imageUrl' => ['nullable', 'string', 'max:500', new ProfileImageUrl],
            'minOrderQty' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'wholesalePriceIdr' => ['nullable', 'integer', 'min:0', 'lte:priceIdr'],
            'netContent' => ['nullable', 'string', 'max:40'],
            'shelfLife' => ['nullable', 'string', 'max:40'],
            'leadTimeDays' => ['nullable', 'integer', 'min:0', 'max:365'],
            'variants' => ['sometimes', 'array', 'min:1', 'max:50'],
            'variants.*' => ['array:variant_key,selling_price,low_stock_threshold,sku,size,color'],
            'variants.*.variant_key' => ['required', 'string', 'max:100', 'distinct:ignore_case'],
            'variants.*.selling_price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:1000000000'],
            'variants.0.selling_price' => ['required_with:variants', 'numeric', 'decimal:0,2', 'min:0', 'max:1000000000', 'gte:priceIdr', 'lte:priceIdr'],
            'variants.*.low_stock_threshold' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'variants.*.sku' => ['nullable', 'string', 'max:100'],
            'variants.*.size' => ['nullable', 'string', 'max:50'],
            'variants.*.color' => ['nullable', 'string', 'max:50'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['wholesalePriceIdr.lte' => 'Harga grosir tidak boleh lebih tinggi dari harga eceran'];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'priceIdr' => 'harga', 'minOrderQty' => 'minimal order',
            'wholesalePriceIdr' => 'harga grosir', 'leadTimeDays' => 'lead time',
            'variants.*.variant_key' => 'nama varian',
            'variants.*.selling_price' => 'harga varian',
            'variants.*.low_stock_threshold' => 'ambang stok rendah',
        ];
    }
}
