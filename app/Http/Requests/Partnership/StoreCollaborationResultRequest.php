<?php

namespace App\Http\Requests\Partnership;

use App\Models\CollaborationProposal;
use App\Models\CollaborationResult;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCollaborationResultRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $proposal = $this->route('proposal');

        return $user !== null
            && $proposal instanceof CollaborationProposal
            && $user->can('create', [CollaborationResult::class, $proposal]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'result_summary' => ['required', 'string', 'min:10', 'max:5000'],
            'activity_realization' => ['required', 'string', 'min:10', 'max:5000'],
            'target_achievement' => ['required', 'string', 'min:10', 'max:3000'],
            'achievement_status' => ['required', 'string', Rule::in(CollaborationResult::ACHIEVEMENT_STATUSES)],
            'achievement_percentage' => ['nullable', 'integer', 'min:0', 'max:100'],
            'evaluation_note' => ['nullable', 'string', 'max:3000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'result_summary.required' => 'Ringkasan hasil kolaborasi wajib diisi.',
            'result_summary.min' => 'Ringkasan hasil kolaborasi minimal 10 karakter.',
            'result_summary.max' => 'Ringkasan hasil kolaborasi maksimal 5000 karakter.',
            'activity_realization.required' => 'Realisasi kegiatan wajib diisi.',
            'activity_realization.min' => 'Realisasi kegiatan minimal 10 karakter.',
            'activity_realization.max' => 'Realisasi kegiatan maksimal 5000 karakter.',
            'target_achievement.required' => 'Pencapaian target kerja sama wajib diisi.',
            'target_achievement.min' => 'Pencapaian target minimal 10 karakter.',
            'target_achievement.max' => 'Pencapaian target maksimal 3000 karakter.',
            'achievement_status.required' => 'Status pencapaian target wajib dipilih.',
            'achievement_status.in' => 'Status pencapaian target tidak valid.',
            'achievement_percentage.integer' => 'Persentase capaian target harus berupa angka bulat.',
            'achievement_percentage.min' => 'Persentase capaian target minimal 0%.',
            'achievement_percentage.max' => 'Persentase capaian target maksimal 100%.',
            'evaluation_note.max' => 'Catatan evaluasi maksimal 3000 karakter.',
        ];
    }
}
