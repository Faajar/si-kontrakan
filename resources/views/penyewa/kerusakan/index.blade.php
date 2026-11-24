<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Laporan Kerusakan</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if ($kontrakAktif)
                <form method="POST" action="{{ route('penyewa.kerusakan.store') }}" enctype="multipart/form-data" class="bg-white shadow-sm rounded-lg p-6 space-y-4">
                    @csrf
                    <div>
                        <h3 class="font-semibold text-gray-800">Laporkan Kerusakan Unit {{ $kontrakAktif->unit->nomor_unit }}</h3>
                        <p class="text-xs text-gray-500 mt-0.5">{{ $kontrakAktif->unit->lokasi->nama }} — {{ $kontrakAktif->unit->lokasi->alamat }}</p>
                    </div>

                    <div>
                        <x-input-label for="judul" value="Judul kerusakan" />
                        <x-text-input id="judul" name="judul" class="mt-1 block w-full" :value="old('judul')" required placeholder="Misal: Keran dapur bocor / lampu teras mati" />
                        <x-input-error :messages="$errors->get('judul')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="deskripsi" value="Detail kerusakan" />
                        <textarea id="deskripsi" name="deskripsi" rows="3" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="Jelaskan lokasi dan kondisi kerusakan...">{{ old('deskripsi') }}</textarea>
                        <x-input-error :messages="$errors->get('deskripsi')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="foto" value="Foto kerusakan (opsional — JPG/PNG/WEBP, maks 3 MB)" />
                        <input id="foto" name="foto" type="file" accept=".jpg,.jpeg,.png,.webp" class="mt-1 block w-full text-sm text-gray-700 file:mr-4 file:rounded-md file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-gray-700 hover:file:bg-gray-200">
                        <x-input-error :messages="$errors->get('foto')" class="mt-2" />
                    </div>

                    <div class="flex justify-end">
                        <x-primary-button>Kirim Laporan</x-primary-button>
                    </div>
                </form>
            @else
                <div class="bg-white shadow-sm rounded-lg p-6 text-sm text-gray-600">
                    Anda belum memiliki kontrak sewa aktif. Fitur pelaporan kerusakan tersedia setelah kontrak sewa Anda aktif.
                </div>
            @endif

            <div class="bg-white shadow-sm rounded-lg p-6">
                <h3 class="font-semibold text-gray-800">Riwayat Laporan Anda</h3>
                <div class="mt-4 divide-y divide-gray-100">
                    @forelse ($laporan as $item)
                        <div class="py-4 flex flex-wrap items-start justify-between gap-4">
                            <div class="space-y-1">
                                <div class="flex items-center gap-2">
                                    <p class="font-medium text-gray-900">{{ $item->judul }}</p>
                                    <x-status-perbaikan :status="$item->status" />
                                </div>
                                <p class="text-xs text-gray-500">
                                    Unit {{ $item->unit->nomor_unit }} · Dilaporkan {{ $item->tanggal_lapor->translatedFormat('d M Y') }}
                                    @if ($item->tanggal_selesai) · Selesai {{ $item->tanggal_selesai->translatedFormat('d M Y') }} @endif
                                </p>
                                @if ($item->deskripsi)
                                    <p class="text-sm text-gray-600 whitespace-pre-line">{{ $item->deskripsi }}</p>
                                @endif
                            </div>
                            @if ($item->foto)
                                <a href="{{ route('penyewa.kerusakan.foto', $item) }}" target="_blank" class="shrink-0">
                                    <img src="{{ route('penyewa.kerusakan.foto', $item) }}" alt="Foto kerusakan" class="h-16 w-16 rounded border border-gray-200 object-cover">
                                </a>
                            @endif
                        </div>
                    @empty
                        <p class="py-4 text-sm text-gray-500 text-center">Belum ada laporan kerusakan.</p>
                    @endforelse
                </div>

                @if ($laporan instanceof \Illuminate\Pagination\LengthAwarePaginator)
                    <div class="mt-4">{{ $laporan->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
