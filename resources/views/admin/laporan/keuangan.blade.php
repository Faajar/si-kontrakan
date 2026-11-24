<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-bold text-xl text-slate-900 leading-tight">Laporan Keuangan &amp; Laba Bersih</h2>
                <p class="text-xs text-slate-500 mt-0.5">Rekapitulasi pemasukan sewa lunas, biaya perbaikan &amp; operasional, serta laba bersih.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.laporan.keuangan.export-csv', request()->query()) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition shadow-xs">
                    <svg class="h-4 w-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    <span>Ekspor CSV / Excel</span>
                </a>
                <a href="{{ route('admin.laporan.keuangan.pdf', request()->query()) }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-700 transition shadow-sm">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24-1.076-.673-2.03-1.27-2.853m0 0A8.966 8.966 0 0112 3.75a8.966 8.966 0 016.55 7.226c-.597.824-1.03 1.777-1.27 2.853m-10.56 0A17.915 17.915 0 0012 15c2.486 0 4.82-.505 6.94-1.414M9 19.5h6m-3-3v6" />
                    </svg>
                    <span>Cetak / Ekspor PDF</span>
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            {{-- Filter Form --}}
            <div x-data="{ tipePeriode: '{{ $filter['periode_type'] ?? 'bulan' }}' }" class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-5">
                <form method="GET" action="{{ route('admin.laporan.keuangan') }}" class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3">
                        <div class="flex items-center gap-3">
                            <span class="text-xs font-semibold text-slate-700 uppercase tracking-wider">Tipe Periode:</span>
                            <div class="inline-flex rounded-lg border border-slate-200 p-0.5 bg-slate-50 text-xs font-medium">
                                <button type="button" @click="tipePeriode = 'bulan'" :class="tipePeriode === 'bulan' ? 'bg-white shadow-xs text-emerald-700 font-semibold' : 'text-slate-600'" class="rounded-md px-3 py-1 transition">
                                    Bulanan
                                </button>
                                <button type="button" @click="tipePeriode = 'rentang'" :class="tipePeriode === 'rentang' ? 'bg-white shadow-xs text-emerald-700 font-semibold' : 'text-slate-600'" class="rounded-md px-3 py-1 transition">
                                    Rentang Tanggal
                                </button>
                            </div>
                            <input type="hidden" name="periode_type" :value="tipePeriode">
                        </div>
                        <div class="text-xs text-slate-500">
                            Periode Terpilih: <strong class="text-slate-800">{{ $labelPeriode }}</strong>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        {{-- Input jika mode Bulanan --}}
                        <div x-show="tipePeriode === 'bulan'">
                            <x-input-label for="bulan" value="Pilih Bulan" />
                            <x-text-input id="bulan" name="bulan" type="month" class="mt-1 block w-full text-sm" :value="$filter['bulan'] ?? now()->format('Y-m')" />
                        </div>

                        {{-- Input jika mode Rentang Tanggal --}}
                        <div x-show="tipePeriode === 'rentang'" class="contents">
                            <div>
                                <x-input-label for="dari_tanggal" value="Dari Tanggal" />
                                <x-text-input id="dari_tanggal" name="dari_tanggal" type="date" class="mt-1 block w-full text-sm" :value="$filter['dari_tanggal'] ?? $startDate->format('Y-m-d')" />
                            </div>
                            <div>
                                <x-input-label for="sampai_tanggal" value="Sampai Tanggal" />
                                <x-text-input id="sampai_tanggal" name="sampai_tanggal" type="date" class="mt-1 block w-full text-sm" :value="$filter['sampai_tanggal'] ?? $endDate->format('Y-m-d')" />
                            </div>
                        </div>

                        <div>
                            <x-input-label for="lokasi_id" value="Filter Lokasi" />
                            <select id="lokasi_id" name="lokasi_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-emerald-500 focus:ring-emerald-500">
                                <option value="">Semua Lokasi</option>
                                @foreach ($lokasiList as $lok)
                                    <option value="{{ $lok->id }}" @selected(($filter['lokasi_id'] ?? null) == $lok->id)>{{ $lok->nama }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <x-input-label for="unit_id" value="Filter Unit" />
                            <select id="unit_id" name="unit_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-emerald-500 focus:ring-emerald-500">
                                <option value="">Semua Unit</option>
                                @foreach ($unitList as $u)
                                    <option value="{{ $u->id }}" @selected(($filter['unit_id'] ?? null) == $u->id)>{{ $u->nomor_unit }} — {{ $u->lokasi->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <a href="{{ route('admin.laporan.keuangan') }}" class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition">
                            Reset Filter
                        </a>
                        <x-primary-button class="text-xs">
                            Terapkan Filter
                        </x-primary-button>
                    </div>
                </form>
            </div>

            {{-- Kartu Ringkasan Indikator Keuangan --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-5">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Pemasukan Lunas</p>
                        <span class="h-8 w-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 10.5L12 3m0 0l7.5 7.5M12 3v18" />
                            </svg>
                        </span>
                    </div>
                    <p class="mt-2 text-2xl font-bold text-emerald-700">{{ rupiah($totalPemasukan) }}</p>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $pembayaran->count() }} transaksi lunas</p>
                </div>

                <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-5">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Total Pengeluaran</p>
                        <span class="h-8 w-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 13.5L12 21m0 0l-7.5-7.5M12 21V3" />
                            </svg>
                        </span>
                    </div>
                    <p class="mt-2 text-2xl font-bold text-rose-600">{{ rupiah($totalPengeluaran) }}</p>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $pengeluaran->count() }} pengeluaran tercatat</p>
                </div>

                <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-5">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Laba Bersih</p>
                        <span class="h-8 w-8 rounded-lg {{ $labaBersih >= 0 ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-600' }} flex items-center justify-center">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </span>
                    </div>
                    <p class="mt-2 text-2xl font-bold {{ $labaBersih >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                        {{ rupiah($labaBersih) }}
                    </p>
                    <span class="inline-flex items-center mt-0.5 text-xs font-semibold {{ $labaBersih >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                        {{ $labaBersih >= 0 ? 'Surplus / Untung' : 'Defisit / Rugi' }}
                    </span>
                </div>

                <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-5">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Margin Laba</p>
                        <span class="h-8 w-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center font-bold text-xs">
                            %
                        </span>
                    </div>
                    <p class="mt-2 text-2xl font-bold text-slate-800">{{ $profitMargin }}%</p>
                    <p class="text-xs text-slate-500 mt-0.5">Rasio laba dari total pemasukan</p>
                </div>
            </div>

            {{-- Breakdown Kategori Pengeluaran & Metode Bayar --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-5 space-y-3">
                    <h3 class="font-bold text-sm text-slate-800">Komposisi Pengeluaran</h3>
                    <div class="space-y-2.5 text-xs">
                        @foreach ($pengeluaranPerKategori as $kat => $nom)
                            @php
                                $pct = $totalPengeluaran > 0 ? round(($nom / $totalPengeluaran) * 100, 1) : 0;
                            @endphp
                            <div>
                                <div class="flex justify-between font-medium text-slate-700 mb-1">
                                    <span>{{ $kat }}</span>
                                    <span>{{ rupiah($nom) }} ({{ $pct }}%)</span>
                                </div>
                                <div class="h-2 w-full bg-slate-100 rounded-full overflow-hidden">
                                    <div class="h-full bg-rose-500 rounded-full" style="width: {{ $pct }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-5 space-y-3">
                    <h3 class="font-bold text-sm text-slate-800">Pemasukan per Metode Bayar</h3>
                    <div class="space-y-2.5 text-xs">
                        @forelse ($pemasukanPerMetode as $metode => $nom)
                            @php
                                $pct = $totalPemasukan > 0 ? round(($nom / $totalPemasukan) * 100, 1) : 0;
                            @endphp
                            <div>
                                <div class="flex justify-between font-medium text-slate-700 mb-1">
                                    <span>{{ $metode }}</span>
                                    <span>{{ rupiah($nom) }} ({{ $pct }}%)</span>
                                </div>
                                <div class="h-2 w-full bg-slate-100 rounded-full overflow-hidden">
                                    <div class="h-full bg-emerald-500 rounded-full" style="width: {{ $pct }}%"></div>
                                </div>
                            </div>
                        @empty
                            <p class="text-slate-400 italic">Belum ada data pemasukan pada periode ini.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            {{-- Performa Keuangan per Unit (jika tidak memfilter satu unit saja) --}}
            @if ($unitPerformance->isNotEmpty())
                <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100">
                        <h3 class="font-bold text-sm text-slate-900">Performa Keuangan per Unit</h3>
                        <p class="text-xs text-slate-500">Perbandingan pemasukan vs pengeluaran langsung pada masing-masing unit di periode terpilih.</p>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100 text-sm">
                            <thead class="bg-slate-50/75 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">
                                <tr>
                                    <th class="px-5 py-3">Unit</th>
                                    <th class="px-5 py-3">Lokasi</th>
                                    <th class="px-5 py-3 text-right">Pemasukan</th>
                                    <th class="px-5 py-3 text-right">Pengeluaran</th>
                                    <th class="px-5 py-3 text-right">Laba Unit</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-xs">
                                @foreach ($unitPerformance as $item)
                                    <tr class="hover:bg-slate-50/50 transition">
                                        <td class="px-5 py-3 font-semibold text-slate-900">
                                            <a href="{{ route('admin.unit.show', $item['unit']) }}" class="hover:text-emerald-700">
                                                {{ $item['unit']->nomor_unit }}
                                            </a>
                                        </td>
                                        <td class="px-5 py-3 text-slate-600">{{ $item['unit']->lokasi->nama }}</td>
                                        <td class="px-5 py-3 text-right font-medium text-emerald-700">{{ rupiah($item['pemasukan']) }}</td>
                                        <td class="px-5 py-3 text-right font-medium text-rose-600">{{ rupiah($item['pengeluaran']) }}</td>
                                        <td class="px-5 py-3 text-right font-bold {{ $item['laba'] >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                                            {{ rupiah($item['laba']) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            {{-- Tabel Rincian Pemasukan --}}
            <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h3 class="font-bold text-sm text-slate-900">Rincian Pemasukan (Pembayaran Lunas)</h3>
                        <p class="text-xs text-slate-500">Daftar pembayaran sewa yang telah terverifikasi lunas.</p>
                    </div>
                    <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
                        {{ $pembayaran->count() }} Data
                    </span>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-sm">
                        <thead class="bg-slate-50/75 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">
                            <tr>
                                <th class="px-5 py-3.5">Tanggal Bayar</th>
                                <th class="px-5 py-3.5">Jatuh Tempo</th>
                                <th class="px-5 py-3.5">Unit &amp; Lokasi</th>
                                <th class="px-5 py-3.5">Penyewa</th>
                                <th class="px-5 py-3.5">Metode</th>
                                <th class="px-5 py-3.5 text-right">Nominal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($pembayaran as $p)
                                <tr class="hover:bg-slate-50/50 transition text-xs">
                                    <td class="px-5 py-3.5 whitespace-nowrap text-slate-700 font-medium">
                                        {{ $p->tanggal_bayar ? $p->tanggal_bayar->translatedFormat('d M Y') : '-' }}
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap text-slate-500">
                                        {{ $p->jatuh_tempo->translatedFormat('d M Y') }}
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        <a href="{{ route('admin.unit.show', $p->kontrak->unit) }}" class="font-semibold text-slate-900 hover:text-emerald-700">
                                            {{ $p->kontrak->unit->nomor_unit }}
                                        </a>
                                        <span class="text-slate-400 block text-[11px]">{{ $p->kontrak->unit->lokasi->nama }}</span>
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap text-slate-800">
                                        {{ $p->kontrak->penyewa->nama }}
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-slate-100 text-slate-700">
                                            {{ $p->metode?->label() ?? '-' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap text-right font-bold text-emerald-700">
                                        {{ rupiah($p->nominal) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-8 text-center text-sm text-slate-400">
                                        Tidak ada pemasukan lunas pada periode dan filter ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if ($pembayaran->isNotEmpty())
                            <tfoot class="bg-slate-50 font-semibold text-xs text-slate-900">
                                <tr>
                                    <td colspan="5" class="px-5 py-3 text-right">TOTAL PEMASUKAN:</td>
                                    <td class="px-5 py-3 text-right text-emerald-700 font-bold text-sm">{{ rupiah($totalPemasukan) }}</td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>

            {{-- Tabel Rincian Pengeluaran --}}
            <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h3 class="font-bold text-sm text-slate-900">Rincian Pengeluaran (Operasional &amp; Perbaikan)</h3>
                        <p class="text-xs text-slate-500">Daftar beban operasional umum dan biaya material/tukang perbaikan.</p>
                    </div>
                    <span class="rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-700">
                        {{ $pengeluaran->count() }} Data
                    </span>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-sm">
                        <thead class="bg-slate-50/75 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">
                            <tr>
                                <th class="px-5 py-3.5">Tanggal</th>
                                <th class="px-5 py-3.5">Kategori</th>
                                <th class="px-5 py-3.5">Unit / Lokasi</th>
                                <th class="px-5 py-3.5">Keterangan &amp; Sumber</th>
                                <th class="px-5 py-3.5 text-right">Nominal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($pengeluaran as $k)
                                <tr class="hover:bg-slate-50/50 transition text-xs">
                                    <td class="px-5 py-3.5 whitespace-nowrap text-slate-700 font-medium">
                                        {{ $k->tanggal->translatedFormat('d M Y') }}
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium border border-slate-200 bg-slate-50 text-slate-700">
                                            {{ $k->kategori->label() }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        @if ($k->unit)
                                            <a href="{{ route('admin.unit.show', $k->unit) }}" class="font-semibold text-slate-900 hover:text-emerald-700">
                                                {{ $k->unit->nomor_unit }}
                                            </a>
                                            <span class="text-slate-400 block text-[11px]">{{ $k->unit->lokasi->nama }}</span>
                                        @else
                                            <span class="text-slate-500">Umum / Semua Unit</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <p class="font-medium text-slate-900">{{ $k->keterangan }}</p>
                                        <span class="text-[11px] text-slate-400">
                                            {{ $k->perbaikan ? 'Perbaikan: '.$k->perbaikan->judul : 'Operasional Umum' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap text-right font-bold text-rose-600">
                                        {{ rupiah($k->nominal) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-5 py-8 text-center text-sm text-slate-400">
                                        Tidak ada pengeluaran pada periode dan filter ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if ($pengeluaran->isNotEmpty())
                            <tfoot class="bg-slate-50 font-semibold text-xs text-slate-900">
                                <tr>
                                    <td colspan="4" class="px-5 py-3 text-right">TOTAL PENGELUARAN:</td>
                                    <td class="px-5 py-3 text-right text-rose-600 font-bold text-sm">{{ rupiah($totalPengeluaran) }}</td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>

