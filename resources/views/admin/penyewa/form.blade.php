<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $penyewa->exists ? 'Ubah Penyewa: '.$penyewa->nama : 'Tambah Penyewa' }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <form method="POST" action="{{ $penyewa->exists ? route('admin.penyewa.update', $penyewa) : route('admin.penyewa.store') }}" enctype="multipart/form-data" class="bg-white shadow-sm rounded-lg p-6 space-y-4">
                @csrf
                @if ($penyewa->exists) @method('PUT') @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="nama" value="Nama lengkap" />
                        <x-text-input id="nama" name="nama" class="mt-1 block w-full" :value="old('nama', $penyewa->nama)" required />
                        <x-input-error :messages="$errors->get('nama')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="no_whatsapp" value="Nomor WhatsApp" />
                        <x-text-input id="no_whatsapp" name="no_whatsapp" class="mt-1 block w-full" :value="old('no_whatsapp', $penyewa->no_whatsapp)" required placeholder="081234567890" />
                        <x-input-error :messages="$errors->get('no_whatsapp')" class="mt-2" />
                    </div>
                    <div class="sm:col-span-2">
                        <x-input-label for="nik" value="NIK (16 digit, opsional)" />
                        <x-text-input id="nik" name="nik" class="mt-1 block w-full font-mono" :value="old('nik', $penyewa->nik)" maxlength="16" placeholder="32150xxxxxxxxxxx" />
                        <x-input-error :messages="$errors->get('nik')" class="mt-2" />
                    </div>
                </div>

                <div>
                    <x-input-label for="alamat_asal" value="Alamat asal (sesuai KTP)" />
                    <textarea id="alamat_asal" name="alamat_asal" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('alamat_asal', $penyewa->alamat_asal) }}</textarea>
                    <x-input-error :messages="$errors->get('alamat_asal')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="foto_ktp" value="Foto KTP (jaminan pengganti deposit — JPG/PNG/WEBP, maks 2 MB)" />
                    <input id="foto_ktp" name="foto_ktp" type="file" accept=".jpg,.jpeg,.png,.webp" class="mt-1 block w-full text-sm text-gray-700 file:mr-4 file:rounded-md file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-gray-700 hover:file:bg-gray-200">
                    <x-input-error :messages="$errors->get('foto_ktp')" class="mt-2" />

                    @if ($penyewa->exists && $penyewa->foto_ktp)
                        <div class="mt-3 flex items-center gap-4">
                            <img src="{{ route('admin.penyewa.ktp', $penyewa) }}" alt="Foto KTP {{ $penyewa->nama }}" class="h-24 rounded border border-gray-200 object-cover">
                            <label class="inline-flex items-center gap-2 text-sm text-red-700">
                                <input type="checkbox" name="hapus_ktp" value="1" class="rounded border-gray-300 text-red-600 focus:ring-red-500">
                                Hapus foto KTP saat ini
                            </label>
                        </div>
                    @endif
                </div>

                <div>
                    <x-input-label for="catatan" value="Catatan (opsional)" />
                    <textarea id="catatan" name="catatan" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('catatan', $penyewa->catatan) }}</textarea>
                    <x-input-error :messages="$errors->get('catatan')" class="mt-2" />
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <a href="{{ $penyewa->exists ? route('admin.penyewa.show', $penyewa) : route('admin.penyewa.index') }}" class="text-sm text-gray-600 hover:underline">Batal</a>
                    <x-primary-button>Simpan</x-primary-button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
