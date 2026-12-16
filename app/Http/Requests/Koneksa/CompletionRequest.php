<?php

namespace App\Http\Requests\Koneksa;

use App\Models\CollaborationResult;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CompletionRequest extends FormRequest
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
            'summary' => ['required', 'string', 'min:10', 'max:1000'],
            'realization' => ['required', 'string', 'min:5', 'max:1500'],
            'declaredValueIdr' => ['required', 'integer', 'min:0', 'max:1000000000000'],
            // FR-30.1: capaian target dicatat bersama hasil agar Pemda bisa merekap evaluasi.
            'achievementStatus' => ['required', Rule::in(CollaborationResult::ACHIEVEMENT_STATUSES)],
            'achievementPercentage' => ['nullable', 'integer', 'min:0', 'max:100'],
        ];
    }
}
