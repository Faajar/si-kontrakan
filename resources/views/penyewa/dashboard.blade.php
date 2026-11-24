<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Dashboard Penyewa</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if (! $kontrak)
                @if ($kontrakDitolak)
                    <div class="rounded-md bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-900">
                        Pengajuan kontrak Anda untuk unit <strong>{{ $kontrakDitolak->unit->nomor_unit }}</strong> ditolak.
                        @if ($kontrakDitolak->catatan)
                            <span class="block mt-1">Catatan pemilik: {{ $kontrakDitolak->catatan }}</span>
                        @endif
                    </div>
                @endif

                <div class="bg-white shadow-sm rounded-lg p-6">
                    <p class="text-gray-800 font-medium">Halo, {{ Auth::user()->name }}.</p>
                    <p class="mt-1 text-sm text-gray-600">Anda belum punya kontrak sewa aktif. Pilih unit kosong dan ajukan kontrak sewa sekarang.</p>
                    <div class="mt-4">
                        <a href="{{ route('penyewa.pengajuan.create') }}" class="inline-flex items-center rounded-md bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-gray-700">Ajukan Sewa Unit</a>
                    </div>
                </div>
            @else
                <div class="bg-white shadow-sm rounded-lg p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-sm text-gray-500">Unit yang Anda sewa</p>
                            <p class="mt-1 text-xl font-semibold text-gray-900">{{ $kontrak->unit->nomor_unit }} · {{ $kontrak->unit->lokasi->nama }}</p>
                            <p class="text-sm text-gray-600">{{ $kontrak->unit->lokasi->alamat }}</p>
                        </div>
                        <x-status-kontrak :status="$kontrak->status" />
                    </div>

                    <dl class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
                        <div>
                            <dt class="text-gray-500">Status kontrak</dt>
                            <dd class="font-medium text-gray-900">{{ $kontrak->status->label() }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Masa sewa</dt>
                            <dd class="font-medium text-gray-900">{{ $kontrak->tanggal_mulai->translatedFormat('d M Y') }} – {{ $kontrak->tanggal_selesai->translatedFormat('d M Y') }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Sisa masa kontrak</dt>
                            <dd class="font-medium text-gray-900">{{ $sisaHari !== null ? $sisaHari.' hari' : '-' }}</dd>
                        </div>
                    </dl>

                    @if ($kontrak->file_perjanjian)
                        <div class="mt-4 pt-3 border-t border-gray-100 text-sm">
                            <a href="{{ route('penyewa.kontrak.perjanjian', $kontrak) }}" target="_blank" class="text-indigo-600 hover:underline">Unduh dokumen perjanjian sewa</a>
                        </div>
                    @endif
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div class="bg-white shadow-sm rounded-lg p-6">
                        <p class="text-sm text-gray-500">Tagihan berikutnya</p>
                        @if ($tagihanBerikut)
                            <p class="mt-1 text-xl font-semibold text-gray-900">{{ rupiah($tagihanBerikut->nominal) }}</p>
                            <p class="text-sm {{ $tagihanBerikut->jatuh_tempo->isPast() ? 'text-red-700' : 'text-gray-600' }}">
                                Jatuh tempo {{ $tagihanBerikut->jatuh_tempo->translatedFormat('d F Y') }}
                                @if ($tagihanBerikut->jatuh_tempo->isPast()) (terlambat) @endif
                            </p>
                            <div class="mt-3">
                                <a href="{{ route('penyewa.pembayaran.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">{{ $tagihanBerikut->bukti_bayar ? 'Lihat status verifikasi' : 'Unggah bukti bayar' }} →</a>
                            </div>
                        @else
                            <p class="mt-1 text-gray-700">Tidak ada tagihan yang belum dibayar.</p>
                            <div class="mt-3">
                                <a href="{{ route('penyewa.pembayaran.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">Lihat riwayat pembayaran →</a>
                            </div>
                        @endif
                    </div>

                    <div class="bg-white shadow-sm rounded-lg p-6">
                        <p class="text-sm text-gray-500">Status pembayaran terakhir</p>
                        @if ($pembayaranTerakhir)
                            <p class="mt-1 text-xl font-semibold {{ $pembayaranTerakhir->menungguVerifikasi() ? 'text-amber-700' : 'text-green-700' }}">
                                {{ $pembayaranTerakhir->menungguVerifikasi() ? 'Menunggu verifikasi' : $pembayaranTerakhir->status->label() }}
                            </p>
                            <p class="text-sm text-gray-600">Tagihan {{ $pembayaranTerakhir->jatuh_tempo->translatedFormat('F Y') }} · {{ rupiah($pembayaranTerakhir->nominal) }}</p>
                        @else
                            <p class="mt-1 text-gray-700">Belum ada pembayaran.</p>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
