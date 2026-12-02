@extends('public.layout')
@section('title', 'Katalog Beras')
@section('content')
    <section class="mx-auto max-w-6xl px-4 py-14">
        <h1 class="text-4xl font-bold">Katalog Beras</h1>
        <p class="mt-2 text-slate-600">Harga dapat berubah sesuai ketersediaan dan berat pesanan.</p>
        <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($products as $product)
                <article class="rounded-2xl border border-amber-100 bg-white p-5 shadow-sm"><p class="text-xs font-semibold uppercase text-emerald-700">Beras</p><h2 class="mt-2 text-xl font-bold">{{ $product->name }}</h2><p class="mt-2 min-h-12 text-sm text-slate-600">{{ $product->description ?: 'Tersedia berdasarkan stok dan musim panen.' }}</p><p class="mt-4 text-lg font-bold text-emerald-800">Rp {{ number_format($product->default_sale_price ?? 0,0,',','.') }}/kg</p><a href="{{ route('public.order.create') }}?product={{ $product->id }}" class="mt-4 inline-block rounded-lg border border-emerald-700 px-4 py-2 text-sm font-semibold text-emerald-700">Pesan Produk</a></article>
            @empty
                <p class="text-slate-500">Belum ada katalog beras publik.</p>
            @endforelse
        </div>
    </section>
@endsection
