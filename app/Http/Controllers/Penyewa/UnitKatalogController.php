<?php

namespace App\Http\Controllers\Penyewa;

use App\Enums\StatusUnit;
use App\Http\Controllers\Controller;
use App\Models\Lokasi;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UnitKatalogController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'lokasi_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::enum(StatusUnit::class)],
        ]);

        $units = Unit::with('lokasi')
            ->when($filter['q'] ?? null, function ($q, $search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('nomor_unit', 'like', "%{$search}%")
                        ->orWhere('fasilitas', 'like', "%{$search}%")
                        ->orWhereHas('lokasi', fn ($l) => $l->where('nama', 'like', "%{$search}%")->orWhere('alamat', 'like', "%{$search}%"));
                });
            })
            ->when($filter['lokasi_id'] ?? null, fn ($q, $id) => $q->where('lokasi_id', $id))
            ->when($filter['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->orderByRaw("CASE status WHEN 'kosong' THEN 0 WHEN 'perbaikan' THEN 1 ELSE 2 END")
            ->orderBy('nomor_unit')
            ->paginate(12)
            ->withQueryString();

        return view('penyewa.unit.index', [
            'units' => $units,
            'lokasiList' => Lokasi::orderBy('nama')->get(),
            'filter' => $filter,
        ]);
    }
}
