<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusKontrak;
use App\Enums\StatusPembayaran;
use App\Enums\StatusUnit;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\KontrakRequest;
use App\Models\ActivityLog;
use App\Models\KontrakSewa;
use App\Models\Penyewa;
use App\Models\Unit;
use App\Notifications\StatusTransaksiNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KontrakController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', KontrakSewa::class);

        $filter = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(StatusKontrak::class)],
            'unit_id' => ['nullable', 'integer'],
            'dari_tanggal' => ['nullable', 'date'],
            'sampai_tanggal' => ['nullable', 'date', 'after_or_equal:dari_tanggal'],
        ]);

        $kontrak = KontrakSewa::with(['unit.lokasi', 'penyewa'])
            ->when($filter['q'] ?? null, function ($q, $search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('catatan', 'like', "%{$search}%")
                        ->orWhereHas('penyewa', fn ($p) => $p->where('nama', 'like', "%{$search}%")
                            ->orWhere('nik', 'like', "%{$search}%")
                            ->orWhere('no_whatsapp', 'like', "%{$search}%"))
                        ->orWhereHas('unit', fn ($u) => $u->where('nomor_unit', 'like', "%{$search}%")
                            ->orWhereHas('lokasi', fn ($l) => $l->where('nama', 'like', "%{$search}%")));
                });
            })
            ->when($filter['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filter['unit_id'] ?? null, fn ($q, $id) => $q->where('unit_id', $id))
            ->when($filter['dari_tanggal'] ?? null, fn ($q, $d) => $q->whereDate('tanggal_mulai', '>=', $d))
            ->when($filter['sampai_tanggal'] ?? null, fn ($q, $d) => $q->whereDate('tanggal_mulai', '<=', $d))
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
        Gate::authorize('create', KontrakSewa::class);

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
        Gate::authorize('create', KontrakSewa::class);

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

        $kontrak->load(['unit', 'penyewa.user']);
        ActivityLog::catat('buat_kontrak', 'Kontrak Sewa', "Membuat kontrak unit {$kontrak->unit->nomor_unit} untuk {$kontrak->penyewa->nama} ({$kontrak->status->label()}).");

        return redirect()->route('admin.kontrak.show', $kontrak)->with('success', 'Kontrak sewa berhasil dibuat.');
    }

    public function show(KontrakSewa $kontrak): View
    {
        Gate::authorize('view', $kontrak);

        $kontrak->load([
            'unit.lokasi',
            'penyewa',
            'pembayaran' => fn ($q) => $q->orderBy('jatuh_tempo'),
        ]);

        return view('admin.kontrak.show', compact('kontrak'));
    }

    public function edit(KontrakSewa $kontrak): View
    {
        Gate::authorize('update', $kontrak);

        return view('admin.kontrak.form', [
            'kontrak' => $kontrak->load(['unit.lokasi', 'penyewa']),
            'units' => Unit::with('lokasi')->orderBy('nomor_unit')->get(),
            'penyewaList' => Penyewa::orderBy('nama')->get(),
        ]);
    }

    public function update(KontrakRequest $request, KontrakSewa $kontrak): RedirectResponse
    {
        Gate::authorize('update', $kontrak);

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

        ActivityLog::catat('ubah_kontrak', 'Kontrak Sewa', "Memperbarui kontrak #{$kontrak->id} unit {$kontrak->unit->nomor_unit}.");

        return redirect()->route('admin.kontrak.show', $kontrak)->with('success', 'Kontrak sewa berhasil diperbarui.');
    }

    public function setujui(KontrakSewa $kontrak): RedirectResponse
    {
        Gate::authorize('changeStatus', $kontrak);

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

        $kontrak->load(['unit', 'penyewa.user']);
        $kontrak->penyewa?->user?->notify(new StatusTransaksiNotification(
            judul: 'Pengajuan Kontrak Disetujui',
            pesan: "Kontrak sewa unit {$kontrak->unit->nomor_unit} telah disetujui dan berstatus Aktif.",
            tautan: route('penyewa.pembayaran.index', absolute: false),
            kategori: 'success',
        ));
        ActivityLog::catat('setujui_kontrak', 'Kontrak Sewa', "Menyetujui kontrak unit {$kontrak->unit->nomor_unit} untuk {$kontrak->penyewa->nama}.");

        return redirect()->route('admin.kontrak.show', $kontrak)->with('success', 'Pengajuan kontrak disetujui. Status unit diubah menjadi Terisi dan tagihan awal dibuat.');
    }

    public function tolak(Request $request, KontrakSewa $kontrak): RedirectResponse
    {
        Gate::authorize('changeStatus', $kontrak);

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

        $kontrak->load(['unit', 'penyewa.user']);
        $kontrak->penyewa?->user?->notify(new StatusTransaksiNotification(
            judul: 'Pengajuan Kontrak Ditolak',
            pesan: "Pengajuan kontrak unit {$kontrak->unit->nomor_unit} ditolak.".($kontrak->catatan ? " Catatan: {$kontrak->catatan}" : ''),
            tautan: route('dashboard', absolute: false),
            kategori: 'danger',
        ));
        ActivityLog::catat('tolak_kontrak', 'Kontrak Sewa', "Menolak pengajuan kontrak unit {$kontrak->unit->nomor_unit} oleh {$kontrak->penyewa->nama}.");

        return redirect()->route('admin.kontrak.show', $kontrak)->with('success', 'Pengajuan kontrak ditolak.');
    }

    public function selesai(KontrakSewa $kontrak): RedirectResponse
    {
        Gate::authorize('changeStatus', $kontrak);

        if ($kontrak->status !== StatusKontrak::Aktif) {
            return back()->with('error', 'Hanya kontrak aktif yang bisa diselesaikan.');
        }

        DB::transaction(function () use ($kontrak) {
            $kontrak->update(['status' => StatusKontrak::Selesai]);

            if ($kontrak->unit->status === StatusUnit::Terisi) {
                $kontrak->unit->update(['status' => StatusUnit::Kosong]);
            }
        });

        $kontrak->load(['unit', 'penyewa.user']);
        $kontrak->penyewa?->user?->notify(new StatusTransaksiNotification(
            judul: 'Masa Kontrak Selesai',
            pesan: "Kontrak sewa unit {$kontrak->unit->nomor_unit} telah diselesaikan.",
            tautan: route('dashboard', absolute: false),
            kategori: 'info',
        ));
        ActivityLog::catat('selesaikan_kontrak', 'Kontrak Sewa', "Menyelesaikan kontrak unit {$kontrak->unit->nomor_unit} ({$kontrak->penyewa->nama}).");

        return redirect()->route('admin.kontrak.show', $kontrak)->with('success', 'Kontrak selesai. Status unit dikembalikan menjadi Kosong.');
    }

    public function destroy(KontrakSewa $kontrak): RedirectResponse
    {
        Gate::authorize('delete', $kontrak);

        if ($kontrak->status === StatusKontrak::Aktif) {
            return back()->with('error', 'Kontrak aktif tidak bisa dihapus. Selesaikan kontrak dulu.');
        }

        if ($kontrak->pembayaran()->where('status', StatusPembayaran::Lunas)->exists()) {
            return back()->with('error', 'Kontrak yang sudah memiliki pembayaran lunas tidak bisa dihapus.');
        }

        if ($kontrak->file_perjanjian) {
            Storage::disk('local')->delete($kontrak->file_perjanjian);
        }

        $nomorUnit = $kontrak->unit?->nomor_unit ?? '#'.$kontrak->id;
        $kontrak->delete();

        ActivityLog::catat('hapus_kontrak', 'Kontrak Sewa', "Menghapus data kontrak unit {$nomorUnit}.");

        return redirect()->route('admin.kontrak.index')->with('success', 'Kontrak sewa berhasil dihapus.');
    }

    public function perjanjian(KontrakSewa $kontrak): StreamedResponse
    {
        Gate::authorize('view', $kontrak);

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
