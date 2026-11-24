<?php

namespace App\Http\Controllers\Penyewa;

use App\Enums\JenisPerbaikan;
use App\Enums\StatusKontrak;
use App\Enums\StatusPerbaikan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Penyewa\KerusakanRequest;
use App\Models\Perbaikan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KerusakanController extends Controller
{
    public function index(Request $request): View
    {
        $penyewa = $request->user()->penyewa;

        $kontrakAktif = $penyewa?->kontrak()
            ->with('unit.lokasi')
            ->where('status', StatusKontrak::Aktif)
            ->latest('tanggal_mulai')
            ->first();

        $laporan = $penyewa
            ? Perbaikan::with('unit.lokasi')
                ->where('penyewa_id', $penyewa->id)
                ->latest('tanggal_lapor')
                ->latest('id')
                ->paginate(10)
            : collect();

        return view('penyewa.kerusakan.index', [
            'kontrakAktif' => $kontrakAktif,
            'laporan' => $laporan,
        ]);
    }

    public function store(KerusakanRequest $request): RedirectResponse
    {
        $penyewa = $request->user()->penyewa;

        $kontrakAktif = $penyewa?->kontrak()
            ->where('status', StatusKontrak::Aktif)
            ->latest('tanggal_mulai')
            ->first();

        if (! $kontrakAktif) {
            return back()->with('error', 'Anda harus memiliki kontrak sewa aktif untuk melaporkan kerusakan.');
        }

        $fotoPath = $request->hasFile('foto')
            ? $request->file('foto')->store('perbaikan', 'local')
            : null;

        Perbaikan::create([
            'unit_id' => $kontrakAktif->unit_id,
            'penyewa_id' => $penyewa->id,
            'jenis' => JenisPerbaikan::Kerusakan,
            'judul' => $request->string('judul')->toString(),
            'deskripsi' => $request->string('deskripsi')->toString(),
            'foto' => $fotoPath,
            'tanggal_lapor' => now()->toDateString(),
            'status' => StatusPerbaikan::Dilaporkan,
        ]);

        return redirect()->route('penyewa.kerusakan.index')->with('success', 'Laporan kerusakan berhasil dikirim ke pemilik.');
    }

    public function foto(Request $request, Perbaikan $perbaikan): StreamedResponse
    {
        abort_unless($perbaikan->penyewa_id === $request->user()->penyewa?->id, 403);
        abort_unless($perbaikan->foto && Storage::disk('local')->exists($perbaikan->foto), 404);

        return Storage::disk('local')->response($perbaikan->foto);
    }
}
