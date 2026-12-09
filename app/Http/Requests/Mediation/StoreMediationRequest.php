<?php

namespace App\Http\Requests\Mediation;

use App\Models\CollaborationProposal;
use App\Models\MediationRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreMediationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $proposal = $this->route('proposal');

        return $user !== null
            && $proposal instanceof CollaborationProposal
            && $user->can('create', [MediationRequest::class, $proposal]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'issue_description' => ['required', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'issue_description.required' => 'Deskripsi kendala wajib diisi.',
            'issue_description.string' => 'Deskripsi kendala harus berupa teks.',
            'issue_description.max' => 'Deskripsi kendala maksimal 5.000 karakter.',
        ];
    }
}
