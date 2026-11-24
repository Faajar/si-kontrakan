<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MetodeBayar;
use App\Enums\StatusKontrak;
use App\Enums\StatusPembayaran;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PembayaranRequest;
use App\Models\KontrakSewa;
use App\Models\Pembayaran;
use App\Models\Unit;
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
        $filter = $request->validate([
            'status' => ['nullable', Rule::in(['menunggu', 'nunggak', 'lunas'])],
            'unit_id' => ['nullable', 'integer'],
            'bulan' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
        ]);

        $query = Pembayaran::with(['kontrak.unit.lokasi', 'kontrak.penyewa'])
            ->when(($filter['status'] ?? null) === 'menunggu', fn ($q) => $q->where('status', StatusPembayaran::Nunggak)->whereNotNull('bukti_bayar'))
            ->when(($filter['status'] ?? null) === 'nunggak', fn ($q) => $q->where('status', StatusPembayaran::Nunggak))
            ->when(($filter['status'] ?? null) === 'lunas', fn ($q) => $q->where('status', StatusPembayaran::Lunas))
            ->when($filter['unit_id'] ?? null, fn ($q, $unitId) => $q->whereHas('kontrak', fn ($k) => $k->where('unit_id', $unitId)))
            ->when($filter['bulan'] ?? null, function ($q, $bulan) {
                [$tahun, $bln] = explode('-', $bulan);
                $q->whereYear('jatuh_tempo', (int) $tahun)->whereMonth('jatuh_tempo', (int) $bln);
            });

        $pembayaran = $query
            ->orderByRaw('CASE WHEN status = ? AND bukti_bayar IS NOT NULL THEN 0 WHEN status = ? THEN 1 ELSE 2 END', [
                StatusPembayaran::Nunggak->value,
                StatusPembayaran::Nunggak->value,
            ])
            ->latest('jatuh_tempo')
            ->paginate(15)
            ->withQueryString();

        return view('admin.pembayaran.index', [
            'pembayaran' => $pembayaran,
            'unitList' => Unit::with('lokasi')->orderBy('nomor_unit')->get(),
            'filter' => $filter,
            'menungguVerifikasi' => Pembayaran::where('status', StatusPembayaran::Nunggak)->whereNotNull('bukti_bayar')->count(),
        ]);
    }

    public function create(Request $request): View
    {
        $kontrakList = KontrakSewa::with(['unit.lokasi', 'penyewa', 'pembayaran' => fn ($q) => $q->latest('jatuh_tempo')->limit(1)])
            ->where('status', StatusKontrak::Aktif)
            ->orderBy('id', 'desc')
            ->get();

        return view('admin.pembayaran.create', [
            'kontrakList' => $kontrakList,
            'selectedKontrakId' => $request->integer('kontrak_sewa_id') ?: null,
        ]);
    }

    public function store(PembayaranRequest $request): RedirectResponse
    {
        $data = $request->safe()->except(['bukti_bayar']);
        $lunas = $data['status'] === StatusPembayaran::Lunas->value;

        if ($request->hasFile('bukti_bayar')) {
            $data['bukti_bayar'] = $request->file('bukti_bayar')->store('bukti-bayar', 'local');
        }

        if ($lunas) {
            $data['diverifikasi_pada'] = now();
        } else {
            $data['tanggal_bayar'] = null;
            $data['metode'] = null;
            $data['diverifikasi_pada'] = null;
        }

        $pembayaran = Pembayaran::create($data);

        return redirect()->route('admin.pembayaran.show', $pembayaran)->with('success', 'Tagihan berhasil ditambahkan.');
    }

    public function show(Pembayaran $pembayaran): View
    {
        $pembayaran->load(['kontrak.unit.lokasi', 'kontrak.penyewa']);

        return view('admin.pembayaran.show', compact('pembayaran'));
    }

    public function verifikasi(Request $request, Pembayaran $pembayaran): RedirectResponse
    {
        if ($pembayaran->status === StatusPembayaran::Lunas) {
            return back()->with('error', 'Tagihan ini sudah berstatus Lunas.');
        }

        $validated = $request->validate([
            'tanggal_bayar' => ['required', 'date'],
            'metode' => ['required', Rule::enum(MetodeBayar::class)],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ]);

        $pembayaran->update([
            'status' => StatusPembayaran::Lunas,
            'tanggal_bayar' => $validated['tanggal_bayar'],
            'metode' => $validated['metode'],
            'diverifikasi_pada' => now(),
            'catatan' => $validated['catatan'] ?? $pembayaran->catatan,
        ]);

        return redirect()->route('admin.pembayaran.show', $pembayaran)->with('success', 'Pembayaran berhasil diverifikasi sebagai Lunas.');
    }

    public function tolakBukti(Request $request, Pembayaran $pembayaran): RedirectResponse
    {
        if (! $pembayaran->menungguVerifikasi()) {
            return back()->with('error', 'Tidak ada bukti bayar yang menunggu verifikasi pada tagihan ini.');
        }

        $validated = $request->validate([
            'catatan' => ['required', 'string', 'max:2000'],
        ], [], [
            'catatan' => 'alasan penolakan',
        ]);

        if ($pembayaran->bukti_bayar) {
            Storage::disk('local')->delete($pembayaran->bukti_bayar);
        }

        $pembayaran->update([
            'bukti_bayar' => null,
            'tanggal_bayar' => null,
            'metode' => null,
            'diverifikasi_pada' => null,
            'status' => StatusPembayaran::Nunggak,
            'catatan' => $validated['catatan'],
        ]);

        return redirect()->route('admin.pembayaran.show', $pembayaran)->with('success', 'Bukti bayar ditolak. Penyewa dapat mengunggah ulang bukti yang valid.');
    }

    public function batalkanLunas(Pembayaran $pembayaran): RedirectResponse
    {
        if ($pembayaran->status !== StatusPembayaran::Lunas) {
            return back()->with('error', 'Tagihan ini belum berstatus Lunas.');
        }

        $pembayaran->update([
            'status' => StatusPembayaran::Nunggak,
            'diverifikasi_pada' => null,
        ]);

        return redirect()->route('admin.pembayaran.show', $pembayaran)->with('success', 'Status pembayaran dikembalikan menjadi Nunggak.');
    }

    public function destroy(Pembayaran $pembayaran): RedirectResponse
    {
        if ($pembayaran->status === StatusPembayaran::Lunas) {
            return back()->with('error', 'Pembayaran yang sudah lunas tidak bisa dihapus.');
        }

        if ($pembayaran->bukti_bayar) {
            Storage::disk('local')->delete($pembayaran->bukti_bayar);
        }

        $pembayaran->delete();

        return redirect()->route('admin.pembayaran.index')->with('success', 'Tagihan berhasil dihapus.');
    }

    public function bukti(Pembayaran $pembayaran): StreamedResponse
    {
        abort_unless($pembayaran->bukti_bayar && Storage::disk('local')->exists($pembayaran->bukti_bayar), 404);

        return Storage::disk('local')->response($pembayaran->bukti_bayar);
    }
}
