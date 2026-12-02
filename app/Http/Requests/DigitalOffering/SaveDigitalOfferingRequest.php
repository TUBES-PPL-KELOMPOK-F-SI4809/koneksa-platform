<?php

namespace App\Http\Requests\DigitalOffering;

use App\Models\DigitalOffering;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SaveDigitalOfferingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user) {
            return false;
        }

        $offering = $this->route('digitalOffering');
        if ($offering instanceof DigitalOffering) {
            return $user->can('update', $offering);
        }

        return $user->can('create', DigitalOffering::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:5', 'max:200'],
            'description' => ['required', 'string', 'min:15', 'max:5000'],
            'publish_now' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul penawaran solusi digital wajib diisi.',
            'title.min' => 'Judul penawaran minimal 5 karakter.',
            'title.max' => 'Judul penawaran maksimal 200 karakter.',
            'description.required' => 'Deskripsi solusi atau layanan pendampingan wajib diisi.',
            'description.min' => 'Deskripsi solusi minimal 15 karakter.',
            'description.max' => 'Deskripsi solusi maksimal 5000 karakter.',
        ];
    }
}
