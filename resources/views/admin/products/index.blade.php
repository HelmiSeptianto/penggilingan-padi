@extends('admin.layout')
@section('title', 'Produk')
@section('content')
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="text-2xl font-bold">Produk</h1>
        <a href="{{ route('admin.products.create') }}" class="rounded-lg bg-emerald-700 px-4 py-2 text-center text-sm font-semibold text-white">Tambah Produk</a>
    </div>
    <div class="mt-6 overflow-x-auto rounded-xl bg-white shadow-sm">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-600"><tr><th class="px-4 py-3">Produk</th><th class="px-4 py-3">Kategori</th><th class="px-4 py-3">Harga</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Aksi</th></tr></thead>
            <tbody class="divide-y">
            @forelse ($products as $product)
                <tr>
                    <td class="px-4 py-3 font-medium">{{ $product->name }}</td>
                    <td class="px-4 py-3 capitalize">{{ $product->category }}</td>
                    <td class="px-4 py-3">{{ $product->default_sale_price !== null ? 'Rp'.number_format($product->default_sale_price, 0, ',', '.') : '-' }}</td>
                    <td class="px-4 py-3">{{ $product->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                    <td class="px-4 py-3"><a href="{{ route('admin.products.edit', $product) }}" class="font-semibold text-emerald-700">Edit</a></td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Belum ada produk.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $products->links() }}</div>
@endsection
