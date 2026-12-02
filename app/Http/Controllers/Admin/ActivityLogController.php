<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $date = $request->query('date');

        $logs = AdminActivityLog::with('user:id,name,role')
            ->when($date, fn ($q) => $q->whereDate('created_at', $date))
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.activity-logs.index', compact('logs', 'date'));
    }
}
