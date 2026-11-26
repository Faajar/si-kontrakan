<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LokasiRequest;
use App\Models\ActivityLog;
use App\Models\Lokasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class LokasiController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Lokasi::class);

        $cari = trim((string) $request->string('q'));

        $lokasi = Lokasi::withCount('units')
            ->when($cari !== '', function ($q) use ($cari) {
                $q->where(function ($sub) use ($cari) {
                    $sub->where('nama', 'like', "%{$cari}%")
                        ->orWhere('alamat', 'like', "%{$cari}%")
                        ->orWhere('lingkungan_sekitar', 'like', "%{$cari}%");
                });
            })
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        return view('admin.lokasi.index', compact('lokasi', 'cari'));
    }

    public function create(): View
    {
        Gate::authorize('create', Lokasi::class);

        return view('admin.lokasi.form', ['lokasi' => new Lokasi]);
    }

    public function store(LokasiRequest $request): RedirectResponse
    {
        Gate::authorize('create', Lokasi::class);

        $lokasi = Lokasi::create($request->validated());
        ActivityLog::catat('tambah_lokasi', 'Master Lokasi', "Menambahkan lokasi {$lokasi->nama}.");

        return redirect()->route('admin.lokasi.index')->with('success', 'Lokasi berhasil ditambahkan.');
    }

    public function show(Lokasi $lokasi): View
    {
        Gate::authorize('view', $lokasi);

        $lokasi->load(['units' => fn ($q) => $q->orderBy('nomor_unit')]);

        return view('admin.lokasi.show', compact('lokasi'));
    }

    public function edit(Lokasi $lokasi): View
    {
        Gate::authorize('update', $lokasi);

        return view('admin.lokasi.form', compact('lokasi'));
    }

    public function update(LokasiRequest $request, Lokasi $lokasi): RedirectResponse
    {
        Gate::authorize('update', $lokasi);

        $lokasi->update($request->validated());
        ActivityLog::catat('ubah_lokasi', 'Master Lokasi', "Memperbarui lokasi {$lokasi->nama}.");

        return redirect()->route('admin.lokasi.show', $lokasi)->with('success', 'Lokasi berhasil diperbarui.');
    }

    public function destroy(Lokasi $lokasi): RedirectResponse
    {
        Gate::authorize('delete', $lokasi);

        if ($lokasi->units()->exists()) {
            return back()->with('error', 'Lokasi masih punya unit. Pindahkan atau hapus unitnya dulu.');
        }

        $nama = $lokasi->nama;
        $lokasi->delete();
        ActivityLog::catat('hapus_lokasi', 'Master Lokasi', "Menghapus lokasi {$nama}.");

        return redirect()->route('admin.lokasi.index')->with('success', 'Lokasi berhasil dihapus.');
    }
}
