<?php

namespace App\Http\Requests;

use App\Models\SesiLatihan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSessionStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $pengguna = $this->user();
        $id_sesi = $this->route('id_sesi');

        return $pengguna !== null
            && is_numeric($id_sesi)
            && SesiLatihan::query()
                ->whereKey((int) $id_sesi)
                ->milikPengguna($pengguna->id)
                ->exists();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status_sesi' => [
                'required',
                'string',
                Rule::in(SesiLatihan::STATUS_DITANDAI_LOG),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status_sesi.required' => 'Status sesi wajib dipilih.',
            'status_sesi.in' => 'Status sesi hanya dapat ditandai sebagai terlewat atau diubah.',
        ];
    }
}
