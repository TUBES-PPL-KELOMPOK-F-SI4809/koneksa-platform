<?php

namespace App\Http\Requests\Verification;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DecideVerificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isPemda() === true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', 'string', Rule::in(['approved', 'rejected'])],
            'review_note' => ['nullable', 'required_if:decision,rejected', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'decision.in' => 'Keputusan verifikasi harus berupa approved atau rejected.',
            'review_note.required_if' => 'Alasan pemeriksaan wajib diisi jika pengajuan ditolak.',
        ];
    }
}
