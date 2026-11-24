<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusKontrak;
use App\Enums\StatusPembayaran;
use App\Enums\StatusUnit;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\KontrakRequest;
use App\Models\KontrakSewa;
use App\Models\Penyewa;
use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KontrakController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->validate([
            'status' => ['nullable', Rule::enum(StatusKontrak::class)],
            'unit_id' => ['nullable', 'integer'],
        ]);

        $kontrak = KontrakSewa::with(['unit.lokasi', 'penyewa'])
            ->when($filter['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filter['unit_id'] ?? null, fn ($q, $id) => $q->where('unit_id', $id))
            ->orderByRaw('status = ? desc', [StatusKontrak::Diajukan->value])
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.kontrak.index', [
            'kontrak' => $kontrak,
            'unitList' => Unit::with('lokasi')->orderBy('nomor_unit')->get(),
            'filter' => $filter,
            'jumlahDiajukan' => KontrakSewa::where('status', StatusKontrak::Diajukan)->count(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.kontrak.form', [
            'kontrak' => new KontrakSewa([
                'unit_id' => $request->integer('unit_id') ?: null,
                'penyewa_id' => $request->integer('penyewa_id') ?: null,
                'tanggal_mulai' => now()->toDateString(),
                'tanggal_selesai' => now()->addYear()->subDay()->toDateString(),
            ]),
            'units' => Unit::with('lokasi')->orderBy('nomor_unit')->get(),
            'penyewaList' => Penyewa::orderBy('nama')->get(),
        ]);
    }

    public function store(KontrakRequest $request): RedirectResponse
    {
        $data = $request->safe()->except(['file_perjanjian', 'hapus_perjanjian']);
        $akanAktif = $data['status'] === StatusKontrak::Aktif->value;

        if ($akanAktif && $this->unitPunyaKontrakAktif((int) $data['unit_id'])) {
            return back()->withInput()->withErrors([
                'unit_id' => 'Unit ini masih memiliki kontrak aktif. Selesaikan kontrak lama dulu.',
            ]);
        }

        if ($request->hasFile('file_perjanjian')) {
            $data['file_perjanjian'] = $request->file('file_perjanjian')->store('perjanjian', 'local');
        }

        $kontrak = DB::transaction(function () use ($data, $akanAktif) {
            $kontrak = KontrakSewa::create($data);

            if ($akanAktif) {
                $this->aktifkanUnitDanTagihanAwal($kontrak);
            }

            return $kontrak;
        });

        return redirect()->route('admin.kontrak.show', $kontrak)->with('success', 'Kontrak sewa berhasil dibuat.');
    }

    public function show(KontrakSewa $kontrak): View
    {
        $kontrak->load([
            'unit.lokasi',
            'penyewa',
            'pembayaran' => fn ($q) => $q->orderBy('jatuh_tempo'),
        ]);

        return view('admin.kontrak.show', compact('kontrak'));
    }

    public function edit(KontrakSewa $kontrak): View
    {
        return view('admin.kontrak.form', [
            'kontrak' => $kontrak->load(['unit.lokasi', 'penyewa']),
            'units' => Unit::with('lokasi')->orderBy('nomor_unit')->get(),
            'penyewaList' => Penyewa::orderBy('nama')->get(),
        ]);
    }

    public function update(KontrakRequest $request, KontrakSewa $kontrak): RedirectResponse
    {
        $data = $request->safe()->only(['periode', 'tanggal_mulai', 'tanggal_selesai', 'tarif', 'catatan']);

        if ($request->hasFile('file_perjanjian')) {
            if ($kontrak->file_perjanjian) {
                Storage::disk('local')->delete($kontrak->file_perjanjian);
            }
            $data['file_perjanjian'] = $request->file('file_perjanjian')->store('perjanjian', 'local');
        } elseif ($request->boolean('hapus_perjanjian') && $kontrak->file_perjanjian) {
            Storage::disk('local')->delete($kontrak->file_perjanjian);
            $data['file_perjanjian'] = null;
        }

        $kontrak->update($data);

        return redirect()->route('admin.kontrak.show', $kontrak)->with('success', 'Kontrak sewa berhasil diperbarui.');
    }

    public function setujui(KontrakSewa $kontrak): RedirectResponse
    {
        if ($kontrak->status !== StatusKontrak::Diajukan) {
            return back()->with('error', 'Hanya pengajuan kontrak berstatus Diajukan yang bisa disetujui.');
        }

        if ($this->unitPunyaKontrakAktif($kontrak->unit_id, $kontrak->id)) {
            return back()->with('error', 'Unit ini masih memiliki kontrak aktif lain. Selesaikan kontrak lama dulu.');
        }

        DB::transaction(function () use ($kontrak) {
            $kontrak->update(['status' => StatusKontrak::Aktif]);
            $this->aktifkanUnitDanTagihanAwal($kontrak);
        });

        return redirect()->route('admin.kontrak.show', $kontrak)->with('success', 'Pengajuan kontrak disetujui. Status unit diubah menjadi Terisi dan tagihan awal dibuat.');
    }

    public function tolak(Request $request, KontrakSewa $kontrak): RedirectResponse
    {
        if ($kontrak->status !== StatusKontrak::Diajukan) {
            return back()->with('error', 'Hanya pengajuan kontrak berstatus Diajukan yang bisa ditolak.');
        }

        $validated = $request->validate([
            'catatan' => ['nullable', 'string', 'max:2000'],
        ]);

        $kontrak->update([
            'status' => StatusKontrak::Ditolak,
            'catatan' => $validated['catatan'] ?? $kontrak->catatan,
        ]);

        return redirect()->route('admin.kontrak.show', $kontrak)->with('success', 'Pengajuan kontrak ditolak.');
    }

    public function selesai(KontrakSewa $kontrak): RedirectResponse
    {
        if ($kontrak->status !== StatusKontrak::Aktif) {
            return back()->with('error', 'Hanya kontrak aktif yang bisa diselesaikan.');
        }

        DB::transaction(function () use ($kontrak) {
            $kontrak->update(['status' => StatusKontrak::Selesai]);

            if ($kontrak->unit->status === StatusUnit::Terisi) {
                $kontrak->unit->update(['status' => StatusUnit::Kosong]);
            }
        });

        return redirect()->route('admin.kontrak.show', $kontrak)->with('success', 'Kontrak selesai. Status unit dikembalikan menjadi Kosong.');
    }

    public function destroy(KontrakSewa $kontrak): RedirectResponse
    {
        if ($kontrak->status === StatusKontrak::Aktif) {
            return back()->with('error', 'Kontrak aktif tidak bisa dihapus. Selesaikan kontrak dulu.');
        }

        if ($kontrak->pembayaran()->where('status', StatusPembayaran::Lunas)->exists()) {
            return back()->with('error', 'Kontrak yang sudah memiliki pembayaran lunas tidak bisa dihapus.');
        }

        if ($kontrak->file_perjanjian) {
            Storage::disk('local')->delete($kontrak->file_perjanjian);
        }

        $kontrak->delete();

        return redirect()->route('admin.kontrak.index')->with('success', 'Kontrak sewa berhasil dihapus.');
    }

    public function perjanjian(KontrakSewa $kontrak): StreamedResponse
    {
        abort_unless($kontrak->file_perjanjian && Storage::disk('local')->exists($kontrak->file_perjanjian), 404);

        return Storage::disk('local')->response($kontrak->file_perjanjian);
    }

    private function unitPunyaKontrakAktif(int $unitId, ?int $kecualiId = null): bool
    {
        return KontrakSewa::query()
            ->where('unit_id', $unitId)
            ->where('status', StatusKontrak::Aktif)
            ->when($kecualiId, fn ($q) => $q->whereKeyNot($kecualiId))
            ->exists();
    }

    private function aktifkanUnitDanTagihanAwal(KontrakSewa $kontrak): void
    {
        $kontrak->unit()->update(['status' => StatusUnit::Terisi]);

        if (! $kontrak->pembayaran()->exists()) {
            $kontrak->pembayaran()->create([
                'jatuh_tempo' => $kontrak->tanggal_mulai,
                'nominal' => $kontrak->tarif,
                'status' => StatusPembayaran::Nunggak,
            ]);
        }
    }
}
