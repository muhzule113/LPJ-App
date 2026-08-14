<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->hasPermission('audit.view'), 403);
        $logs = AuditLog::query()->with('actor')->when($request->filled('action'), fn ($q) => $q->where('action', 'like', '%'.$request->string('action').'%'))->latest('occurred_at')->paginate(25)->withQueryString();

        return view('audit.index', compact('logs'));
    }
}
