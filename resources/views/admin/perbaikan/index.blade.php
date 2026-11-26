<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Perbaikan &amp; Upgrade</h2>
            <a href="{{ route('admin.perbaikan.create') }}" class="inline-flex items-center rounded-md bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-gray-700">Catat Perbaikan / Upgrade</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            @if ($laporanBaru > 0 && ($filter['status'] ?? null) !== 'dilaporkan')
                <div class="rounded-md bg-amber-50 border border-amber-200 px-4 py-3 text-sm text-amber-900 flex items-center justify-between gap-3">
                    <span>Ada <strong>{{ $laporanBaru }}</strong> laporan perbaikan baru yang belum diproses.</span>
                    <a href="{{ route('admin.perbaikan.index', ['status' => 'dilaporkan']) }}" class="font-semibold underline whitespace-nowrap">Lihat laporan baru</a>
                </div>
            @endif

            <form method="GET" class="bg-white shadow-sm rounded-lg p-4 flex flex-wrap items-end gap-3">
                <div class="flex-1 min-w-[180px]">
                    <x-input-label for="q" value="Cari Judul / Pelapor / Unit" />
                    <x-text-input id="q" name="q" type="text" class="mt-1 block w-full text-sm" :value="$filter['q'] ?? ''" placeholder="Misal: bocor, keran, U-01..." />
                </div>
                <div>
                    <x-input-label for="status" value="Status" />
                    <select id="status" name="status" class="mt-1 rounded-md border-gray-300 shadow-sm text-sm">
                        <option value="">Semua status</option>
                        @foreach (\App\Enums\StatusPerbaikan::options() as $value => $label)
                            <option value="{{ $value }}" @selected(($filter['status'] ?? null) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-input-label for="jenis" value="Jenis" />
                    <select id="jenis" name="jenis" class="mt-1 rounded-md border-gray-300 shadow-sm text-sm">
                        <option value="">Semua jenis</option>
                        @foreach (\App\Enums\JenisPerbaikan::options() as $value => $label)
                            <option value="{{ $value }}" @selected(($filter['jenis'] ?? null) === $value)>{{ $label }}</option>
                        @endforeach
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
                    <x-input-label for="dari_tanggal" value="Dari Tgl" />
                    <input id="dari_tanggal" name="dari_tanggal" type="date" value="{{ $filter['dari_tanggal'] ?? '' }}" class="mt-1 rounded-md border-gray-300 shadow-sm text-sm">
                </div>
                <div>
                    <x-input-label for="sampai_tanggal" value="Sampai Tgl" />
                    <input id="sampai_tanggal" name="sampai_tanggal" type="date" value="{{ $filter['sampai_tanggal'] ?? '' }}" class="mt-1 rounded-md border-gray-300 shadow-sm text-sm">
                </div>
                <x-secondary-button type="submit">Filter</x-secondary-button>
                @if (! empty($filter['q']) || ! empty($filter['status']) || ! empty($filter['jenis']) || ! empty($filter['unit_id']) || ! empty($filter['dari_tanggal']) || ! empty($filter['sampai_tanggal']))
                    <a href="{{ route('admin.perbaikan.index') }}" class="text-sm text-gray-600 hover:underline pb-2">Reset</a>
                @endif
            </form>

            <div class="bg-white shadow-sm rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-3 font-medium">Tanggal</th>
                            <th class="px-4 py-3 font-medium">Unit</th>
                            <th class="px-4 py-3 font-medium">Judul &amp; Pelapor</th>
                            <th class="px-4 py-3 font-medium">Jenis</th>
                            <th class="px-4 py-3 font-medium">Status</th>
                            <th class="px-4 py-3 font-medium text-right">Total biaya</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($perbaikan as $p)
                            <tr>
                                <td class="px-4 py-3 whitespace-nowrap text-gray-600">{{ $p->tanggal_lapor->translatedFormat('d M Y') }}</td>
                                <td class="px-4 py-3 whitespace-nowrap font-medium text-gray-900">
                                    <a href="{{ route('admin.unit.show', $p->unit) }}" class="hover:underline">{{ $p->unit->nomor_unit }}</a>
                                </td>
                                <td class="px-4 py-3">
                                    <a href="{{ route('admin.perbaikan.show', $p) }}" class="font-medium text-gray-900 hover:underline">{{ $p->judul }}</a>
                                    <div class="text-xs text-gray-500">{{ $p->pelapor ? 'Dilaporkan oleh '.$p->pelapor->nama : 'Dicatat pengelola/pemilik' }}</div>
                                </td>
                                <td class="px-4 py-3">{{ $p->jenis->label() }}</td>
                                <td class="px-4 py-3"><x-status-perbaikan :status="$p->status" /></td>
                                <td class="px-4 py-3 whitespace-nowrap text-right">{{ rupiah($p->biaya_sum_nominal) }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('admin.perbaikan.show', $p) }}" class="text-indigo-600 hover:underline">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-6 text-center text-gray-500">Belum ada catatan perbaikan atau upgrade.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>{{ $perbaikan->links() }}</div>
        </div>
    </div>
</x-app-layout>
