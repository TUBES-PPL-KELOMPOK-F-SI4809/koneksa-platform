<?php

namespace App\Http\Requests\Program;

use App\Models\ProgramApplication;
use Illuminate\Support\Facades\Gate;

class RespondProgramInvitationRequest extends ProgramDecisionRequest
{
    public function authorize(): bool
    {
        /** @var ProgramApplication $application */
        $application = $this->route('application');

        return Gate::allows('respondVip', $application);
    }

    protected function allowedStatuses(): array
    {
        return [ProgramApplication::STATUS_CONFIRMED, ProgramApplication::STATUS_REJECTED];
    }

    protected function noteField(): string
    {
        return 'response_note';
    }

    protected function noteLabel(): string
    {
        return 'Catatan respon';
    }

    protected function requiredStatusMessage(): string
    {
        return 'Keputusan kehadiran wajib dipilih.';
    }

    protected function invalidStatusMessage(): string
    {
        return 'Keputusan kehadiran harus berupa konfirmasi atau penolakan.';
    }
}
