<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">
    <div x-data="{ sidebarOpen: false }" class="min-h-screen lg:flex">
        <aside
            x-bind:class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
            class="fixed inset-y-0 left-0 z-30 w-64 transform bg-slate-900 p-5 text-white transition lg:static lg:translate-x-0"
        >
            <div class="flex items-center justify-between">
                <span class="font-bold">Penggilingan Padi</span>
                <button type="button" x-on:click="sidebarOpen = false" class="lg:hidden" aria-label="Tutup menu">Tutup</button>
            </div>

            <nav class="mt-8 space-y-2 text-sm" aria-label="Menu utama">
                <a href="{{ route('dashboard') }}" class="block rounded-lg bg-white/10 px-3 py-2">Ringkasan</a>

                @if ($user->hasRole(['admin', 'operator']))
                    <a href="{{ route('admin.suppliers.index') }}" class="block rounded-lg px-3 py-2 hover:bg-white/10">Supplier/Petani</a>
                    <a href="{{ route('admin.customers.index') }}" class="block rounded-lg px-3 py-2 hover:bg-white/10">Pelanggan</a>
                    <a href="{{ route('admin.products.index') }}" class="block rounded-lg px-3 py-2 hover:bg-white/10">Produk</a>
                    <a href="{{ route('admin.units.index') }}" class="block rounded-lg px-3 py-2 hover:bg-white/10">Satuan</a>
                    <a href="{{ route('purchases.index') }}" class="block rounded-lg px-3 py-2 hover:bg-white/10">Pembelian Gabah</a>
                    <a href="{{ route('productions.index') }}" class="block rounded-lg px-3 py-2 hover:bg-white/10">Produksi/Giling</a>
                    <a href="{{ route('stocks.index') }}" class="block rounded-lg px-3 py-2 hover:bg-white/10">Stok</a>
                @endif

                @if ($canViewFinance)
                    <a href="{{ route('finance.index') }}" class="block rounded-lg px-3 py-2 hover:bg-white/10">Kas dan Keuangan</a>
                    <a href="{{ route('sales.index') }}" class="block rounded-lg px-3 py-2 hover:bg-white/10">Penjualan Beras</a>
                    <a href="{{ route('admin.web-orders.index') }}" class="block rounded-lg px-3 py-2 hover:bg-white/10">Pesanan Website</a>
                @endif
                @if ($user->hasRole('admin'))
                    <a href="{{ route('reports.index') }}" class="block rounded-lg px-3 py-2 hover:bg-white/10">Laporan</a>
                @endif
            </nav>

            <form method="POST" action="{{ route('logout') }}" class="mt-8">
                @csrf
                <button type="submit" class="w-full rounded-lg border border-white/20 px-3 py-2 text-sm hover:bg-white/10">
                    Keluar
                </button>
            </form>
        </aside>

        <div x-show="sidebarOpen" x-on:click="sidebarOpen = false" class="fixed inset-0 z-20 bg-black/40 lg:hidden"></div>

        <main class="min-w-0 flex-1">
            <header class="flex items-center justify-between border-b bg-white px-4 py-4 sm:px-6">
                <button type="button" x-on:click="sidebarOpen = true" class="rounded border px-3 py-2 lg:hidden" aria-label="Buka menu">
                    Menu
                </button>
                <div class="text-right">
                    <p class="font-semibold">{{ $user->name }}</p>
                    <p class="text-sm capitalize text-slate-500">{{ $user->role?->name }}</p>
                </div>
            </header>

            <div class="p-4 sm:p-6">
                <h1 class="text-2xl font-bold">Dashboard</h1>
                <p class="mt-2 text-sm text-slate-600">
                    Masuk sebagai <strong>{{ $user->role?->name }}</strong>.
                </p>

                <section class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-3" aria-label="Ringkasan sistem">
                    <article class="rounded-xl bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Pembelian 30 hari</p><p class="mt-2 text-2xl font-bold">{{ $dashboard['postedPurchases30Days'] }}</p></article>
                    <article class="rounded-xl bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Penjualan 30 hari</p><p class="mt-2 text-2xl font-bold">{{ $dashboard['postedSales30Days'] }}</p></article>
                    <article class="rounded-xl bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Pesanan website pending</p><p class="mt-2 text-2xl font-bold">{{ $dashboard['pendingOrders'] }}</p></article>

                    @if ($canViewFinance)
                        <article class="rounded-xl bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Saldo kas</p><p class="mt-2 text-2xl font-bold">Rp {{ number_format($dashboard['cashBalance'],0,',','.') }}</p></article>
                        <article class="rounded-xl bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Piutang pelanggan</p><p class="mt-2 text-2xl font-bold">Rp {{ number_format($dashboard['accountsReceivable'],0,',','.') }}</p></article>
                        @if ($user->hasRole('admin'))
                            <article class="rounded-xl bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Hutang supplier</p><p class="mt-2 text-2xl font-bold">Rp {{ number_format($dashboard['accountsPayable'],0,',','.') }}</p></article>
                        @endif
                    @endif
                </section>

                @if ($user->hasRole('admin'))
                    <section class="mt-6 rounded-xl bg-emerald-900 p-5 text-white shadow-sm">
                        <p class="text-sm text-emerald-100">Laba kotor 30 hari</p>
                        <p class="mt-2 text-3xl font-bold">Rp {{ number_format($dashboard['grossProfit30Days'],0,',','.') }}</p>
                    </section>
                @endif

                <section class="mt-6 grid gap-6 xl:grid-cols-2">
                    <article class="rounded-xl bg-white p-5 shadow-sm">
                        <h2 class="font-semibold">Pendapatan 30 Hari</h2>
                        <div class="mt-4 h-72"><canvas id="salesChart" aria-label="Grafik pendapatan 30 hari" role="img"></canvas></div>
                    </article>
                    <article class="rounded-xl bg-white p-5 shadow-sm">
                        <h2 class="font-semibold">Stok Saat Ini</h2>
                        <div class="mt-4 h-72"><canvas id="stockChart" aria-label="Grafik saldo stok produk" role="img"></canvas></div>
                    </article>
                </section>

                @if ($user->hasRole('admin'))
                    <section class="mt-6 rounded-xl bg-white p-5 shadow-sm">
                        <h2 class="font-semibold">Laba Kotor Harian</h2>
                        <div class="mt-4 h-72"><canvas id="profitChart" aria-label="Grafik laba kotor harian" role="img"></canvas></div>
                    </section>
                @endif
            </div>
        </main>
    </div>
    @php
        $dashboardData = [
            'salesLabels' => $dashboard['salesLabels'],
            'salesRevenue' => $dashboard['salesRevenue'],
            'stockLabels' => $dashboard['stockLabels'],
            'stockKg' => $dashboard['stockKg'],
            'isAdmin' => $user->hasRole('admin'),
            'profitLabels' => $dashboard['profitLabels'] ?? [],
            'profitValues' => $dashboard['profitValues'] ?? [],
        ];
    @endphp
    <script>
        window.dashboardData = @json($dashboardData);
    </script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const data = window.dashboardData;
            new window.Chart(document.getElementById('salesChart'), {
                type: 'line',
                data: { labels: data.salesLabels, datasets: [{ label: 'Pendapatan (Rp)', data: data.salesRevenue, borderColor: '#047857', backgroundColor: 'rgba(4,120,87,.12)', fill: true, tension: .3 }] },
                options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true } } },
            });
            new window.Chart(document.getElementById('stockChart'), {
                type: 'bar',
                data: { labels: data.stockLabels, datasets: [{ label: 'Stok (kg)', data: data.stockKg, backgroundColor: '#f59e0b' }] },
                options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true } } },
            });
            if (data.isAdmin) {
                new window.Chart(document.getElementById('profitChart'), {
                    type: 'bar',
                    data: { labels: data.profitLabels, datasets: [{ label: 'Laba kotor (Rp)', data: data.profitValues, backgroundColor: '#0f766e' }] },
                    options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true } } },
                });
            }
        });
    </script>
</body>
</html>
