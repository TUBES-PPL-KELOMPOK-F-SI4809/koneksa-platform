<?php

namespace App\Http\Requests\Program;

use App\Models\Program;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveProgramRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Program|null $program */
        $program = $this->route('program');

        return $program
            ? Gate::allows('update', $program)
            : Gate::allows('create', Program::class);
    }

    protected function prepareForValidation(): void
    {
        $trimmed = [];
        foreach (['title', 'category', 'description', 'requirements', 'location'] as $field) {
            if ($this->has($field) && is_string($this->input($field))) {
                $value = trim($this->input($field));
                $trimmed[$field] = $value === '' && in_array($field, ['requirements', 'location'], true) ? null : $value;
            }
        }

        if ($trimmed !== []) {
            $this->merge($trimmed);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'category' => ['required', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:10000'],
            'target_participant' => ['required', 'string', Rule::in(Program::TARGET_PARTICIPANTS)],
            'requirements' => ['nullable', 'string', 'max:10000'],
            'location' => ['nullable', 'string', 'max:255'],
            'quota' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'registration_opens_at' => ['required', 'date'],
            'registration_closes_at' => ['required', 'date', 'after:registration_opens_at'],
            'starts_at' => ['required', 'date', 'after_or_equal:registration_closes_at'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'status' => ['sometimes', 'string', Rule::in(Program::STATUSES)],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var Program|null $program */
                $program = $this->route('program');

                if (! $program || $validator->errors()->has('quota')) {
                    return;
                }

                $occupied = $program->occupiedQuota();
                if ((int) $this->input('quota') < $occupied) {
                    $validator->errors()->add(
                        'quota',
                        "Kuota tidak boleh lebih kecil dari jumlah peserta yang sudah diterima ({$occupied}).",
                    );
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'max' => ':attribute melebihi batas karakter yang diizinkan.',
            'integer' => ':attribute harus berupa bilangan bulat.',
            'quota.min' => 'Kuota peserta minimal 1 orang/organisasi.',
            'quota.max' => 'Kuota peserta melebihi batas maksimum.',
            'date' => ':attribute harus berupa tanggal dan waktu yang valid.',
            'registration_closes_at.after' => 'Tanggal tutup pendaftaran harus setelah tanggal buka pendaftaran.',
            'starts_at.after_or_equal' => 'Tanggal mulai kegiatan tidak boleh sebelum tanggal tutup pendaftaran.',
            'ends_at.after' => 'Tanggal selesai kegiatan harus setelah tanggal mulai kegiatan.',
            'target_participant.in' => 'Sasaran peserta tidak valid.',
            'status.in' => 'Status publikasi program tidak valid.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => 'Judul program',
            'category' => 'Kategori program',
            'description' => 'Deskripsi program',
            'target_participant' => 'Sasaran peserta',
            'requirements' => 'Persyaratan',
            'location' => 'Lokasi kegiatan',
            'quota' => 'Kuota peserta',
            'registration_opens_at' => 'Jadwal buka pendaftaran',
            'registration_closes_at' => 'Jadwal tutup pendaftaran',
            'starts_at' => 'Jadwal mulai kegiatan',
            'ends_at' => 'Jadwal selesai kegiatan',
            'status' => 'Status program',
        ];
    }
}
