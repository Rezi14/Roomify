<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Voucher extends Model
{
    use HasFactory;

    protected $table = 'vouchers';
    protected $primaryKey = 'id_voucher';

    protected $fillable = [
        'kode',
        'nama_voucher',
        'tipe_diskon',
        'nilai_diskon',
        'min_transaksi',
        'max_diskon',
        'kuota',
        'terpakai',
        'berlaku_mulai',
        'berlaku_sampai',
        'is_active',
    ];

    protected $casts = [
        'nilai_diskon' => 'decimal:2',
        'min_transaksi' => 'decimal:2',
        'max_diskon' => 'decimal:2',
        'kuota' => 'integer',
        'terpakai' => 'integer',
        'berlaku_mulai' => 'date',
        'berlaku_sampai' => 'date',
        'is_active' => 'boolean',
    ];

    public function pemesanans(): HasMany
    {
        return $this->hasMany(Pemesanan::class, 'voucher_id', 'id_voucher');
    }

    public function isValidForAmount(float $subtotal): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $today = Carbon::today();

        if ($this->berlaku_mulai && $today->lt($this->berlaku_mulai)) {
            return false;
        }

        if ($this->berlaku_sampai && $today->gt($this->berlaku_sampai)) {
            return false;
        }

        if ($this->kuota !== null && $this->terpakai >= $this->kuota) {
            return false;
        }

        if ($subtotal < (float) $this->min_transaksi) {
            return false;
        }

        return true;
    }

    public function calculateDiscount(float $subtotal): float
    {
        if (! $this->isValidForAmount($subtotal)) {
            return 0.0;
        }

        if ($this->tipe_diskon === 'percentage') {
            $discount = $subtotal * ((float) $this->nilai_diskon / 100);
            if ($this->max_diskon !== null) {
                $discount = min($discount, (float) $this->max_diskon);
            }
        } else {
            $discount = (float) $this->nilai_diskon;
        }

        return round(min($discount, $subtotal), 2);
    }
}
