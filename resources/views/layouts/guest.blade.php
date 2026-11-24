<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'SI Kontrakan') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-slate-900 antialiased bg-gradient-to-br from-emerald-50 via-slate-50 to-teal-50">
        <div class="min-h-screen flex flex-col sm:justify-center items-center px-4 py-8">
            <a href="/" class="flex flex-col items-center gap-2">
                <x-application-logo class="w-14 h-14 shadow-sm rounded-2xl" />
                <div class="text-center">
                    <span class="font-bold text-xl text-slate-900 tracking-tight block">SI Kontrakan</span>
                    <span class="text-xs text-slate-500">Sistem Informasi Pengelolaan Rumah Kontrakan</span>
                </div>
            </a>

            <div class="w-full sm:max-w-md mt-6 px-6 py-6 bg-white border border-slate-200/80 shadow-sm rounded-2xl">
                {{ $slot }}
            </div>

            <a href="/" class="mt-6 text-xs text-slate-500 hover:text-emerald-700 hover:underline">← Kembali ke halaman utama</a>
        </div>
    </body>
</html>
