<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-bold text-xl text-slate-900 leading-tight">Kelola Pengguna</h2>
                <p class="text-xs text-slate-500 mt-0.5">Manajemen akun Pemilik, Pengelola (Petugas), dan Penyewa beserta status aktifnya.</p>
            </div>
            <a href="{{ route('admin.users.create') }}" class="inline-flex items-center rounded-lg bg-emerald-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-emerald-700 transition shadow-sm">
                + Tambah Pengguna
            </a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5">
            {{-- Ringkasan Peran --}}
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach (\App\Enums\Role::cases() as $role)
                    <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-4">
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-500">{{ $role->label() }}</p>
                        <p class="mt-1.5 text-2xl font-bold text-slate-900">{{ (int) ($ringkasanPeran[$role->value] ?? 0) }}</p>
                    </div>
                @endforeach
                <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-4">
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Akun Nonaktif</p>
                    <p class="mt-1.5 text-2xl font-bold {{ $jumlahNonaktif > 0 ? 'text-rose-600' : 'text-slate-900' }}">{{ $jumlahNonaktif }}</p>
                </div>
            </div>

            {{-- Pencarian & Filter --}}
            <form method="GET" action="{{ route('admin.users.index') }}" class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-4 flex flex-wrap items-end gap-3">
                <div class="flex-1 min-w-[200px]">
                    <x-input-label for="q" value="Cari Nama / Username / Email / WA" />
                    <x-text-input id="q" name="q" type="text" class="mt-1 block w-full text-sm" :value="$filter['q'] ?? ''" placeholder="Ketik kata kunci..." />
                </div>
                <div>
                    <x-input-label for="role" value="Peran" />
                    <select id="role" name="role" class="mt-1 rounded-md border-gray-300 shadow-sm text-sm">
                        <option value="">Semua peran</option>
                        @foreach (\App\Enums\Role::options() as $val => $label)
                            <option value="{{ $val }}" @selected(($filter['role'] ?? null) === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-input-label for="status" value="Status Akun" />
                    <select id="status" name="status" class="mt-1 rounded-md border-gray-300 shadow-sm text-sm">
                        <option value="">Semua status</option>
                        <option value="aktif" @selected(($filter['status'] ?? null) === 'aktif')>Aktif</option>
                        <option value="nonaktif" @selected(($filter['status'] ?? null) === 'nonaktif')>Nonaktif</option>
                    </select>
                </div>
                <x-secondary-button type="submit">Filter</x-secondary-button>
                @if (!empty($filter['q']) || !empty($filter['role']) || !empty($filter['status']))
                    <a href="{{ route('admin.users.index') }}" class="text-sm text-slate-600 hover:underline pb-2">Reset</a>
                @endif
            </form>

            {{-- Tabel Pengguna --}}
            <div class="bg-white border border-slate-200/80 shadow-sm rounded-2xl overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-600">
                        <tr>
                            <th class="px-4 py-3">Nama &amp; Username</th>
                            <th class="px-4 py-3">Email &amp; WhatsApp</th>
                            <th class="px-4 py-3">Peran</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($users as $u)
                            <tr class="{{ $u->is_active ? '' : 'bg-rose-50/30' }}">
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-slate-900">{{ $u->name }}</div>
                                    <div class="text-xs text-slate-500">{{ $u->username ? '@'.$u->username : 'Tanpa username' }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="text-slate-800">{{ $u->email }}</div>
                                    <div class="text-xs text-slate-500">{{ $u->no_whatsapp ?: '-' }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    @php
                                        $roleBadge = match ($u->role) {
                                            \App\Enums\Role::Admin => 'bg-purple-100 text-purple-800',
                                            \App\Enums\Role::Petugas => 'bg-blue-100 text-blue-800',
                                            \App\Enums\Role::Penyewa => 'bg-slate-100 text-slate-700',
                                        };
                                    @endphp
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $roleBadge }}">
                                        {{ $u->role->label() }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    @if ($u->is_active)
                                        <span class="inline-flex rounded-full bg-emerald-100 text-emerald-800 px-2.5 py-0.5 text-xs font-semibold">Aktif</span>
                                    @else
                                        <span class="inline-flex rounded-full bg-rose-100 text-rose-800 px-2.5 py-0.5 text-xs font-semibold">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-3">
                                    <a href="{{ route('admin.users.edit', $u) }}" class="text-indigo-600 hover:underline font-medium">Ubah</a>
                                    @if (! Auth::user()->is($u))
                                        <form method="POST" action="{{ route('admin.users.toggle-active', $u) }}" class="inline" onsubmit="return confirm('{{ $u->is_active ? 'Nonaktifkan akun ini?' : 'Aktifkan kembali akun ini?' }}')">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="font-medium {{ $u->is_active ? 'text-rose-600' : 'text-emerald-700' }} hover:underline">
                                                {{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-xs text-slate-400">(Akun Anda)</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-slate-500">Tidak ada pengguna ditemukan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>{{ $users->links() }}</div>
        </div>
    </div>
</x-app-layout>
