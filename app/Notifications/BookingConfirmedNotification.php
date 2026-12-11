<?php

namespace App\Notifications;

use App\Models\Pemesanan;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingConfirmedNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly Pemesanan $pemesanan
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $pemesanan = $this->pemesanan->loadMissing(['kamar.tipeKamar', 'latestPayment']);

        return (new MailMessage())
            ->subject('Konfirmasi Pemesanan Kamar #' . $pemesanan->id_pemesanan . ' - Roomify')
            ->greeting('Halo ' . $notifiable->name . ',')
            ->line('Pembayaran Anda telah berhasil dikonfirmasi! Berikut ringkasan pemesanan Anda:')
            ->line('Kamar: ' . ($pemesanan->kamar->tipeKamar->nama_tipe_kamar ?? '-') . ' (No. ' . ($pemesanan->kamar->nomor_kamar ?? '-') . ')')
            ->line('Check-in: ' . $pemesanan->check_in_date->format('d M Y'))
            ->line('Check-out: ' . $pemesanan->check_out_date->format('d M Y'))
            ->line('Total Bayar: Rp ' . number_format((float) $pemesanan->total_harga, 0, ',', '.'))
            ->action('Lihat E-Ticket / Invoice', route('booking.invoice', $pemesanan->id_pemesanan))
            ->line('Terima kasih telah memilih Roomify!');
    }
}
