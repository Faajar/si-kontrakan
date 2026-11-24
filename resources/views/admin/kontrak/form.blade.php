@php
    $tarifMap = $units->mapWithKeys(fn ($u) => [
        $u->id => [
            'bulanan' => $u->tarif_bulanan,
            'tahunan' => $u->tarif_tahunan ?? ($u->tarif_bulanan * 12),
        ],
    ]);
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $kontrak->exists ? 'Ubah Kontrak #'.$kontrak->id : 'Buat Kontrak Sewa' }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <form
                method="POST"
                action="{{ $kontrak->exists ? route('admin.kontrak.update', $kontrak) : route('admin.kontrak.store') }}"
                enctype="multipart/form-data"
                x-data="{
                    tarifMap: @js($tarifMap),
                    unitId: '{{ old('unit_id', $kontrak->unit_id) }}',
                    periode: '{{ old('periode', $kontrak->periode?->value ?? 'bulanan') }}',
                    tarif: '{{ old('tarif', $kontrak->tarif) }}',
                    isiTarif() {
                        if (this.unitId && this.tarifMap[this.unitId]) {
                            this.tarif = this.tarifMap[this.unitId][this.periode] ?? '';
                        }
                    }
                }"
                x-init="if (!tarif && unitId) isiTarif()"
                class="bg-white shadow-sm rounded-lg p-6 space-y-4"
            >
                @csrf
                @if ($kontrak->exists) @method('PUT') @endif

                @if ($kontrak->exists)
                    <div class="rounded-md bg-gray-50 border border-gray-200 px-4 py-3 text-sm text-gray-700">
                        <strong>Unit:</strong> {{ $kontrak->unit->nomor_unit }} ({{ $kontrak->unit->lokasi->nama }}) ·
                        <strong>Penyewa:</strong> {{ $kontrak->penyewa->nama }}
                    </div>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="unit_id" value="Unit" />
                            <select id="unit_id" name="unit_id" x-model="unitId" @change="isiTarif()" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">Pilih unit</option>
                                @foreach ($units as $u)
                                    <option value="{{ $u->id }}">{{ $u->nomor_unit }} — {{ $u->lokasi->nama }} ({{ $u->status->label() }})</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('unit_id')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="penyewa_id" value="Penyewa" />
                            <select id="penyewa_id" name="penyewa_id" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">Pilih penyewa</option>
                                @foreach ($penyewaList as $p)
                                    <option value="{{ $p->id }}" @selected(old('penyewa_id', $kontrak->penyewa_id) == $p->id)>{{ $p->nama }} ({{ $p->no_whatsapp }})</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('penyewa_id')" class="mt-2" />
                        </div>
                    </div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="periode" value="Periode sewa" />
                        <select id="periode" name="periode" x-model="periode" @change="if (!{{ $kontrak->exists ? 'true' : 'false' }}) isiTarif()" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @foreach (\App\Enums\PeriodeSewa::options() as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('periode')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="tarif" value="Tarif per periode (Rp)" />
                        <x-text-input id="tarif" name="tarif" type="number" min="0" step="1000" x-model="tarif" class="mt-1 block w-full" required />
                        <x-input-error :messages="$errors->get('tarif')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="tanggal_mulai" value="Tanggal mulai" />
                        <x-text-input id="tanggal_mulai" name="tanggal_mulai" type="date" class="mt-1 block w-full" :value="old('tanggal_mulai', $kontrak->tanggal_mulai?->toDateString())" required />
                        <x-input-error :messages="$errors->get('tanggal_mulai')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="tanggal_selesai" value="Tanggal selesai" />
                        <x-text-input id="tanggal_selesai" name="tanggal_selesai" type="date" class="mt-1 block w-full" :value="old('tanggal_selesai', $kontrak->tanggal_selesai?->toDateString())" required />
                        <x-input-error :messages="$errors->get('tanggal_selesai')" class="mt-2" />
                    </div>
                </div>

                @unless ($kontrak->exists)
                    <div>
                        <x-input-label for="status" value="Status awal" />
                        <select id="status" name="status" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="aktif" @selected(old('status', 'aktif') === 'aktif')>Aktif (unit langsung terisi & tagihan awal dibuat)</option>
                            <option value="diajukan" @selected(old('status') === 'diajukan')>Diajukan (menunggu persetujuan)</option>
                        </select>
                        <x-input-error :messages="$errors->get('status')" class="mt-2" />
                    </div>
                @endunless

                <div>
                    <x-input-label for="file_perjanjian" value="File perjanjian sewa (opsional — PDF/JPG/PNG, maks 5 MB)" />
                    <input id="file_perjanjian" name="file_perjanjian" type="file" accept=".pdf,.jpg,.jpeg,.png" class="mt-1 block w-full text-sm text-gray-700 file:mr-4 file:rounded-md file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-gray-700 hover:file:bg-gray-200">
                    <x-input-error :messages="$errors->get('file_perjanjian')" class="mt-2" />

                    @if ($kontrak->exists && $kontrak->file_perjanjian)
                        <div class="mt-2 flex items-center gap-4 text-sm">
                            <a href="{{ route('admin.kontrak.perjanjian', $kontrak) }}" target="_blank" class="text-indigo-600 hover:underline">Lihat file saat ini</a>
                            <label class="inline-flex items-center gap-2 text-red-700">
                                <input type="checkbox" name="hapus_perjanjian" value="1" class="rounded border-gray-300 text-red-600 focus:ring-red-500">
                                Hapus file
                            </label>
                        </div>
                    @endif
                </div>

                <div>
                    <x-input-label for="catatan" value="Catatan (opsional)" />
                    <textarea id="catatan" name="catatan" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('catatan', $kontrak->catatan) }}</textarea>
                    <x-input-error :messages="$errors->get('catatan')" class="mt-2" />
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <a href="{{ $kontrak->exists ? route('admin.kontrak.show', $kontrak) : route('admin.kontrak.index') }}" class="text-sm text-gray-600 hover:underline">Batal</a>
                    <x-primary-button>Simpan</x-primary-button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
