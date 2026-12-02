<?php

namespace App\Http\Requests\Partnership;

use App\Models\CollaborationProposal;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransitionPartnershipStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $proposal = $this->route('proposal');

        return $user !== null
            && $proposal instanceof CollaborationProposal
            && $user->can('managePartnership', $proposal);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'target_status' => [
                'required',
                'string',
                Rule::in([
                    CollaborationProposal::STATUS_ONGOING,
                    CollaborationProposal::STATUS_COMPLETED,
                    CollaborationProposal::STATUS_TERMINATED,
                ]),
            ],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'target_status.required' => 'Status tujuan kemitraan wajib dipilih.',
            'target_status.in' => 'Status tujuan kemitraan tidak valid.',
            'note.max' => 'Catatan perubahan status maksimal 1000 karakter.',
        ];
    }
}
