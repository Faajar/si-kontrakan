@php
    $isEdit = $targetUser->exists;
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-bold text-xl text-slate-900 leading-tight">
            {{ $isEdit ? 'Ubah Akun Pengguna' : 'Tambah Akun Pengguna' }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <form method="POST" action="{{ $isEdit ? route('admin.users.update', $targetUser) : route('admin.users.store') }}" class="bg-white border border-slate-200/80 shadow-sm rounded-2xl p-6 space-y-5">
                @csrf
                @if ($isEdit)
                    @method('PUT')
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="name" value="Nama Lengkap" />
                        <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $targetUser->name)" required />
                        <x-input-error :messages="$errors->get('name')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="username" value="Username (opsional, untuk login)" />
                        <x-text-input id="username" name="username" type="text" class="mt-1 block w-full font-mono text-sm" :value="old('username', $targetUser->username)" placeholder="mis. petugas01" />
                        <x-input-error :messages="$errors->get('username')" class="mt-1" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="email" value="Alamat Email" />
                        <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $targetUser->email)" required />
                        <x-input-error :messages="$errors->get('email')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="no_whatsapp" value="Nomor WhatsApp (opsional)" />
                        <x-text-input id="no_whatsapp" name="no_whatsapp" type="text" class="mt-1 block w-full" :value="old('no_whatsapp', $targetUser->no_whatsapp)" placeholder="0812xxxxxxxx" />
                        <x-input-error :messages="$errors->get('no_whatsapp')" class="mt-1" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="role" value="Peran Pengguna" />
                        <select id="role" name="role" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-emerald-500 focus:ring-emerald-500">
                            @foreach (\App\Enums\Role::options() as $val => $label)
                                <option value="{{ $val }}" @selected(old('role', $targetUser->role?->value ?? 'penyewa') === $val)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('role')" class="mt-1" />
                    </div>

                    <div>
                        <x-input-label for="is_active" value="Status Akun" />
                        <select id="is_active" name="is_active" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="1" @selected((string) old('is_active', $targetUser->is_active ? '1' : '0') === '1')>Aktif (Dapat Login)</option>
                            <option value="0" @selected((string) old('is_active', $targetUser->is_active ? '1' : '0') === '0')>Nonaktif (Akses Diblokir)</option>
                        </select>
                        <x-input-error :messages="$errors->get('is_active')" class="mt-1" />
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="password" :value="$isEdit ? 'Kata Sandi Baru (kosongkan jika tetap)' : 'Kata Sandi'" />
                        <x-text-input id="password" name="password" type="password" class="mt-1 block w-full" :required="! $isEdit" autocomplete="new-password" />
                        <x-input-error :messages="$errors->get('password')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="password_confirmation" value="Konfirmasi Kata Sandi" />
                        <x-text-input id="password_confirmation" name="password_confirmation" type="password" class="mt-1 block w-full" :required="! $isEdit" autocomplete="new-password" />
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <a href="{{ route('admin.users.index') }}" class="text-sm text-slate-600 hover:underline">Batal</a>
                    <x-primary-button>{{ $isEdit ? 'Simpan Perubahan' : 'Buat Akun' }}</x-primary-button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
