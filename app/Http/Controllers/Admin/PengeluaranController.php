<?php

namespace App\Http\Controllers\Admin;

use App\Enums\KategoriPengeluaran;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PengeluaranRequest;
use App\Models\Lokasi;
use App\Models\Pengeluaran;
use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PengeluaranController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->validate([
            'kategori' => ['nullable', Rule::enum(KategoriPengeluaran::class)],
            'sumber' => ['nullable', Rule::in(['operasional_umum', 'perbaikan'])],
            'unit_id' => ['nullable', 'integer'],
            'lokasi_id' => ['nullable', 'integer'],
            'bulan' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $query = Pengeluaran::with(['unit.lokasi', 'perbaikan'])
            ->when($filter['kategori'] ?? null, fn ($q, $k) => $q->where('kategori', $k))
            ->when(($filter['sumber'] ?? null) === 'operasional_umum', fn ($q) => $q->whereNull('perbaikan_id'))
            ->when(($filter['sumber'] ?? null) === 'perbaikan', fn ($q) => $q->whereNotNull('perbaikan_id'))
            ->when($filter['unit_id'] ?? null, fn ($q, $u) => $q->where('unit_id', $u))
            ->when($filter['lokasi_id'] ?? null, fn ($q, $l) => $q->whereHas('unit', fn ($u) => $u->where('lokasi_id', $l)))
            ->when($filter['bulan'] ?? null, function ($q, $b) {
                [$tahun, $bln] = explode('-', $b);
                $q->whereYear('tanggal', (int) $tahun)->whereMonth('tanggal', (int) $bln);
            })
            ->when($filter['q'] ?? null, fn ($q, $search) => $q->where('keterangan', 'like', "%{$search}%"));

        // Ringkasan nominal
        $totalPengeluaran = (clone $query)->sum('nominal');
        $operasionalUmumTotal = (clone $query)->whereNull('perbaikan_id')->sum('nominal');
        $perbaikanTotal = (clone $query)->whereNotNull('perbaikan_id')->sum('nominal');

        $pengeluaran = $query->latest('tanggal')->latest('id')->paginate(15)->withQueryString();

        return view('admin.pengeluaran.index', [
            'pengeluaran' => $pengeluaran,
            'filter' => $filter,
            'unitList' => Unit::with('lokasi')->orderBy('nomor_unit')->get(),
            'lokasiList' => Lokasi::orderBy('nama')->get(),
            'totalPengeluaran' => $totalPengeluaran,
            'operasionalUmumTotal' => $operasionalUmumTotal,
            'perbaikanTotal' => $perbaikanTotal,
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.pengeluaran.form', [
            'pengeluaran' => new Pengeluaran([
                'unit_id' => $request->integer('unit_id') ?: null,
                'kategori' => KategoriPengeluaran::Operasional,
                'tanggal' => now()->toDateString(),
            ]),
            'unitList' => Unit::with('lokasi')->orderBy('nomor_unit')->get(),
        ]);
    }

    public function store(PengeluaranRequest $request): RedirectResponse
    {
        Pengeluaran::create($request->validated());

        return redirect()->route('admin.pengeluaran.index')->with('success', 'Pengeluaran operasional berhasil dicatat.');
    }

    public function edit(Pengeluaran $pengeluaran): View
    {
        return view('admin.pengeluaran.form', [
            'pengeluaran' => $pengeluaran,
            'unitList' => Unit::with('lokasi')->orderBy('nomor_unit')->get(),
        ]);
    }

    public function update(PengeluaranRequest $request, Pengeluaran $pengeluaran): RedirectResponse
    {
        $pengeluaran->update($request->validated());

        return redirect()->route('admin.pengeluaran.index')->with('success', 'Data pengeluaran berhasil diperbarui.');
    }

    public function destroy(Pengeluaran $pengeluaran): RedirectResponse
    {
        $pengeluaran->delete();

        return redirect()->route('admin.pengeluaran.index')->with('success', 'Data pengeluaran berhasil dihapus.');
    }
}

