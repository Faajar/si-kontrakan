<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $penyewa->nama }}</h2>
            <div class="flex items-center gap-3">
                <a href="{{ route('admin.kontrak.create', ['penyewa_id' => $penyewa->id]) }}" class="inline-flex items-center rounded-md bg-gray-800 px-3 py-1.5 text-xs font-semibold uppercase tracking-widest text-white hover:bg-gray-700">Buat Kontrak</a>
                <a href="{{ route('admin.penyewa.edit', $penyewa) }}" class="text-sm text-indigo-600 hover:underline">Ubah</a>
                @if (Auth::user()->isAdmin())
                    <form method="POST" action="{{ route('admin.penyewa.destroy', $penyewa) }}" onsubmit="return confirm('Hapus data penyewa ini?')">
                        @csrf @method('DELETE')
                        <button class="text-sm text-red-600 hover:underline">Hapus</button>
                    </form>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 bg-white shadow-sm rounded-lg p-6">
                    <h3 class="font-semibold text-gray-800">Informasi Penyewa</h3>
                    <dl class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                        <div>
                            <dt class="text-gray-500">NIK</dt>
                            <dd class="text-gray-900 font-mono">{{ $penyewa->nik ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">WhatsApp</dt>
                            <dd>
                                <a href="{{ \App\Support\Phone::waLink($penyewa->no_whatsapp) }}" target="_blank" rel="noopener" class="text-green-700 hover:underline">{{ $penyewa->no_whatsapp }}</a>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Akun login</dt>
                            <dd class="text-gray-900">{{ $penyewa->user?->email ?? 'Belum punya akun' }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Alamat asal</dt>
                            <dd class="text-gray-900">{{ $penyewa->alamat_asal ?: '-' }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-gray-500">Catatan</dt>
                            <dd class="text-gray-900 whitespace-pre-line">{{ $penyewa->catatan ?: '-' }}</dd>
                        </div>
                    </dl>
                </div>

                <div class="bg-white shadow-sm rounded-lg p-6">
                    <h3 class="font-semibold text-gray-800">Foto KTP</h3>
                    @if ($penyewa->foto_ktp)
                        <a href="{{ route('admin.penyewa.ktp', $penyewa) }}" target="_blank" class="mt-3 block">
                            <img src="{{ route('admin.penyewa.ktp', $penyewa) }}" alt="Foto KTP {{ $penyewa->nama }}" class="w-full max-h-56 object-contain rounded border border-gray-200 bg-gray-50">
                        </a>
                        <p class="mt-2 text-xs text-gray-500">Klik gambar untuk membuka ukuran penuh.</p>
                    @else
                        <p class="mt-3 text-sm text-gray-500">Foto KTP belum diunggah.</p>
                    @endif
                </div>
            </div>

            <div class="bg-white shadow-sm rounded-lg p-6">
                <h3 class="font-semibold text-gray-800">Riwayat Kontrak Sewa</h3>
                <div class="mt-3 overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-gray-600">
                            <tr>
                                <th class="px-4 py-2 font-medium">Unit</th>
                                <th class="px-4 py-2 font-medium">Periode</th>
                                <th class="px-4 py-2 font-medium">Masa sewa</th>
                                <th class="px-4 py-2 font-medium">Tarif</th>
                                <th class="px-4 py-2 font-medium">Status</th>
                                <th class="px-4 py-2"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($penyewa->kontrak as $k)
                                <tr>
                                    <td class="px-4 py-2 font-medium text-gray-900">{{ $k->unit->nomor_unit }} · {{ $k->unit->lokasi->nama }}</td>
                                    <td class="px-4 py-2">{{ $k->periode->label() }}</td>
                                    <td class="px-4 py-2 whitespace-nowrap">{{ $k->tanggal_mulai->translatedFormat('d M Y') }} – {{ $k->tanggal_selesai->translatedFormat('d M Y') }}</td>
                                    <td class="px-4 py-2 whitespace-nowrap">{{ rupiah($k->tarif) }}</td>
                                    <td class="px-4 py-2"><x-status-kontrak :status="$k->status" /></td>
                                    <td class="px-4 py-2 text-right">
                                        <a href="{{ route('admin.kontrak.show', $k) }}" class="text-indigo-600 hover:underline">Detail</a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-4 py-4 text-center text-gray-500">Belum ada kontrak sewa.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
