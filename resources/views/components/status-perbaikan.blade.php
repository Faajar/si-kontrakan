@props(['status'])

@php
    $warna = match ($status) {
        \App\Enums\StatusPerbaikan::Dilaporkan => 'bg-red-100 text-red-800',
        \App\Enums\StatusPerbaikan::Diproses => 'bg-amber-100 text-amber-800',
        \App\Enums\StatusPerbaikan::Selesai => 'bg-green-100 text-green-800',
        \App\Enums\StatusPerbaikan::Ditolak => 'bg-slate-200 text-slate-700',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex rounded-full px-2 py-0.5 text-xs font-medium $warna"]) }}>{{ $status->label() }}</span>
