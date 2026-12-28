<?php

namespace App\Http\Requests\Program;

use App\Models\ProgramApplication;

class DecideProgramApplicationRequest extends ProgramDecisionRequest
{
    protected function allowedStatuses(): array
    {
        return [ProgramApplication::STATUS_ACCEPTED, ProgramApplication::STATUS_REJECTED];
    }

    protected function requiredStatusMessage(): string
    {
        return 'Keputusan seleksi wajib dipilih.';
    }

    protected function invalidStatusMessage(): string
    {
        return 'Keputusan seleksi harus berupa diterima atau ditolak.';
    }
}
