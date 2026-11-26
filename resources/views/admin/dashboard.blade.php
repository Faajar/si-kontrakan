<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-bold text-xl text-slate-900 leading-tight">Dashboard Pemilik</h2>
                <p class="text-xs text-slate-500 mt-0.5">Ringkasan hunian 11 pintu di {{ $jumlahLokasi }} lokasi, arus kas, kalender sewa, dan tagihan aktif.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.users.index') }}" class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">Pengguna ({{ $jumlahPengguna }})</a>
                <a href="{{ route('admin.kontrak.create') }}" class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">+ Kontrak</a>
                <a href="{{ route('admin.pembayaran.create') }}" class="inline-flex items-center rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-700 transition shadow-sm">+ Tagihan</a>
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            @if ($pengajuanBaru || $menungguVerifikasi || $laporanKerusakanBaru)
                <div class="rounded-xl bg-amber-50 border border-amber-200/80 px-4 py-3.5 text-sm text-amber-900 flex flex-wrap items-center gap-x-5 gap-y-1.5 shadow-sm">
                    <span class="inline-flex items-center gap-1.5 font-semibold text-amber-800">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                        </svg>
                        Perlu Tindakan:
                    </span>
                    @if ($pengajuanBaru)
                        <a href="{{ route('admin.kontrak.index', ['status' => 'diajukan']) }}" class="font-medium underline hover:text-amber-700">{{ $pengajuanBaru }} pengajuan kontrak menunggu persetujuan.</a>
                    @endif
                    @if ($menungguVerifikasi)
                        <a href="{{ route('admin.pembayaran.index', ['status' => 'menunggu']) }}" class="font-medium underline hover:text-amber-700">{{ $menungguVerifikasi }} bukti bayar menunggu verifikasi.</a>
                    @endif
                    @if ($laporanKerusakanBaru)
                        <a href="{{ route('admin.perbaikan.index', ['status' => 'dilaporkan']) }}" class="font-medium underline hover:text-amber-700">{{ $laporanKerusakanBaru }} laporan kerusakan baru.</a>
                    @endif
                </div>
            @endif

            {{-- Ringkasan Unit --}}
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <a href="{{ route('admin.unit.index') }}" class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-5 hover:border-emerald-300 transition">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Total Unit</p>
                        <span class="h-8 w-8 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955a1.125 1.125 0 011.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75" /></svg>
                        </span>
                    </div>
                    <p class="mt-2 text-2xl font-bold text-slate-900">{{ $jumlahUnit }}</p>
                    <p class="text-xs text-slate-500 mt-0.5">di {{ $jumlahLokasi }} lokasi</p>
                </a>
                @foreach ($statusUnit as $label => $jumlah)
                    @php($enumVal = \App\Enums\StatusUnit::cases()[$loop->index]->value)
                    <a href="{{ route('admin.unit.index', ['status' => $enumVal]) }}" class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-5 hover:border-emerald-300 transition">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-medium uppercase tracking-wider text-slate-500">{{ $label }}</p>
                            <span class="inline-flex h-2.5 w-2.5 rounded-full {{ $enumVal === 'terisi' ? 'bg-emerald-500' : ($enumVal === 'perbaikan' ? 'bg-amber-500' : 'bg-slate-400') }}"></span>
                        </div>
                        <p class="mt-2 text-2xl font-bold text-slate-900">{{ $jumlah }}</p>
                        <p class="text-xs text-slate-500 mt-0.5">Lihat daftar →</p>
                    </a>
                @endforeach
            </div>

            {{-- Indikator Keuangan --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <a href="{{ route('admin.laporan.keuangan') }}" class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-5 hover:border-emerald-300 transition block">
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Total Pemasukan</p>
                    <p class="mt-2 text-2xl font-bold text-emerald-700">{{ rupiah($totalPemasukan) }}</p>
                    <p class="text-xs text-slate-500 mt-0.5">Akumulasi pembayaran lunas &rarr; Laporan</p>
                </a>
                <a href="{{ route('admin.pengeluaran.index') }}" class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-5 hover:border-rose-300 transition block">
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Total Pengeluaran</p>
                    <p class="mt-2 text-2xl font-bold text-rose-600">{{ rupiah($totalPengeluaran) }}</p>
                    <p class="text-xs text-slate-500 mt-0.5">Perbaikan, upgrade &amp; operasional &rarr;</p>
                </a>
                <a href="{{ route('admin.kalender.index') }}" class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-5 hover:border-amber-300 transition block">
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Total Tunggakan Aktif</p>
                    <p class="mt-2 text-2xl font-bold text-amber-600">{{ rupiah($totalTunggakan) }}</p>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $tunggakan->count() }} tagihan &bull; Lihat Kalender &rarr;</p>
                </a>
            </div>

            {{-- Ringkasan Transaksi Hari Ini & Per Status (W8) --}}
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-5 space-y-3">
                    <h3 class="font-semibold text-sm text-slate-900">Aktivitas Hari Ini ({{ now()->translatedFormat('d M Y') }})</h3>
                    <div class="grid grid-cols-3 gap-2 text-center pt-1">
                        <div class="rounded-xl bg-emerald-50 p-3">
                            <p class="text-xl font-bold text-emerald-700">{{ $transaksiHariIni['pembayaran_hari_ini'] }}</p>
                            <p class="text-[11px] text-slate-600 mt-0.5">Bayar Masuk</p>
                        </div>
                        <div class="rounded-xl bg-blue-50 p-3">
                            <p class="text-xl font-bold text-blue-700">{{ $transaksiHariIni['pengajuan_hari_ini'] }}</p>
                            <p class="text-[11px] text-slate-600 mt-0.5">Kontrak Baru</p>
                        </div>
                        <div class="rounded-xl bg-amber-50 p-3">
                            <p class="text-xl font-bold text-amber-700">{{ $transaksiHariIni['laporan_hari_ini'] }}</p>
                            <p class="text-[11px] text-slate-600 mt-0.5">Lapor Rusak</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <h3 class="font-semibold text-sm text-slate-900">Kontrak Sewa per Status</h3>
                        <a href="{{ route('admin.kontrak.index') }}" class="text-xs text-emerald-700 hover:underline">Detail</a>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-center">
                        @foreach ($kontrakPerStatus as $stLabel => $jml)
                            <div class="rounded-xl bg-slate-50 border border-slate-100 px-3 py-2.5">
                                <p class="text-lg font-bold text-slate-900">{{ $jml }}</p>
                                <p class="text-[11px] text-slate-500 truncate">{{ $stLabel }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <h3 class="font-semibold text-sm text-slate-900">Perbaikan per Status</h3>
                        <a href="{{ route('admin.perbaikan.index') }}" class="text-xs text-emerald-700 hover:underline">Detail</a>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-center">
                        @foreach ($perbaikanPerStatus as $stLabel => $jml)
                            <div class="rounded-xl bg-slate-50 border border-slate-100 px-3 py-2.5">
                                <p class="text-lg font-bold text-slate-900">{{ $jml }}</p>
                                <p class="text-[11px] text-slate-500 truncate">{{ $stLabel }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Grafik Arus Kas 6 Bulan Terakhir (P1) --}}
            @php($maks = max(1, collect($arusKas)->flatMap(fn ($b) => [$b['masuk'], $b['keluar']])->max()))
            <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-6">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="font-semibold text-slate-900">Arus Kas 6 Bulan Terakhir</h3>
                        <p class="text-xs text-slate-500">Perbandingan pemasukan sewa lunas dan pengeluaran per bulan.</p>
                    </div>
                    <div class="flex gap-4 text-xs text-slate-600">
                        <span class="flex items-center gap-1.5"><span class="inline-block w-3 h-3 rounded bg-emerald-500"></span>Masuk</span>
                        <span class="flex items-center gap-1.5"><span class="inline-block w-3 h-3 rounded bg-rose-400"></span>Keluar</span>
                    </div>
                </div>
                <div class="mt-6 grid grid-cols-6 gap-2 sm:gap-5 items-end h-48 border-b border-slate-100 pb-2">
                    @foreach ($arusKas as $b)
                        <div class="flex flex-col items-center h-full justify-end">
                            <div class="flex items-end gap-1.5 h-full w-full justify-center">
                                <div class="w-1/3 max-w-[28px] bg-emerald-500 rounded-t-md transition-all" style="height: {{ max($b['masuk'] > 0 ? 4 : 0, round($b['masuk'] / $maks * 100)) }}%" title="Masuk {{ rupiah($b['masuk']) }}"></div>
                                <div class="w-1/3 max-w-[28px] bg-rose-400 rounded-t-md transition-all" style="height: {{ max($b['keluar'] > 0 ? 4 : 0, round($b['keluar'] / $maks * 100)) }}%" title="Keluar {{ rupiah($b['keluar']) }}"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="mt-2 grid grid-cols-6 gap-2 sm:gap-5 text-center">
                    @foreach ($arusKas as $b)
                        <span class="text-[11px] sm:text-xs font-medium text-slate-600 whitespace-nowrap">{{ $b['bulan'] }}</span>
                    @endforeach
                </div>
            </div>

            {{-- Preview Kalender Sewa Bulan Ini (Laporan Progres 3.2) --}}
            <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-6">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                    <div>
                        <h3 class="font-semibold text-slate-900">Ringkasan Kalender Sewa — {{ now()->translatedFormat('F Y') }}</h3>
                        <p class="text-xs text-slate-500">Jadwal jatuh tempo pembayaran bulan ini dan kontrak yang mendekati akhir masa sewa.</p>
                    </div>
                    <a href="{{ route('admin.kalender.index') }}" class="inline-flex items-center rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-100 transition">
                        Buka Kalender Interaktif &rarr;
                    </a>
                </div>
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">Jadwal Tagihan Bulan Ini</p>
                        <ul class="divide-y divide-slate-100 text-xs">
                            @forelse ($jadwalBulanIni as $jb)
                                <li class="py-2 flex items-center justify-between gap-2">
                                    <div>
                                        <span class="font-semibold text-slate-800">{{ $jb->jatuh_tempo->format('d M') }}</span>
                                        <span class="text-slate-600">· {{ $jb->kontrak->unit->nomor_unit }} ({{ $jb->kontrak->penyewa->nama }})</span>
                                    </div>
                                    <x-status-pembayaran :pembayaran="$jb" />
                                </li>
                            @empty
                                <li class="py-3 text-slate-400">Belum ada jadwal tagihan di bulan ini.</li>
                            @endforelse
                        </ul>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">Kontrak Berakhir &le; 30 Hari</p>
                        <ul class="divide-y divide-slate-100 text-xs">
                            @forelse ($kontrakSegeraBerakhir as $ksb)
                                <li class="py-2 flex items-center justify-between gap-2">
                                    <div>
                                        <a href="{{ route('admin.kontrak.show', $ksb) }}" class="font-semibold text-slate-800 hover:text-emerald-700">{{ $ksb->unit->nomor_unit }} · {{ $ksb->penyewa->nama }}</a>
                                        <span class="block text-slate-500">Berakhir {{ $ksb->tanggal_selesai->translatedFormat('d M Y') }}</span>
                                    </div>
                                    <span class="rounded-full bg-amber-100 text-amber-800 px-2 py-0.5 font-semibold">Segera berakhir</span>
                                </li>
                            @empty
                                <li class="py-3 text-slate-400">Tidak ada kontrak yang berakhir dalam 30 hari ke depan.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                {{-- Penyewa Menunggak --}}
                <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-6">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="font-semibold text-slate-900">Penyewa Menunggak</h3>
                        <a href="{{ route('admin.pembayaran.index', ['status' => 'nunggak']) }}" class="text-xs font-medium text-emerald-700 hover:underline">Lihat semua</a>
                    </div>
                    <ul class="mt-3 divide-y divide-slate-100">
                        @forelse ($tunggakan as $p)
                            <li class="py-3 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <a href="{{ route('admin.pembayaran.show', $p) }}" class="font-medium text-slate-900 hover:text-emerald-700 truncate block">{{ $p->kontrak->penyewa->nama }} · {{ $p->kontrak->unit->nomor_unit }}</a>
                                    <p class="text-xs text-slate-500">{{ rupiah($p->nominal) }} · jatuh tempo {{ $p->jatuh_tempo->translatedFormat('d M Y') }}</p>
                                </div>
                                <a href="{{ $p->linkPengingatWa() }}" target="_blank" rel="noopener" class="shrink-0 inline-flex items-center rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700 transition">Ingatkan via WA</a>
                            </li>
                        @empty
                            <li class="py-4 text-sm text-slate-500 text-center">Tidak ada tunggakan.</li>
                        @endforelse
                    </ul>
                </div>

                {{-- Mendekati Jatuh Tempo --}}
                <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-6">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="font-semibold text-slate-900">Jatuh Tempo 7 Hari ke Depan</h3>
                        <a href="{{ route('admin.pembayaran.index') }}" class="text-xs font-medium text-emerald-700 hover:underline">Kelola</a>
                    </div>
                    <ul class="mt-3 divide-y divide-slate-100">
                        @forelse ($jatuhTempo as $p)
                            <li class="py-3 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <a href="{{ route('admin.pembayaran.show', $p) }}" class="font-medium text-slate-900 hover:text-emerald-700 truncate block">{{ $p->kontrak->penyewa->nama }} · {{ $p->kontrak->unit->nomor_unit }}</a>
                                    <p class="text-xs text-slate-500">{{ rupiah($p->nominal) }} · {{ $p->jatuh_tempo->translatedFormat('d M Y') }}</p>
                                </div>
                                <a href="{{ $p->linkPengingatWa() }}" target="_blank" rel="noopener" class="shrink-0 inline-flex items-center rounded-lg border border-emerald-600 px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-50 transition">Ingatkan via WA</a>
                            </li>
                        @empty
                            <li class="py-4 text-sm text-slate-500 text-center">Tidak ada tagihan yang jatuh tempo minggu ini.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
