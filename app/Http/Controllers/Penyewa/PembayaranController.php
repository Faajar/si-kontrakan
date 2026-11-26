<?php

namespace App\Http\Controllers\Penyewa;

use App\Enums\StatusPembayaran;
use App\Http\Controllers\Controller;
use App\Http\Requests\Penyewa\UnggahBuktiRequest;
use App\Models\ActivityLog;
use App\Models\Pembayaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PembayaranController extends Controller
{
    public function index(Request $request): View
    {
        $penyewa = $request->user()->penyewa;

        $filter = $request->validate([
            'status' => ['nullable', Rule::in(['nunggak', 'menunggu', 'lunas'])],
            'bulan' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
        ]);

        $pembayaran = $penyewa
            ? Pembayaran::with(['kontrak.unit.lokasi'])
                ->whereHas('kontrak', fn ($q) => $q->where('penyewa_id', $penyewa->id))
                ->when(($filter['status'] ?? null) === 'menunggu', fn ($q) => $q->where('status', StatusPembayaran::Nunggak)->whereNotNull('bukti_bayar'))
                ->when(($filter['status'] ?? null) === 'nunggak', fn ($q) => $q->where('status', StatusPembayaran::Nunggak))
                ->when(($filter['status'] ?? null) === 'lunas', fn ($q) => $q->where('status', StatusPembayaran::Lunas))
                ->when($filter['bulan'] ?? null, function ($q, $bulan) {
                    [$tahun, $bln] = explode('-', $bulan);
                    $q->whereYear('jatuh_tempo', (int) $tahun)->whereMonth('jatuh_tempo', (int) $bln);
                })
                ->orderByRaw('status = ? desc', [StatusPembayaran::Nunggak->value])
                ->latest('jatuh_tempo')
                ->paginate(15)
                ->withQueryString()
            : collect();

        $totalNunggak = $penyewa
            ? Pembayaran::whereHas('kontrak', fn ($q) => $q->where('penyewa_id', $penyewa->id))
                ->where('status', StatusPembayaran::Nunggak)
                ->sum('nominal')
            : 0;

        $totalLunas = $penyewa
            ? Pembayaran::whereHas('kontrak', fn ($q) => $q->where('penyewa_id', $penyewa->id))
                ->where('status', StatusPembayaran::Lunas)
                ->sum('nominal')
            : 0;

        return view('penyewa.pembayaran.index', [
            'pembayaran' => $pembayaran,
            'totalNunggak' => $totalNunggak,
            'totalLunas' => $totalLunas,
            'filter' => $filter,
            'rekeningTransfer' => config('kontrakan.rekening_transfer', []),
        ]);
    }

    public function unggah(UnggahBuktiRequest $request, Pembayaran $pembayaran): RedirectResponse
    {
        if ($pembayaran->status === StatusPembayaran::Lunas) {
            return back()->with('error', 'Tagihan ini sudah berstatus Lunas.');
        }

        if ($pembayaran->bukti_bayar) {
            Storage::disk('local')->delete($pembayaran->bukti_bayar);
        }

        $path = $request->file('bukti_bayar')->store('bukti-bayar', 'local');

        $pembayaran->update([
            'tanggal_bayar' => $request->string('tanggal_bayar')->toString(),
            'metode' => $request->string('metode')->toString(),
            'bukti_bayar' => $path,
            'catatan' => $request->input('catatan'),
        ]);

        ActivityLog::catat('unggah_bukti_bayar', 'Pembayaran', "Mengunggah bukti pembayaran tagihan #{$pembayaran->id}.");

        return redirect()->route('penyewa.pembayaran.index')->with('success', 'Bukti pembayaran berhasil diunggah. Menunggu verifikasi pemilik.');
    }

    public function bukti(Request $request, Pembayaran $pembayaran): StreamedResponse
    {
        abort_unless($pembayaran->kontrak->penyewa_id === $request->user()->penyewa?->id, 403);
        abort_unless($pembayaran->bukti_bayar && Storage::disk('local')->exists($pembayaran->bukti_bayar), 404);

        return Storage::disk('local')->response($pembayaran->bukti_bayar);
    }
}
