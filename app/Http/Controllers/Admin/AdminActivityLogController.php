<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class AdminActivityLogController extends Controller
{
    public function __invoke(Request $request): View
    {
        $query = ActivityLog::with('user')->latest();

        if ($action = $request->input('action')) {
            $query->where('action', $action);
        }

        if ($search = $request->input('q')) {
            $pattern = '%' . mb_strtolower(trim($search)) . '%';
            $query->whereHas('user', fn ($q) => $q->whereRaw('LOWER(name) LIKE ?', [$pattern]));
        }

        $logs = $query->paginate(20)->withQueryString();

        $actions = ActivityLog::distinct()->orderBy('action')->pluck('action');

        return view('admin.logs.index', compact('logs', 'actions'));
    }
}
