<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">
    <div x-data="{ menuOpen: false }" class="min-h-screen lg:flex">
        <aside x-bind:class="menuOpen ? 'translate-x-0' : '-translate-x-full'" class="fixed inset-y-0 left-0 z-30 w-64 transform bg-slate-900 p-5 text-white transition lg:static lg:translate-x-0">
            <div class="flex items-center justify-between">
                <span class="font-bold">Penggilingan Padi</span>
                <button type="button" x-on:click="menuOpen = false" class="lg:hidden">Tutup</button>
            </div>
            <nav class="mt-8 space-y-1 text-sm">
                <a href="{{ route('dashboard') }}" class="block rounded px-3 py-2 hover:bg-white/10">Dashboard</a>
                <a href="{{ route('admin.suppliers.index') }}" class="block rounded px-3 py-2 hover:bg-white/10">Supplier/Petani</a>
                <a href="{{ route('admin.customers.index') }}" class="block rounded px-3 py-2 hover:bg-white/10">Pelanggan</a>
                <a href="{{ route('admin.products.index') }}" class="block rounded px-3 py-2 hover:bg-white/10">Produk</a>
                <a href="{{ route('admin.units.index') }}" class="block rounded px-3 py-2 hover:bg-white/10">Satuan</a>
            </nav>
            <form method="POST" action="{{ route('logout') }}" class="mt-8">
                @csrf
                <button type="submit" class="w-full rounded border border-white/20 px-3 py-2 text-sm">Keluar</button>
            </form>
        </aside>
        <div x-show="menuOpen" x-on:click="menuOpen = false" class="fixed inset-0 z-20 bg-black/40 lg:hidden"></div>
        <main class="min-w-0 flex-1">
            <header class="flex items-center justify-between border-b bg-white px-4 py-4 sm:px-6">
                <button type="button" x-on:click="menuOpen = true" class="rounded border px-3 py-2 lg:hidden">Menu</button>
                <p class="text-sm text-slate-600">{{ auth()->user()->name }} - {{ auth()->user()->role?->name }}</p>
            </header>
            <div class="p-4 sm:p-6">
                @if (session('success'))
                    <div class="mb-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
                @endif
                @yield('content')
            </div>
        </main>
    </div>
</body>
</html>
