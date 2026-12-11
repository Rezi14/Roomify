<?php

namespace App\Http\Requests\Admin;

use App\Enums\BookingStatus;
use App\Models\Kamar;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdatePemesananRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->hasRole('admin');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'user_id' => ['required', 'exists:users,id'],
            'kamar_id' => ['required', 'exists:kamars,id_kamar'],
            'check_in_date' => ['required', 'date'],
            'check_out_date' => ['required', 'date', 'after:check_in_date'],
            'jumlah_tamu' => ['required', 'integer', 'min:1'],
            'status_pemesanan' => ['required', 'string', Rule::in(BookingStatus::values())],
            'fasilitas_tambahan' => ['nullable', 'array'],
            'fasilitas_tambahan.*' => ['exists:fasilitas,id_fasilitas'],
            'total_harga' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->has('kamar_id') || $validator->errors()->has('jumlah_tamu')) {
                    return;
                }

                $kamar = Kamar::with('tipeKamar')->find($this->input('kamar_id'));
                $kapasitas = (int) ($kamar?->tipeKamar?->kapasitas ?? 0);

                if ($kapasitas > 0 && (int) $this->input('jumlah_tamu') > $kapasitas) {
                    $validator->errors()->add(
                        'jumlah_tamu',
                        "Jumlah tamu melebihi kapasitas maksimal kamar ({$kapasitas} orang)."
                    );
                }
            },
        ];
    }
}
