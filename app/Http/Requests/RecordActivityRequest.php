<?php

namespace App\Http\Requests;

use App\Models\CatatanAktivitas;
use Illuminate\Validation\Rule;

class RecordActivityRequest extends ActivityRequest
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
                Rule::in([CatatanAktivitas::METODE_RECORD]),
            ],
            'tanggal_aktivitas' => $this->aturanTanggal(),
            'jarak_km' => $this->aturanJarak(),
            'durasi_detik' => [
                'required',
                'integer',
                'min:1',
                'max:'.CatatanAktivitas::DURASI_MAKS_DETIK,
            ],
            'rpe' => $this->aturanRpe(),
            'sesi_id' => $this->aturanSesi(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'metode_pencatatan.required' => 'Metode pencatatan wajib diisi.',
            'metode_pencatatan.in' => 'Metode pencatatan Record tidak valid.',

            'durasi_detik.required' => 'Durasi hasil Record wajib tersedia.',
            'durasi_detik.integer' => 'Durasi hasil Record harus berupa angka bulat detik.',
            'durasi_detik.min' => 'Durasi aktivitas harus lebih besar dari 0 detik.',
            'durasi_detik.max' => 'Durasi aktivitas terlalu besar.',
        ]);
    }
}
