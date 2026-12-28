<?php

namespace App\Http\Requests\Program;

use App\Models\ProgramApplication;

class BulkDecideProgramApplicationsRequest extends ProgramDecisionRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'application_ids' => ['required', 'array', 'min:1', 'max:100'],
            'application_ids.*' => ['integer', 'distinct'],
            ...parent::rules(),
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
            ...parent::messages(),
        ];
    }

    protected function allowedStatuses(): array
    {
        return [ProgramApplication::STATUS_ACCEPTED, ProgramApplication::STATUS_REJECTED];
    }

    protected function requiredStatusMessage(): string
    {
        return 'Keputusan seleksi massal wajib dipilih.';
    }

    protected function invalidStatusMessage(): string
    {
        return 'Keputusan seleksi hanya boleh menerima atau menolak pendaftar.';
    }
}
