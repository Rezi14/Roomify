<?php

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Fasilitas;
use App\Models\Kamar;
use App\Models\Payment;
use App\Models\Pemesanan;
use App\Models\Role;
use App\Models\TipeKamar;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

function createRolesAndRoom(int $kapasitas = 2, float $harga = 500000): array
{
    $adminRole = Role::firstOrCreate(['nama_role' => 'admin']);
    $customerRole = Role::firstOrCreate(['nama_role' => 'pelanggan']);

    $tipeKamar = TipeKamar::create([
        'nama_tipe_kamar' => 'Deluxe Suite ' . uniqid(),
        'harga_per_malam' => $harga,
        'kapasitas' => $kapasitas,
        'deskripsi' => 'Kamar deluxe nyaman',
    ]);

    $kamar = Kamar::create([
        'nomor_kamar' => (string) random_int(100, 999),
        'id_tipe_kamar' => $tipeKamar->id_tipe_kamar,
        'status_kamar' => true,
    ]);

    $customer = User::factory()->create([
        'id_role' => $customerRole->id_role,
        'email_verified_at' => now(),
    ]);

    $admin = User::factory()->create([
        'id_role' => $adminRole->id_role,
        'email_verified_at' => now(),
    ]);

    return compact('adminRole', 'customerRole', 'tipeKamar', 'kamar', 'customer', 'admin');
}

test('guest can access reset password form', function () {
    $response = $this->get(route('password.reset', ['token' => 'sample-token', 'email' => 'guest@example.com']));

    $response->assertStatus(200);
});

test('verified user can create booking and payment record is generated', function () {
    ['kamar' => $kamar, 'customer' => $customer] = createRolesAndRoom(kapasitas: 2, harga: 350000);

    $fasilitas = Fasilitas::create([
        'nama_fasilitas' => 'Extra Bed',
        'biaya_tambahan' => 100000,
    ]);

    $checkIn = Carbon::tomorrow()->toDateString();
    $checkOut = Carbon::tomorrow()->addDays(2)->toDateString();

    $response = $this->actingAs($customer)->post(route('booking.store'), [
        'kamar_id' => $kamar->id_kamar,
        'check_in_date' => $checkIn,
        'check_out_date' => $checkOut,
        'jumlah_tamu' => 2,
        'fasilitas_ids' => [$fasilitas->id_fasilitas],
    ]);

    $pemesanan = Pemesanan::first();
    expect($pemesanan)->not->toBeNull();
    expect((float) $pemesanan->total_harga)->toBe(800000.0);
    expect($pemesanan->status_pemesanan)->toBe(BookingStatus::PENDING->value);

    $response->assertRedirect(route('booking.payment', $pemesanan->id_pemesanan));

    $payment = Payment::where('id_pemesanan', $pemesanan->id_pemesanan)->first();
    expect($payment)->not->toBeNull();
    expect($payment->status)->toBe(PaymentStatus::PENDING->value);
    expect((float) $payment->amount)->toBe(800000.0);
    expect($payment->order_code)->toStartWith('RMF-');
});

test('booking rejects guest count exceeding room capacity', function () {
    ['kamar' => $kamar, 'customer' => $customer] = createRolesAndRoom(kapasitas: 2);

    $response = $this->actingAs($customer)->post(route('booking.store'), [
        'kamar_id' => $kamar->id_kamar,
        'check_in_date' => Carbon::tomorrow()->toDateString(),
        'check_out_date' => Carbon::tomorrow()->addDays(2)->toDateString(),
        'jumlah_tamu' => 4,
    ]);

    $response->assertSessionHasErrors('jumlah_tamu');
    expect(Pemesanan::count())->toBe(0);
});

test('overlapping active booking is blocked but paid booking does not block availability', function () {
    ['kamar' => $kamar, 'customer' => $customer, 'customerRole' => $customerRole] = createRolesAndRoom();

    $otherCustomer = User::factory()->create([
        'id_role' => $customerRole->id_role,
        'email_verified_at' => now(),
    ]);

    $checkIn = Carbon::tomorrow()->toDateString();
    $checkOut = Carbon::tomorrow()->addDays(3)->toDateString();

    // Active confirmed booking blocks overlap
    $activeBooking = Pemesanan::create([
        'user_id' => $otherCustomer->id,
        'kamar_id' => $kamar->id_kamar,
        'check_in_date' => $checkIn,
        'check_out_date' => $checkOut,
        'jumlah_tamu' => 1,
        'total_harga' => 1500000,
        'status_pemesanan' => BookingStatus::CONFIRMED->value,
    ]);

    $blockedResponse = $this->actingAs($customer)->post(route('booking.store'), [
        'kamar_id' => $kamar->id_kamar,
        'check_in_date' => Carbon::tomorrow()->addDay()->toDateString(),
        'check_out_date' => Carbon::tomorrow()->addDays(4)->toDateString(),
        'jumlah_tamu' => 1,
    ]);

    $blockedResponse->assertSessionHas('error');
    expect(Pemesanan::count())->toBe(1);

    // Once previous booking is marked paid (checked out), room becomes available again
    $activeBooking->update(['status_pemesanan' => BookingStatus::PAID->value]);

    $allowedResponse = $this->actingAs($customer)->post(route('booking.store'), [
        'kamar_id' => $kamar->id_kamar,
        'check_in_date' => Carbon::tomorrow()->addDay()->toDateString(),
        'check_out_date' => Carbon::tomorrow()->addDays(4)->toDateString(),
        'jumlah_tamu' => 1,
    ]);

    $allowedResponse->assertSessionHas('success');
    expect(Pemesanan::count())->toBe(2);
});

test('other users cannot check, cancel, or simulate payment on another user booking', function () {
    ['kamar' => $kamar, 'customer' => $owner, 'customerRole' => $customerRole] = createRolesAndRoom();

    $intruder = User::factory()->create([
        'id_role' => $customerRole->id_role,
        'email_verified_at' => now(),
    ]);

    $pemesanan = Pemesanan::create([
        'user_id' => $owner->id,
        'kamar_id' => $kamar->id_kamar,
        'check_in_date' => Carbon::tomorrow()->toDateString(),
        'check_out_date' => Carbon::tomorrow()->addDays(2)->toDateString(),
        'jumlah_tamu' => 1,
        'total_harga' => 1000000,
        'status_pemesanan' => BookingStatus::PENDING->value,
    ]);

    $this->actingAs($intruder)
        ->get(route('booking.payment.check', $pemesanan->id_pemesanan))
        ->assertForbidden();

    $this->actingAs($intruder)
        ->post(route('booking.payment.cancel', $pemesanan->id_pemesanan))
        ->assertForbidden();

    $this->actingAs($intruder)
        ->post(route('simulation.qr.scan', $pemesanan->id_pemesanan))
        ->assertForbidden();
});

test('payment simulation works only in simulation driver and updates payment and booking', function () {
    ['kamar' => $kamar, 'customer' => $customer] = createRolesAndRoom();

    $pemesanan = Pemesanan::create([
        'user_id' => $customer->id,
        'kamar_id' => $kamar->id_kamar,
        'check_in_date' => Carbon::tomorrow()->toDateString(),
        'check_out_date' => Carbon::tomorrow()->addDays(2)->toDateString(),
        'jumlah_tamu' => 1,
        'total_harga' => 1000000,
        'status_pemesanan' => BookingStatus::PENDING->value,
    ]);

    // Blocked when driver is midtrans
    config(['payment.driver' => 'midtrans']);
    $this->actingAs($customer)
        ->post(route('simulation.qr.scan', $pemesanan->id_pemesanan))
        ->assertForbidden();

    // Allowed when driver is simulation
    config(['payment.driver' => 'simulation']);
    $this->actingAs($customer)
        ->post(route('simulation.qr.scan', $pemesanan->id_pemesanan))
        ->assertRedirect(route('dashboard'));

    expect($pemesanan->fresh()->status_pemesanan)->toBe(BookingStatus::CONFIRMED->value);
    expect($pemesanan->latestPayment->status)->toBe(PaymentStatus::PAID->value);
    expect($pemesanan->latestPayment->paid_at)->not->toBeNull();
});

test('midtrans webhook verifies signature and confirms booking on settlement', function () {
    ['kamar' => $kamar, 'customer' => $customer] = createRolesAndRoom();

    config(['payment.midtrans.server_key' => 'test-server-key']);

    $pemesanan = Pemesanan::create([
        'user_id' => $customer->id,
        'kamar_id' => $kamar->id_kamar,
        'check_in_date' => Carbon::tomorrow()->toDateString(),
        'check_out_date' => Carbon::tomorrow()->addDays(2)->toDateString(),
        'jumlah_tamu' => 1,
        'total_harga' => 1000000,
        'status_pemesanan' => BookingStatus::PENDING->value,
    ]);

    $payment = Payment::create([
        'id_pemesanan' => $pemesanan->id_pemesanan,
        'order_code' => 'RMF-TEST-0001',
        'provider' => 'midtrans',
        'payment_method' => 'qris',
        'amount' => 1000000,
        'status' => PaymentStatus::PENDING->value,
    ]);

    // Invalid signature rejected
    $this->postJson(route('webhooks.midtrans'), [
        'order_id' => $payment->order_code,
        'status_code' => '200',
        'gross_amount' => '1000000.00',
        'signature_key' => 'invalid-signature',
        'transaction_status' => 'settlement',
    ])->assertForbidden();

    // Valid signature accepted
    $validSignature = hash('sha512', $payment->order_code . '200' . '1000000.00' . 'test-server-key');

    $this->postJson(route('webhooks.midtrans'), [
        'order_id' => $payment->order_code,
        'status_code' => '200',
        'gross_amount' => '1000000.00',
        'signature_key' => $validSignature,
        'transaction_status' => 'settlement',
        'fraud_status' => 'accept',
        'transaction_id' => 'MID-TRX-999',
    ])->assertOk();

    expect($pemesanan->fresh()->status_pemesanan)->toBe(BookingStatus::CONFIRMED->value);
    expect($payment->fresh()->status)->toBe(PaymentStatus::PAID->value);
    expect($payment->fresh()->external_transaction_id)->toBe('MID-TRX-999');
});

test('cancel expired command cancels old pending bookings without changing room maintenance status', function () {
    ['kamar' => $kamar, 'customer' => $customer] = createRolesAndRoom();

    // Put room in maintenance
    $kamar->update(['status_kamar' => false]);

    $expiredBooking = Pemesanan::create([
        'user_id' => $customer->id,
        'kamar_id' => $kamar->id_kamar,
        'check_in_date' => Carbon::tomorrow()->toDateString(),
        'check_out_date' => Carbon::tomorrow()->addDays(2)->toDateString(),
        'jumlah_tamu' => 1,
        'total_harga' => 1000000,
        'status_pemesanan' => BookingStatus::PENDING->value,
    ]);
    $expiredBooking->timestamps = false;
    $expiredBooking->created_at = Carbon::now()->subMinutes(15);
    $expiredBooking->save();

    $payment = Payment::create([
        'id_pemesanan' => $expiredBooking->id_pemesanan,
        'order_code' => 'RMF-EXP-0001',
        'provider' => 'simulation',
        'payment_method' => 'qris',
        'amount' => 1000000,
        'status' => PaymentStatus::PENDING->value,
    ]);

    $this->artisan('bookings:cancel-expired')->assertExitCode(0);

    expect($expiredBooking->fresh()->status_pemesanan)->toBe(BookingStatus::CANCELLED->value);
    expect($payment->fresh()->status)->toBe(PaymentStatus::EXPIRED->value);
    expect($kamar->fresh()->status_kamar)->toBeFalse();
});

test('admin booking creation for new customer does not use hardcoded password123', function () {
    ['kamar' => $kamar, 'admin' => $admin, 'customer' => $customer] = createRolesAndRoom();

    // Customer cannot access admin bookings
    $this->actingAs($customer)
        ->get(route('admin.pemesanans.index'))
        ->assertForbidden();

    // Admin can access paginated index
    $this->actingAs($admin)
        ->get(route('admin.pemesanans.index'))
        ->assertOk();

    // Admin creates booking with new customer
    $this->actingAs($admin)->post(route('admin.pemesanans.store'), [
        'customer_type' => 'new',
        'new_user_name' => 'Walk-in Guest',
        'new_user_email' => 'walkin@example.com',
        'kamar_id' => $kamar->id_kamar,
        'check_in_date' => Carbon::tomorrow()->toDateString(),
        'check_out_date' => Carbon::tomorrow()->addDays(2)->toDateString(),
        'jumlah_tamu' => 1,
        'total_harga' => 1000000,
        'status_pemesanan' => BookingStatus::CONFIRMED->value,
    ])->assertRedirect(route('admin.pemesanans.index'));

    $newUser = User::where('email', 'walkin@example.com')->first();
    expect($newUser)->not->toBeNull();
    expect(Hash::check('password123', $newUser->password))->toBeFalse();
});
