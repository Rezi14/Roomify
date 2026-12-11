<?php

use App\Enums\BookingStatus;
use App\Models\ActivityLog;
use App\Models\ContactMessage;
use App\Models\Fasilitas;
use App\Models\Kamar;
use App\Models\Pemesanan;
use App\Models\Review;
use App\Models\Role;
use App\Models\TipeKamar;
use App\Models\User;
use App\Models\Voucher;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function setupPhase2Fixtures(): array
{
    $adminRole = Role::firstOrCreate(['nama_role' => 'admin']);
    $customerRole = Role::firstOrCreate(['nama_role' => 'pelanggan']);
    $resepsionisRole = Role::firstOrCreate(['nama_role' => 'resepsionis']);

    $tipeKamar = TipeKamar::create([
        'nama_tipe_kamar' => 'Executive ' . uniqid(),
        'harga_per_malam' => 500000,
        'kapasitas' => 2,
    ]);

    $kamar = Kamar::create([
        'nomor_kamar' => (string) random_int(200, 899),
        'id_tipe_kamar' => $tipeKamar->id_tipe_kamar,
        'status_kamar' => true,
    ]);

    $admin = User::factory()->create(['id_role' => $adminRole->id_role, 'email_verified_at' => now()]);
    $resepsionis = User::factory()->create(['id_role' => $resepsionisRole->id_role, 'email_verified_at' => now()]);
    $customer = User::factory()->create(['id_role' => $customerRole->id_role, 'email_verified_at' => now()]);

    return compact('tipeKamar', 'kamar', 'admin', 'resepsionis', 'customer', 'customerRole');
}

test('contact form persists message and admin can reply with audit log', function () {
    ['admin' => $admin] = setupPhase2Fixtures();

    $this->post(route('contact.send'), [
        'name' => 'Budi Santoso',
        'email' => 'budi@example.com',
        'subject' => 'Tanya Early Check-in',
        'message' => 'Apakah bisa early check-in jam 11?',
    ])->assertRedirect();

    $msg = ContactMessage::first();
    expect($msg)->not->toBeNull();
    expect($msg->status)->toBe('unread');

    $this->actingAs($admin)
        ->post(route('admin.messages.reply', $msg->id_message), [
            'admin_reply' => 'Halo Budi, early check-in tersedia tergantung ketersediaan kamar.',
        ])
        ->assertRedirect(route('admin.messages.show', $msg->id_message));

    expect($msg->fresh()->status)->toBe('replied');
    expect(ActivityLog::where('action', 'contact.replied')->exists())->toBeTrue();
});

test('booking applies valid voucher discount and flexible facility quantity', function () {
    ['kamar' => $kamar, 'customer' => $customer] = setupPhase2Fixtures();

    $fasilitas = Fasilitas::create([
        'nama_fasilitas' => 'Sarapan Pagi',
        'biaya_tambahan' => 50000,
    ]);

    $voucher = Voucher::create([
        'kode' => 'HEMAT10',
        'nama_voucher' => 'Diskon 10 Persen',
        'tipe_diskon' => 'percentage',
        'nilai_diskon' => 10,
        'min_transaksi' => 500000,
        'kuota' => 5,
        'is_active' => true,
    ]);

    // 2 malam x 500.000 = 1.000.000 + (2 x 50.000) = 1.100.000 -> diskon 10% = 110.000 -> total 990.000
    $this->actingAs($customer)->post(route('booking.store'), [
        'kamar_id' => $kamar->id_kamar,
        'check_in_date' => Carbon::tomorrow()->toDateString(),
        'check_out_date' => Carbon::tomorrow()->addDays(2)->toDateString(),
        'jumlah_tamu' => 2,
        'fasilitas_ids' => [$fasilitas->id_fasilitas],
        'fasilitas_qty' => [$fasilitas->id_fasilitas => 2],
        'voucher_code' => 'hemat10',
    ])->assertSessionHas('success');

    $pemesanan = Pemesanan::with('fasilitas')->first();
    expect((float) $pemesanan->diskon)->toBe(110000.0);
    expect((float) $pemesanan->total_harga)->toBe(990000.0);
    expect($pemesanan->fasilitas->first()->pivot->jumlah)->toBe(2);
    expect($voucher->fresh()->terpakai)->toBe(1);
});

test('invoice is accessible by owner and forbidden for other users', function () {
    ['kamar' => $kamar, 'customer' => $owner, 'customerRole' => $customerRole, 'admin' => $admin] = setupPhase2Fixtures();

    $other = User::factory()->create(['id_role' => $customerRole->id_role, 'email_verified_at' => now()]);

    $pemesanan = Pemesanan::create([
        'user_id' => $owner->id,
        'kamar_id' => $kamar->id_kamar,
        'check_in_date' => Carbon::tomorrow()->toDateString(),
        'check_out_date' => Carbon::tomorrow()->addDays(2)->toDateString(),
        'jumlah_tamu' => 1,
        'total_harga' => 1000000,
        'status_pemesanan' => BookingStatus::CONFIRMED->value,
    ]);

    $this->actingAs($owner)->get(route('booking.invoice', $pemesanan->id_pemesanan))->assertOk();
    $this->actingAs($admin)->get(route('booking.invoice', $pemesanan->id_pemesanan))->assertOk();
    $this->actingAs($other)->get(route('booking.invoice', $pemesanan->id_pemesanan))->assertForbidden();
});

test('user can only review completed stay once', function () {
    ['kamar' => $kamar, 'customer' => $customer] = setupPhase2Fixtures();

    $pemesanan = Pemesanan::create([
        'user_id' => $customer->id,
        'kamar_id' => $kamar->id_kamar,
        'check_in_date' => Carbon::tomorrow()->toDateString(),
        'check_out_date' => Carbon::tomorrow()->addDays(2)->toDateString(),
        'jumlah_tamu' => 1,
        'total_harga' => 1000000,
        'status_pemesanan' => BookingStatus::CONFIRMED->value,
    ]);

    // Rejected before stay is completed
    $this->actingAs($customer)
        ->post(route('booking.review.store', $pemesanan->id_pemesanan), ['rating' => 5, 'komentar' => 'Bagus'])
        ->assertSessionHas('error');
    expect(Review::count())->toBe(0);

    // Allowed after paid
    $pemesanan->update(['status_pemesanan' => BookingStatus::PAID->value]);

    $this->actingAs($customer)
        ->post(route('booking.review.store', $pemesanan->id_pemesanan), ['rating' => 5, 'komentar' => 'Sangat bersih'])
        ->assertSessionHas('success');
    expect(Review::count())->toBe(1);

    // Duplicate review rejected
    $this->actingAs($customer)
        ->post(route('booking.review.store', $pemesanan->id_pemesanan), ['rating' => 4])
        ->assertSessionHas('error');
    expect(Review::count())->toBe(1);
});

test('multi-role rbac allows resepsionis operational pages and blocks admin-only pages', function () {
    ['admin' => $admin, 'resepsionis' => $resepsionis, 'customer' => $customer] = setupPhase2Fixtures();

    // Resepsionis can access dashboard, calendar, and bookings
    $this->actingAs($resepsionis)->get(route('admin.dashboard'))->assertOk();
    $this->actingAs($resepsionis)->get(route('admin.calendar.index'))->assertOk();
    $this->actingAs($resepsionis)->get(route('admin.pemesanans.index'))->assertOk();

    // Resepsionis blocked from admin-only vouchers, audit logs, and CSV export
    $this->actingAs($resepsionis)->get(route('admin.vouchers.index'))->assertForbidden();
    $this->actingAs($resepsionis)->get(route('admin.audit_logs.index'))->assertForbidden();
    $this->actingAs($resepsionis)->get(route('admin.laporan.export'))->assertForbidden();

    // Customer blocked from calendar
    $this->actingAs($customer)->get(route('admin.calendar.index'))->assertForbidden();

    // Admin can access all + export CSV
    $this->actingAs($admin)->get(route('admin.vouchers.index'))->assertOk();
    $this->actingAs($admin)->get(route('admin.audit_logs.index'))->assertOk();
    $export = $this->actingAs($admin)->get(route('admin.laporan.export'));
    $export->assertOk();
    expect($export->headers->get('content-type'))->toContain('text/csv');
});

test('admin voucher crud creates voucher and logs activity', function () {
    ['admin' => $admin] = setupPhase2Fixtures();

    $this->actingAs($admin)->post(route('admin.vouchers.store'), [
        'kode' => 'WEEKEND50K',
        'nama_voucher' => 'Potongan Akhir Pekan',
        'tipe_diskon' => 'fixed',
        'nilai_diskon' => 50000,
        'min_transaksi' => 200000,
        'is_active' => 1,
    ])->assertRedirect(route('admin.vouchers.index'));

    expect(Voucher::where('kode', 'WEEKEND50K')->exists())->toBeTrue();
    expect(ActivityLog::where('action', 'voucher.created')->exists())->toBeTrue();
});
