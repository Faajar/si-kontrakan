@php
    $user = Auth::user();
    $isAdmin = $user->isAdmin();
    $isPetugas = $user->isPetugas();
    $panelSubtitle = $isAdmin ? 'Panel Pemilik' : ($isPetugas ? 'Panel Pengelola' : 'Portal Penyewa');
    $linkClass = fn (bool $active) => $active
        ? 'flex items-center gap-3 rounded-lg bg-emerald-50 px-3 py-2 text-sm font-semibold text-emerald-700'
        : 'flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900 transition';
@endphp

<!-- Mobile Backdrop -->
<div
    x-show="sidebarOpen"
    x-cloak
    @click="sidebarOpen = false"
    class="fixed inset-0 z-30 bg-slate-900/50 backdrop-blur-xs lg:hidden"
></div>

<!-- Sidebar -->
<aside
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
    class="fixed inset-y-0 left-0 z-40 w-64 bg-white border-r border-slate-200 flex flex-col transition-transform duration-200 ease-in-out lg:translate-x-0"
>
    <!-- Brand -->
    <div class="flex items-center justify-between h-16 px-4 border-b border-slate-100">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
            <x-application-logo class="h-9 w-9 shrink-0" />
            <div class="leading-tight">
                <div class="font-bold text-slate-900 text-base tracking-tight">SI Kontrakan</div>
                <div class="text-[11px] font-medium text-emerald-700">{{ $panelSubtitle }}</div>
            </div>
        </a>
        <button type="button" @click="sidebarOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-600 lg:hidden">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <!-- Navigation Links -->
    <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-6">
        <div class="space-y-1">
            <a href="{{ route('dashboard') }}" class="{{ $linkClass(request()->routeIs('dashboard')) }}">
                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" />
                </svg>
                <span>Dashboard</span>
            </a>
            <a href="{{ route('notifikasi.index') }}" class="{{ $linkClass(request()->routeIs('notifikasi.*')) }}">
                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                </svg>
                <span>Notifikasi</span>
                @if (!empty($navNotifikasiBelumDibaca) && $navNotifikasiBelumDibaca > 0)
                    <span class="ml-auto rounded-full bg-emerald-100 text-emerald-800 px-2 py-0.5 text-[10px] font-bold">{{ $navNotifikasiBelumDibaca }}</span>
                @endif
            </a>
        </div>

        @if ($isAdmin)
            {{-- MENU PERAN 1: PEMILIK KONTRAKAN (ADMIN) --}}
            <div>
                <p class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Master Properti</p>
                <div class="space-y-1">
                    <a href="{{ route('admin.lokasi.index') }}" class="{{ $linkClass(request()->routeIs('admin.lokasi.*')) }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                        </svg>
                        <span>Lokasi (9 Titik)</span>
                    </a>
                    <a href="{{ route('admin.unit.index') }}" class="{{ $linkClass(request()->routeIs('admin.unit.*')) }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
                        </svg>
                        <span>Unit Kontrakan</span>
                    </a>
                </div>
            </div>

            <div>
                <p class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Operasional</p>
                <div class="space-y-1">
                    <a href="{{ route('admin.kalender.index') }}" class="{{ $linkClass(request()->routeIs('admin.kalender.*')) }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                        </svg>
                        <span>Kalender Sewa</span>
                    </a>
                    <a href="{{ route('admin.penyewa.index') }}" class="{{ $linkClass(request()->routeIs('admin.penyewa.*')) }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                        </svg>
                        <span>Penyewa</span>
                    </a>
                    <a href="{{ route('admin.kontrak.index') }}" class="{{ $linkClass(request()->routeIs('admin.kontrak.*')) }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                        </svg>
                        <span>Kontrak Sewa</span>
                        @if (!empty($navPengajuanKontrak) && $navPengajuanKontrak > 0)
                            <span class="ml-auto rounded-full bg-amber-100 text-amber-800 px-2 py-0.5 text-[10px] font-bold">{{ $navPengajuanKontrak }}</span>
                        @endif
                    </a>
                    <a href="{{ route('admin.pembayaran.index') }}" class="{{ $linkClass(request()->routeIs('admin.pembayaran.*')) }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span>Pembayaran</span>
                        @if (!empty($navMenungguVerifikasi) && $navMenungguVerifikasi > 0)
                            <span class="ml-auto rounded-full bg-amber-100 text-amber-800 px-2 py-0.5 text-[10px] font-bold">{{ $navMenungguVerifikasi }}</span>
                        @endif
                    </a>
                    <a href="{{ route('admin.pengeluaran.index') }}" class="{{ $linkClass(request()->routeIs('admin.pengeluaran.*')) }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Pengeluaran</span>
                    </a>
                    <a href="{{ route('admin.perbaikan.index') }}" class="{{ $linkClass(request()->routeIs('admin.perbaikan.*')) }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 004.486-6.336l-3.276 3.277a3.004 3.004 0 01-2.25-2.25l3.276-3.276a4.5 4.5 0 00-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085" />
                        </svg>
                        <span>Perbaikan &amp; Upgrade</span>
                        @if (!empty($navLaporanKerusakan) && $navLaporanKerusakan > 0)
                            <span class="ml-auto rounded-full bg-amber-100 text-amber-800 px-2 py-0.5 text-[10px] font-bold">{{ $navLaporanKerusakan }}</span>
                        @endif
                    </a>
                </div>
            </div>

            <div>
                <p class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Laporan &amp; Sistem</p>
                <div class="space-y-1">
                    <a href="{{ route('admin.laporan.keuangan') }}" class="{{ $linkClass(request()->routeIs('admin.laporan.*')) }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504 1.125-1.125 1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                        </svg>
                        <span>Laporan Keuangan</span>
                    </a>
                    <a href="{{ route('admin.users.index') }}" class="{{ $linkClass(request()->routeIs('admin.users.*')) }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                        </svg>
                        <span>Kelola Pengguna</span>
                    </a>
                    <a href="{{ route('admin.logs.index') }}" class="{{ $linkClass(request()->routeIs('admin.logs.*')) }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Log Aktivitas</span>
                    </a>
                </div>
            </div>
        @elseif ($isPetugas)
            {{-- MENU PERAN 2: PENGELOLA / PETUGAS OPERASIONAL --}}
            <div>
                <p class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Tugas Lapangan</p>
                <div class="space-y-1">
                    <a href="{{ route('admin.unit.index') }}" class="{{ $linkClass(request()->routeIs('admin.unit.*')) }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
                        </svg>
                        <span>Info Unit Kontrakan</span>
                    </a>
                    <a href="{{ route('admin.kalender.index') }}" class="{{ $linkClass(request()->routeIs('admin.kalender.*')) }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                        </svg>
                        <span>Kalender Sewa</span>
                    </a>
                    <a href="{{ route('admin.penyewa.index') }}" class="{{ $linkClass(request()->routeIs('admin.penyewa.*')) }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0z" />
                        </svg>
                        <span>Data Penyewa</span>
                    </a>
                    <a href="{{ route('admin.kontrak.index') }}" class="{{ $linkClass(request()->routeIs('admin.kontrak.*')) }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                        </svg>
                        <span>Verifikasi Kontrak</span>
                        @if (!empty($navPengajuanKontrak) && $navPengajuanKontrak > 0)
                            <span class="ml-auto rounded-full bg-amber-100 text-amber-800 px-2 py-0.5 text-[10px] font-bold">{{ $navPengajuanKontrak }}</span>
                        @endif
                    </a>
                    <a href="{{ route('admin.pembayaran.index') }}" class="{{ $linkClass(request()->routeIs('admin.pembayaran.*')) }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span>Tagihan &amp; Verifikasi</span>
                        @if (!empty($navMenungguVerifikasi) && $navMenungguVerifikasi > 0)
                            <span class="ml-auto rounded-full bg-amber-100 text-amber-800 px-2 py-0.5 text-[10px] font-bold">{{ $navMenungguVerifikasi }}</span>
                        @endif
                    </a>
                    <a href="{{ route('admin.perbaikan.index') }}" class="{{ $linkClass(request()->routeIs('admin.perbaikan.*')) }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63" />
                        </svg>
                        <span>Penanganan Perbaikan</span>
                        @if (!empty($navLaporanKerusakan) && $navLaporanKerusakan > 0)
                            <span class="ml-auto rounded-full bg-amber-100 text-amber-800 px-2 py-0.5 text-[10px] font-bold">{{ $navLaporanKerusakan }}</span>
                        @endif
                    </a>
                </div>
            </div>
        @else
            {{-- MENU PERAN 3: PENYEWA --}}
            <div>
                <p class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Layanan Sewa</p>
                <div class="space-y-1">
                    <a href="{{ route('penyewa.unit.index') }}" class="{{ $linkClass(request()->routeIs('penyewa.unit.*')) }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
                        </svg>
                        <span>Informasi Unit</span>
                    </a>
                    <a href="{{ route('penyewa.pembayaran.index') }}" class="{{ $linkClass(request()->routeIs('penyewa.pembayaran.*')) }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z" />
                        </svg>
                        <span>Tagihan &amp; Bayar</span>
                    </a>
                    <a href="{{ route('penyewa.kerusakan.index') }}" class="{{ $linkClass(request()->routeIs('penyewa.kerusakan.*')) }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 004.486-6.336l-3.276 3.277a3.004 3.004 0 01-2.25-2.25l3.276-3.276a4.5 4.5 0 00-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085" />
                        </svg>
                        <span>Lapor Kerusakan</span>
                    </a>
                    <a href="{{ route('penyewa.pengajuan.create') }}" class="{{ $linkClass(request()->routeIs('penyewa.pengajuan.*')) }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v6m3-3H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Ajukan Sewa</span>
                    </a>
                </div>
            </div>
        @endif
    </nav>

    <!-- User Footer -->
    <div class="border-t border-slate-100 p-3 space-y-2">
        <div class="flex items-center gap-3 px-2 py-1.5">
            <div class="h-9 w-9 rounded-full bg-emerald-100 text-emerald-700 font-semibold text-sm flex items-center justify-center shrink-0">
                {{ strtoupper(mb_substr($user->name, 0, 1)) }}
            </div>
            <div class="min-w-0">
                <p class="text-sm font-semibold text-slate-800 truncate">{{ $user->name }}</p>
                <p class="text-[11px] font-medium text-emerald-700 truncate">{{ $user->role->label() }}</p>
            </div>
        </div>
        <div class="grid grid-cols-2 gap-1.5 text-xs font-medium">
            <a href="{{ route('profile.edit') }}" class="flex items-center justify-center rounded-lg border border-slate-200 px-2.5 py-1.5 text-slate-700 hover:bg-slate-50 transition">
                Profil &amp; Sandi
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full flex items-center justify-center rounded-lg border border-slate-200 px-2.5 py-1.5 text-red-600 hover:bg-red-50 hover:border-red-200 transition">
                    Keluar
                </button>
            </form>
        </div>
    </div>
</aside>
