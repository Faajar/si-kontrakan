<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-bold text-xl text-slate-900 leading-tight">Dashboard Penyewa</h2>
                <p class="text-xs text-slate-500 mt-0.5">Pantau kontrak sewa, jadwal tagihan, dan pelaporan fasilitas hunian Anda.</p>
            </div>
            <a href="{{ route('penyewa.unit.index') }}" class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                Lihat Semua Unit
            </a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            {{-- Ringkasan Angka Penyewa per Status (W8) --}}
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-4">
                    <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Tagihan Lunas</p>
                    <p class="mt-1 text-xl font-bold text-emerald-700">{{ $ringkasanPenyewa['tagihan_lunas'] ?? 0 }}</p>
                </div>
                <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-4">
                    <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Tagihan Berjalan</p>
                    <p class="mt-1 text-xl font-bold {{ ($ringkasanPenyewa['tagihan_nunggak'] ?? 0) > 0 ? 'text-amber-600' : 'text-slate-900' }}">{{ $ringkasanPenyewa['tagihan_nunggak'] ?? 0 }}</p>
                </div>
                <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-4">
                    <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Kerusakan Diproses</p>
                    <p class="mt-1 text-xl font-bold text-slate-900">{{ $ringkasanPenyewa['laporan_aktif'] ?? 0 }}</p>
                </div>
                <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-4">
                    <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Perbaikan Selesai</p>
                    <p class="mt-1 text-xl font-bold text-emerald-700">{{ $ringkasanPenyewa['laporan_selesai'] ?? 0 }}</p>
                </div>
            </div>

            @if (! $kontrak)
                @if ($kontrakDitolak)
                    <div class="rounded-xl bg-red-50 border border-red-200 px-4 py-3.5 text-sm text-red-900">
                        Pengajuan kontrak Anda untuk unit <strong>{{ $kontrakDitolak->unit->nomor_unit }}</strong> ditolak.
                        @if ($kontrakDitolak->catatan)
                            <span class="block mt-1">Catatan pemilik: {{ $kontrakDitolak->catatan }}</span>
                        @endif
                    </div>
                @endif

                <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-6 sm:p-8">
                    <p class="text-lg font-bold text-slate-900">Halo, {{ Auth::user()->name }}.</p>
                    <p class="mt-1.5 text-sm text-slate-600">Anda belum punya kontrak sewa aktif. Cek daftar unit kosong yang tersedia dan ajukan kontrak sewa secara online.</p>
                    <div class="mt-5 flex flex-wrap gap-3">
                        <a href="{{ route('penyewa.pengajuan.create') }}" class="inline-flex items-center rounded-xl bg-emerald-600 px-5 py-2.5 text-xs font-semibold uppercase tracking-widest text-white hover:bg-emerald-700 transition shadow-sm">Ajukan Sewa Unit</a>
                        <a href="{{ route('penyewa.unit.index') }}" class="inline-flex items-center rounded-xl border border-slate-200 px-5 py-2.5 text-xs font-semibold uppercase tracking-widest text-slate-700 hover:bg-slate-50 transition">Cek Ketersediaan Unit</a>
                    </div>
                </div>
            @else
                <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl overflow-hidden">
                    <div class="bg-gradient-to-r from-emerald-700 to-teal-700 px-6 py-5 text-white flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-xs uppercase tracking-wider text-emerald-100">Unit yang Anda sewa</p>
                            <p class="mt-1 text-xl font-bold">{{ $kontrak->unit->nomor_unit }} · {{ $kontrak->unit->lokasi->nama }}</p>
                            <p class="text-sm text-emerald-100/90 mt-0.5">{{ $kontrak->unit->lokasi->alamat }}</p>
                        </div>
                        <x-status-kontrak :status="$kontrak->status" />
                    </div>

                    <div class="p-6">
                        <dl class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
                            <div>
                                <dt class="text-xs text-slate-500 uppercase tracking-wider">Status kontrak</dt>
                                <dd class="mt-1 font-semibold text-slate-900">{{ $kontrak->status->label() }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-slate-500 uppercase tracking-wider">Masa sewa</dt>
                                <dd class="mt-1 font-semibold text-slate-900">{{ $kontrak->tanggal_mulai->translatedFormat('d M Y') }} – {{ $kontrak->tanggal_selesai->translatedFormat('d M Y') }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-slate-500 uppercase tracking-wider">Sisa masa kontrak</dt>
                                <dd class="mt-1 font-semibold text-slate-900">{{ $sisaHari !== null ? $sisaHari.' hari' : '-' }}</dd>
                            </div>
                        </dl>

                        <div class="mt-5 pt-4 border-t border-slate-100 flex flex-wrap items-center gap-3 text-xs font-semibold">
                            <a href="{{ route('penyewa.pembayaran.index') }}" class="inline-flex items-center rounded-lg bg-emerald-600 px-3.5 py-2 text-white hover:bg-emerald-700 transition">Tagihan &amp; Bayar</a>
                            <a href="{{ route('penyewa.kerusakan.index') }}" class="inline-flex items-center rounded-lg border border-slate-200 px-3.5 py-2 text-slate-700 hover:bg-slate-50 transition">Lapor Kerusakan</a>
                            @if ($kontrak->file_perjanjian)
                                <a href="{{ route('penyewa.kontrak.perjanjian', $kontrak) }}" target="_blank" class="text-emerald-700 hover:underline ms-auto">Unduh dokumen perjanjian →</a>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-6">
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Tagihan Berikutnya</p>
                        @if ($tagihanBerikut)
                            <p class="mt-2 text-2xl font-bold text-slate-900">{{ rupiah($tagihanBerikut->nominal) }}</p>
                            <p class="mt-1 text-sm {{ $tagihanBerikut->jatuh_tempo->isPast() ? 'text-red-600 font-medium' : 'text-slate-600' }}">
                                Jatuh tempo {{ $tagihanBerikut->jatuh_tempo->translatedFormat('d F Y') }}
                                @if ($tagihanBerikut->jatuh_tempo->isPast()) (terlambat) @endif
                            </p>
                            <div class="mt-4">
                                <a href="{{ route('penyewa.pembayaran.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">{{ $tagihanBerikut->bukti_bayar ? 'Lihat status verifikasi' : 'Unggah bukti bayar' }} →</a>
                            </div>
                        @else
                            <p class="mt-2 text-slate-700 font-medium">Tidak ada tagihan yang belum dibayar.</p>
                            <div class="mt-3">
                                <a href="{{ route('penyewa.pembayaran.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">Lihat riwayat pembayaran →</a>
                            </div>
                        @endif
                    </div>

                    <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-6">
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Pembayaran Terakhir</p>
                        @if ($pembayaranTerakhir)
                            <p class="mt-2 text-2xl font-bold {{ $pembayaranTerakhir->menungguVerifikasi() ? 'text-amber-600' : 'text-emerald-700' }}">
                                {{ $pembayaranTerakhir->menungguVerifikasi() ? 'Menunggu verifikasi' : $pembayaranTerakhir->status->label() }}
                            </p>
                            <p class="mt-1 text-sm text-slate-600">Tagihan {{ $pembayaranTerakhir->jatuh_tempo->translatedFormat('F Y') }} · {{ rupiah($pembayaranTerakhir->nominal) }}</p>
                        @else
                            <p class="mt-2 text-slate-700 font-medium">Belum ada pembayaran.</p>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
