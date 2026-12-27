<?php

namespace App\Http\Requests;

use App\Models\CatatanAktivitas;
use Illuminate\Validation\Validator;

class UpdateActivityRequest extends ActivityRequest
{
    public function authorize(): bool
    {
        $pengguna = $this->user();
        $id_aktivitas = $this->route('id_aktivitas');

        return $pengguna !== null
            && is_numeric($id_aktivitas)
            && CatatanAktivitas::query()
                ->whereKey((int) $id_aktivitas)
                ->milikPengguna($pengguna->id)
                ->exists();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $id_aktivitas = $this->route('id_aktivitas');
        $id_diabaikan = is_numeric($id_aktivitas) ? (int) $id_aktivitas : null;

        return [
            'tanggal_aktivitas' => $this->aturanTanggal(),
            'jarak_km' => $this->aturanJarak(),
            'rpe' => $this->aturanRpe(),
            'sesi_id' => $this->aturanSesi($id_diabaikan),
            ...$this->aturanDurasiManual(),
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $this->validasiTotalDurasiManual($validator);
    }
}
