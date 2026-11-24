<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-bold text-xl text-slate-900 leading-tight">Kalender Sewa &amp; Jatuh Tempo</h2>
                <p class="text-xs text-slate-500 mt-0.5">Jadwal bulanan jatuh tempo pembayaran, masa kontrak aktif, dan kontrak berakhir.</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.kalender.index', ['bulan' => $prevMonth] + request()->except('bulan')) }}" class="p-2 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 transition" title="Bulan Sebelumnya">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
                    </svg>
                </a>
                <span class="px-3.5 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-bold text-slate-800 shadow-xs">
                    {{ $currentMonth->translatedFormat('F Y') }}
                </span>
                <a href="{{ route('admin.kalender.index', ['bulan' => $nextMonth] + request()->except('bulan')) }}" class="p-2 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 transition" title="Bulan Berikutnya">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                    </svg>
                </a>
                <a href="{{ route('admin.kalender.index', ['bulan' => now()->format('Y-m')] + request()->except('bulan')) }}" class="inline-flex items-center rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-100 transition">
                    Bulan Ini
                </a>
            </div>
        </div>
    </x-slot>

    <div x-data="{ selectedDay: null, modalOpen: false }" class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            {{-- Filter Bar --}}
            <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-4">
                <form method="GET" action="{{ route('admin.kalender.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
                    <div>
                        <x-input-label for="bulan" value="Pilih Bulan &amp; Tahun" />
                        <x-text-input id="bulan" name="bulan" type="month" class="mt-1 block w-full text-xs" :value="$filter['bulan'] ?? $currentMonth->format('Y-m')" />
                    </div>
                    <div>
                        <x-input-label for="lokasi_id" value="Filter Lokasi" />
                        <select id="lokasi_id" name="lokasi_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-xs focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="">Semua Lokasi</option>
                            @foreach ($lokasiList as $lok)
                                <option value="{{ $lok->id }}" @selected(($filter['lokasi_id'] ?? null) == $lok->id)>{{ $lok->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-input-label for="unit_id" value="Filter Unit" />
                        <select id="unit_id" name="unit_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-xs focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="">Semua Unit</option>
                            @foreach ($unitList as $u)
                                <option value="{{ $u->id }}" @selected(($filter['unit_id'] ?? null) == $u->id)>{{ $u->nomor_unit }} — {{ $u->lokasi->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-center gap-2">
                        <x-secondary-button type="submit" class="w-full justify-center text-xs py-2">Terapkan Filter</x-secondary-button>
                        @if (!empty($filter['lokasi_id']) || !empty($filter['unit_id']))
                            <a href="{{ route('admin.kalender.index', ['bulan' => $currentMonth->format('Y-m')]) }}" class="inline-flex items-center justify-center rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition">
                                Reset
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            {{-- Ringkasan Indikator Bulanan --}}
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-4">
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Tagihan Jatuh Tempo</p>
                    <p class="mt-1 text-xl font-bold text-slate-900">{{ rupiah($totalTagihanBulanIni) }}</p>
                    <p class="text-xs text-slate-500 mt-0.5">di bulan {{ $currentMonth->translatedFormat('F Y') }}</p>
                </div>
                <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-4">
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Sudah Lunas</p>
                    <p class="mt-1 text-xl font-bold text-emerald-700">{{ rupiah($tagihanLunasBulanIni) }}</p>
                    <p class="text-xs text-emerald-600 mt-0.5">Tervalidasi lunas</p>
                </div>
                <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-4">
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Belum Lunas / Nunggak</p>
                    <p class="mt-1 text-xl font-bold text-amber-600">{{ rupiah($tagihanNunggakBulanIni) }}</p>
                    <p class="text-xs text-amber-600 mt-0.5">Perlu ditindaklanjuti</p>
                </div>
                <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-4">
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Kontrak Berakhir</p>
                    <p class="mt-1 text-xl font-bold text-purple-700">{{ $kontrakBerakhirBulanIniCount }} Unit</p>
                    <p class="text-xs text-purple-600 mt-0.5">Habis masa sewa bulan ini</p>
                </div>
            </div>

            {{-- Petunjuk Legenda --}}
            <div class="flex flex-wrap items-center gap-4 text-xs font-medium text-slate-600 bg-white border border-slate-200/80 shadow-xs rounded-xl px-4 py-2.5">
                <span class="text-slate-400 font-semibold uppercase tracking-wider text-[11px]">Legenda:</span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span> Tagihan Lunas
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span> Menunggu Verifikasi
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="h-2.5 w-2.5 rounded-full bg-rose-500"></span> Jatuh Tempo / Nunggak
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="h-2.5 w-2.5 rounded-full bg-purple-500"></span> Kontrak Berakhir
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="h-2.5 w-2.5 rounded-full bg-blue-500"></span> Kontrak Baru Mulai
                </span>
            </div>

            {{-- Grid Kalender --}}
            <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl overflow-hidden">
                {{-- Header Hari --}}
                <div class="grid grid-cols-7 border-b border-slate-200 bg-slate-50/75 text-center text-xs font-bold text-slate-700 uppercase tracking-wider py-2.5">
                    <div>Senin</div>
                    <div>Selasa</div>
                    <div>Rabu</div>
                    <div>Kamis</div>
                    <div>Jumat</div>
                    <div class="text-rose-600">Sabtu</div>
                    <div class="text-rose-600">Minggu</div>
                </div>

                {{-- Sel Tanggal --}}
                <div class="grid grid-cols-7 auto-rows-fr divide-x divide-y divide-slate-100">
                    @foreach ($calendarDays as $day)
                        <div
                            @click="selectedDay = {{ json_encode($day) }}; modalOpen = true"
                            class="min-h-[115px] p-2 transition cursor-pointer flex flex-col justify-between
                                {{ $day['isCurrentMonth'] ? 'bg-white hover:bg-slate-50/80' : 'bg-slate-50/40 text-slate-400 hover:bg-slate-100/50' }}
                                {{ $day['isToday'] ? 'ring-2 ring-inset ring-emerald-500/50 bg-emerald-50/20' : '' }}"
                        >
                            {{-- Header Sel --}}
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold rounded-full h-6 w-6 flex items-center justify-center
                                    {{ $day['isToday'] ? 'bg-emerald-600 text-white shadow-xs' : ($day['isCurrentMonth'] ? 'text-slate-800' : 'text-slate-400') }}">
                                    {{ $day['dayNumber'] }}
                                </span>
                                @if (count($day['events']) > 0)
                                    <span class="text-[10px] font-semibold px-1.5 py-0.2 rounded-full bg-slate-100 text-slate-600">
                                        {{ count($day['events']) }}
                                    </span>
                                @endif
                            </div>

                            {{-- Daftar Event Chip (maksimal 3 ditampilkan di sel) --}}
                            <div class="mt-1.5 space-y-1 flex-1">
                                @foreach (array_slice($day['events'], 0, 3) as $ev)
                                    @php
                                        $chipClass = match($ev['type']) {
                                            'pembayaran' => $ev['is_lunas']
                                                ? 'bg-emerald-50 text-emerald-800 border-emerald-200'
                                                : ($ev['menunggu_verifikasi'] ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-rose-50 text-rose-800 border-rose-200'),
                                            'kontrak_berakhir' => 'bg-purple-50 text-purple-800 border-purple-200',
                                            'kontrak_mulai' => 'bg-blue-50 text-blue-800 border-blue-200',
                                            default => 'bg-slate-100 text-slate-700 border-slate-200',
                                        };
                                    @endphp
                                    <div class="truncate text-[10px] px-1.5 py-0.5 rounded border font-medium {{ $chipClass }}" title="{{ $ev['label'] }}">
                                        {{ $ev['label'] }}
                                    </div>
                                @endforeach

                                @if (count($day['events']) > 3)
                                    <p class="text-[10px] text-slate-500 font-semibold pl-1">
                                        +{{ count($day['events']) - 3 }} lainnya...
                                    </p>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Panel Tambahan: Kontrak yang Akan Segera Berakhir & Masa Kontrak Aktif --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                {{-- Kontrak yang Segera Berakhir --}}
                <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-5 space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <div>
                            <h3 class="font-bold text-sm text-slate-900">Perhatian: Kontrak Segera Berakhir (&le; 30 Hari)</h3>
                            <p class="text-xs text-slate-500">Penyewa yang masa sewanya segera habis dan perlu konfirmasi perpanjangan.</p>
                        </div>
                        <span class="h-6 w-6 rounded-full bg-purple-100 text-purple-700 text-xs font-bold flex items-center justify-center">
                            {{ $kontrakSegeraBerakhir->count() }}
                        </span>
                    </div>

                    <div class="space-y-3">
                        @forelse ($kontrakSegeraBerakhir as $k)
                            @php
                                $sisaHari = (int) now()->diffInDays($k->tanggal_selesai, false);
                            @endphp
                            <div class="rounded-xl border border-slate-200/80 p-3 flex flex-wrap items-center justify-between gap-3 hover:bg-slate-50/50 transition">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-sm text-slate-900">{{ $k->unit->nomor_unit }}</span>
                                        <span class="text-xs text-slate-400">({{ $k->unit->lokasi->nama }})</span>
                                        <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full {{ $sisaHari <= 7 ? 'bg-rose-100 text-rose-700' : 'bg-purple-100 text-purple-700' }}">
                                            Sisa {{ $sisaHari }} hari
                                        </span>
                                    </div>
                                    <p class="text-xs text-slate-600 mt-1">Penyewa: <strong>{{ $k->penyewa->nama }}</strong> &bull; Selesai: {{ $k->tanggal_selesai->translatedFormat('d M Y') }}</p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('admin.kontrak.show', $k) }}" class="inline-flex items-center rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                                        Detail
                                    </a>
                                    @if ($k->penyewa->no_whatsapp)
                                        @php
                                            $pesanWa = "Halo {$k->penyewa->nama}, kami menginformasikan masa sewa unit {$k->unit->nomor_unit} akan berakhir pada {$k->tanggal_selesai->translatedFormat('d F Y')}. Apakah Anda berencana untuk memperpanjang masa kontrak sewa?";
                                            $waLink = \App\Support\Phone::waLink($k->penyewa->no_whatsapp, $pesanWa);
                                        @endphp
                                        <a href="{{ $waLink }}" target="_blank" class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700 transition">
                                            <span>WhatsApp</span>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400 italic py-2">Tidak ada kontrak aktif yang akan segera berakhir dalam 30 hari ke depan.</p>
                        @endforelse
                    </div>
                </div>

                {{-- Ringkasan Unit Kontrak Aktif di Bulan Ini --}}
                <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-5 space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <div>
                            <h3 class="font-bold text-sm text-slate-900">Masa Kontrak Aktif Bulan Ini</h3>
                            <p class="text-xs text-slate-500">Unit-unit dengan kontrak aktif yang berjalan pada periode {{ $currentMonth->translatedFormat('F Y') }}.</p>
                        </div>
                        <span class="h-6 w-6 rounded-full bg-emerald-100 text-emerald-700 text-xs font-bold flex items-center justify-center">
                            {{ $kontrakAktifBulanIni->count() }}
                        </span>
                    </div>

                    <div class="max-h-[300px] overflow-y-auto space-y-2.5 pr-1">
                        @forelse ($kontrakAktifBulanIni as $ka)
                            <div class="flex items-center justify-between text-xs p-2.5 rounded-lg border border-slate-100 hover:bg-slate-50/50 transition">
                                <div>
                                    <div class="font-semibold text-slate-900">
                                        {{ $ka->unit->nomor_unit }} &bull; {{ $ka->penyewa->nama }}
                                    </div>
                                    <div class="text-[11px] text-slate-400">
                                        {{ $ka->tanggal_mulai->format('d/m/Y') }} &ndash; {{ $ka->tanggal_selesai->format('d/m/Y') }} ({{ $ka->periode->label() }})
                                    </div>
                                </div>
                                <div class="text-right">
                                    <span class="font-bold text-slate-800">{{ rupiah($ka->tarif) }}</span>
                                    <a href="{{ route('admin.kontrak.show', $ka) }}" class="block text-[11px] text-emerald-700 hover:underline">
                                        Kelola &rarr;
                                    </a>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400 italic py-2">Tidak ada kontrak aktif di bulan ini.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            {{-- Modal Detail Hari (Alpine.js) --}}
            <div
                x-show="modalOpen"
                x-cloak
                class="fixed inset-0 z-50 overflow-y-auto"
                aria-labelledby="modal-title"
                role="dialog"
                aria-modal="true"
            >
                <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                    <div
                        x-show="modalOpen"
                        x-transition:enter="ease-out duration-300"
                        x-transition:enter-start="opacity-0"
                        x-transition:enter-end="opacity-100"
                        x-transition:leave="ease-in duration-200"
                        x-transition:leave-start="opacity-100"
                        x-transition:leave-end="opacity-0"
                        class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs transition-opacity"
                        @click="modalOpen = false"
                    ></div>

                    <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                    <div
                        x-show="modalOpen"
                        x-transition:enter="ease-out duration-300"
                        x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                        x-transition:leave="ease-in duration-200"
                        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                        x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                        class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-slate-200"
                    >
                        <div class="bg-white px-5 pt-5 pb-4 sm:p-6 sm:pb-4">
                            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                                <div>
                                    <h3 class="text-base font-bold text-slate-900" id="modal-title">
                                        Agenda Tanggal: <span x-text="selectedDay ? selectedDay.dateString : ''" class="text-emerald-700"></span>
                                    </h3>
                                    <p class="text-xs text-slate-500 mt-0.5">Rincian jatuh tempo dan jadwal sewa pada hari ini.</p>
                                </div>
                                <button type="button" @click="modalOpen = false" class="text-slate-400 hover:text-slate-600 p-1">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>

                            <div class="mt-4 space-y-3 max-h-[360px] overflow-y-auto">
                                <template x-if="selectedDay && selectedDay.events.length === 0">
                                    <p class="text-xs text-slate-400 italic text-center py-6">
                                        Tidak ada jadwal jatuh tempo atau kontrak pada tanggal ini.
                                    </p>
                                </template>

                                <template x-for="(ev, idx) in (selectedDay ? selectedDay.events : [])" :key="idx">
                                    <div class="rounded-xl border p-3 text-xs space-y-1.5"
                                         :class="ev.type === 'pembayaran' ? (ev.is_lunas ? 'border-emerald-200 bg-emerald-50/30' : (ev.menunggu_verifikasi ? 'border-amber-200 bg-amber-50/30' : 'border-rose-200 bg-rose-50/30')) : (ev.type === 'kontrak_berakhir' ? 'border-purple-200 bg-purple-50/30' : 'border-blue-200 bg-blue-50/30')">
                                        <div class="flex items-center justify-between">
                                            <span class="font-bold text-slate-900 text-sm" x-text="ev.unit"></span>
                                            <span class="font-semibold px-2 py-0.5 rounded-full text-[10px]"
                                                  :class="ev.type === 'pembayaran' ? (ev.is_lunas ? 'bg-emerald-100 text-emerald-800' : (ev.menunggu_verifikasi ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800')) : (ev.type === 'kontrak_berakhir' ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800')"
                                                  x-text="ev.type === 'pembayaran' ? (ev.is_lunas ? 'LUNAS' : (ev.menunggu_verifikasi ? 'MENUNGGU VERIFIKASI' : 'NUNGGAK / JATUH TEMPO')) : (ev.type === 'kontrak_berakhir' ? 'KONTRAK BERAKHIR' : 'KONTRAK MULAI')">
                                            </span>
                                        </div>

                                        <p class="text-slate-600">
                                            Lokasi: <span x-text="ev.lokasi" class="font-medium text-slate-800"></span> &bull;
                                            Penyewa: <span x-text="ev.penyewa" class="font-medium text-slate-800"></span>
                                        </p>

                                        <template x-if="ev.type === 'pembayaran'">
                                            <div class="flex items-center justify-between pt-1 border-t border-slate-200/50">
                                                <span class="font-bold text-slate-900" x-text="'Rp ' + Number(ev.nominal).toLocaleString('id-ID')"></span>
                                                <div class="flex items-center gap-2">
                                                    <template x-if="ev.wa_link">
                                                        <a :href="ev.wa_link" target="_blank" class="inline-flex items-center gap-1 rounded bg-emerald-600 px-2 py-1 text-[11px] font-semibold text-white hover:bg-emerald-700">
                                                            Ingatkan WA
                                                        </a>
                                                    </template>
                                                    <a :href="'/admin/pembayaran/' + ev.id" class="text-emerald-700 font-semibold hover:underline">
                                                        Detail
                                                    </a>
                                                </div>
                                            </div>
                                        </template>

                                        <template x-if="ev.type === 'kontrak_berakhir'">
                                            <div class="flex items-center justify-between pt-1 border-t border-slate-200/50">
                                                <span class="text-slate-500" x-text="ev.sisa_hari >= 0 ? 'Sisa ' + ev.sisa_hari + ' hari lagi' : 'Sudah lewat'"></span>
                                                <a :href="'/admin/kontrak/' + ev.id" class="text-purple-700 font-semibold hover:underline">
                                                    Kelola Kontrak
                                                </a>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div class="bg-slate-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse border-t border-slate-100">
                            <button type="button" @click="modalOpen = false" class="w-full inline-flex justify-center rounded-lg border border-slate-300 shadow-xs px-4 py-2 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 sm:w-auto">
                                Tutup
                            </button>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>

