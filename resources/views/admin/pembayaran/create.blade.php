@php
    $kontrakMap = $kontrakList->mapWithKeys(function ($k) {
        $terakhir = $k->pembayaran->first();
        $berikutnya = $terakhir
            ? ($k->periode === \App\Enums\PeriodeSewa::Tahunan
                ? $terakhir->jatuh_tempo->copy()->addYear()
                : $terakhir->jatuh_tempo->copy()->addMonth())
            : $k->tanggal_mulai;

        return [
            $k->id => [
                'tarif' => $k->tarif,
                'jatuh_tempo' => $berikutnya->toDateString(),
            ],
        ];
    });
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Tambah Tagihan / Catat Pembayaran</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            @if ($kontrakList->isEmpty())
                <div class="bg-white shadow-sm rounded-lg p-6 text-sm text-gray-600">
                    Belum ada kontrak aktif. Aktifkan kontrak terlebih dahulu sebelum membuat tagihan.
                </div>
            @else
                <form
                    method="POST"
                    action="{{ route('admin.pembayaran.store') }}"
                    enctype="multipart/form-data"
                    x-data="{
                        map: @js($kontrakMap),
                        kontrakId: '{{ old('kontrak_sewa_id', $selectedKontrakId ?? '') }}',
                        nominal: '{{ old('nominal', '') }}',
                        jatuhTempo: '{{ old('jatuh_tempo', '') }}',
                        status: '{{ old('status', 'nunggak') }}',
                        isiOtomatis() {
                            if (this.kontrakId && this.map[this.kontrakId]) {
                                this.nominal = this.map[this.kontrakId].tarif;
                                this.jatuhTempo = this.map[this.kontrakId].jatuh_tempo;
                            }
                        }
                    }"
                    x-init="if (kontrakId && !nominal) isiOtomatis()"
                    class="bg-white shadow-sm rounded-lg p-6 space-y-4"
                >
                    @csrf

                    <div>
                        <x-input-label for="kontrak_sewa_id" value="Kontrak aktif" />
                        <select id="kontrak_sewa_id" name="kontrak_sewa_id" x-model="kontrakId" @change="isiOtomatis()" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Pilih kontrak</option>
                            @foreach ($kontrakList as $k)
                                <option value="{{ $k->id }}">{{ $k->unit->nomor_unit }} — {{ $k->penyewa->nama }} ({{ $k->periode->label() }}, {{ rupiah($k->tarif) }})</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('kontrak_sewa_id')" class="mt-2" />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="jatuh_tempo" value="Tanggal jatuh tempo" />
                            <x-text-input id="jatuh_tempo" name="jatuh_tempo" type="date" x-model="jatuhTempo" class="mt-1 block w-full" required />
                            <x-input-error :messages="$errors->get('jatuh_tempo')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="nominal" value="Nominal (Rp)" />
                            <x-text-input id="nominal" name="nominal" type="number" min="0" step="1000" x-model="nominal" class="mt-1 block w-full" required />
                            <x-input-error :messages="$errors->get('nominal')" class="mt-2" />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="status" value="Status" />
                        <select id="status" name="status" x-model="status" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="nunggak">Nunggak (belum dibayar)</option>
                            <option value="lunas">Lunas (sudah dibayar langsung)</option>
                        </select>
                        <x-input-error :messages="$errors->get('status')" class="mt-2" />
                    </div>

                    <div x-show="status === 'lunas'" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-4 rounded-md bg-gray-50 border border-gray-200 p-4">
                        <div>
                            <x-input-label for="tanggal_bayar" value="Tanggal bayar" />
                            <x-text-input id="tanggal_bayar" name="tanggal_bayar" type="date" class="mt-1 block w-full" :value="old('tanggal_bayar', now()->toDateString())" />
                            <x-input-error :messages="$errors->get('tanggal_bayar')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="metode" value="Metode pembayaran" />
                            <select id="metode" name="metode" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @foreach (\App\Enums\MetodeBayar::options() as $value => $label)
                                    <option value="{{ $value }}" @selected(old('metode', 'tunai') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('metode')" class="mt-2" />
                        </div>
                        <div class="sm:col-span-2">
                            <x-input-label for="bukti_bayar" value="Bukti bayar (opsional — JPG/PNG/WEBP/PDF, maks 3 MB)" />
                            <input id="bukti_bayar" name="bukti_bayar" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" class="mt-1 block w-full text-sm text-gray-700 file:mr-4 file:rounded-md file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-gray-700 hover:file:bg-gray-200">
                            <x-input-error :messages="$errors->get('bukti_bayar')" class="mt-2" />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="catatan" value="Catatan (opsional)" />
                        <textarea id="catatan" name="catatan" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('catatan') }}</textarea>
                        <x-input-error :messages="$errors->get('catatan')" class="mt-2" />
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-2">
                        <a href="{{ route('admin.pembayaran.index') }}" class="text-sm text-gray-600 hover:underline">Batal</a>
                        <x-primary-button>Simpan</x-primary-button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</x-app-layout>
