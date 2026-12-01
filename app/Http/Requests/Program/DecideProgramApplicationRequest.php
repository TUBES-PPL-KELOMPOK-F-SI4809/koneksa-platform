<?php

namespace App\Http\Requests\Program;

use App\Models\Program;
use App\Models\ProgramApplication;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class DecideProgramApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Program $program */
        $program = $this->route('program');

        return Gate::allows('update', $program);
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('review_note') && is_string($this->input('review_note'))) {
            $trimmed = trim($this->input('review_note'));
            $this->merge([
                'review_note' => $trimmed === '' ? null : $trimmed,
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
                Rule::in([ProgramApplication::STATUS_ACCEPTED, ProgramApplication::STATUS_REJECTED]),
            ],
            'review_note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Keputusan seleksi wajib dipilih.',
            'status.in' => 'Keputusan seleksi harus berupa diterima atau ditolak.',
            'review_note.string' => 'Catatan seleksi harus berupa teks.',
            'review_note.max' => 'Catatan seleksi maksimal 2.000 karakter.',
        ];
    }
}
