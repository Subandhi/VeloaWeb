<?php

namespace App\Http\Requests;

use App\Models\CatatanAktivitas;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ManualActivityRequest extends ActivityRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'form_mode' => ['nullable', 'string'],
            'metode_pencatatan' => [
                'required',
                'string',
                Rule::in([CatatanAktivitas::METODE_MANUAL]),
            ],
            'tanggal_aktivitas' => $this->aturanTanggal(),
            'jarak_km' => $this->aturanJarak(),
            'rpe' => $this->aturanRpe(),
            'sesi_id' => $this->aturanSesi(),
            ...$this->aturanDurasiManual(),
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $this->validasiTotalDurasiManual($validator);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'metode_pencatatan.required' => 'Metode pencatatan wajib diisi.',
            'metode_pencatatan.in' => 'Metode pencatatan manual tidak valid.',
        ]);
    }
}
