<?php

namespace App\Enums;

enum BookingStatus: string
{
    case PENDING = 'pending';
    case CONFIRMED = 'confirmed';
    case CHECKED_IN = 'checked_in';
    case CHECKED_OUT = 'checked_out';
    case PAID = 'paid';
    case CANCELLED = 'cancelled';

    /**
     * Status pemesanan yang masih memblokir ketersediaan kamar pada rentang tanggalnya.
     *
     * @return list<string>
     */
    public static function blockingStatuses(): array
    {
        return [
            self::PENDING->value,
            self::CONFIRMED->value,
            self::CHECKED_IN->value,
        ];
    }

    /**
     * Status pemesanan yang sudah selesai/tidak lagi memblokir kamar.
     *
     * @return list<string>
     */
    public static function nonBlockingStatuses(): array
    {
        return [
            self::CANCELLED->value,
            self::CHECKED_OUT->value,
            self::PAID->value,
        ];
    }

    /**
     * Status yang masuk ke riwayat transaksi selesai.
     *
     * @return list<string>
     */
    public static function historyStatuses(): array
    {
        return [
            self::PAID->value,
            self::CHECKED_OUT->value,
            self::CANCELLED->value,
        ];
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'Menunggu Pembayaran',
            self::CONFIRMED => 'Terkonfirmasi',
            self::CHECKED_IN => 'Sedang Menginap',
            self::CHECKED_OUT => 'Sudah Check-Out',
            self::PAID => 'Selesai (Lunas)',
            self::CANCELLED => 'Dibatalkan',
        };
    }
}
