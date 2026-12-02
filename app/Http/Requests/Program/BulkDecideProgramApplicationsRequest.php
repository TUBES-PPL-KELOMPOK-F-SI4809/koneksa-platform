<?php

namespace App\Http\Requests\Program;

use App\Models\Program;
use App\Models\ProgramApplication;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class BulkDecideProgramApplicationsRequest extends FormRequest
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
            'application_ids' => ['required', 'array', 'min:1', 'max:100'],
            'application_ids.*' => ['integer', 'distinct'],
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
            'application_ids.required' => 'Pilih minimal satu pendaftar untuk aksi massal.',
            'application_ids.min' => 'Pilih minimal satu pendaftar untuk aksi massal.',
            'status.required' => 'Keputusan seleksi massal wajib dipilih.',
            'status.in' => 'Keputusan seleksi hanya boleh menerima atau menolak pendaftar.',
            'review_note.max' => 'Catatan seleksi maksimal 2.000 karakter.',
        ];
    }
}
