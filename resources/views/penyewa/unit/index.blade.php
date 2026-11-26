<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-bold text-xl text-slate-900 leading-tight">Informasi Unit Kontrakan</h2>
                <p class="text-xs text-slate-500 mt-0.5">Daftar lengkap unit kontrakan beserta lokasi, fasilitas, harga sewa, dan ketersediaan.</p>
            </div>
            <a href="{{ route('penyewa.pengajuan.create') }}" class="inline-flex items-center rounded-lg bg-emerald-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-emerald-700 transition shadow-sm">
                Ajukan Sewa Unit
            </a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5">
            <form method="GET" action="{{ route('penyewa.unit.index') }}" class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-4 flex flex-wrap items-end gap-3">
                <div class="flex-1 min-w-[200px]">
                    <x-input-label for="q" value="Cari Unit / Lokasi / Fasilitas" />
                    <x-text-input id="q" name="q" type="text" class="mt-1 block w-full text-sm" :value="$filter['q'] ?? ''" placeholder="Misal: Telukjambe, U-01, dapur..." />
                </div>
                <div>
                    <x-input-label for="lokasi_id" value="Lokasi" />
                    <select id="lokasi_id" name="lokasi_id" class="mt-1 rounded-md border-gray-300 shadow-sm text-sm">
                        <option value="">Semua lokasi</option>
                        @foreach ($lokasiList as $lok)
                            <option value="{{ $lok->id }}" @selected(($filter['lokasi_id'] ?? null) == $lok->id)>{{ $lok->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-input-label for="status" value="Ketersediaan" />
                    <select id="status" name="status" class="mt-1 rounded-md border-gray-300 shadow-sm text-sm">
                        <option value="">Semua status</option>
                        @foreach (\App\Enums\StatusUnit::options() as $val => $label)
                            <option value="{{ $val }}" @selected(($filter['status'] ?? null) === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <x-secondary-button type="submit">Filter</x-secondary-button>
                @if (!empty($filter['q']) || !empty($filter['lokasi_id']) || !empty($filter['status']))
                    <a href="{{ route('penyewa.unit.index') }}" class="text-sm text-slate-600 hover:underline pb-2">Reset</a>
                @endif
            </form>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                @forelse ($units as $u)
                    <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-5 flex flex-col justify-between space-y-4">
                        <div class="space-y-2.5">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <h3 class="font-bold text-base text-slate-900">Unit {{ $u->nomor_unit }}</h3>
                                    <p class="text-xs font-medium text-emerald-700">{{ $u->lokasi->nama }}</p>
                                </div>
                                <x-status-unit :status="$u->status" />
                            </div>

                            <p class="text-xs text-slate-500">{{ $u->lokasi->alamat }}</p>

                            <div class="rounded-xl bg-slate-50 p-3 text-xs space-y-1">
                                <div class="flex justify-between">
                                    <span class="text-slate-500">Sewa Bulanan:</span>
                                    <strong class="text-slate-900">{{ rupiah($u->tarif_bulanan) }}</strong>
                                </div>
                                @if ($u->tarif_tahunan)
                                    <div class="flex justify-between">
                                        <span class="text-slate-500">Sewa Tahunan:</span>
                                        <strong class="text-emerald-700">{{ rupiah($u->tarif_tahunan) }}</strong>
                                    </div>
                                @endif
                            </div>

                            <div class="text-xs text-slate-600 space-y-1">
                                <p><strong>Spesifikasi:</strong> {{ $u->jumlah_kamar }} kamar {{ $u->luas_bangunan ? '· '.$u->luas_bangunan.' m²' : '' }}</p>
                                <p><strong>Ketentuan:</strong> {{ $u->ketentuan_penghuni ?: 'Umum' }} · {{ $u->izin_hewan ? 'Hewan diizinkan' : 'Tanpa hewan' }}</p>
                                @if ($u->fasilitas)
                                    <p><strong>Fasilitas:</strong> {{ $u->fasilitas }}</p>
                                @endif
                            </div>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                            @if ($u->lokasi->mapsUrl())
                                <a href="{{ $u->lokasi->mapsUrl() }}" target="_blank" rel="noopener" class="text-xs font-medium text-slate-600 hover:text-emerald-700 hover:underline">
                                    📍 Buka Google Maps
                                </a>
                            @else
                                <span></span>
                            @endif

                            @if ($u->status === \App\Enums\StatusUnit::Kosong)
                                <a href="{{ route('penyewa.pengajuan.create') }}" class="inline-flex items-center rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700 transition">
                                    Ajukan Sewa
                                </a>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="col-span-full bg-white border border-slate-200/80 shadow-sm rounded-2xl p-8 text-center text-sm text-slate-500">
                        Tidak ada unit kontrakan yang cocok dengan pencarian Anda.
                    </div>
                @endforelse
            </div>

            <div>{{ $units->links() }}</div>
        </div>
    </div>
</x-app-layout>
