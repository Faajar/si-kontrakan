@php
    $unitData = $units->mapWithKeys(fn ($u) => [
        $u->id => [
            'bulanan' => $u->tarif_bulanan,
            'tahunan' => $u->tarif_tahunan ?? ($u->tarif_bulanan * 12),
            'kamar' => $u->jumlah_kamar,
            'luas' => $u->luas_bangunan,
            'fasilitas' => $u->fasilitas,
            'ketentuan' => $u->ketentuan_penghuni,
            'hewan' => $u->izin_hewan,
            'alamat' => $u->lokasi->alamat,
        ],
    ]);
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Ajukan Kontrak Sewa</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if ($units->isEmpty())
                <div class="bg-white shadow-sm rounded-lg p-6 text-sm text-gray-600">
                    Saat ini belum ada unit kosong yang tersedia. Silakan hubungi pemilik untuk informasi ketersediaan unit.
                </div>
            @else
                <form
                    method="POST"
                    action="{{ route('penyewa.pengajuan.store') }}"
                    enctype="multipart/form-data"
                    x-data="{
                        units: @js($unitData),
                        unitId: '{{ old('unit_id', $units->first()->id) }}',
                        periode: '{{ old('periode', 'bulanan') }}',
                        get selected() { return this.units[this.unitId] || null; },
                        formatRp(n) { return 'Rp ' + Number(n || 0).toLocaleString('id-ID'); }
                    }"
                    class="bg-white shadow-sm rounded-lg p-6 space-y-5"
                >
                    @csrf

                    <div>
                        <h3 class="font-semibold text-gray-800">1. Pilih Unit & Periode Sewa</h3>
                        <div class="mt-3 space-y-4">
                            <div>
                                <x-input-label for="unit_id" value="Unit tersedia" />
                                <select id="unit_id" name="unit_id" x-model="unitId" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    @foreach ($units as $u)
                                        <option value="{{ $u->id }}">{{ $u->nomor_unit }} — {{ $u->lokasi->nama }} ({{ rupiah($u->tarif_bulanan) }}/bln)</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('unit_id')" class="mt-2" />
                            </div>

                            <template x-if="selected">
                                <div class="rounded-md bg-gray-50 border border-gray-200 p-4 text-sm space-y-1">
                                    <p class="text-gray-700"><strong>Alamat:</strong> <span x-text="selected.alamat"></span></p>
                                    <p class="text-gray-700">
                                        <strong>Tarif:</strong>
                                        <span x-text="formatRp(selected.bulanan)"></span>/bulan ·
                                        <span x-text="formatRp(selected.tahunan)"></span>/tahun
                                    </p>
                                    <p class="text-gray-600">
                                        <span x-text="selected.kamar"></span> kamar
                                        <span x-show="selected.luas" x-text="' · ' + selected.luas + ' m²'"></span>
                                        <span x-show="selected.ketentuan" x-text="' · ' + selected.ketentuan"></span>
                                        · <span x-text="selected.hewan ? 'Hewan peliharaan diizinkan' : 'Tanpa hewan peliharaan'"></span>
                                    </p>
                                    <p x-show="selected.fasilitas" class="text-gray-600"><strong>Fasilitas:</strong> <span x-text="selected.fasilitas"></span></p>
                                </div>
                            </template>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div>
                                    <x-input-label for="periode" value="Periode bayar" />
                                    <select id="periode" name="periode" x-model="periode" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                        @foreach (\App\Enums\PeriodeSewa::options() as $value => $label)
                                            <option value="{{ $value }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <x-input-error :messages="$errors->get('periode')" class="mt-2" />
                                </div>
                                <div>
                                    <x-input-label for="tanggal_mulai" value="Tanggal mulai sewa" />
                                    <x-text-input id="tanggal_mulai" name="tanggal_mulai" type="date" class="mt-1 block w-full" :value="old('tanggal_mulai', now()->toDateString())" required />
                                    <x-input-error :messages="$errors->get('tanggal_mulai')" class="mt-2" />
                                </div>
                                <div>
                                    <x-input-label for="durasi" value="Lama sewa" />
                                    <div class="mt-1 flex items-center gap-2">
                                        <x-text-input id="durasi" name="durasi" type="number" min="1" x-bind:max="periode === 'tahunan' ? 5 : 24" class="block w-full" :value="old('durasi', 12)" required />
                                        <span class="text-sm text-gray-600 shrink-0" x-text="periode === 'tahunan' ? 'tahun' : 'bulan'"></span>
                                    </div>
                                    <x-input-error :messages="$errors->get('durasi')" class="mt-2" />
                                </div>
                            </div>
                        </div>
                    </div>

                    <hr class="border-gray-200">

                    <div>
                        <h3 class="font-semibold text-gray-800">2. Data Diri & Jaminan KTP</h3>
                        <p class="text-xs text-gray-500 mt-0.5">Tanpa uang deposit — foto KTP digunakan sebagai jaminan administrasi.</p>

                        <div class="mt-3 space-y-4">
                            <div>
                                <x-input-label for="nik" value="NIK (16 digit)" />
                                <x-text-input id="nik" name="nik" class="mt-1 block w-full font-mono" :value="old('nik', $penyewa?->nik)" maxlength="16" required placeholder="32150xxxxxxxxxxx" />
                                <x-input-error :messages="$errors->get('nik')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label for="alamat_asal" value="Alamat asal (sesuai KTP)" />
                                <textarea id="alamat_asal" name="alamat_asal" rows="2" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('alamat_asal', $penyewa?->alamat_asal) }}</textarea>
                                <x-input-error :messages="$errors->get('alamat_asal')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label for="foto_ktp" :value="$penyewa?->foto_ktp ? 'Ganti foto KTP (opsional — sudah ada KTP tersimpan)' : 'Foto KTP (JPG/PNG/WEBP, maks 2 MB)'" />
                                <input id="foto_ktp" name="foto_ktp" type="file" accept=".jpg,.jpeg,.png,.webp" @required(! $penyewa?->foto_ktp) class="mt-1 block w-full text-sm text-gray-700 file:mr-4 file:rounded-md file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-gray-700 hover:file:bg-gray-200">
                                <x-input-error :messages="$errors->get('foto_ktp')" class="mt-2" />

                                @if ($penyewa?->foto_ktp)
                                    <div class="mt-2">
                                        <img src="{{ route('penyewa.ktp') }}" alt="Foto KTP tersimpan" class="h-24 rounded border border-gray-200 object-cover">
                                    </div>
                                @endif
                            </div>

                            <div>
                                <x-input-label for="catatan" value="Catatan tambahan untuk pemilik (opsional)" />
                                <textarea id="catatan" name="catatan" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('catatan') }}</textarea>
                                <x-input-error :messages="$errors->get('catatan')" class="mt-2" />
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-2">
                        <a href="{{ route('dashboard') }}" class="text-sm text-gray-600 hover:underline">Batal</a>
                        <x-primary-button>Kirim Pengajuan</x-primary-button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</x-app-layout>
