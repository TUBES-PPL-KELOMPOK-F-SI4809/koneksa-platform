<?php

namespace App\Http\Requests\Program;

use App\Models\ProgramApplication;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class RespondProgramInvitationRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var ProgramApplication $application */
        $application = $this->route('application');

        return Gate::allows('respondVip', $application);
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('response_note') && is_string($this->input('response_note'))) {
            $trimmed = trim($this->input('response_note'));
            $this->merge([
                'response_note' => $trimmed === '' ? null : $trimmed,
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => [
                'required',
                'string',
                Rule::in([ProgramApplication::STATUS_CONFIRMED, ProgramApplication::STATUS_REJECTED]),
            ],
            'response_note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Keputusan kehadiran wajib dipilih.',
            'status.in' => 'Keputusan kehadiran harus berupa konfirmasi atau penolakan.',
            'response_note.max' => 'Catatan respon maksimal 2.000 karakter.',
        ];
    }
}
