<?php

namespace App\Http\Requests;

use App\Models\CatatanAktivitas;
use App\Models\SesiLatihan;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

abstract class ActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $tanggal = $this->input('tanggal_aktivitas');

        if (! is_string($tanggal)) {
            return;
        }

        $normal = trim(str_replace('T', ' ', $tanggal));

        if ($normal === '') {
            $this->merge(['tanggal_aktivitas' => null]);

            return;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $normal) === 1) {
            $normal .= ':00';
        }

        $this->merge(['tanggal_aktivitas' => $normal]);
    }

    /**
     * @return list<string>
     */
    protected function aturanTanggal(): array
    {
        return ['required', 'date_format:Y-m-d H:i:s'];
    }

    /**
     * @return list<string>
     */
    protected function aturanJarak(): array
    {
        return ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:99999.99'];
    }

    /**
     * @return list<string>
     */
    protected function aturanRpe(): array
    {
        return [
            'required',
            'integer',
            'between:'.CatatanAktivitas::RPE_MIN.','.CatatanAktivitas::RPE_MAX,
        ];
    }

    /**
     * @return array<int, string|Closure>
     */
    protected function aturanSesi(?int $id_aktivitas_diabaikan = null): array
    {
        return [
            'nullable',
            'integer',
            function (string $attribute, mixed $value, Closure $fail) use ($id_aktivitas_diabaikan): void {
                if ($value === null || $value === '') {
                    return;
                }

                $pengguna = $this->user();
                $id_sesi = filter_var($value, FILTER_VALIDATE_INT);

                if (
                    $pengguna === null
                    || $id_sesi === false
                    || $id_sesi <= 0
                    || ! SesiLatihan::query()->whereKey($id_sesi)->milikPengguna($pengguna->id)->exists()
                ) {
                    $fail('Sesi latihan yang dipilih tidak ditemukan atau bukan milik akunmu.');

                    return;
                }

                $catatanTerkait = CatatanAktivitas::query()->where('sesi_id', $id_sesi);

                if ($id_aktivitas_diabaikan !== null) {
                    $catatanTerkait->where('id_aktivitas', '!=', $id_aktivitas_diabaikan);
                }

                if ($catatanTerkait->exists()) {
                    $fail('Sesi latihan ini sudah memiliki catatan aktivitas. Satu sesi hanya dapat memiliki satu catatan.');
                }
            },
        ];
    }

    /**
     * @return array<string, list<string>>
     */
    protected function aturanDurasiManual(): array
    {
        return [
            'durasi_menit' => [
                'required',
                'integer',
                'min:0',
                'max:'.CatatanAktivitas::DURASI_MAKS_MENIT,
            ],
            'durasi_detik_tambahan' => ['nullable', 'integer', 'min:0', 'max:59'],
        ];
    }

    protected function validasiTotalDurasiManual(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->hasAny(['durasi_menit', 'durasi_detik_tambahan'])) {
                return;
            }

            $data = $validator->getData();
            $menit = filter_var($data['durasi_menit'] ?? null, FILTER_VALIDATE_INT);
            $detikInput = $data['durasi_detik_tambahan'] ?? null;
            $detik = ($detikInput === null || $detikInput === '')
                ? 0
                : filter_var($detikInput, FILTER_VALIDATE_INT);

            if ($menit === false || $detik === false) {
                return;
            }

            $total = ($menit * 60) + $detik;

            if ($total <= 0) {
                $validator->errors()->add('durasi_menit', 'Durasi aktivitas harus lebih besar dari 0 detik.');
            } elseif ($total > CatatanAktivitas::DURASI_MAKS_DETIK) {
                $validator->errors()->add('durasi_menit', 'Durasi aktivitas terlalu besar.');
            }
        });
    }

    public function durasiTotalDetik(): int
    {
        return ((int) $this->validated('durasi_menit') * 60)
            + (int) ($this->validated('durasi_detik_tambahan') ?? 0);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tanggal_aktivitas.required' => 'Tanggal dan waktu aktivitas wajib diisi.',
            'tanggal_aktivitas.date_format' => 'Format tanggal dan waktu aktivitas tidak valid.',

            'jarak_km.required' => 'Jarak aktivitas wajib diisi.',
            'jarak_km.numeric' => 'Jarak aktivitas harus berupa angka.',
            'jarak_km.gt' => 'Jarak aktivitas harus lebih besar dari 0 km.',
            'jarak_km.decimal' => 'Jarak aktivitas maksimal 2 angka desimal.',
            'jarak_km.max' => 'Jarak aktivitas terlalu besar.',

            'rpe.required' => 'RPE wajib diisi.',
            'rpe.integer' => 'RPE harus berupa angka bulat.',
            'rpe.between' => 'RPE harus berada pada skala CR-10 (0–10).',

            'sesi_id.integer' => 'Sesi latihan yang dipilih tidak valid.',

            'durasi_menit.required' => 'Durasi (menit) wajib diisi.',
            'durasi_menit.integer' => 'Durasi (menit) harus berupa angka bulat.',
            'durasi_menit.min' => 'Durasi tidak boleh negatif.',
            'durasi_menit.max' => 'Durasi aktivitas terlalu besar.',
            'durasi_detik_tambahan.integer' => 'Detik tambahan harus berupa angka bulat.',
            'durasi_detik_tambahan.min' => 'Detik tambahan tidak boleh negatif.',
            'durasi_detik_tambahan.max' => 'Detik tambahan maksimal 59.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'tanggal_aktivitas' => 'tanggal dan waktu aktivitas',
            'jarak_km' => 'jarak aktivitas',
            'durasi_menit' => 'durasi (menit)',
            'durasi_detik_tambahan' => 'detik tambahan',
            'durasi_detik' => 'durasi (detik)',
            'rpe' => 'RPE',
            'sesi_id' => 'sesi latihan',
            'metode_pencatatan' => 'metode pencatatan',
        ];
    }
}
