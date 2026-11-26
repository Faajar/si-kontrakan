<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Tagihan &amp; Pembayaran</h2>
            <a href="{{ route('admin.pembayaran.create') }}" class="inline-flex items-center rounded-md bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-gray-700">Tambah Tagihan</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            @if ($menungguVerifikasi > 0 && ($filter['status'] ?? null) !== 'menunggu')
                <div class="rounded-md bg-amber-50 border border-amber-200 px-4 py-3 text-sm text-amber-900 flex items-center justify-between gap-3">
                    <span>Ada <strong>{{ $menungguVerifikasi }}</strong> bukti bayar menunggu verifikasi.</span>
                    <a href="{{ route('admin.pembayaran.index', ['status' => 'menunggu']) }}" class="font-semibold underline whitespace-nowrap">Lihat yang menunggu</a>
                </div>
            @endif

            <form method="GET" class="bg-white shadow-sm rounded-lg p-4 flex flex-wrap items-end gap-3">
                <div class="flex-1 min-w-[180px]">
                    <x-input-label for="q" value="Cari Penyewa / Unit / Catatan" />
                    <x-text-input id="q" name="q" type="text" class="mt-1 block w-full text-sm" :value="$filter['q'] ?? ''" placeholder="Nama penyewa, unit..." />
                </div>
                <div>
                    <x-input-label for="status" value="Status" />
                    <select id="status" name="status" class="mt-1 rounded-md border-gray-300 shadow-sm text-sm">
                        <option value="">Semua status</option>
                        <option value="menunggu" @selected(($filter['status'] ?? null) === 'menunggu')>Menunggu verifikasi</option>
                        <option value="nunggak" @selected(($filter['status'] ?? null) === 'nunggak')>Nunggak</option>
                        <option value="lunas" @selected(($filter['status'] ?? null) === 'lunas')>Lunas</option>
                    </select>
                </div>
                <div>
                    <x-input-label for="unit_id" value="Unit" />
                    <select id="unit_id" name="unit_id" class="mt-1 rounded-md border-gray-300 shadow-sm text-sm">
                        <option value="">Semua unit</option>
                        @foreach ($unitList as $u)
                            <option value="{{ $u->id }}" @selected(($filter['unit_id'] ?? null) == $u->id)>{{ $u->nomor_unit }} — {{ $u->lokasi->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-input-label for="bulan" value="Bulan" />
                    <input id="bulan" name="bulan" type="month" value="{{ $filter['bulan'] ?? '' }}" class="mt-1 rounded-md border-gray-300 shadow-sm text-sm">
                </div>
                <div>
                    <x-input-label for="dari_tanggal" value="Dari Tgl" />
                    <input id="dari_tanggal" name="dari_tanggal" type="date" value="{{ $filter['dari_tanggal'] ?? '' }}" class="mt-1 rounded-md border-gray-300 shadow-sm text-sm">
                </div>
                <div>
                    <x-input-label for="sampai_tanggal" value="Sampai Tgl" />
                    <input id="sampai_tanggal" name="sampai_tanggal" type="date" value="{{ $filter['sampai_tanggal'] ?? '' }}" class="mt-1 rounded-md border-gray-300 shadow-sm text-sm">
                </div>
                <x-secondary-button type="submit">Filter</x-secondary-button>
                @if (! empty($filter['q']) || ! empty($filter['status']) || ! empty($filter['unit_id']) || ! empty($filter['bulan']) || ! empty($filter['dari_tanggal']) || ! empty($filter['sampai_tanggal']))
                    <a href="{{ route('admin.pembayaran.index') }}" class="text-sm text-gray-600 hover:underline pb-2">Reset</a>
                @endif
            </form>

            <div class="bg-white shadow-sm rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-3 font-medium">Jatuh tempo</th>
                            <th class="px-4 py-3 font-medium">Unit &amp; Penyewa</th>
                            <th class="px-4 py-3 font-medium">Nominal</th>
                            <th class="px-4 py-3 font-medium">Bayar</th>
                            <th class="px-4 py-3 font-medium">Status</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($pembayaran as $p)
                            <tr>
                                <td class="px-4 py-3 whitespace-nowrap text-gray-900">
                                    {{ $p->jatuh_tempo->translatedFormat('d M Y') }}
                                    @if ($p->status === \App\Enums\StatusPembayaran::Nunggak && $p->jatuh_tempo->isPast())
                                        <span class="block text-xs text-red-600">Terlambat</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-gray-900">{{ $p->kontrak->unit->nomor_unit }} · {{ $p->kontrak->penyewa->nama }}</div>
                                    <div class="text-xs text-gray-500">{{ $p->kontrak->unit->lokasi->nama }}</div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap font-medium">{{ rupiah($p->nominal) }}</td>
                                <td class="px-4 py-3 whitespace-nowrap text-gray-600">
                                    @if ($p->tanggal_bayar)
                                        {{ $p->tanggal_bayar->translatedFormat('d M Y') }}
                                        <span class="block text-xs text-gray-500">{{ $p->metode?->label() ?? '-' }}</span>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="px-4 py-3"><x-status-pembayaran :pembayaran="$p" /></td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-3">
                                    @if ($p->status === \App\Enums\StatusPembayaran::Nunggak && ! $p->menungguVerifikasi())
                                        <a href="{{ $p->linkPengingatWa() }}" target="_blank" rel="noopener" class="text-green-700 hover:underline">WA</a>
                                    @endif
                                    <a href="{{ route('admin.pembayaran.show', $p) }}" class="text-indigo-600 hover:underline">{{ $p->menungguVerifikasi() ? 'Verifikasi' : 'Detail' }}</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">Tidak ada data tagihan/pembayaran.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>{{ $pembayaran->links() }}</div>
        </div>
    </div>
</x-app-layout>
