<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-bold text-xl text-slate-900 leading-tight">Notifikasi</h2>
                <p class="text-xs text-slate-500 mt-0.5">Pemberitahuan perubahan status kontrak, pembayaran, dan perbaikan.</p>
            </div>
            @if ($belumDibaca > 0)
                <form method="POST" action="{{ route('notifikasi.baca-semua') }}">
                    @csrf
                    <x-secondary-button type="submit" class="text-xs">Tandai Semua Dibaca ({{ $belumDibaca }})</x-secondary-button>
                </form>
            @endif
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl divide-y divide-slate-100">
                @forelse ($notifikasi as $item)
                    <div class="p-4 sm:p-5 flex items-start justify-between gap-4 {{ $item->read_at ? 'opacity-75' : 'bg-emerald-50/40' }}">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                @if (! $item->read_at)
                                    <span class="h-2 w-2 rounded-full bg-emerald-600 shrink-0"></span>
                                @endif
                                <p class="font-semibold text-sm text-slate-900">{{ $item->data['judul'] ?? 'Pemberitahuan Sistem' }}</p>
                            </div>
                            <p class="text-sm text-slate-600">{{ $item->data['pesan'] ?? '' }}</p>
                            <p class="text-xs text-slate-400">{{ $item->created_at->diffForHumans() }} · {{ $item->created_at->translatedFormat('d M Y H:i') }}</p>
                        </div>
                        <form method="POST" action="{{ route('notifikasi.baca', $item->id) }}" class="shrink-0">
                            @csrf
                            <button type="submit" class="text-xs font-semibold text-emerald-700 hover:underline">
                                Buka →
                            </button>
                        </form>
                    </div>
                @empty
                    <div class="p-8 text-center text-sm text-slate-500">
                        Belum ada notifikasi untuk akun Anda.
                    </div>
                @endforelse
            </div>

            <div>{{ $notifikasi->links() }}</div>
        </div>
    </div>
</x-app-layout>
