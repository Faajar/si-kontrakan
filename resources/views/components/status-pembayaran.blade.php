@props(['pembayaran'])

@if ($pembayaran->status === \App\Enums\StatusPembayaran::Lunas)
    <span {{ $attributes->merge(['class' => 'inline-flex rounded-full bg-green-100 px-2 py-0.5 text-xs font-medium text-green-800']) }}>Lunas</span>
@elseif ($pembayaran->menungguVerifikasi())
    <span {{ $attributes->merge(['class' => 'inline-flex rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800']) }}>Menunggu verifikasi</span>
@else
    <span {{ $attributes->merge(['class' => 'inline-flex rounded-full bg-red-100 px-2 py-0.5 text-xs font-medium text-red-800']) }}>Nunggak</span>
@endif
