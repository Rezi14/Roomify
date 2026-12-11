<?php

use App\Services\BookingService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('bookings:cancel-expired', function (BookingService $bookingService) {
    $count = $bookingService->cancelExpiredPendingBookings();
    $this->info("Cancelled {$count} expired pending booking(s).");
})->purpose('Cancel pending bookings whose payment window has expired');

Schedule::command('bookings:cancel-expired')->everyMinute();
