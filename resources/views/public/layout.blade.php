<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name'))</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-amber-50/40 text-slate-900">
    <header class="sticky top-0 z-30 border-b border-emerald-900/10 bg-white/95 backdrop-blur">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-4">
            <a href="{{ route('public.home') }}" class="font-bold text-emerald-800">{{ config('app.name') }}</a>
            <nav class="hidden items-center gap-5 text-sm font-medium sm:flex">
                <a href="{{ route('public.home') }}">Beranda</a>
                <a href="{{ route('public.profile') }}">Profil</a>
                <a href="{{ route('public.catalog') }}">Katalog</a>
                <a href="{{ route('public.order.track') }}">Lacak Pesanan</a>
                <a href="{{ route('public.help') }}">Bantuan</a>
                <a href="{{ route('public.order.create') }}" class="rounded-lg bg-emerald-700 px-4 py-2 text-white">Pesan Sekarang</a>
            </nav>
            <nav class="flex items-center gap-3 text-sm font-semibold sm:hidden" aria-label="Menu pelanggan">
                <a href="{{ route('public.order.track') }}" class="text-emerald-800">Lacak</a>
                <a href="{{ route('public.order.create') }}" class="rounded-lg bg-emerald-700 px-3 py-2 text-white">Pesan</a>
            </nav>
        </div>
    </header>
    <main>@yield('content')</main>
    <footer class="mt-16 border-t bg-white">
        <div class="mx-auto max-w-6xl px-4 py-8 text-sm text-slate-600">
            <p class="font-semibold text-slate-900">{{ config('app.name') }}</p>
            <p class="mt-2">Klokah Kunduran Blora</p>
            <div class="mt-2 flex flex-wrap gap-x-4 gap-y-2">
                <a href="https://wa.me/6288227660656" target="_blank" rel="noopener noreferrer" class="font-medium text-emerald-800">WhatsApp: 0882 2766 0656</a>
                <a href="{{ route('public.help') }}" class="font-medium text-emerald-800">Bantuan & FAQ</a>
                <a href="{{ route('public.order.track') }}" class="font-medium text-emerald-800">Lacak pesanan</a>
            </div>
        </div>
    </footer>
    @unless (request()->routeIs('public.order.create'))
        <a href="{{ route('public.order.create') }}" class="fixed bottom-4 right-4 rounded-full bg-emerald-700 px-4 py-3 text-sm font-semibold text-white shadow-lg sm:hidden">Pesan</a>
    @endunless
</body>
</html>
