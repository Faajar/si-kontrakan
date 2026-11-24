<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Kontrak #{{ $kontrak->id }} — {{ $kontrak->unit->nomor_unit }}
                <x-status-kontrak :status="$kontrak->status" class="ms-2 align-middle" />
            </h2>
            <div class="flex items-center gap-3">
                <a href="{{ route('admin.kontrak.edit', $kontrak) }}" class="text-sm text-indigo-600 hover:underline">Ubah</a>
                @if ($kontrak->status !== \App\Enums\StatusKontrak::Aktif)
                    <form method="POST" action="{{ route('admin.kontrak.destroy', $kontrak) }}" onsubmit="return confirm('Hapus kontrak ini?')">
                        @csrf @method('DELETE')
                        <button class="text-sm text-red-600 hover:underline">Hapus</button>
                    </form>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            {{-- Panel aksi persetujuan / penyelesaian --}}
            @if ($kontrak->status === \App\Enums\StatusKontrak::Diajukan)
                <div class="bg-amber-50 border border-amber-200 rounded-lg p-5 space-y-4">
                    <div>
                        <h3 class="font-semibold text-amber-900">Pengajuan kontrak menunggu persetujuan</h3>
                        <p class="text-sm text-amber-800 mt-1">Jika disetujui, status unit {{ $kontrak->unit->nomor_unit }} akan berubah menjadi Terisi dan tagihan awal sebesar {{ rupiah($kontrak->tarif) }} (jatuh tempo {{ $kontrak->tanggal_mulai->translatedFormat('d M Y') }}) akan otomatis dibuat.</p>
                    </div>
                    <div class="flex flex-wrap items-start gap-4">
                        <form method="POST" action="{{ route('admin.kontrak.setujui', $kontrak) }}" onsubmit="return confirm('Setujui pengajuan kontrak ini?')">
                            @csrf
                            <button type="submit" class="inline-flex items-center rounded-md bg-green-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-green-700">Setujui Kontrak</button>
                        </form>
                        <form method="POST" action="{{ route('admin.kontrak.tolak', $kontrak) }}" class="flex flex-wrap items-center gap-2" onsubmit="return confirm('Tolak pengajuan kontrak ini?')">
                            @csrf
                            <x-text-input name="catatan" class="text-sm w-64" placeholder="Alasan penolakan (opsional)" />
                            <button type="submit" class="inline-flex items-center rounded-md bg-red-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-red-700">Tolak</button>
                        </form>
                    </div>
                </div>
            @elseif ($kontrak->status === \App\Enums\StatusKontrak::Aktif)
                <div class="bg-white shadow-sm rounded-lg p-5 flex flex-wrap items-center justify-between gap-3">
                    <div class="text-sm text-gray-600">Kontrak sedang aktif. Selesaikan kontrak jika penyewa sudah keluar atau masa sewa berakhir.</div>
                    <form method="POST" action="{{ route('admin.kontrak.selesai', $kontrak) }}" onsubmit="return confirm('Tandai kontrak ini selesai dan kosongkan unit?')">
                        @csrf
                        <x-secondary-button type="submit">Selesaikan Kontrak</x-secondary-button>
                    </form>
                </div>
            @endif

            {{-- Detail kontrak --}}
            <div class="bg-white shadow-sm rounded-lg p-6">
                <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-sm">
                    <div>
                        <dt class="text-gray-500">Unit</dt>
                        <dd class="font-medium text-gray-900">
                            <a href="{{ route('admin.unit.show', $kontrak->unit) }}" class="hover:underline">{{ $kontrak->unit->nomor_unit }}</a>
                            <div class="text-xs text-gray-500 font-normal">{{ $kontrak->unit->lokasi->nama }}</div>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Penyewa</dt>
                        <dd class="font-medium text-gray-900">
                            <a href="{{ route('admin.penyewa.show', $kontrak->penyewa) }}" class="hover:underline">{{ $kontrak->penyewa->nama }}</a>
                            <div class="text-xs text-gray-500 font-normal">
                                <a href="{{ \App\Support\Phone::waLink($kontrak->penyewa->no_whatsapp) }}" target="_blank" rel="noopener" class="text-green-700 hover:underline">{{ $kontrak->penyewa->no_whatsapp }}</a>
                                · KTP: {{ $kontrak->penyewa->foto_ktp ? 'Ada' : 'Belum' }}
                            </div>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Periode & Tarif</dt>
                        <dd class="font-medium text-gray-900">{{ $kontrak->periode->label() }} · {{ rupiah($kontrak->tarif) }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Masa sewa</dt>
                        <dd class="font-medium text-gray-900">{{ $kontrak->tanggal_mulai->translatedFormat('d M Y') }} – {{ $kontrak->tanggal_selesai->translatedFormat('d M Y') }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-gray-500">File perjanjian</dt>
                        <dd class="mt-0.5">
                            @if ($kontrak->file_perjanjian)
                                <a href="{{ route('admin.kontrak.perjanjian', $kontrak) }}" target="_blank" class="text-indigo-600 hover:underline">Buka / unduh file perjanjian</a>
                            @else
                                <span class="text-gray-500">Belum diunggah</span>
                            @endif
                        </dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-gray-500">Catatan</dt>
                        <dd class="text-gray-900 whitespace-pre-line">{{ $kontrak->catatan ?: '-' }}</dd>
                    </div>
                </dl>
            </div>

            {{-- Daftar tagihan/pembayaran --}}
            <div class="bg-white shadow-sm rounded-lg p-6">
                <h3 class="font-semibold text-gray-800">Riwayat Tagihan & Pembayaran</h3>
                <div class="mt-3 overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-gray-600">
                            <tr>
                                <th class="px-4 py-2 font-medium">Jatuh tempo</th>
                                <th class="px-4 py-2 font-medium">Nominal</th>
                                <th class="px-4 py-2 font-medium">Tanggal bayar</th>
                                <th class="px-4 py-2 font-medium">Metode</th>
                                <th class="px-4 py-2 font-medium">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($kontrak->pembayaran as $p)
                                <tr>
                                    <td class="px-4 py-2 whitespace-nowrap">{{ $p->jatuh_tempo->translatedFormat('d M Y') }}</td>
                                    <td class="px-4 py-2 whitespace-nowrap">{{ rupiah($p->nominal) }}</td>
                                    <td class="px-4 py-2 whitespace-nowrap">{{ $p->tanggal_bayar?->translatedFormat('d M Y') ?? '-' }}</td>
                                    <td class="px-4 py-2">{{ $p->metode?->label() ?? '-' }}</td>
                                    <td class="px-4 py-2">
                                        @if ($p->status === \App\Enums\StatusPembayaran::Lunas)
                                            <span class="inline-flex rounded-full bg-green-100 px-2 py-0.5 text-xs font-medium text-green-800">Lunas</span>
                                        @elseif ($p->menungguVerifikasi())
                                            <span class="inline-flex rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800">Menunggu verifikasi</span>
                                        @else
                                            <span class="inline-flex rounded-full bg-red-100 px-2 py-0.5 text-xs font-medium text-red-800">Nunggak</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-4 py-4 text-center text-gray-500">Belum ada tagihan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
