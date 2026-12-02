@extends('admin.layout')
@section('title', 'Laporan')
@section('content')
    <div>
        <h1 class="text-2xl font-bold">Laporan</h1>
        <p class="mt-1 text-sm text-slate-500">Laporan untuk Admin. Cetak halaman melalui browser sebagai PDF atau ekspor CSV.</p>
    </div>

    <form method="GET" action="{{ route('reports.index') }}" class="mt-6 grid gap-4 rounded-xl bg-white p-5 shadow-sm sm:grid-cols-2 lg:grid-cols-5">
        <div><label for="type" class="mb-2 block text-sm font-medium">Jenis laporan</label><select id="type" name="type" class="w-full rounded border border-slate-300 px-3 py-2"><option value="penjualan" @selected($type === 'penjualan')>Penjualan/Laba</option><option value="pembelian" @selected($type === 'pembelian')>Pembelian</option><option value="stok" @selected($type === 'stok')>Stok</option><option value="hpp" @selected($type === 'hpp')>HPP Rata-rata</option></select></div>
        <div><label for="from" class="mb-2 block text-sm font-medium">Dari tanggal</label><input id="from" name="from" type="date" value="{{ $from }}" class="w-full rounded border border-slate-300 px-3 py-2"></div>
        <div><label for="to" class="mb-2 block text-sm font-medium">Sampai tanggal</label><input id="to" name="to" type="date" value="{{ $to }}" class="w-full rounded border border-slate-300 px-3 py-2"></div>
        <div class="flex items-end"><button type="submit" class="w-full rounded-lg bg-emerald-700 px-4 py-2 font-semibold text-white">Tampilkan</button></div>
        <div class="flex items-end gap-2">
            <a href="{{ route('reports.print', ['type' => $type, 'from' => $from, 'to' => $to]) }}" target="_blank" class="flex-1 rounded-lg border px-3 py-2 text-center text-sm">Cetak/PDF</a>
            <a href="{{ route('reports.export', ['type' => $type, 'from' => $from, 'to' => $to]) }}" class="flex-1 rounded-lg border px-3 py-2 text-center text-sm">CSV</a>
        </div>
    </form>

    @if ($type === 'penjualan')
        <section class="mt-6 grid gap-4 sm:grid-cols-3">
            <article class="rounded-xl bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Pendapatan</p><p class="mt-2 text-xl font-bold">Rp {{ number_format($data['revenue'], 0, ',', '.') }}</p></article>
            <article class="rounded-xl bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">HPP</p><p class="mt-2 text-xl font-bold">Rp {{ number_format($data['hpp'], 0, ',', '.') }}</p></article>
            <article class="rounded-xl bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Laba kotor</p><p class="mt-2 text-xl font-bold text-emerald-700">Rp {{ number_format($data['gross_profit'], 0, ',', '.') }}</p></article>
        </section>
        <div class="mt-6 overflow-x-auto rounded-xl bg-white shadow-sm">
            <table class="min-w-full text-sm"><thead class="bg-slate-50 text-left text-slate-600"><tr><th class="px-4 py-3">Invoice</th><th>Tanggal</th><th>Pelanggan</th><th>Berat kg</th><th>Pendapatan</th><th>HPP</th><th>Laba</th></tr></thead>
            <tbody class="divide-y">
                @forelse ($data['rows'] as $sale)
                    @php
                        $hpp = $sale->items->sum('cost_total');
                    @endphp
                    <tr><td class="px-4 py-3 font-medium">{{ $sale->invoice_number }}</td><td>{{ $sale->sold_at->format('d/m/Y') }}</td><td>{{ $sale->customer?->name ?? 'Umum' }}</td><td>{{ number_format($sale->items->sum('quantity_kg'),3,',','.') }}</td><td>Rp {{ number_format($sale->total_amount,0,',','.') }}</td><td>Rp {{ number_format($hpp,0,',','.') }}</td><td>Rp {{ number_format((float)$sale->total_amount-$hpp,0,',','.') }}</td></tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">Tidak ada data.</td></tr>
                @endforelse
            </tbody></table>
        </div>
    @elseif ($type === 'pembelian')
        <section class="mt-6 grid gap-4 sm:grid-cols-2"><article class="rounded-xl bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Berat gabah</p><p class="mt-2 text-xl font-bold">{{ number_format($data['total_kg'],3,',','.') }} kg</p></article><article class="rounded-xl bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Total pembelian</p><p class="mt-2 text-xl font-bold">Rp {{ number_format($data['total_amount'],0,',','.') }}</p></article></section>
        <div class="mt-6 overflow-x-auto rounded-xl bg-white shadow-sm"><table class="min-w-full text-sm"><thead class="bg-slate-50 text-left text-slate-600"><tr><th class="px-4 py-3">Nomor</th><th>Tanggal</th><th>Supplier</th><th>Berat kg</th><th>Total</th></tr></thead><tbody class="divide-y">@forelse ($data['rows'] as $purchase)<tr><td class="px-4 py-3 font-medium">{{ $purchase->purchase_number }}</td><td>{{ $purchase->purchased_at->format('d/m/Y') }}</td><td>{{ $purchase->supplier->name }}</td><td>{{ number_format($purchase->items->sum('quantity_kg'),3,',','.') }}</td><td>Rp {{ number_format($purchase->total_amount,0,',','.') }}</td></tr>@empty<tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Tidak ada data.</td></tr>@endforelse</tbody></table></div>
    @elseif ($type === 'stok')
        <div class="mt-6 overflow-x-auto rounded-xl bg-white shadow-sm"><table class="min-w-full text-sm"><thead class="bg-slate-50 text-left text-slate-600"><tr><th class="px-4 py-3">Produk</th><th>Kategori</th><th>Saldo kg</th><th>HPP rata-rata/kg</th><th>Nilai stok</th></tr></thead><tbody class="divide-y">@forelse ($data['rows'] as $row)<tr><td class="px-4 py-3 font-medium">{{ $row['product']->name }}</td><td>{{ ucfirst($row['product']->category) }}</td><td>{{ number_format($row['balance_kg'],3,',','.') }}</td><td>Rp {{ number_format($row['average_cost_per_kg'],0,',','.') }}</td><td>Rp {{ number_format($row['stock_value'],0,',','.') }}</td></tr>@empty<tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Tidak ada data.</td></tr>@endforelse</tbody></table></div>
    @else
        <div class="mt-6 overflow-x-auto rounded-xl bg-white shadow-sm"><table class="min-w-full text-sm"><thead class="bg-slate-50 text-left text-slate-600"><tr><th class="px-4 py-3">Produk</th><th>Berat terjual kg</th><th>HPP rata-rata/kg</th><th>Total HPP</th></tr></thead><tbody class="divide-y">@forelse ($data['rows'] as $row)<tr><td class="px-4 py-3 font-medium">{{ $row['product']->name }}</td><td>{{ number_format($row['quantity_kg'],3,',','.') }}</td><td>Rp {{ number_format($row['weighted_hpp_per_kg'],0,',','.') }}</td><td>Rp {{ number_format($row['cost_total'],0,',','.') }}</td></tr>@empty<tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">Tidak ada data.</td></tr>@endforelse</tbody></table></div>
    @endif
@endsection
