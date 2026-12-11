<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Kamar;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CalendarController extends Controller
{
    /**
     * Menampilkan kalender okupansi (timeline 14 hari) per nomor kamar.
     */
    public function index(Request $request): View
    {
        $startDate = $request->filled('start_date')
            ? Carbon::parse($request->input('start_date'))->startOfDay()
            : Carbon::today();

        $daysCount = 14;
        $endDate = $startDate->copy()->addDays($daysCount - 1);

        $dates = [];
        for ($i = 0; $i < $daysCount; $i++) {
            $dates[] = $startDate->copy()->addDays($i);
        }

        $kamars = Kamar::with([
            'tipeKamar',
            'pemesanans' => function ($query) use ($startDate, $endDate) {
                $query->with('user')
                    ->whereIn('status_pemesanan', BookingStatus::blockingStatuses())
                    ->where('check_in_date', '<=', $endDate->toDateString())
                    ->where('check_out_date', '>', $startDate->toDateString());
            },
        ])->orderBy('nomor_kamar', 'asc')->get();

        return view('Admin.calendar.index', compact('kamars', 'dates', 'startDate', 'endDate'));
    }
}
