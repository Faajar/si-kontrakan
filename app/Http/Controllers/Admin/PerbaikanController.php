<?php

namespace App\Http\Controllers\Admin;

use App\Enums\JenisPerbaikan;
use App\Enums\KategoriPengeluaran;
use App\Enums\StatusPerbaikan;
use App\Enums\StatusUnit;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PerbaikanRequest;
use App\Models\ActivityLog;
use App\Models\Pengeluaran;
use App\Models\Perbaikan;
use App\Models\Unit;
use App\Notifications\StatusTransaksiNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PerbaikanController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Perbaikan::class);

        $filter = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(StatusPerbaikan::class)],
            'jenis' => ['nullable', Rule::enum(JenisPerbaikan::class)],
            'unit_id' => ['nullable', 'integer'],
            'dari_tanggal' => ['nullable', 'date'],
            'sampai_tanggal' => ['nullable', 'date', 'after_or_equal:dari_tanggal'],
        ]);

        $perbaikan = Perbaikan::with(['unit.lokasi', 'pelapor'])
            ->withSum('biaya', 'nominal')
            ->when($filter['q'] ?? null, function ($q, $search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('judul', 'like', "%{$search}%")
                        ->orWhere('deskripsi', 'like', "%{$search}%")
                        ->orWhereHas('pelapor', fn ($p) => $p->where('nama', 'like', "%{$search}%"))
                        ->orWhereHas('unit', fn ($u) => $u->where('nomor_unit', 'like', "%{$search}%"));
                });
            })
            ->when($filter['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filter['jenis'] ?? null, fn ($q, $j) => $q->where('jenis', $j))
            ->when($filter['unit_id'] ?? null, fn ($q, $id) => $q->where('unit_id', $id))
            ->when($filter['dari_tanggal'] ?? null, fn ($q, $d) => $q->whereDate('tanggal_lapor', '>=', $d))
            ->when($filter['sampai_tanggal'] ?? null, fn ($q, $d) => $q->whereDate('tanggal_lapor', '<=', $d))
            ->orderByRaw('CASE status WHEN ? THEN 0 WHEN ? THEN 1 ELSE 2 END', [
                StatusPerbaikan::Dilaporkan->value,
                StatusPerbaikan::Diproses->value,
            ])
            ->latest('tanggal_lapor')
            ->paginate(15)
            ->withQueryString();

        return view('admin.perbaikan.index', [
            'perbaikan' => $perbaikan,
            'unitList' => Unit::with('lokasi')->orderBy('nomor_unit')->get(),
            'filter' => $filter,
            'laporanBaru' => Perbaikan::where('status', StatusPerbaikan::Dilaporkan)->count(),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Perbaikan::class);

        return view('admin.perbaikan.form', [
            'perbaikan' => new Perbaikan([
                'unit_id' => $request->integer('unit_id') ?: null,
                'jenis' => JenisPerbaikan::Kerusakan,
                'status' => StatusPerbaikan::Dilaporkan,
                'tanggal_lapor' => now()->toDateString(),
            ]),
            'unitList' => Unit::with('lokasi')->orderBy('nomor_unit')->get(),
        ]);
    }

    public function store(PerbaikanRequest $request): RedirectResponse
    {
        Gate::authorize('create', Perbaikan::class);

        $data = $request->safe()->except(['foto', 'hapus_foto', 'tandai_unit_perbaikan']);

        if ($request->hasFile('foto')) {
            $data['foto'] = $request->file('foto')->store('perbaikan', 'local');
        }

        if ($data['status'] === StatusPerbaikan::Selesai->value && empty($data['tanggal_selesai'])) {
            $data['tanggal_selesai'] = now()->toDateString();
        }

        $perbaikan = Perbaikan::create($data);

        if ($request->boolean('tandai_unit_perbaikan') && ! $perbaikan->status->isFinal()) {
            $perbaikan->unit()->update(['status' => StatusUnit::Perbaikan]);
        }

        $perbaikan->load('unit');
        ActivityLog::catat('catat_perbaikan', 'Perbaikan & Upgrade', "Mencatat {$perbaikan->jenis->label()} unit {$perbaikan->unit->nomor_unit}: {$perbaikan->judul}.");

        return redirect()->route('admin.perbaikan.show', $perbaikan)->with('success', 'Catatan perbaikan/upgrade berhasil ditambahkan.');
    }

    public function show(Perbaikan $perbaikan): View
    {
        Gate::authorize('view', $perbaikan);

        $perbaikan->load([
            'unit.lokasi',
            'pelapor',
            'biaya' => fn ($q) => $q->latest('tanggal')->latest('id'),
        ]);

        return view('admin.perbaikan.show', [
            'perbaikan' => $perbaikan,
            'totalBiaya' => $perbaikan->biaya->sum('nominal'),
        ]);
    }

    public function edit(Perbaikan $perbaikan): View
    {
        Gate::authorize('update', $perbaikan);

        return view('admin.perbaikan.form', [
            'perbaikan' => $perbaikan,
            'unitList' => Unit::with('lokasi')->orderBy('nomor_unit')->get(),
        ]);
    }

    public function update(PerbaikanRequest $request, Perbaikan $perbaikan): RedirectResponse
    {
        Gate::authorize('update', $perbaikan);

        $data = $request->safe()->except(['foto', 'hapus_foto', 'tandai_unit_perbaikan']);

        if ($request->hasFile('foto')) {
            if ($perbaikan->foto) {
                Storage::disk('local')->delete($perbaikan->foto);
            }
            $data['foto'] = $request->file('foto')->store('perbaikan', 'local');
        } elseif ($request->boolean('hapus_foto') && $perbaikan->foto) {
            Storage::disk('local')->delete($perbaikan->foto);
            $data['foto'] = null;
        }

        if ($data['status'] === StatusPerbaikan::Selesai->value && empty($data['tanggal_selesai'])) {
            $data['tanggal_selesai'] = now()->toDateString();
        }

        $perbaikan->update($data);

        ActivityLog::catat('ubah_perbaikan', 'Perbaikan & Upgrade', "Memperbarui data perbaikan #{$perbaikan->id}: {$perbaikan->judul}.");

        return redirect()->route('admin.perbaikan.show', $perbaikan)->with('success', 'Catatan perbaikan/upgrade berhasil diperbarui.');
    }

    public function ubahStatus(Request $request, Perbaikan $perbaikan): RedirectResponse
    {
        Gate::authorize('changeStatus', $perbaikan);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(StatusPerbaikan::class)],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:'.$perbaikan->tanggal_lapor->toDateString()],
        ]);

        $statusBaru = StatusPerbaikan::from($validated['status']);

        if (! $perbaikan->status->canTransitionTo($statusBaru)) {
            return back()->with('error', "Status tidak dapat diubah mundur dari {$perbaikan->status->label()} ke {$statusBaru->label()}.");
        }

        $tanggalSelesai = $statusBaru === StatusPerbaikan::Selesai
            ? (! empty($validated['tanggal_selesai']) ? $validated['tanggal_selesai'] : now()->toDateString())
            : null;

        $perbaikan->update([
            'status' => $statusBaru,
            'tanggal_selesai' => $tanggalSelesai,
        ]);

        $perbaikan->load(['unit', 'pelapor.user']);
        $perbaikan->pelapor?->user?->notify(new StatusTransaksiNotification(
            judul: 'Status Laporan Kerusakan Diperbarui',
            pesan: "Laporan '{$perbaikan->judul}' (Unit {$perbaikan->unit->nomor_unit}) kini berstatus {$statusBaru->label()}.",
            tautan: route('penyewa.kerusakan.index', absolute: false),
            kategori: $statusBaru === StatusPerbaikan::Ditolak ? 'danger' : 'info',
        ));
        ActivityLog::catat('status_perbaikan', 'Perbaikan & Upgrade', "Mengubah status perbaikan '{$perbaikan->judul}' menjadi {$statusBaru->label()}.");

        return redirect()->route('admin.perbaikan.show', $perbaikan)->with('success', 'Status perbaikan berhasil diperbarui.');
    }

    public function tambahBiaya(Request $request, Perbaikan $perbaikan): RedirectResponse
    {
        Gate::authorize('update', $perbaikan);

        $validated = $request->validate([
            'kategori' => ['required', Rule::enum(KategoriPengeluaran::class)],
            'tanggal' => ['required', 'date'],
            'keterangan' => ['required', 'string', 'max:255'],
            'nominal' => ['required', 'integer', 'min:1', 'max:10000000000'],
        ]);

        $perbaikan->biaya()->create([
            'unit_id' => $perbaikan->unit_id,
            'kategori' => $validated['kategori'],
            'tanggal' => $validated['tanggal'],
            'keterangan' => $validated['keterangan'],
            'nominal' => $validated['nominal'],
        ]);

        ActivityLog::catat('tambah_biaya_perbaikan', 'Perbaikan & Upgrade', "Menambah rincian biaya '{$validated['keterangan']}' (Rp ".number_format((int) $validated['nominal'], 0, ',', '.').") pada {$perbaikan->judul}.");

        return redirect()->route('admin.perbaikan.show', $perbaikan)->with('success', 'Rincian biaya berhasil ditambahkan.');
    }

    public function hapusBiaya(Perbaikan $perbaikan, Pengeluaran $pengeluaran): RedirectResponse
    {
        Gate::authorize('delete', $perbaikan);
        abort_unless($pengeluaran->perbaikan_id === $perbaikan->id, 404);

        $pengeluaran->delete();

        return redirect()->route('admin.perbaikan.show', $perbaikan)->with('success', 'Rincian biaya berhasil dihapus.');
    }

    public function destroy(Perbaikan $perbaikan): RedirectResponse
    {
        Gate::authorize('delete', $perbaikan);

        if ($perbaikan->foto) {
            Storage::disk('local')->delete($perbaikan->foto);
        }

        $judul = $perbaikan->judul;
        $perbaikan->delete();

        ActivityLog::catat('hapus_perbaikan', 'Perbaikan & Upgrade', "Menghapus catatan perbaikan '{$judul}'.");

        return redirect()->route('admin.perbaikan.index')->with('success', 'Catatan perbaikan/upgrade berhasil dihapus.');
    }

    public function foto(Perbaikan $perbaikan): StreamedResponse
    {
        Gate::authorize('view', $perbaikan);
        abort_unless($perbaikan->foto && Storage::disk('local')->exists($perbaikan->foto), 404);

        return Storage::disk('local')->response($perbaikan->foto);
    }
}
