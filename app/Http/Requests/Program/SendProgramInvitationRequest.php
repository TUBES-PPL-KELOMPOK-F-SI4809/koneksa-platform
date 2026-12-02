<?php

namespace App\Http\Requests\Program;

use App\Models\Program;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SendProgramInvitationRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Program $program */
        $program = $this->route('program');

        return Gate::allows('update', $program);
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('invitation_note') && is_string($this->input('invitation_note'))) {
            $trimmed = trim($this->input('invitation_note'));
            $this->merge([
                'invitation_note' => $trimmed === '' ? null : $trimmed,
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'participant_type' => ['required', 'string', Rule::in([User::ROLE_UMKM, User::ROLE_MITRA])],
            'organization_id' => ['required', 'integer', 'min:1'],
            'invitation_note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'participant_type.required' => 'Jenis peserta wajib dipilih.',
            'participant_type.in' => 'Jenis peserta harus UMKM atau Mitra Industri.',
            'organization_id.required' => 'Organisasi penerima undangan wajib dipilih.',
            'organization_id.integer' => 'Organisasi penerima undangan tidak valid.',
            'invitation_note.max' => 'Pesan undangan maksimal 2.000 karakter.',
        ];
    }
}
