<?php

namespace App\Http\Requests\Koneksa;

use Illuminate\Foundation\Http\FormRequest;

class AgreementRequest extends FormRequest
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
            'summary' => ['required', 'string', 'min:10', 'max:1000'],
            'scope' => ['required', 'string', 'min:10', 'max:2000'],
            'targets' => ['required', 'string', 'min:5', 'max:1000'],
            'startDate' => ['required', 'date_format:Y-m-d'],
            'endDate' => ['required', 'date_format:Y-m-d', 'after:startDate'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['endDate.after' => 'Tanggal selesai harus setelah tanggal mulai'];
    }
}
