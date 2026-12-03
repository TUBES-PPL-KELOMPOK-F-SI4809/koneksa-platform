<?php

namespace App\Http\Requests;

use App\Models\CollaborationProposal;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreCollaborationAgreementRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user || ! $user->isEnabled()) {
            return false;
        }

        $collaborationRoute = $this->route('collaboration');
        $proposalId = $this->input('collaboration_proposal_id')
            ?? $this->route('proposal')?->id
            ?? ($collaborationRoute ? $collaborationRoute->collaboration_proposal_id : null);
        if ($proposalId) {
            $proposal = CollaborationProposal::find($proposalId);
            if ($proposal) {
                // Hanya partisipan (pemilik UMKM atau Mitra) yang dapat mencatat kesepakatan
                if (! $proposal->isParticipant($user) && ! $user->isAdmin()) {
                    return false;
                }

                // Proposal harus sudah berstatus accepted atau ongoing
                if (! in_array($proposal->status, [CollaborationProposal::STATUS_ACCEPTED, CollaborationProposal::STATUS_ONGOING])) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'collaboration_proposal_id' => [
                ($this->route('proposal') || $this->route('collaboration')) ? 'nullable' : 'required',
                'integer',
                'exists:collaboration_proposals,id',
            ],
            'cooperation_type_id' => ['nullable', 'integer', 'exists:cooperation_types,id'],
            'agreement_summary' => ['required', 'string', 'min:10', 'max:10000'],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'target_kpi' => ['required_without:target_goals', 'nullable', 'string', 'max:10000'],
            'target_goals' => ['nullable', 'string', 'max:10000'],
        ];
    }

    /**
     * Custom validation error messages.
     */
    public function messages(): array
    {
        return [
            'collaboration_proposal_id.required' => 'Proposal kolaborasi wajib dipilih.',
            'collaboration_proposal_id.exists' => 'Proposal kolaborasi tidak ditemukan.',
            'agreement_summary.required' => 'Ringkasan klausul kesepakatan kerja sama wajib diisi.',
            'agreement_summary.min' => 'Ringkasan kesepakatan minimal 10 karakter.',
            'period_start.required' => 'Tanggal mulai periode kemitraan wajib diisi.',
            'period_start.date' => 'Format tanggal mulai periode tidak valid.',
            'period_end.required' => 'Tanggal akhir periode kemitraan wajib diisi.',
            'period_end.date' => 'Format tanggal akhir periode tidak valid.',
            'period_end.after_or_equal' => 'Tanggal akhir periode harus sama atau setelah tanggal mulai.',
            'target_kpi.required_without' => 'Target kolaborasi atau target KPI kemitraan wajib diisi.',
        ];
    }
}
