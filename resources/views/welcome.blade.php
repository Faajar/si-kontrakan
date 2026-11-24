<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ config('app.name', 'SI Kontrakan') }} — Hunian Kontrakan Nyaman & Transparan</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-slate-50 text-slate-900">
        <!-- Navbar -->
        <header class="sticky top-0 z-20 bg-white/90 backdrop-blur border-b border-slate-200/80">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
                <a href="/" class="flex items-center gap-2.5">
                    <x-application-logo class="h-9 w-9 shrink-0" />
                    <div class="leading-tight">
                        <span class="font-bold text-slate-900 text-base tracking-tight block">SI Kontrakan</span>
                        <span class="text-[11px] text-slate-500 hidden sm:block">Sistem Informasi Rumah Kontrakan</span>
                    </div>
                </a>

                <nav class="flex items-center gap-2 sm:gap-4 text-sm font-medium">
                    <a href="#unit-tersedia" class="hidden md:inline-block text-slate-600 hover:text-emerald-700 transition">Unit Tersedia</a>
                    <a href="#keunggulan" class="hidden md:inline-block text-slate-600 hover:text-emerald-700 transition">Keunggulan</a>
                    <a href="{{ route('login') }}" class="rounded-lg px-3.5 py-2 text-slate-700 hover:bg-slate-100 transition">Masuk</a>
                    <a href="{{ route('register') }}" class="rounded-lg bg-emerald-600 px-4 py-2 text-white font-semibold hover:bg-emerald-700 transition shadow-sm">Daftar Penyewa</a>
                </nav>
            </div>
        </header>

        <!-- Hero -->
        <section class="relative overflow-hidden bg-gradient-to-br from-emerald-900 via-emerald-800 to-teal-900 text-white">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 sm:py-24">
                <div class="max-w-3xl">
                    <span class="inline-flex items-center gap-2 rounded-full bg-white/10 border border-white/20 px-3.5 py-1 text-xs font-medium text-emerald-100">
                        <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
                        {{ $unitTersedia->count() }} unit kosong siap huni · {{ $totalLokasi ?: 9 }} lokasi strategis
                    </span>
                    <h1 class="mt-5 text-3xl sm:text-5xl font-bold tracking-tight leading-tight">
                        Hunian Kontrakan Nyaman, Transparan, &amp; Tanpa Ribet
                    </h1>
                    <p class="mt-4 text-base sm:text-lg text-emerald-100/90 leading-relaxed">
                        Kelola pengajuan sewa, jadwal tagihan, bukti pembayaran, hingga laporan kerusakan langsung dari satu portal. Tanpa uang deposit, tanpa denda keterlambatan, pilihan sewa bulanan atau tahunan.
                    </p>
                    <div class="mt-8 flex flex-wrap gap-3">
                        <a href="#unit-tersedia" class="inline-flex items-center justify-center rounded-xl bg-white px-5 py-3 text-sm font-semibold text-emerald-900 shadow-sm hover:bg-emerald-50 transition">
                            Lihat Unit Tersedia
                        </a>
                        <a href="{{ route('register') }}" class="inline-flex items-center justify-center rounded-xl bg-emerald-500/20 border border-emerald-300/40 px-5 py-3 text-sm font-semibold text-white hover:bg-emerald-500/30 transition">
                            Daftar &amp; Ajukan Sewa
                        </a>
                    </div>
                </div>

                <!-- Ringkasan angka -->
                <div class="mt-12 grid grid-cols-3 gap-4 max-w-xl border-t border-white/15 pt-8">
                    <div>
                        <p class="text-2xl sm:text-3xl font-bold">{{ $totalUnit ?: 11 }}</p>
                        <p class="text-xs sm:text-sm text-emerald-100/80">Total Unit</p>
                    </div>
                    <div>
                        <p class="text-2xl sm:text-3xl font-bold">{{ $totalLokasi ?: 9 }}</p>
                        <p class="text-xs sm:text-sm text-emerald-100/80">Lokasi di Karawang</p>
                    </div>
                    <div>
                        <p class="text-2xl sm:text-3xl font-bold">{{ $unitTersedia->count() }}</p>
                        <p class="text-xs sm:text-sm text-emerald-100/80">Siap Huni</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Keunggulan -->
        <section id="keunggulan" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm">
                    <div class="h-10 w-10 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                        </svg>
                    </div>
                    <h2 class="mt-4 font-semibold text-slate-900">Tanpa Deposit &amp; Tanpa Denda</h2>
                    <p class="mt-1.5 text-sm text-slate-600 leading-relaxed">
                        Cukup melengkapi data diri dan foto KTP sebagai jaminan administrasi. Bebas biaya deposit dan tanpa denda keterlambatan.
                    </p>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm">
                    <div class="h-10 w-10 rounded-xl bg-teal-50 text-teal-700 flex items-center justify-center">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                        </svg>
                    </div>
                    <h2 class="mt-4 font-semibold text-slate-900">Sewa Bulanan atau Tahunan</h2>
                    <p class="mt-1.5 text-sm text-slate-600 leading-relaxed">
                        Pilih periode pembayaran yang sesuai kebutuhan Anda, dengan tarif tahunan lebih hemat dan jadwal jatuh tempo yang jelas.
                    </p>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm">
                    <div class="h-10 w-10 rounded-xl bg-amber-50 text-amber-700 flex items-center justify-center">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 006 3.75v16.5a2.25 2.25 0 002.25 2.25h7.5A2.25 2.25 0 0018 20.25V3.75a2.25 2.25 0 00-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3" />
                        </svg>
                    </div>
                    <h2 class="mt-4 font-semibold text-slate-900">Portal Penyewa Online</h2>
                    <p class="mt-1.5 text-sm text-slate-600 leading-relaxed">
                        Login dengan email atau nomor WhatsApp untuk melihat kontrak, mengunggah bukti bayar, dan melaporkan kerusakan unit.
                    </p>
                </div>
            </div>
        </section>

        <!-- Unit Tersedia -->
        <section id="unit-tersedia" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-20">
            <div class="flex flex-wrap items-end justify-between gap-4 mb-6">
                <div>
                    <h2 class="text-2xl font-bold text-slate-900">Unit Kontrakan Tersedia</h2>
                    <p class="mt-1 text-sm text-slate-600">Daftar unit kosong yang saat ini dapat diajukan untuk disewa.</p>
                </div>
                <a href="{{ route('login') }}" class="text-sm font-semibold text-emerald-700 hover:underline">Sudah punya akun? Masuk →</a>
            </div>

            @if ($unitTersedia->isEmpty())
                <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center">
                    <p class="font-medium text-slate-800">Saat ini seluruh unit sedang terisi atau dalam perbaikan.</p>
                    <p class="mt-1 text-sm text-slate-500">Daftar akun penyewa agar siap mengajukan segera setelah ada unit kosong.</p>
                    <a href="{{ route('register') }}" class="mt-4 inline-flex items-center rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Daftar Akun</a>
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach ($unitTersedia as $u)
                        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-md transition flex flex-col overflow-hidden">
                            <div class="p-6 flex-1 space-y-4">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">Tersedia</span>
                                        <h3 class="mt-2 text-lg font-bold text-slate-900">Unit {{ $u->nomor_unit }}</h3>
                                        <p class="text-sm font-medium text-slate-700">{{ $u->lokasi->nama }}</p>
                                    </div>
                                    <div class="text-right">
                                        <p class="text-lg font-bold text-emerald-700">{{ rupiah($u->tarif_bulanan) }}</p>
                                        <p class="text-xs text-slate-500">per bulan</p>
                                    </div>
                                </div>

                                <p class="text-xs text-slate-500">{{ $u->lokasi->alamat }}</p>

                                <div class="flex flex-wrap gap-2 text-xs">
                                    <span class="rounded-md bg-slate-100 px-2.5 py-1 text-slate-700">{{ $u->jumlah_kamar }} kamar</span>
                                    @if ($u->luas_bangunan)
                                        <span class="rounded-md bg-slate-100 px-2.5 py-1 text-slate-700">{{ $u->luas_bangunan }} m²</span>
                                    @endif
                                    @if ($u->ketentuan_penghuni)
                                        <span class="rounded-md bg-slate-100 px-2.5 py-1 text-slate-700">{{ $u->ketentuan_penghuni }}</span>
                                    @endif
                                    <span class="rounded-md bg-slate-100 px-2.5 py-1 text-slate-700">{{ $u->izin_hewan ? 'Hewan diizinkan' : 'Tanpa hewan' }}</span>
                                </div>

                                @if ($u->fasilitas)
                                    <p class="text-xs text-slate-600 line-clamp-2"><strong>Fasilitas:</strong> {{ $u->fasilitas }}</p>
                                @endif

                                @if ($u->tarif_tahunan)
                                    <p class="text-xs text-slate-500">Opsi tahunan: <strong class="text-slate-700">{{ rupiah($u->tarif_tahunan) }}/tahun</strong></p>
                                @endif
                            </div>

                            <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-100 flex items-center justify-between gap-3">
                                @if ($u->lokasi->mapsUrl())
                                    <a href="{{ $u->lokasi->mapsUrl() }}" target="_blank" rel="noopener" class="text-xs font-medium text-slate-600 hover:text-emerald-700 hover:underline">Lihat peta →</a>
                                @else
                                    <span></span>
                                @endif
                                <a href="{{ route('register') }}" class="inline-flex items-center rounded-lg bg-emerald-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700 transition">Ajukan Sewa</a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <!-- Footer -->
        <footer class="bg-white border-t border-slate-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500">
                <div class="flex items-center gap-2">
                    <x-application-logo class="h-6 w-6" />
                    <span class="font-semibold text-slate-700">SI Kontrakan</span>
                    <span>· Sistem Informasi Pengelolaan Rumah Kontrakan</span>
                </div>
                <p>Kelompok 2 · Informatika UNSIKA {{ date('Y') }}</p>
            </div>
        </footer>
    </body>
</html>
