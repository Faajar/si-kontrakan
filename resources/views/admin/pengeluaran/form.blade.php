<x-app-layout>
    <x-slot name="header">
        <h2 class="font-bold text-xl text-slate-900 leading-tight">
            {{ $pengeluaran->exists ? 'Ubah Catatan Pengeluaran' : 'Catat Pengeluaran Operasional' }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
            <form method="POST" action="{{ $pengeluaran->exists ? route('admin.pengeluaran.update', $pengeluaran) : route('admin.pengeluaran.store') }}" class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-6 space-y-4">
                @csrf
                @if ($pengeluaran->exists)
                    @method('PUT')
                @endif

                @if ($pengeluaran->perbaikan)
                    <div class="rounded-xl bg-amber-50 border border-amber-200/80 p-3 text-xs text-amber-900 flex items-center justify-between">
                        <span>Pengeluaran ini terhubung dengan perbaikan: <strong>{{ $pengeluaran->perbaikan->judul }}</strong></span>
                        <a href="{{ route('admin.perbaikan.show', $pengeluaran->perbaikan) }}" class="font-semibold underline hover:text-amber-800">Lihat perbaikan</a>
                    </div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="tanggal" value="Tanggal Pengeluaran *" />
                        <x-text-input id="tanggal" name="tanggal" type="date" class="mt-1 block w-full text-sm" :value="old('tanggal', $pengeluaran->tanggal?->toDateString() ?? now()->toDateString())" required />
                        <x-input-error :messages="$errors->get('tanggal')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="kategori" value="Kategori *" />
                        <select id="kategori" name="kategori" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-emerald-500 focus:ring-emerald-500">
                            @foreach (\App\Enums\KategoriPengeluaran::options() as $val => $lbl)
                                <option value="{{ $val }}" @selected(old('kategori', $pengeluaran->kategori?->value ?? 'operasional') === $val)>{{ $lbl }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('kategori')" class="mt-2" />
                    </div>
                </div>

                <div>
                    <x-input-label for="unit_id" value="Unit Terkait (Opsional)" />
                    <select id="unit_id" name="unit_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="">Umum / Seluruh Properti (Tanpa Unit)</option>
                        @foreach ($unitList as $u)
                            <option value="{{ $u->id }}" @selected(old('unit_id', $pengeluaran->unit_id) == $u->id)>{{ $u->nomor_unit }} — {{ $u->lokasi->nama }}</option>
                        @endforeach
                    </select>
                    <p class="text-xs text-slate-500 mt-1">Kosongkan jika beban operasional bersifat umum (misal iuran keamanan/sampah lingkungan, token listrik bersama, atau internet).</p>
                    <x-input-error :messages="$errors->get('unit_id')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="keterangan" value="Keterangan Pengeluaran *" />
                    <x-text-input id="keterangan" name="keterangan" class="mt-1 block w-full text-sm" :value="old('keterangan', $pengeluaran->keterangan)" required placeholder="Misal: Iuran kebersihan lingkungan, pembelian token listrik pompa, dll." />
                    <x-input-error :messages="$errors->get('keterangan')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="nominal" value="Nominal (Rp) *" />
                    <x-text-input id="nominal" name="nominal" type="number" min="1" max="10000000000" class="mt-1 block w-full text-sm" :value="old('nominal', $pengeluaran->nominal)" required placeholder="Misal: 150000" />
                    <x-input-error :messages="$errors->get('nominal')" class="mt-2" />
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                    <a href="{{ route('admin.pengeluaran.index') }}" class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                        Batal
                    </a>
                    <x-primary-button class="text-xs">
                        {{ $pengeluaran->exists ? 'Simpan Perubahan' : 'Catat Pengeluaran' }}
                    </x-primary-button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>

