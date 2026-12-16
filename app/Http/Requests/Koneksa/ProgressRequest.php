<?php

namespace App\Http\Requests\Koneksa;

use Illuminate\Foundation\Http\FormRequest;

class ProgressRequest extends FormRequest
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
            'title' => ['required', 'string', 'min:3', 'max:120'],
            'note' => ['required', 'string', 'min:5', 'max:1500'],
            'progressPct' => ['required', 'integer', 'min:0', 'max:100'],
        ];
    }
}
