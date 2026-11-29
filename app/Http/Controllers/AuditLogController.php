<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $logs = AuditLog::query()
            ->with('user')
            ->when($request->filled('action'), fn ($q) => $q->where('action', 'like', $request->query('action') . '%'))
            ->latest('created_at')->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('audit.index', ['logs' => $logs]);
    }
}
