<?php

namespace App\Http\Requests\Koneksa;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SendProposalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'receiverOrgId' => ['required', 'string', 'max:20'],
            'needId' => ['nullable', 'integer'],
            // FR-18.2: minat kolaborasi dari katalog solusi digital Mitra.
            'digitalOfferingId' => ['nullable', 'integer'],
            'type' => ['required', Rule::in(['distribusi', 'reseller', 'private_label', 'pendanaan', 'pendampingan', 'lainnya'])],
            'title' => ['required', 'string', 'min:5', 'max:140'],
            'message' => ['required', 'string', 'min:20', 'max:3000'],
            'region' => ['nullable', 'string', 'max:120'],
            'volume' => ['nullable', 'string', 'max:160'],
            'pricingTerms' => ['nullable', 'string', 'max:300'],
            'durationMonths' => ['nullable', 'integer', 'min:1', 'max:120'],
            'targetStart' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['targetStart.after_or_equal' => 'Target mulai tidak boleh tanggal yang sudah lewat'];
    }
}
