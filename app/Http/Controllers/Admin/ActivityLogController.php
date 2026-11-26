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
        abort_unless($request->user()?->isAdmin(), 403);

        $filter = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'modul' => ['nullable', 'string', 'max:50'],
            'tanggal' => ['nullable', 'date'],
        ]);

        $logs = ActivityLog::with('user')
            ->when($filter['q'] ?? null, function ($q, $search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('deskripsi', 'like', "%{$search}%")
                        ->orWhere('aksi', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($filter['modul'] ?? null, fn ($q, $m) => $q->where('modul', $m))
            ->when($filter['tanggal'] ?? null, fn ($q, $t) => $q->whereDate('created_at', $t))
            ->latest('created_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $modulList = ActivityLog::query()->select('modul')->distinct()->orderBy('modul')->pluck('modul');

        return view('admin.logs.index', [
            'logs' => $logs,
            'filter' => $filter,
            'modulList' => $modulList,
        ]);
    }
}
