<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotifikasiController extends Controller
{
    public function index(Request $request): View
    {
        $notifikasi = $request->user()->notifications()->paginate(15);

        return view('notifikasi.index', [
            'notifikasi' => $notifikasi,
            'belumDibaca' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    public function baca(Request $request, string $id): RedirectResponse
    {
        $item = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $item->markAsRead();

        $tautan = $item->data['tautan'] ?? route('dashboard', absolute: false);

        return redirect()->to($tautan);
    }

    public function bacaSemua(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('success', 'Semua notifikasi telah ditandai dibaca.');
    }
}
