<?php

namespace App\Http\Requests\Program;

use App\Models\ProgramApplication;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StoreProgramApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('apply', ProgramApplication::class);
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('application_note') && is_string($this->input('application_note'))) {
            $trimmed = trim($this->input('application_note'));
            $this->merge([
                'application_note' => $trimmed === '' ? null : $trimmed,
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'application_note' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'application_note.string' => 'Catatan pendaftaran harus berupa teks.',
            'application_note.max' => 'Catatan pendaftaran maksimal 5.000 karakter.',
        ];
    }
}
