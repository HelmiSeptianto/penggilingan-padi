@extends('public.layout')
@section('title', 'Profil - '.config('app.name'))
@section('content')
    <section class="mx-auto max-w-5xl px-4 py-14">
        <p class="text-sm font-semibold text-emerald-700">Tentang usaha</p>
        <h1 class="mt-2 text-4xl font-bold">Penggilingan Padi dan Perdagangan Gabah/Beras</h1>
        <div class="mt-8 grid gap-6 md:grid-cols-2">
            <article class="rounded-2xl bg-white p-6 shadow-sm"><h2 class="text-xl font-bold">Profil Usaha</h2><p class="mt-3 leading-7 text-slate-600">Kami melayani pembelian gabah dari petani dan pengepul, proses penggilingan, penyimpanan stok, serta penjualan beras.</p></article>
            <article class="rounded-2xl bg-white p-6 shadow-sm"><h2 class="text-xl font-bold">Kontak dan Lokasi</h2><p class="mt-3 text-slate-600">Klokah Kunduran Blora</p><a href="https://wa.me/6288227660656" target="_blank" rel="noopener" class="mt-5 inline-block rounded-lg bg-emerald-700 px-4 py-2.5 font-semibold text-white">Hubungi WhatsApp</a></article>
        </div>
    </section>
@endsection
