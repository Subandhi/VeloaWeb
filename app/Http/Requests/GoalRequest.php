<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GoalRequest extends FormRequest
{
    /**
     * Daftar olahraga yang dapat dipilih.
     *
     * SRS VLO-002 mewajibkan "memvalidasi pemilihan olahraga" tetapi tidak
     * merinci daftar pilihannya. Daftar ini diambil dari Dokumen Konsep
     * Proyek Veloa (olahraga endurance: lari, bersepeda, renang).
     *
     * @var list<string>
     */
    public const OLAHRAGA = ['lari', 'bersepeda', 'renang'];

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'olahraga' => ['required', 'string', Rule::in(self::OLAHRAGA)],
            // DECIMAL(6,2) pada ERD: maksimal 2 angka desimal, nilai positif.
            'jarak_target_km' => ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:9999.99'],
            'tanggal_perlombaan' => ['required', 'date_format:Y-m-d'],
            'target_waktu' => ['required', 'date_format:H:i'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'olahraga.required' => 'Olahraga wajib dipilih.',
            'olahraga.in' => 'Olahraga yang dipilih tidak tersedia.',

            'jarak_target_km.required' => 'Jarak target wajib diisi.',
            'jarak_target_km.numeric' => 'Jarak target harus berupa angka.',
            'jarak_target_km.gt' => 'Jarak target harus lebih besar dari 0.',
            'jarak_target_km.decimal' => 'Jarak target maksimal 2 angka desimal.',
            'jarak_target_km.max' => 'Jarak target terlalu besar.',

            'tanggal_perlombaan.required' => 'Tanggal perlombaan wajib diisi.',
            'tanggal_perlombaan.date_format' => 'Format tanggal perlombaan tidak valid.',

            'target_waktu.required' => 'Target waktu wajib diisi.',
            'target_waktu.date_format' => 'Format target waktu tidak valid.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'olahraga' => 'olahraga',
            'jarak_target_km' => 'jarak target',
            'tanggal_perlombaan' => 'tanggal perlombaan',
            'target_waktu' => 'target waktu',
        ];
    }

    /**
     * Target waktu dalam bentuk lengkap jam:menit:detik.
     *
     * Kolom `target_waktu` bertipe TIME, sedangkan input <input type="time">
     * mengirim jam:menit. Detik diisi 00 agar nilai tersimpan konsisten
     * dan ringkasan tidak bergantung pada DBMS.
     */
    public function targetWaktu(): string
    {
        return $this->validated('target_waktu').':00';
    }
}
