<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateNutritionUsageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Tandon, tanggal, dan sesi tidak bisa diubah — hanya jumlah & catatan.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'dose_a' => ['required', 'integer', 'min:0', 'max:100000'],
            'dose_b' => ['required', 'integer', 'min:0', 'max:100000'],
            'ppm_before' => ['nullable', 'integer', 'min:0', 'max:3000'],
            'ppm_after' => ['nullable', 'integer', 'min:0', 'max:3000'],
            'note' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $total = (int) $this->input('dose_a') + (int) $this->input('dose_b');

                if ($total <= 0) {
                    $validator->errors()->add(
                        'dose_a',
                        'Isi minimal salah satu jumlah nutrisi (A atau B) lebih dari 0 ml.'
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
            'dose_a.required' => 'Jumlah Nutrisi A wajib diisi (boleh 0).',
            'dose_b.required' => 'Jumlah Nutrisi B wajib diisi (boleh 0).',
            'dose_a.integer' => 'Jumlah Nutrisi A harus berupa angka.',
            'dose_b.integer' => 'Jumlah Nutrisi B harus berupa angka.',
            'ppm_before.integer' => 'PPM sebelum harus berupa angka.',
            'ppm_after.integer' => 'PPM sesudah harus berupa angka.',
            'note.max' => 'Catatan maksimal 200 karakter.',
        ];
    }
}
