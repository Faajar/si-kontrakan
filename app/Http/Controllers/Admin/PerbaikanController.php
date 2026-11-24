<?php

namespace App\Http\Controllers\Admin;

use App\Enums\JenisPerbaikan;
use App\Enums\KategoriPengeluaran;
use App\Enums\StatusPerbaikan;
use App\Enums\StatusUnit;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PerbaikanRequest;
use App\Models\Pengeluaran;
use App\Models\Perbaikan;
use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PerbaikanController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->validate([
            'status' => ['nullable', Rule::enum(StatusPerbaikan::class)],
            'jenis' => ['nullable', Rule::enum(JenisPerbaikan::class)],
            'unit_id' => ['nullable', 'integer'],
        ]);

        $perbaikan = Perbaikan::with(['unit.lokasi', 'pelapor'])
            ->withSum('biaya', 'nominal')
            ->when($filter['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filter['jenis'] ?? null, fn ($q, $j) => $q->where('jenis', $j))
            ->when($filter['unit_id'] ?? null, fn ($q, $id) => $q->where('unit_id', $id))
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
        $data = $request->safe()->except(['foto', 'hapus_foto', 'tandai_unit_perbaikan']);

        if ($request->hasFile('foto')) {
            $data['foto'] = $request->file('foto')->store('perbaikan', 'local');
        }

        if ($data['status'] === StatusPerbaikan::Selesai->value && empty($data['tanggal_selesai'])) {
            $data['tanggal_selesai'] = now()->toDateString();
        }

        $perbaikan = Perbaikan::create($data);

        if ($request->boolean('tandai_unit_perbaikan') && $perbaikan->status !== StatusPerbaikan::Selesai) {
            $perbaikan->unit()->update(['status' => StatusUnit::Perbaikan]);
        }

        return redirect()->route('admin.perbaikan.show', $perbaikan)->with('success', 'Catatan perbaikan/upgrade berhasil ditambahkan.');
    }

    public function show(Perbaikan $perbaikan): View
    {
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
        return view('admin.perbaikan.form', [
            'perbaikan' => $perbaikan,
            'unitList' => Unit::with('lokasi')->orderBy('nomor_unit')->get(),
        ]);
    }

    public function update(PerbaikanRequest $request, Perbaikan $perbaikan): RedirectResponse
    {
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

        return redirect()->route('admin.perbaikan.show', $perbaikan)->with('success', 'Catatan perbaikan/upgrade berhasil diperbarui.');
    }

    public function ubahStatus(Request $request, Perbaikan $perbaikan): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(StatusPerbaikan::class)],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:'.$perbaikan->tanggal_lapor->toDateString()],
        ]);

        $tanggalSelesai = $validated['status'] === StatusPerbaikan::Selesai->value
            ? (! empty($validated['tanggal_selesai']) ? $validated['tanggal_selesai'] : now()->toDateString())
            : null;

        $perbaikan->update([
            'status' => $validated['status'],
            'tanggal_selesai' => $tanggalSelesai,
        ]);

        return redirect()->route('admin.perbaikan.show', $perbaikan)->with('success', 'Status perbaikan berhasil diperbarui.');
    }

    public function tambahBiaya(Request $request, Perbaikan $perbaikan): RedirectResponse
    {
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

        return redirect()->route('admin.perbaikan.show', $perbaikan)->with('success', 'Rincian biaya berhasil ditambahkan.');
    }

    public function hapusBiaya(Perbaikan $perbaikan, Pengeluaran $pengeluaran): RedirectResponse
    {
        abort_unless($pengeluaran->perbaikan_id === $perbaikan->id, 404);

        $pengeluaran->delete();

        return redirect()->route('admin.perbaikan.show', $perbaikan)->with('success', 'Rincian biaya berhasil dihapus.');
    }

    public function destroy(Perbaikan $perbaikan): RedirectResponse
    {
        if ($perbaikan->foto) {
            Storage::disk('local')->delete($perbaikan->foto);
        }

        $perbaikan->delete();

        return redirect()->route('admin.perbaikan.index')->with('success', 'Catatan perbaikan/upgrade berhasil dihapus.');
    }

    public function foto(Perbaikan $perbaikan): StreamedResponse
    {
        abort_unless($perbaikan->foto && Storage::disk('local')->exists($perbaikan->foto), 404);

        return Storage::disk('local')->response($perbaikan->foto);
    }
}
