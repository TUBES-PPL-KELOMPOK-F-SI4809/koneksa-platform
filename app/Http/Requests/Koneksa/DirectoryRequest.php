<?php

namespace App\Http\Requests\Koneksa;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DirectoryRequest extends FormRequest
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
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'verified' => ['nullable', 'boolean'],
            'needType' => ['nullable', Rule::in(['distribusi', 'reseller', 'private_label', 'pendanaan', 'pendampingan', 'lainnya'])],
            'page' => ['nullable', 'integer', 'min:1', 'max:2147483647'],
        ];
    }
}
