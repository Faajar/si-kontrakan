<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Data Penyewa</h2>
            <a href="{{ route('admin.penyewa.create') }}" class="inline-flex items-center rounded-md bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-gray-700">Tambah Penyewa</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <form method="GET" class="flex flex-wrap items-end gap-3">
                <div class="w-full sm:w-72">
                    <x-input-label for="cari" value="Cari penyewa" />
                    <x-text-input id="cari" name="cari" class="mt-1 block w-full text-sm" :value="$cari" placeholder="Nama, NIK, atau no. WA" />
                </div>
                <x-secondary-button type="submit">Cari</x-secondary-button>
                @if ($cari !== '')
                    <a href="{{ route('admin.penyewa.index') }}" class="text-sm text-gray-600 hover:underline pb-2">Reset</a>
                @endif
            </form>

            <div class="bg-white shadow-sm rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-3 font-medium">Nama</th>
                            <th class="px-4 py-3 font-medium">NIK</th>
                            <th class="px-4 py-3 font-medium">WhatsApp</th>
                            <th class="px-4 py-3 font-medium">Unit aktif</th>
                            <th class="px-4 py-3 font-medium">KTP</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($penyewa as $p)
                            @php($kontrakAktif = $p->kontrak->first())
                            <tr>
                                <td class="px-4 py-3 font-medium text-gray-900">
                                    <a href="{{ route('admin.penyewa.show', $p) }}" class="hover:underline">{{ $p->nama }}</a>
                                </td>
                                <td class="px-4 py-3 text-gray-600 font-mono text-xs">{{ $p->nik ?: '-' }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <a href="{{ \App\Support\Phone::waLink($p->no_whatsapp) }}" target="_blank" rel="noopener" class="text-green-700 hover:underline">{{ $p->no_whatsapp }}</a>
                                </td>
                                <td class="px-4 py-3 text-gray-600">
                                    @if ($kontrakAktif)
                                        <a href="{{ route('admin.unit.show', $kontrakAktif->unit) }}" class="hover:underline font-medium text-gray-800">{{ $kontrakAktif->unit->nomor_unit }}</a>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if ($p->foto_ktp)
                                        <span class="inline-flex rounded-full bg-green-100 px-2 py-0.5 text-xs font-medium text-green-800">Ada</span>
                                    @else
                                        <span class="inline-flex rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600">Belum</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-3">
                                    <a href="{{ route('admin.penyewa.show', $p) }}" class="text-gray-600 hover:underline">Detail</a>
                                    <a href="{{ route('admin.penyewa.edit', $p) }}" class="text-indigo-600 hover:underline">Ubah</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">Belum ada data penyewa.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>{{ $penyewa->links() }}</div>
        </div>
    </div>
</x-app-layout>
