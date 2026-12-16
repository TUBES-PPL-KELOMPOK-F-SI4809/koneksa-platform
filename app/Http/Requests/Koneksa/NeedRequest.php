<?php

namespace App\Http\Requests\Koneksa;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class NeedRequest extends FormRequest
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
            'type' => ['required', Rule::in(['distribusi', 'reseller', 'private_label', 'pendanaan', 'pendampingan', 'lainnya'])],
            'title' => ['required', 'string', 'min:5', 'max:120'],
            'description' => ['required', 'string', 'min:10', 'max:1500'],
            'volume' => ['nullable', 'string', 'max:160'],
            'region' => ['nullable', 'string', 'max:120'],
            'budget' => ['nullable', 'string', 'max:120'],
            'deadline' => ['nullable', 'date_format:Y-m-d'],
        ];
    }
}
