<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-bold text-xl text-slate-900 leading-tight">Pengeluaran & Operasional</h2>
                <p class="text-xs text-slate-500 mt-0.5">Pencatatan beban operasional umum serta rincian biaya perbaikan/upgrade.</p>
            </div>
            <a href="{{ route('admin.pengeluaran.create') }}" class="inline-flex items-center rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-700 transition shadow-sm">
                + Catat Pengeluaran
            </a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            @if (session('success'))
                <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">
                    {{ session('success') }}
                </div>
            @endif

            {{-- Ringkasan Indikator --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-5">
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Total Pengeluaran (Tersaring)</p>
                    <p class="mt-2 text-2xl font-bold text-rose-600">{{ rupiah($totalPengeluaran) }}</p>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $pengeluaran->total() }} transaksi tercatat</p>
                </div>
                <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-5">
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Operasional Umum</p>
                    <p class="mt-2 text-2xl font-bold text-amber-600">{{ rupiah($operasionalUmumTotal) }}</p>
                    <p class="text-xs text-slate-500 mt-0.5">Di luar modul perbaikan</p>
                </div>
                <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-5">
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Biaya Perbaikan / Upgrade</p>
                    <p class="mt-2 text-2xl font-bold text-slate-800">{{ rupiah($perbaikanTotal) }}</p>
                    <p class="text-xs text-slate-500 mt-0.5">Material &amp; upah tukang perbaikan</p>
                </div>
            </div>

            {{-- Filter Bar --}}
            <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-4">
                <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                    <div>
                        <x-input-label for="bulan" value="Bulan" />
                        <x-text-input id="bulan" name="bulan" type="month" class="mt-1 block w-full text-xs" :value="$filter['bulan'] ?? ''" />
                    </div>
                    <div>
                        <x-input-label for="kategori" value="Kategori" />
                        <select id="kategori" name="kategori" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-xs">
                            <option value="">Semua Kategori</option>
                            @foreach (\App\Enums\KategoriPengeluaran::options() as $val => $lbl)
                                <option value="{{ $val }}" @selected(($filter['kategori'] ?? null) === $val)>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-input-label for="sumber" value="Sumber" />
                        <select id="sumber" name="sumber" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-xs">
                            <option value="">Semua Sumber</option>
                            <option value="operasional_umum" @selected(($filter['sumber'] ?? null) === 'operasional_umum')>Operasional Umum</option>
                            <option value="perbaikan" @selected(($filter['sumber'] ?? null) === 'perbaikan')>Perbaikan / Upgrade</option>
                        </select>
                    </div>
                    <div>
                        <x-input-label for="unit_id" value="Unit" />
                        <select id="unit_id" name="unit_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-xs">
                            <option value="">Semua Unit</option>
                            @foreach ($unitList as $u)
                                <option value="{{ $u->id }}" @selected(($filter['unit_id'] ?? null) == $u->id)>{{ $u->nomor_unit }} — {{ $u->lokasi->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-input-label for="q" value="Cari Keterangan" />
                        <x-text-input id="q" name="q" class="mt-1 block w-full text-xs" :value="$filter['q'] ?? ''" placeholder="Cari..." />
                    </div>
                    <div class="flex items-end gap-2">
                        <x-secondary-button type="submit" class="w-full justify-center text-xs py-2">Filter</x-secondary-button>
                        @if (!empty($filter['bulan']) || !empty($filter['kategori']) || !empty($filter['sumber']) || !empty($filter['unit_id']) || !empty($filter['q']))
                            <a href="{{ route('admin.pengeluaran.index') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition">
                                Reset
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            {{-- Tabel Pengeluaran --}}
            <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-sm">
                        <thead class="bg-slate-50/75 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">
                            <tr>
                                <th class="px-5 py-3.5">Tanggal</th>
                                <th class="px-5 py-3.5">Kategori</th>
                                <th class="px-5 py-3.5">Unit / Lokasi</th>
                                <th class="px-5 py-3.5">Keterangan &amp; Sumber</th>
                                <th class="px-5 py-3.5 text-right">Nominal</th>
                                <th class="px-5 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($pengeluaran as $p)
                                <tr class="hover:bg-slate-50/50 transition">
                                    <td class="px-5 py-3.5 whitespace-nowrap text-slate-600 text-xs">
                                        {{ $p->tanggal->translatedFormat('d M Y') }}
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        @php
                                            $catBadge = match($p->kategori) {
                                                \App\Enums\KategoriPengeluaran::Operasional => 'bg-amber-50 text-amber-700 border-amber-200',
                                                \App\Enums\KategoriPengeluaran::Material => 'bg-blue-50 text-blue-700 border-blue-200',
                                                \App\Enums\KategoriPengeluaran::UpahTukang => 'bg-purple-50 text-purple-700 border-purple-200',
                                                default => 'bg-slate-100 text-slate-600 border-slate-200',
                                            };
                                        @endphp
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium border {{ $catBadge }}">
                                            {{ $p->kategori->label() }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap text-xs">
                                        @if ($p->unit)
                                            <a href="{{ route('admin.unit.show', $p->unit) }}" class="font-semibold text-slate-900 hover:text-emerald-700">
                                                {{ $p->unit->nomor_unit }}
                                            </a>
                                            <span class="text-slate-400 block text-[11px]">{{ $p->unit->lokasi->nama }}</span>
                                        @else
                                            <span class="inline-flex items-center gap-1 text-slate-500 font-medium">
                                                <svg class="h-3.5 w-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg>
                                                Umum / Semua Unit
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <p class="font-medium text-slate-900">{{ $p->keterangan }}</p>
                                        <div class="mt-0.5">
                                            @if ($p->perbaikan)
                                                <a href="{{ route('admin.perbaikan.show', $p->perbaikan) }}" class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-700 hover:underline">
                                                    <span>🔧 Perbaikan: {{ Str::limit($p->perbaikan->judul, 35) }}</span>
                                                </a>
                                            @else
                                                <span class="text-[11px] text-slate-400">Operasional umum</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap text-right font-bold text-rose-600">
                                        {{ rupiah($p->nominal) }}
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap text-right text-xs space-x-2">
                                        <a href="{{ route('admin.pengeluaran.edit', $p) }}" class="font-medium text-slate-600 hover:text-emerald-700">Ubah</a>
                                        <form method="POST" action="{{ route('admin.pengeluaran.destroy', $p) }}" class="inline-block" onsubmit="return confirm('Apakah Anda yakin ingin menghapus catatan pengeluaran ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="font-medium text-red-600 hover:text-red-800">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-8 text-center text-sm text-slate-400">
                                        Tidak ada catatan pengeluaran yang sesuai dengan filter.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($pengeluaran->hasPages())
                    <div class="px-5 py-4 border-t border-slate-100">
                        {{ $pengeluaran->links() }}
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>

