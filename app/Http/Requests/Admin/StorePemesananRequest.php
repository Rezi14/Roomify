<?php

namespace App\Http\Requests\Admin;

use App\Enums\BookingStatus;
use App\Models\Kamar;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePemesananRequest extends FormRequest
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
        $rules = [
            'kamar_id' => ['required', 'exists:kamars,id_kamar'],
            'check_in_date' => ['required', 'date', 'after_or_equal:today'],
            'check_out_date' => ['required', 'date', 'after:check_in_date'],
            'jumlah_tamu' => ['required', 'integer', 'min:1'],
            'total_harga' => ['required', 'numeric', 'min:0'],
            'status_pemesanan' => ['required', 'string', Rule::in(BookingStatus::values())],
            'fasilitas_tambahan' => ['nullable', 'array'],
            'fasilitas_tambahan.*' => ['exists:fasilitas,id_fasilitas'],
            'customer_type' => ['required', 'string', Rule::in(['existing', 'new'])],
        ];

        if ($this->input('customer_type') === 'new') {
            $rules['new_user_name'] = ['required', 'string', 'max:255'];
            $rules['new_user_email'] = ['required', 'string', 'email', 'max:255', 'unique:users,email'];
        } else {
            $rules['user_id'] = ['required', 'exists:users,id'];
        }

        return $rules;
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
