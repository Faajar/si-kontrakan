@props(['status'])

@php
    $warna = match ($status) {
        \App\Enums\StatusKontrak::Diajukan => 'bg-amber-100 text-amber-800',
        \App\Enums\StatusKontrak::Aktif => 'bg-green-100 text-green-800',
        \App\Enums\StatusKontrak::Ditolak => 'bg-red-100 text-red-800',
        \App\Enums\StatusKontrak::Selesai => 'bg-gray-100 text-gray-700',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex rounded-full px-2 py-0.5 text-xs font-medium $warna"]) }}>{{ $status->label() }}</span>
