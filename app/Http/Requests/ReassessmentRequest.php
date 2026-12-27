<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReassessmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Aturan validasi sesuai ERD dan Ketentuan Data SRS:
     * - pengalaman: VARCHAR(30) NOT NULL
     * - riwayat_latihan: TEXT NOT NULL
     * - ketersediaan_waktu: VARCHAR(255) NOT NULL
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'pengalaman' => ['required', 'string', 'max:30'],
            'riwayat_latihan' => ['required', 'string', 'max:5000'],
            'ketersediaan_waktu' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pengalaman.required' => 'Pengalaman wajib diisi.',
            'pengalaman.max' => 'Pengalaman maksimal 30 karakter.',

            'riwayat_latihan.required' => 'Riwayat latihan wajib diisi.',
            'riwayat_latihan.max' => 'Riwayat latihan terlalu panjang.',

            'ketersediaan_waktu.required' => 'Ketersediaan waktu wajib diisi.',
            'ketersediaan_waktu.max' => 'Ketersediaan waktu maksimal 255 karakter.',
        ];
    }
}
