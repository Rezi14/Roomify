<?php

namespace App\Http\Requests;

use App\Models\Kamar;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreBookingRequest extends FormRequest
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
            'kamar_id' => ['required', 'exists:kamars,id_kamar'],
            'check_in_date' => ['required', 'date', 'after_or_equal:today'],
            'check_out_date' => ['required', 'date', 'after:check_in_date'],
            'jumlah_tamu' => ['required', 'integer', 'min:1'],
            'fasilitas_ids' => ['nullable', 'array'],
            'fasilitas_ids.*' => ['integer', 'exists:fasilitas,id_fasilitas'],
            'fasilitas_qty' => ['nullable', 'array'],
            'fasilitas_qty.*' => ['integer', 'min:1', 'max:20'],
            'voucher_code' => ['nullable', 'string', 'max:50'],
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
                if (! $kamar) {
                    return;
                }

                if (! $kamar->status_kamar) {
                    $validator->errors()->add('kamar_id', 'Kamar yang dipilih sedang tidak tersedia (maintenance).');
                }

                $kapasitas = (int) ($kamar->tipeKamar?->kapasitas ?? 0);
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
