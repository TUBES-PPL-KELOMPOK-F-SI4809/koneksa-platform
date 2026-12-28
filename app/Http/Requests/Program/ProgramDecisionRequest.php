<?php

namespace App\Http\Requests\Program;

use App\Models\Program;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

abstract class ProgramDecisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Program $program */
        $program = $this->route('program');

        return Gate::allows('update', $program);
    }

    protected function prepareForValidation(): void
    {
        $noteField = $this->noteField();

        if ($this->has($noteField) && is_string($this->input($noteField))) {
            $trimmed = trim($this->input($noteField));
            $this->merge([
                $noteField => $trimmed === '' ? null : $trimmed,
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in($this->allowedStatuses())],
            $this->noteField() => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $noteField = $this->noteField();
        $noteLabel = $this->noteLabel();

        return [
            'status.required' => $this->requiredStatusMessage(),
            'status.in' => $this->invalidStatusMessage(),
            "{$noteField}.string" => "{$noteLabel} harus berupa teks.",
            "{$noteField}.max" => "{$noteLabel} maksimal 2.000 karakter.",
        ];
    }

    /**
     * @return list<string>
     */
    abstract protected function allowedStatuses(): array;

    abstract protected function requiredStatusMessage(): string;

    abstract protected function invalidStatusMessage(): string;

    protected function noteField(): string
    {
        return 'review_note';
    }

    protected function noteLabel(): string
    {
        return 'Catatan seleksi';
    }
}
