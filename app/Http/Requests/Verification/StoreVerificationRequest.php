<?php

namespace App\Http\Requests\Verification;

use Illuminate\Foundation\Http\FormRequest;

class StoreVerificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isUmkm() === true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'nib' => ['required', 'string', 'min:6', 'max:50'],
            'npwp' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nib.required' => 'Nomor Induk Berusaha (NIB) wajib diisi.',
            'nib.min' => 'Nomor Induk Berusaha (NIB) minimal 6 karakter.',
            'attachment.mimes' => 'Lampiran harus berupa berkas PDF, JPG, atau PNG.',
            'attachment.max' => 'Ukuran lampiran maksimal 2 MB.',
        ];
    }
}
