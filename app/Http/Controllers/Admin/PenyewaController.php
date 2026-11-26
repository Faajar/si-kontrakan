<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusKontrak;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PenyewaRequest;
use App\Models\Penyewa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PenyewaController extends Controller
{
    public function index(Request $request): View
    {
        $cari = trim((string) $request->string('cari'));

        $penyewa = Penyewa::query()
            ->with(['kontrak' => fn ($q) => $q->where('status', StatusKontrak::Aktif)->with('unit')])
            ->when($cari !== '', function ($q) use ($cari) {
                $q->where(function ($sub) use ($cari) {
                    $sub->where('nama', 'like', "%{$cari}%")
                        ->orWhere('nik', 'like', "%{$cari}%")
                        ->orWhere('no_whatsapp', 'like', "%{$cari}%");
                });
            })
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        return view('admin.penyewa.index', [
            'penyewa' => $penyewa,
            'cari' => $cari,
        ]);
    }

    public function create(): View
    {
        return view('admin.penyewa.form', ['penyewa' => new Penyewa]);
    }

    public function store(PenyewaRequest $request): RedirectResponse
    {
        $data = $request->safe()->except(['foto_ktp', 'hapus_ktp']);

        if ($request->hasFile('foto_ktp')) {
            $data['foto_ktp'] = $request->file('foto_ktp')->store('ktp', 'local');
        }

        $penyewa = Penyewa::create($data);

        return redirect()->route('admin.penyewa.show', $penyewa)->with('success', 'Data penyewa berhasil ditambahkan.');
    }

    public function show(Penyewa $penyewa): View
    {
        $penyewa->load([
            'user',
            'kontrak' => fn ($q) => $q->with('unit.lokasi')->latest('tanggal_mulai'),
        ]);

        return view('admin.penyewa.show', compact('penyewa'));
    }

    public function edit(Penyewa $penyewa): View
    {
        return view('admin.penyewa.form', compact('penyewa'));
    }

    public function update(PenyewaRequest $request, Penyewa $penyewa): RedirectResponse
    {
        $data = $request->safe()->except(['foto_ktp', 'hapus_ktp']);

        if ($request->hasFile('foto_ktp')) {
            if ($penyewa->foto_ktp) {
                Storage::disk('local')->delete($penyewa->foto_ktp);
            }
            $data['foto_ktp'] = $request->file('foto_ktp')->store('ktp', 'local');
        } elseif ($request->boolean('hapus_ktp') && $penyewa->foto_ktp) {
            Storage::disk('local')->delete($penyewa->foto_ktp);
            $data['foto_ktp'] = null;
        }

        $penyewa->update($data);

        return redirect()->route('admin.penyewa.show', $penyewa)->with('success', 'Data penyewa berhasil diperbarui.');
    }

    public function destroy(Penyewa $penyewa): RedirectResponse
    {
        abort_unless(request()->user()?->isAdmin(), 403);

        if ($penyewa->kontrak()->exists()) {
            return back()->with('error', 'Penyewa punya riwayat kontrak, tidak bisa dihapus.');
        }

        if ($penyewa->foto_ktp) {
            Storage::disk('local')->delete($penyewa->foto_ktp);
        }

        $penyewa->delete();

        return redirect()->route('admin.penyewa.index')->with('success', 'Data penyewa berhasil dihapus.');
    }

    public function ktp(Penyewa $penyewa): StreamedResponse
    {
        abort_unless($penyewa->foto_ktp && Storage::disk('local')->exists($penyewa->foto_ktp), 404);

        return Storage::disk('local')->response($penyewa->foto_ktp);
    }
}
