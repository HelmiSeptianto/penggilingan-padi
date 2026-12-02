@extends('admin.layout')
@section('title', 'Stok')
@section('content')
    <div>
        <h1 class="text-2xl font-bold">Stok Produk</h1>
        <p class="mt-1 text-sm text-slate-500">Saldo dihitung dari ledger <code>stock_movements</code> dan tidak dapat diedit langsung.</p>
    </div>

    <section class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @forelse ($products as $product)
            <article class="rounded-xl bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-semibold uppercase text-slate-400">{{ $product->category }}</p>
                        <h2 class="mt-1 font-bold">{{ $product->name }}</h2>
                    </div>
                    <span class="text-right text-sm text-slate-500">HPP rata-rata<br><strong class="text-slate-900">Rp {{ number_format($product->average_cost_per_kg, 0, ',', '.') }}/kg</strong></span>
                </div>
                <p class="mt-4 text-2xl font-bold {{ $product->balance_kg < 0 ? 'text-red-700' : 'text-emerald-700' }}">{{ number_format($product->balance_kg, 3, ',', '.') }} kg</p>
            </article>
        @empty
            <p class="text-sm text-slate-500">Belum ada produk aktif.</p>
        @endforelse
    </section>

    <section class="mt-8 rounded-xl bg-white p-5 shadow-sm" x-data="{open:false}">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-semibold">Adjustment Stok</h2>
                <p class="mt-1 text-sm text-slate-500">Catatan koreksi selalu meminta alasan.</p>
            </div>
            <button type="button" x-on:click="open = !open" class="rounded-lg border border-emerald-700 px-3 py-2 text-sm font-semibold text-emerald-700" x-text="open ? 'Tutup' : 'Buat Adjustment'"></button>
        </div>
        <form method="POST" action="{{ route('stocks.adjustments.store') }}" x-show="open" x-transition class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @csrf
            <div>
                <label for="product_id" class="mb-2 block text-sm font-medium">Produk</label>
                <select id="product_id" name="product_id" required class="w-full rounded border border-slate-300 px-3 py-2">
                    <option value="">Pilih produk</option>
                    @foreach ($products as $product)<option value="{{ $product->id }}">{{ $product->name }} ({{ number_format($product->balance_kg, 3, ',', '.') }} kg)</option>@endforeach
                </select>
            </div>
            <div>
                <label for="action" class="mb-2 block text-sm font-medium">Jenis</label>
                <select id="action" name="action" required class="w-full rounded border border-slate-300 px-3 py-2"><option value="in">Tambah stok</option><option value="out">Kurangi stok</option></select>
            </div>
            <div>
                <label for="quantity_kg" class="mb-2 block text-sm font-medium">Jumlah kg</label>
                <input id="quantity_kg" name="quantity_kg" type="number" min="0.001" step="0.001" required class="w-full rounded border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label for="unit_cost_per_kg" class="mb-2 block text-sm font-medium">Biaya/kg (opsional masuk)</label>
                <input id="unit_cost_per_kg" name="unit_cost_per_kg" type="number" min="0" step="1" class="w-full rounded border border-slate-300 px-3 py-2">
            </div>
            <div class="lg:col-span-4">
                <label for="notes" class="mb-2 block text-sm font-medium">Alasan adjustment</label>
                <textarea id="notes" name="notes" rows="2" required minlength="5" class="w-full rounded border border-slate-300 px-3 py-2" placeholder="Contoh: koreksi hasil stock opname"></textarea>
            </div>
            <div class="lg:col-span-4">
                <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2.5 font-semibold text-white">Simpan Adjustment</button>
            </div>
        </form>
        @if ($errors->any())
            <div class="mt-4 rounded border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><ul class="list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
    </section>

    <section class="mt-8">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="font-semibold">Riwayat Pergerakan Stok</h2>
            <form method="GET" action="{{ route('stocks.index') }}" class="flex gap-2">
                <select name="product_id" class="rounded border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Semua produk</option>
                    @foreach ($products as $product)<option value="{{ $product->id }}" @selected($filterProductId === $product->id)>{{ $product->name }}</option>@endforeach
                </select>
                <button type="submit" class="rounded border px-3 py-2 text-sm">Filter</button>
            </form>
        </div>
        <div class="mt-4 overflow-x-auto rounded-xl bg-white shadow-sm">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-slate-600"><tr><th class="px-4 py-3">Waktu</th><th class="px-4 py-3">Produk</th><th class="px-4 py-3">Jenis</th><th class="px-4 py-3">Jumlah</th><th class="px-4 py-3">Biaya/kg</th><th class="px-4 py-3">Catatan</th><th class="px-4 py-3">Petugas</th></tr></thead>
                <tbody class="divide-y">
                    @forelse ($movements as $movement)
                        <tr>
                            <td class="px-4 py-3">{{ $movement->created_at->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3 font-medium">{{ $movement->product->name }}</td>
                            <td class="px-4 py-3">{{ str_replace('_', ' ', $movement->movement_type) }}</td>
                            <td class="px-4 py-3 {{ $movement->quantity_kg < 0 ? 'text-red-700' : 'text-emerald-700' }}">{{ number_format($movement->quantity_kg, 3, ',', '.') }} kg</td>
                            <td class="px-4 py-3">Rp {{ number_format($movement->unit_cost_per_kg, 0, ',', '.') }}</td>
                            <td class="px-4 py-3">{{ $movement->notes ?? '-' }}</td>
                            <td class="px-4 py-3">{{ $movement->recorder?->name ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">Belum ada pergerakan stok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $movements->links() }}</div>
    </section>
@endsection
