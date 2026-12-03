<?php

namespace App\Http\Requests\Partnership;

use App\Models\CollaborationProposal;
use App\Models\CollaborationUpdate;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreCollaborationUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $proposal = $this->route('proposal');

        return $user !== null
            && $proposal instanceof CollaborationProposal
            && $user->can('create', [CollaborationUpdate::class, $proposal]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'activity_title' => ['required', 'string', 'min:5', 'max:200'],
            'progress_note' => ['required', 'string', 'min:10', 'max:5000'],
            'progress_percentage' => ['required', 'integer', 'min:0', 'max:100'],
            'attachment_path' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'activity_title.required' => 'Judul aktivitas perkembangan wajib diisi.',
            'activity_title.min' => 'Judul aktivitas minimal 5 karakter.',
            'activity_title.max' => 'Judul aktivitas maksimal 200 karakter.',
            'progress_note.required' => 'Catatan perkembangan progres wajib diisi.',
            'progress_note.min' => 'Catatan perkembangan minimal 10 karakter.',
            'progress_note.max' => 'Catatan perkembangan maksimal 5000 karakter.',
            'progress_percentage.required' => 'Persentase progres wajib diisi.',
            'progress_percentage.integer' => 'Persentase progres harus berupa angka bulat.',
            'progress_percentage.min' => 'Persentase progres minimal 0%.',
            'progress_percentage.max' => 'Persentase progres maksimal 100%.',
            'attachment_path.max' => 'Tautan atau referensi lampiran maksimal 255 karakter.',
        ];
    }
}
