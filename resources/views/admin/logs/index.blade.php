<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-xl text-slate-900 leading-tight">Log Aktivitas Pengguna</h2>
            <p class="text-xs text-slate-500 mt-0.5">Rekam jejak autentikasi dan perubahan data operasional di sistem.</p>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <form method="GET" action="{{ route('admin.logs.index') }}" class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-4 flex flex-wrap items-end gap-3">
                <div class="flex-1 min-w-[200px]">
                    <x-input-label for="q" value="Cari Aktivitas / Pengguna" />
                    <x-text-input id="q" name="q" type="text" class="mt-1 block w-full text-sm" :value="$filter['q'] ?? ''" placeholder="Ketik kata kunci..." />
                </div>
                <div>
                    <x-input-label for="modul" value="Modul" />
                    <select id="modul" name="modul" class="mt-1 rounded-md border-gray-300 shadow-sm text-sm">
                        <option value="">Semua modul</option>
                        @foreach ($modulList as $m)
                            <option value="{{ $m }}" @selected(($filter['modul'] ?? null) === $m)>{{ $m }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-input-label for="tanggal" value="Tanggal" />
                    <x-text-input id="tanggal" name="tanggal" type="date" class="mt-1 text-sm" :value="$filter['tanggal'] ?? ''" />
                </div>
                <x-secondary-button type="submit">Filter</x-secondary-button>
                @if (!empty($filter['q']) || !empty($filter['modul']) || !empty($filter['tanggal']))
                    <a href="{{ route('admin.logs.index') }}" class="text-sm text-slate-600 hover:underline pb-2">Reset</a>
                @endif
            </form>

            <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-600">
                        <tr>
                            <th class="px-4 py-3">Waktu</th>
                            <th class="px-4 py-3">Pengguna</th>
                            <th class="px-4 py-3">Modul</th>
                            <th class="px-4 py-3">Deskripsi Aktivitas</th>
                            <th class="px-4 py-3">IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($logs as $log)
                            <tr>
                                <td class="px-4 py-3 whitespace-nowrap text-xs text-slate-600">{{ $log->created_at->translatedFormat('d M Y H:i:s') }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if ($log->user)
                                        <span class="font-medium text-slate-900">{{ $log->user->name }}</span>
                                        <span class="block text-xs text-slate-500">{{ $log->user->role->label() }}</span>
                                    @else
                                        <span class="text-slate-400">Sistem</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="inline-flex rounded bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">{{ $log->modul }}</span>
                                </td>
                                <td class="px-4 py-3 text-slate-800">{{ $log->deskripsi }}</td>
                                <td class="px-4 py-3 whitespace-nowrap text-xs font-mono text-slate-500">{{ $log->ip_address ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-slate-500">Belum ada log aktivitas tercatat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>{{ $logs->links() }}</div>
        </div>
    </div>
</x-app-layout>
