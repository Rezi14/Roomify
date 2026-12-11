<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pemesanan extends Model
{
    use HasFactory;

    protected $table = 'pemesanans';
    protected $primaryKey = 'id_pemesanan';

    protected $fillable = [
        'user_id',
        'kamar_id',
        'voucher_id',
        'check_in_date',
        'check_out_date',
        'jumlah_tamu',
        'total_harga',
        'diskon',
        'status_pemesanan',
    ];

    protected $casts = [
        'check_in_date' => 'date',
        'check_out_date' => 'date',
        'total_harga' => 'decimal:2',
        'diskon' => 'decimal:2',
    ];

    public function statusEnum(): BookingStatus
    {
        return BookingStatus::from($this->status_pemesanan);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function kamar(): BelongsTo
    {
        return $this->belongsTo(Kamar::class, 'kamar_id', 'id_kamar');
    }

    public function fasilitas(): BelongsToMany
    {
        return $this->belongsToMany(Fasilitas::class, 'pemesanan_fasilitas', 'id_pemesanan', 'id_fasilitas')
            ->withPivot('jumlah', 'total_harga_fasilitas')
            ->withTimestamps();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'id_pemesanan', 'id_pemesanan');
    }

    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class, 'id_pemesanan', 'id_pemesanan')->latestOfMany('id_payment');
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class, 'voucher_id', 'id_voucher');
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class, 'id_pemesanan', 'id_pemesanan');
    }

    /**
     * Mengecek apakah pesanan kadaluarsa (melewati batas waktu pembayaran).
     * Mengembalikan true jika pesanan dibatalkan karena expired.
     */
    public function checkAndCancelIfExpired(): bool
    {
        if ($this->status_pemesanan !== BookingStatus::PENDING->value) {
            return false;
        }

        $expiryMinutes = (int) config('payment.expiry_minutes', 10);
        $batasWaktu = Carbon::parse($this->created_at)->addMinutes($expiryMinutes);

        if (Carbon::now()->greaterThan($batasWaktu)) {
            $this->update(['status_pemesanan' => BookingStatus::CANCELLED->value]);
            $this->payments()
                ->where('status', PaymentStatus::PENDING->value)
                ->update(['status' => PaymentStatus::EXPIRED->value]);

            return true;
        }

        return false;
    }
}
