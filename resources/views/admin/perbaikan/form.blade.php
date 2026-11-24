<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $perbaikan->exists ? 'Ubah Catatan Perbaikan' : 'Catat Perbaikan / Upgrade' }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <form method="POST" action="{{ $perbaikan->exists ? route('admin.perbaikan.update', $perbaikan) : route('admin.perbaikan.store') }}" enctype="multipart/form-data" class="bg-white shadow-sm rounded-lg p-6 space-y-4">
                @csrf
                @if ($perbaikan->exists) @method('PUT') @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="unit_id" value="Unit" />
                        <select id="unit_id" name="unit_id" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Pilih unit</option>
                            @foreach ($unitList as $u)
                                <option value="{{ $u->id }}" @selected(old('unit_id', $perbaikan->unit_id) == $u->id)>{{ $u->nomor_unit }} — {{ $u->lokasi->nama }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('unit_id')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="jenis" value="Jenis" />
                        <select id="jenis" name="jenis" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @foreach (\App\Enums\JenisPerbaikan::options() as $value => $label)
                                <option value="{{ $value }}" @selected(old('jenis', $perbaikan->jenis?->value ?? 'kerusakan') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('jenis')" class="mt-2" />
                    </div>
                </div>

                <div>
                    <x-input-label for="judul" value="Judul perbaikan / upgrade" />
                    <x-text-input id="judul" name="judul" class="mt-1 block w-full" :value="old('judul', $perbaikan->judul)" required placeholder="Misal: Atap kamar mandi bocor / Pengecatan ulang" />
                    <x-input-error :messages="$errors->get('judul')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="deskripsi" value="Deskripsi (opsional)" />
                    <textarea id="deskripsi" name="deskripsi" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('deskripsi', $perbaikan->deskripsi) }}</textarea>
                    <x-input-error :messages="$errors->get('deskripsi')" class="mt-2" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <x-input-label for="tanggal_lapor" value="Tanggal lapor / mulai" />
                        <x-text-input id="tanggal_lapor" name="tanggal_lapor" type="date" class="mt-1 block w-full" :value="old('tanggal_lapor', $perbaikan->tanggal_lapor?->toDateString())" required />
                        <x-input-error :messages="$errors->get('tanggal_lapor')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="status" value="Status pengerjaan" />
                        <select id="status" name="status" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @foreach (\App\Enums\StatusPerbaikan::options() as $value => $label)
                                <option value="{{ $value }}" @selected(old('status', $perbaikan->status?->value ?? 'dilaporkan') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('status')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="tanggal_selesai" value="Tanggal selesai (opsional)" />
                        <x-text-input id="tanggal_selesai" name="tanggal_selesai" type="date" class="mt-1 block w-full" :value="old('tanggal_selesai', $perbaikan->tanggal_selesai?->toDateString())" />
                        <x-input-error :messages="$errors->get('tanggal_selesai')" class="mt-2" />
                    </div>
                </div>

                <div>
                    <x-input-label for="foto" value="Foto kondisi (opsional — JPG/PNG/WEBP, maks 3 MB)" />
                    <input id="foto" name="foto" type="file" accept=".jpg,.jpeg,.png,.webp" class="mt-1 block w-full text-sm text-gray-700 file:mr-4 file:rounded-md file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-gray-700 hover:file:bg-gray-200">
                    <x-input-error :messages="$errors->get('foto')" class="mt-2" />

                    @if ($perbaikan->exists && $perbaikan->foto)
                        <div class="mt-3 flex items-center gap-4">
                            <img src="{{ route('admin.perbaikan.foto', $perbaikan) }}" alt="Foto perbaikan" class="h-24 rounded border border-gray-200 object-cover">
                            <label class="inline-flex items-center gap-2 text-sm text-red-700">
                                <input type="checkbox" name="hapus_foto" value="1" class="rounded border-gray-300 text-red-600 focus:ring-red-500">
                                Hapus foto saat ini
                            </label>
                        </div>
                    @endif
                </div>

                @unless ($perbaikan->exists)
                    <label class="inline-flex items-center gap-2">
                        <input type="checkbox" name="tandai_unit_perbaikan" value="1" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" @checked(old('tandai_unit_perbaikan'))>
                        <span class="text-sm text-gray-700">Ubah status unit menjadi "Dalam Perbaikan" (untuk unit kosong yang sedang direnovasi)</span>
                    </label>
                @endunless

                <div class="flex items-center justify-end gap-3 pt-2">
                    <a href="{{ $perbaikan->exists ? route('admin.perbaikan.show', $perbaikan) : route('admin.perbaikan.index') }}" class="text-sm text-gray-600 hover:underline">Batal</a>
                    <x-primary-button>Simpan</x-primary-button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
