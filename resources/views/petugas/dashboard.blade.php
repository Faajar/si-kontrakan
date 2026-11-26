<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-bold text-xl text-slate-900 leading-tight">Dashboard Pengelola (Petugas)</h2>
                <p class="text-xs text-slate-500 mt-0.5">Panel operasional harian: verifikasi pembayaran, pengajuan kontrak, dan penanganan perbaikan unit.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.kalender.index') }}" class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">Kalender Sewa</a>
                <a href="{{ route('admin.perbaikan.create') }}" class="inline-flex items-center rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-700 transition shadow-sm">+ Catat Perbaikan</a>
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            {{-- Kartu Antrean Tugas Prioritas --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <a href="{{ route('admin.pembayaran.index', ['status' => 'menunggu']) }}" class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-5 hover:border-amber-300 transition">
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Menunggu Verifikasi Bayar</p>
                    <p class="mt-2 text-2xl font-bold {{ $menungguVerifikasi > 0 ? 'text-amber-600' : 'text-slate-900' }}">{{ $menungguVerifikasi }}</p>
                    <p class="text-xs text-slate-500 mt-0.5">Bukti transfer diunggah penyewa &rarr;</p>
                </a>
                <a href="{{ route('admin.kontrak.index', ['status' => 'diajukan']) }}" class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-5 hover:border-blue-300 transition">
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Pengajuan Kontrak Baru</p>
                    <p class="mt-2 text-2xl font-bold {{ $pengajuanBaru > 0 ? 'text-blue-600' : 'text-slate-900' }}">{{ $pengajuanBaru }}</p>
                    <p class="text-xs text-slate-500 mt-0.5">Perlu pemeriksaan KTP &amp; unit &rarr;</p>
                </a>
                <a href="{{ route('admin.perbaikan.index', ['status' => 'dilaporkan']) }}" class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-5 hover:border-rose-300 transition">
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Laporan Kerusakan Baru</p>
                    <p class="mt-2 text-2xl font-bold {{ $laporanKerusakanBaru > 0 ? 'text-rose-600' : 'text-slate-900' }}">{{ $laporanKerusakanBaru }}</p>
                    <p class="text-xs text-slate-500 mt-0.5">Belum ditindaklanjuti &rarr;</p>
                </a>
            </div>

            {{-- Ringkasan Angka Hari Ini & Per Status (W8) --}}
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-5 space-y-3">
                    <h3 class="font-semibold text-sm text-slate-900">Transaksi Hari Ini ({{ now()->translatedFormat('d M Y') }})</h3>
                    <div class="grid grid-cols-3 gap-2 text-center">
                        <div class="rounded-xl bg-emerald-50 p-3">
                            <p class="text-xl font-bold text-emerald-700">{{ $transaksiHariIni['pembayaran_hari_ini'] }}</p>
                            <p class="text-[11px] text-slate-600">Bayar</p>
                        </div>
                        <div class="rounded-xl bg-blue-50 p-3">
                            <p class="text-xl font-bold text-blue-700">{{ $transaksiHariIni['pengajuan_hari_ini'] }}</p>
                            <p class="text-[11px] text-slate-600">Pengajuan</p>
                        </div>
                        <div class="rounded-xl bg-amber-50 p-3">
                            <p class="text-xl font-bold text-amber-700">{{ $transaksiHariIni['laporan_hari_ini'] }}</p>
                            <p class="text-[11px] text-slate-600">Kerusakan</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-5 space-y-3">
                    <h3 class="font-semibold text-sm text-slate-900">Status Hunian ({{ $jumlahUnit }} Pintu)</h3>
                    <div class="grid grid-cols-3 gap-2 text-center">
                        @foreach ($statusUnit as $stLabel => $jml)
                            <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
                                <p class="text-lg font-bold text-slate-900">{{ $jml }}</p>
                                <p class="text-[11px] text-slate-500">{{ $stLabel }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-5 space-y-3">
                    <h3 class="font-semibold text-sm text-slate-900">Perbaikan per Status</h3>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-center">
                        @foreach ($perbaikanPerStatus as $stLabel => $jml)
                            <div class="rounded-xl bg-slate-50 border border-slate-100 p-2.5">
                                <p class="text-lg font-bold text-slate-900">{{ $jml }}</p>
                                <p class="text-[11px] text-slate-500">{{ $stLabel }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                {{-- Antrean Verifikasi Bukti Bayar --}}
                <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-6">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="font-semibold text-slate-900">Antrean Verifikasi Pembayaran</h3>
                        <a href="{{ route('admin.pembayaran.index', ['status' => 'menunggu']) }}" class="text-xs font-medium text-emerald-700 hover:underline">Lihat semua</a>
                    </div>
                    <ul class="mt-3 divide-y divide-slate-100">
                        @forelse ($menungguVerifikasiList as $p)
                            <li class="py-3 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="font-medium text-slate-900 truncate">{{ $p->kontrak->penyewa->nama }} · {{ $p->kontrak->unit->nomor_unit }}</p>
                                    <p class="text-xs text-slate-500">{{ rupiah($p->nominal) }} · Jatuh tempo {{ $p->jatuh_tempo->translatedFormat('d M Y') }}</p>
                                </div>
                                <a href="{{ route('admin.pembayaran.show', $p) }}" class="shrink-0 inline-flex items-center rounded-lg bg-amber-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-700 transition">Periksa Bukti</a>
                            </li>
                        @empty
                            <li class="py-4 text-sm text-slate-500 text-center">Tidak ada bukti pembayaran yang menunggu verifikasi.</li>
                        @endforelse
                    </ul>
                </div>

                {{-- Daftar Penanganan Perbaikan Aktif --}}
                <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-6">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="font-semibold text-slate-900">Perbaikan &amp; Kerusakan Aktif</h3>
                        <a href="{{ route('admin.perbaikan.index') }}" class="text-xs font-medium text-emerald-700 hover:underline">Kelola semua</a>
                    </div>
                    <ul class="mt-3 divide-y divide-slate-100">
                        @forelse ($perbaikanAktif as $item)
                            <li class="py-3 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <a href="{{ route('admin.perbaikan.show', $item) }}" class="font-medium text-slate-900 hover:text-emerald-700 truncate block">{{ $item->unit->nomor_unit }} · {{ $item->judul }}</a>
                                    <p class="text-xs text-slate-500">Dilaporkan {{ $item->tanggal_lapor->translatedFormat('d M Y') }}</p>
                                </div>
                                <x-status-perbaikan :status="$item->status" />
                            </li>
                        @empty
                            <li class="py-4 text-sm text-slate-500 text-center">Semua laporan kerusakan telah tertangani.</li>
                        @endforelse
                    </ul>
                </div>
            </div>

            {{-- Pengingat Tagihan WA --}}
            <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-6">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="font-semibold text-slate-900">Tagihan Menunggak &amp; Jatuh Tempo Dekat</h3>
                    <a href="{{ route('admin.pembayaran.index', ['status' => 'nunggak']) }}" class="text-xs font-medium text-emerald-700 hover:underline">Semua tagihan</a>
                </div>
                <ul class="mt-3 divide-y divide-slate-100">
                    @forelse ($tunggakan->concat($jatuhTempo)->take(8) as $p)
                        <li class="py-3 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <a href="{{ route('admin.pembayaran.show', $p) }}" class="font-medium text-slate-900 hover:text-emerald-700 truncate block">{{ $p->kontrak->penyewa->nama }} · {{ $p->kontrak->unit->nomor_unit }}</a>
                                <p class="text-xs text-slate-500">{{ rupiah($p->nominal) }} · Jatuh tempo {{ $p->jatuh_tempo->translatedFormat('d M Y') }}</p>
                            </div>
                            <a href="{{ $p->linkPengingatWa() }}" target="_blank" rel="noopener" class="shrink-0 inline-flex items-center rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700 transition">Ingatkan via WA</a>
                        </li>
                    @empty
                        <li class="py-4 text-sm text-slate-500 text-center">Tidak ada tagihan mendesak saat ini.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</x-app-layout>
