<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasFactory;

    protected $table = 'payments';
    protected $primaryKey = 'id_payment';

    protected $fillable = [
        'id_pemesanan',
        'order_code',
        'provider',
        'payment_method',
        'amount',
        'status',
        'snap_token',
        'payment_url',
        'external_transaction_id',
        'payload',
        'expired_at',
        'paid_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'payload' => 'array',
        'expired_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    public function pemesanan(): BelongsTo
    {
        return $this->belongsTo(Pemesanan::class, 'id_pemesanan', 'id_pemesanan');
    }

    public function isExpired(): bool
    {
        if ($this->status !== PaymentStatus::PENDING->value) {
            return false;
        }

        return $this->expired_at !== null && Carbon::now()->greaterThan($this->expired_at);
    }
}
