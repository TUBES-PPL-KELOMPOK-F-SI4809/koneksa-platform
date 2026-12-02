<?php

namespace App\Http\Requests\Partnership;

use App\Models\CollaborationProposal;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RespondPartnershipTransitionRequest extends FormRequest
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
            'decision' => ['required', 'string', Rule::in(['approve', 'reject', 'cancel'])],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'decision.required' => 'Keputusan konfirmasi wajib dipilih.',
            'decision.in' => 'Keputusan konfirmasi tidak valid.',
            'note.max' => 'Catatan tanggapan maksimal 1000 karakter.',
        ];
    }
}
