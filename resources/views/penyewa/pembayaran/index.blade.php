<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Tagihan &amp; Riwayat Pembayaran</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="bg-white shadow-sm rounded-lg p-5">
                    <p class="text-sm text-gray-500">Total belum dibayar</p>
                    <p class="mt-1 text-xl font-semibold {{ $totalNunggak > 0 ? 'text-amber-700' : 'text-gray-900' }}">{{ rupiah($totalNunggak) }}</p>
                </div>
                <div class="bg-white shadow-sm rounded-lg p-5">
                    <p class="text-sm text-gray-500">Total sudah lunas</p>
                    <p class="mt-1 text-xl font-semibold text-green-700">{{ rupiah($totalLunas) }}</p>
                </div>
            </div>

            {{-- Informasi Rekening Tujuan Transfer (Laporan Progres 3.5) --}}
            @if (! empty($rekeningTransfer))
                <div class="bg-emerald-50/70 border border-emerald-200 rounded-lg p-4">
                    <p class="text-xs font-bold uppercase tracking-wider text-emerald-800">Informasi Rekening Tujuan Transfer</p>
                    <div class="mt-2 grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                        @foreach ($rekeningTransfer as $rek)
                            <div class="bg-white rounded-md border border-emerald-100 px-3.5 py-2.5">
                                <p class="font-semibold text-slate-900">{{ $rek['bank'] }} — <span class="font-mono text-emerald-700">{{ $rek['nomor'] }}</span></p>
                                <p class="text-xs text-slate-500">a.n. {{ $rek['atas_nama'] }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Filter Riwayat Pembayaran --}}
            <form method="GET" action="{{ route('penyewa.pembayaran.index') }}" class="bg-white shadow-sm rounded-lg p-4 flex flex-wrap items-end gap-3">
                <div>
                    <x-input-label for="status" value="Status Tagihan" />
                    <select id="status" name="status" class="mt-1 rounded-md border-gray-300 shadow-sm text-sm">
                        <option value="">Semua status</option>
                        <option value="nunggak" @selected(($filter['status'] ?? null) === 'nunggak')>Belum Lunas</option>
                        <option value="menunggu" @selected(($filter['status'] ?? null) === 'menunggu')>Menunggu Verifikasi</option>
                        <option value="lunas" @selected(($filter['status'] ?? null) === 'lunas')>Lunas</option>
                    </select>
                </div>
                <div>
                    <x-input-label for="bulan" value="Bulan Jatuh Tempo" />
                    <input id="bulan" name="bulan" type="month" value="{{ $filter['bulan'] ?? '' }}" class="mt-1 rounded-md border-gray-300 shadow-sm text-sm">
                </div>
                <x-secondary-button type="submit">Filter</x-secondary-button>
                @if (!empty($filter['status']) || !empty($filter['bulan']))
                    <a href="{{ route('penyewa.pembayaran.index') }}" class="text-sm text-gray-600 hover:underline pb-2">Reset</a>
                @endif
            </form>

            @if ($errors->any())
                <div class="rounded-md bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800">
                    <ul class="list-disc ms-4 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="space-y-4">
                @forelse ($pembayaran as $p)
                    <div x-data="{ open: false }" class="bg-white shadow-sm rounded-lg p-5">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <div class="flex items-center gap-2">
                                    <p class="font-semibold text-gray-900">{{ rupiah($p->nominal) }}</p>
                                    <x-status-pembayaran :pembayaran="$p" />
                                </div>
                                <p class="mt-1 text-sm text-gray-600">
                                    Unit {{ $p->kontrak->unit->nomor_unit }} · Jatuh tempo {{ $p->jatuh_tempo->translatedFormat('d F Y') }}
                                    @if ($p->status === \App\Enums\StatusPembayaran::Nunggak && $p->jatuh_tempo->isPast())
                                        <span class="text-red-700 font-medium">(terlambat)</span>
                                    @endif
                                </p>
                                @if ($p->tanggal_bayar)
                                    <p class="text-xs text-gray-500 mt-0.5">
                                        Dibayar {{ $p->tanggal_bayar->translatedFormat('d M Y') }}
                                        @if ($p->metode) · {{ $p->metode->label() }} @endif
                                    </p>
                                @endif
                                @if ($p->catatan)
                                    <p class="mt-1 text-xs text-gray-600 bg-gray-50 rounded px-2.5 py-1.5 inline-block">Catatan: {{ $p->catatan }}</p>
                                @endif
                            </div>

                            <div class="flex items-center gap-3">
                                @if ($p->bukti_bayar)
                                    <a href="{{ route('penyewa.pembayaran.bukti', $p) }}" target="_blank" class="text-xs font-medium text-indigo-600 hover:underline">Lihat bukti</a>
                                @endif
                                @if ($p->status === \App\Enums\StatusPembayaran::Nunggak)
                                    <button type="button" @click="open = !open" class="inline-flex items-center rounded-md bg-gray-800 px-3 py-1.5 text-xs font-semibold uppercase tracking-widest text-white hover:bg-gray-700">
                                        {{ $p->bukti_bayar ? 'Ganti Bukti' : 'Unggah Bukti' }}
                                    </button>
                                @endif
                            </div>
                        </div>

                        @if ($p->status === \App\Enums\StatusPembayaran::Nunggak)
                            <form x-show="open" x-cloak method="POST" action="{{ route('penyewa.pembayaran.unggah', $p) }}" enctype="multipart/form-data" class="mt-4 pt-4 border-t border-gray-100 space-y-3">
                                @csrf
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <x-input-label :for="'tanggal_bayar_'.$p->id" value="Tanggal bayar" />
                                        <x-text-input :id="'tanggal_bayar_'.$p->id" name="tanggal_bayar" type="date" class="mt-1 block w-full" :value="old('tanggal_bayar', now()->toDateString())" max="{{ now()->toDateString() }}" required />
                                    </div>
                                    <div>
                                        <x-input-label :for="'metode_'.$p->id" value="Metode pembayaran" />
                                        <select id="metode_{{ $p->id }}" name="metode" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                            @foreach (\App\Enums\MetodeBayar::options() as $value => $label)
                                                <option value="{{ $value }}" @selected(old('metode', 'transfer') === $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div>
                                    <x-input-label :for="'bukti_bayar_'.$p->id" value="File bukti bayar (JPG/PNG/WEBP/PDF, maks 3 MB)" />
                                    <input id="bukti_bayar_{{ $p->id }}" name="bukti_bayar" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" required class="mt-1 block w-full text-sm text-gray-700 file:mr-4 file:rounded-md file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-gray-700 hover:file:bg-gray-200">
                                </div>
                                <div>
                                    <x-input-label :for="'catatan_'.$p->id" value="Catatan (opsional)" />
                                    <x-text-input :id="'catatan_'.$p->id" name="catatan" class="mt-1 block w-full" placeholder="Misal: Transfer a.n. Budi" />
                                </div>
                                <div class="flex justify-end gap-2">
                                    <x-secondary-button type="button" @click="open = false">Batal</x-secondary-button>
                                    <x-primary-button>Kirim Bukti</x-primary-button>
                                </div>
                            </form>
                        @endif
                    </div>
                @empty
                    <div class="bg-white shadow-sm rounded-lg p-6 text-sm text-gray-500 text-center">
                        Belum ada tagihan atau riwayat pembayaran.
                    </div>
                @endforelse
            </div>

            @if ($pembayaran instanceof \Illuminate\Pagination\LengthAwarePaginator)
                <div>{{ $pembayaran->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
