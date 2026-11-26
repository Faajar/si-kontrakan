<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ $perbaikan->judul }}
                <x-status-perbaikan :status="$perbaikan->status" class="ms-2 align-middle" />
            </h2>
            <div class="flex items-center gap-3">
                <a href="{{ route('admin.perbaikan.edit', $perbaikan) }}" class="text-sm text-indigo-600 hover:underline">Ubah</a>
                @if (Auth::user()->isAdmin())
                    <form method="POST" action="{{ route('admin.perbaikan.destroy', $perbaikan) }}" onsubmit="return confirm('Hapus catatan perbaikan ini beserta rincian biayanya?')">
                        @csrf @method('DELETE')
                        <button class="text-sm text-red-600 hover:underline">Hapus</button>
                    </form>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            {{-- Info & foto --}}
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 bg-white shadow-sm rounded-lg p-6 space-y-4">
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                        <div>
                            <dt class="text-gray-500">Unit</dt>
                            <dd class="font-medium text-gray-900">
                                <a href="{{ route('admin.unit.show', $perbaikan->unit) }}" class="hover:underline">{{ $perbaikan->unit->nomor_unit }}</a>
                                · {{ $perbaikan->unit->lokasi->nama }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Jenis</dt>
                            <dd class="font-medium text-gray-900">{{ $perbaikan->jenis->label() }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Pelapor</dt>
                            <dd class="text-gray-900">
                                @if ($perbaikan->pelapor)
                                    <a href="{{ route('admin.penyewa.show', $perbaikan->pelapor) }}" class="hover:underline">{{ $perbaikan->pelapor->nama }}</a>
                                @else
                                    Pemilik
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Tanggal lapor / selesai</dt>
                            <dd class="text-gray-900">
                                {{ $perbaikan->tanggal_lapor->translatedFormat('d M Y') }}
                                – {{ $perbaikan->tanggal_selesai?->translatedFormat('d M Y') ?? 'Belum selesai' }}
                            </dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-gray-500">Deskripsi</dt>
                            <dd class="text-gray-900 whitespace-pre-line">{{ $perbaikan->deskripsi ?: '-' }}</dd>
                        </div>
                    </dl>

                    {{-- Ubah status cepat --}}
                    <form method="POST" action="{{ route('admin.perbaikan.status', $perbaikan) }}" class="pt-4 border-t border-gray-100 flex flex-wrap items-end gap-3">
                        @csrf
                        <div>
                            <x-input-label for="status_cepat" value="Ubah status pengerjaan" />
                            <select id="status_cepat" name="status" class="mt-1 rounded-md border-gray-300 shadow-sm text-sm">
                                @foreach (\App\Enums\StatusPerbaikan::options() as $value => $label)
                                    <option value="{{ $value }}" @selected($perbaikan->status->value === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <x-input-label for="tanggal_selesai_cepat" value="Tanggal selesai (jika selesai)" />
                            <x-text-input id="tanggal_selesai_cepat" name="tanggal_selesai" type="date" class="mt-1 text-sm" :value="$perbaikan->tanggal_selesai?->toDateString() ?? now()->toDateString()" />
                        </div>
                        <x-secondary-button type="submit">Simpan Status</x-secondary-button>
                    </form>
                </div>

                <div class="bg-white shadow-sm rounded-lg p-6">
                    <h3 class="font-semibold text-gray-800">Foto Kondisi</h3>
                    @if ($perbaikan->foto)
                        <a href="{{ route('admin.perbaikan.foto', $perbaikan) }}" target="_blank" class="mt-3 block">
                            <img src="{{ route('admin.perbaikan.foto', $perbaikan) }}" alt="Foto perbaikan" class="w-full max-h-60 object-contain rounded border border-gray-200 bg-gray-50">
                        </a>
                        <p class="mt-2 text-xs text-gray-500">Klik gambar untuk membuka ukuran penuh.</p>
                    @else
                        <p class="mt-3 text-sm text-gray-500">Tidak ada foto terlampir.</p>
                    @endif
                </div>
            </div>

            {{-- Rincian biaya perbaikan / upgrade --}}
            <div class="bg-white shadow-sm rounded-lg p-6 space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h3 class="font-semibold text-gray-800">Rincian Biaya (Material, Upah Tukang, Operasional)</h3>
                    <span class="text-sm text-gray-700">Total biaya: <strong class="text-base text-red-700">{{ rupiah($totalBiaya) }}</strong></span>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-gray-600">
                            <tr>
                                <th class="px-4 py-2 font-medium">Tanggal</th>
                                <th class="px-4 py-2 font-medium">Kategori</th>
                                <th class="px-4 py-2 font-medium">Keterangan</th>
                                <th class="px-4 py-2 font-medium text-right">Nominal</th>
                                <th class="px-4 py-2"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($perbaikan->biaya as $b)
                                <tr>
                                    <td class="px-4 py-2 whitespace-nowrap text-gray-600">{{ $b->tanggal->translatedFormat('d M Y') }}</td>
                                    <td class="px-4 py-2">{{ $b->kategori->label() }}</td>
                                    <td class="px-4 py-2 text-gray-900">{{ $b->keterangan }}</td>
                                    <td class="px-4 py-2 whitespace-nowrap text-right font-medium">{{ rupiah($b->nominal) }}</td>
                                    <td class="px-4 py-2 text-right">
                                        <form method="POST" action="{{ route('admin.perbaikan.biaya.destroy', [$perbaikan, $b]) }}" onsubmit="return confirm('Hapus item biaya ini?')">
                                            @csrf @method('DELETE')
                                            <button class="text-xs text-red-600 hover:underline">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-4 py-4 text-center text-gray-500">Belum ada rincian biaya.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Form tambah biaya --}}
                <form method="POST" action="{{ route('admin.perbaikan.biaya.store', $perbaikan) }}" class="pt-4 border-t border-gray-100 space-y-3">
                    @csrf
                    <h4 class="font-medium text-sm text-gray-800">Tambah Rincian Biaya</h4>
                    <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                        <div>
                            <x-input-label for="kategori" value="Kategori" />
                            <select id="kategori" name="kategori" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                                @foreach (\App\Enums\KategoriPengeluaran::options() as $value => $label)
                                    <option value="{{ $value }}" @selected(old('kategori') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('kategori')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="tanggal" value="Tanggal" />
                            <x-text-input id="tanggal" name="tanggal" type="date" class="mt-1 block w-full text-sm" :value="old('tanggal', now()->toDateString())" required />
                            <x-input-error :messages="$errors->get('tanggal')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="keterangan" value="Keterangan" />
                            <x-text-input id="keterangan" name="keterangan" class="mt-1 block w-full text-sm" :value="old('keterangan')" required placeholder="Cat tembok / upah tukang" />
                            <x-input-error :messages="$errors->get('keterangan')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="nominal" value="Nominal (Rp)" />
                            <x-text-input id="nominal" name="nominal" type="number" min="1" step="1000" class="mt-1 block w-full text-sm" :value="old('nominal')" required />
                            <x-input-error :messages="$errors->get('nominal')" class="mt-1" />
                        </div>
                    </div>
                    <div class="flex justify-end">
                        <x-primary-button>Tambah Biaya</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
