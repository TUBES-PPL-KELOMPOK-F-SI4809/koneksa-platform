<?php

namespace App\Http\Requests\Mediation;

use App\Models\MediationRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMediationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $mediationRequest = $this->route('mediationRequest');

        return $mediationRequest instanceof MediationRequest
            && $this->user() !== null
            && $this->user()->can('update', $mediationRequest);
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('follow_up_note') && is_string($this->input('follow_up_note'))) {
            $trimmed = trim($this->input('follow_up_note'));

            $this->merge([
                'follow_up_note' => $trimmed === '' ? null : $trimmed,
            ]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => [
                'required',
                'string',
                Rule::in([
                    MediationRequest::STATUS_IN_PROGRESS,
                    MediationRequest::STATUS_RESOLVED,
                    MediationRequest::STATUS_CLOSED,
                ]),
            ],
            'follow_up_note' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Status penanganan wajib dipilih.',
            'status.in' => 'Status penanganan tidak valid.',
            'follow_up_note.string' => 'Catatan tindak lanjut harus berupa teks.',
            'follow_up_note.max' => 'Catatan tindak lanjut maksimal 5.000 karakter.',
        ];
    }
}
