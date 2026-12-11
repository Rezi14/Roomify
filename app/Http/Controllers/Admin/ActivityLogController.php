<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $action = $request->input('action');

        $logs = ActivityLog::with('user')
            ->when($action, fn ($q) => $q->where('action', $action))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $actions = ActivityLog::query()->select('action')->distinct()->orderBy('action')->pluck('action');

        return view('Admin.audit-logs.index', compact('logs', 'actions', 'action'));
    }
}
