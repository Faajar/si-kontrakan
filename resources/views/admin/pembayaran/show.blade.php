<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Tagihan {{ $pembayaran->jatuh_tempo->translatedFormat('F Y') }} — {{ $pembayaran->kontrak->unit->nomor_unit }}
                <x-status-pembayaran :pembayaran="$pembayaran" class="ms-2 align-middle" />
            </h2>
            <div class="flex items-center gap-3">
                @if ($pembayaran->status === \App\Enums\StatusPembayaran::Nunggak)
                    <a href="{{ $pembayaran->linkPengingatWa() }}" target="_blank" rel="noopener" class="inline-flex items-center rounded-md bg-green-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-green-700">Ingatkan via WA</a>
                    @if (Auth::user()->isAdmin())
                        <form method="POST" action="{{ route('admin.pembayaran.destroy', $pembayaran) }}" onsubmit="return confirm('Hapus tagihan ini?')">
                            @csrf @method('DELETE')
                            <button class="text-sm text-red-600 hover:underline">Hapus</button>
                        </form>
                    @endif
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            {{-- Info tagihan & bukti bayar --}}
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 bg-white shadow-sm rounded-lg p-6">
                    <h3 class="font-semibold text-gray-800">Rincian Tagihan</h3>
                    <dl class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                        <div>
                            <dt class="text-gray-500">Unit & Lokasi</dt>
                            <dd class="font-medium text-gray-900">
                                <a href="{{ route('admin.unit.show', $pembayaran->kontrak->unit) }}" class="hover:underline">{{ $pembayaran->kontrak->unit->nomor_unit }}</a>
                                · {{ $pembayaran->kontrak->unit->lokasi->nama }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Penyewa</dt>
                            <dd class="font-medium text-gray-900">
                                <a href="{{ route('admin.penyewa.show', $pembayaran->kontrak->penyewa) }}" class="hover:underline">{{ $pembayaran->kontrak->penyewa->nama }}</a>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Kontrak</dt>
                            <dd>
                                <a href="{{ route('admin.kontrak.show', $pembayaran->kontrak) }}" class="text-indigo-600 hover:underline">Kontrak #{{ $pembayaran->kontrak->id }} ({{ $pembayaran->kontrak->periode->label() }})</a>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Nominal</dt>
                            <dd class="text-base font-semibold text-gray-900">{{ rupiah($pembayaran->nominal) }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Jatuh tempo</dt>
                            <dd class="text-gray-900">{{ $pembayaran->jatuh_tempo->translatedFormat('d F Y') }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Tanggal bayar & Metode</dt>
                            <dd class="text-gray-900">
                                {{ $pembayaran->tanggal_bayar?->translatedFormat('d F Y') ?? '-' }}
                                @if ($pembayaran->metode) · {{ $pembayaran->metode->label() }} @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Diverifikasi pada</dt>
                            <dd class="text-gray-900">{{ $pembayaran->diverifikasi_pada?->translatedFormat('d M Y, H:i') ?? '-' }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-gray-500">Catatan</dt>
                            <dd class="text-gray-900 whitespace-pre-line">{{ $pembayaran->catatan ?: '-' }}</dd>
                        </div>
                    </dl>
                </div>

                <div class="bg-white shadow-sm rounded-lg p-6">
                    <h3 class="font-semibold text-gray-800">Bukti Pembayaran</h3>
                    @if ($pembayaran->bukti_bayar)
                        @php($isPdf = str_ends_with(strtolower($pembayaran->bukti_bayar), '.pdf'))
                        @if ($isPdf)
                            <div class="mt-4">
                                <a href="{{ route('admin.pembayaran.bukti', $pembayaran) }}" target="_blank" class="inline-flex items-center rounded-md border border-indigo-600 px-3 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-50">Buka Bukti (PDF)</a>
                            </div>
                        @else
                            <a href="{{ route('admin.pembayaran.bukti', $pembayaran) }}" target="_blank" class="mt-3 block">
                                <img src="{{ route('admin.pembayaran.bukti', $pembayaran) }}" alt="Bukti pembayaran" class="w-full max-h-60 object-contain rounded border border-gray-200 bg-gray-50">
                            </a>
                            <p class="mt-2 text-xs text-gray-500">Klik gambar untuk membuka ukuran penuh.</p>
                        @endif
                    @else
                        <p class="mt-3 text-sm text-gray-500">Belum ada bukti bayar yang diunggah.</p>
                    @endif
                </div>
            </div>

            {{-- Panel verifikasi / aksi --}}
            @if ($pembayaran->status === \App\Enums\StatusPembayaran::Nunggak)
                <div class="bg-white shadow-sm rounded-lg p-6 space-y-6">
                    <form method="POST" action="{{ route('admin.pembayaran.verifikasi', $pembayaran) }}" class="space-y-4">
                        @csrf
                        <h3 class="font-semibold text-gray-800">Verifikasi / Tandai Lunas</h3>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <x-input-label for="tanggal_bayar" value="Tanggal bayar" />
                                <x-text-input id="tanggal_bayar" name="tanggal_bayar" type="date" class="mt-1 block w-full" :value="old('tanggal_bayar', $pembayaran->tanggal_bayar?->toDateString() ?? now()->toDateString())" required />
                                <x-input-error :messages="$errors->get('tanggal_bayar')" class="mt-2" />
                            </div>
                            <div>
                                <x-input-label for="metode" value="Metode pembayaran" />
                                <select id="metode" name="metode" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    @foreach (\App\Enums\MetodeBayar::options() as $value => $label)
                                        <option value="{{ $value }}" @selected(old('metode', $pembayaran->metode?->value ?? ($pembayaran->bukti_bayar ? 'transfer' : 'tunai')) === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('metode')" class="mt-2" />
                            </div>
                            <div>
                                <x-input-label for="catatan" value="Catatan (opsional)" />
                                <x-text-input id="catatan" name="catatan" class="mt-1 block w-full" :value="old('catatan', $pembayaran->catatan)" placeholder="Diterima via BCA / tunai" />
                                <x-input-error :messages="$errors->get('catatan')" class="mt-2" />
                            </div>
                        </div>
                        <button type="submit" class="inline-flex items-center rounded-md bg-green-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-green-700">Verifikasi Lunas</button>
                    </form>

                    @if ($pembayaran->menungguVerifikasi())
                        <hr class="border-gray-200">
                        <form method="POST" action="{{ route('admin.pembayaran.tolak-bukti', $pembayaran) }}" class="space-y-3" onsubmit="return confirm('Tolak bukti bayar ini? File bukti akan dihapus agar penyewa mengunggah ulang.')">
                            @csrf
                            <h4 class="font-medium text-sm text-red-700">Tolak Bukti Bayar</h4>
                            <div class="flex flex-wrap items-center gap-3">
                                <x-text-input name="catatan" class="text-sm flex-1 min-w-[240px]" placeholder="Alasan penolakan (wajib, misal: nominal kurang / gambar buram)" required />
                                <button type="submit" class="inline-flex items-center rounded-md bg-red-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-red-700">Tolak Bukti</button>
                            </div>
                        </form>
                    @endif
                </div>
            @else
                <div class="bg-white shadow-sm rounded-lg p-5 flex flex-wrap items-center justify-between gap-3">
                    <span class="text-sm text-gray-600">Tagihan ini sudah diverifikasi Lunas.</span>
                    <form method="POST" action="{{ route('admin.pembayaran.batalkan-lunas', $pembayaran) }}" onsubmit="return confirm('Kembalikan status pembayaran ini menjadi Nunggak?')">
                        @csrf
                        <x-secondary-button type="submit">Batalkan Status Lunas</x-secondary-button>
                    </form>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
