@extends('public.layout')
@section('title', 'Beranda - '.config('app.name'))
@section('content')
    <section class="bg-gradient-to-br from-emerald-900 to-emerald-700 text-white">
        <div class="mx-auto grid max-w-6xl gap-8 px-4 py-16 md:grid-cols-[1.3fr_1fr] md:py-24">
            <div>
                <p class="text-sm font-semibold text-emerald-100">Gabah, giling, dan beras berkualitas</p>
                <h1 class="mt-3 text-4xl font-bold leading-tight md:text-5xl">Penggilingan Padi Terpercaya di Kunduran Blora</h1>
                <p class="mt-5 max-w-xl text-emerald-50">Jual beli gabah dan beras hasil penggilingan yang diproses secara terukur.</p>
                <div class="mt-7 flex flex-wrap gap-3">
                    <a href="{{ route('public.catalog') }}" class="rounded-lg bg-white px-5 py-3 font-semibold text-emerald-800">Lihat Katalog</a>
                    <a href="https://wa.me/{{ $phone }}" target="_blank" rel="noopener" class="rounded-lg border border-white/60 px-5 py-3 font-semibold">WhatsApp</a>
                </div>
            </div>
            <div class="rounded-2xl border border-white/20 bg-white/10 p-6 backdrop-blur">
                <p class="text-sm text-emerald-100">Informasi usaha</p>
                <h2 class="mt-2 text-2xl font-bold">Usaha Gabah dan Beras</h2>
                <p class="mt-4 text-sm leading-6 text-emerald-50">Alamat: {{ $address }}</p>
                <p class="mt-2 text-sm text-emerald-50">Hubungi untuk ketersediaan dan jadwal pengiriman.</p>
            </div>
        </div>
    </section>
    <section class="mx-auto max-w-6xl px-4 py-14">
        <div class="flex items-end justify-between"><div><p class="text-sm font-semibold text-emerald-700">Pilihan pelanggan</p><h2 class="mt-1 text-3xl font-bold">Katalog Beras</h2></div><a href="{{ route('public.catalog') }}" class="hidden text-sm font-semibold text-emerald-700 sm:block">Lihat semua</a></div>
        <div class="mt-7 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($products->take(6) as $product)
                <article class="overflow-hidden rounded-2xl border border-amber-100 bg-white shadow-sm">
                    <div class="h-32 bg-gradient-to-br from-amber-100 to-emerald-100"></div>
                    <div class="p-5"><p class="text-xs font-semibold uppercase text-emerald-700">Beras</p><h3 class="mt-1 text-xl font-bold">{{ $product->name }}</h3><p class="mt-2 text-sm text-slate-600">{{ $product->description ?: 'Beras hasil penggilingan berkualitas.' }}</p><p class="mt-4 text-lg font-bold text-emerald-800">Rp {{ number_format($product->default_sale_price ?? 0,0,',','.') }}/kg</p><a href="{{ route('public.order.create') }}" class="mt-4 inline-block rounded-lg border border-emerald-700 px-4 py-2 text-sm font-semibold text-emerald-700">Pesan</a></div>
                </article>
            @empty
                <p class="text-slate-500">Produk publik belum tersedia.</p>
            @endforelse
        </div>
    </section>
@endsection
