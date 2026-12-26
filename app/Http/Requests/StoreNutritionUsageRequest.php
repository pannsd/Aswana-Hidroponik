<?php

namespace App\Http\Requests;

use App\Models\NutritionUsage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreNutritionUsageRequest extends FormRequest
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
            'tandon_id' => ['required', 'exists:tandoons,id'],
            'usage_date' => [
                'required',
                'date',
                'before_or_equal:today',
                'after_or_equal:' . now()->subDays(30)->toDateString(),
            ],
            'session' => ['required', Rule::in(array_keys(NutritionUsage::SESSIONS))],
            'dose_a' => ['required', 'integer', 'min:0', 'max:100000'],
            'dose_b' => ['required', 'integer', 'min:0', 'max:100000'],
            'ppm_before' => ['nullable', 'integer', 'min:0', 'max:3000'],
            'ppm_after' => ['nullable', 'integer', 'min:0', 'max:3000'],
            'note' => ['nullable', 'string', 'max:200'],
        ];
    }

    /**
     * Minimal salah satu nutrisi harus dipakai.
     */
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
            'tandon_id.required' => 'Pilih tandon terlebih dahulu.',
            'tandon_id.exists' => 'Tandon yang dipilih tidak valid.',
            'usage_date.required' => 'Tanggal pemakaian wajib diisi.',
            'usage_date.before_or_equal' => 'Tanggal tidak boleh melebihi hari ini.',
            'usage_date.after_or_equal' => 'Tanggal terlalu lama. Maksimal 30 hari ke belakang.',
            'session.required' => 'Pilih sesi pagi atau sore.',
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
