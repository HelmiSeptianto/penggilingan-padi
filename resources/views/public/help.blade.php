@extends('public.layout')
@section('title', 'Bantuan Pelanggan')
@section('content')
    <section class="mx-auto max-w-3xl px-4 py-8 sm:py-14">
        <p class="text-sm font-semibold text-emerald-700">Bantuan pelanggan</p>
        <h1 class="mt-1 text-3xl font-bold sm:text-4xl">Ada yang bisa kami bantu?</h1>
        <p class="mt-3 text-slate-600">Temukan jawaban seputar pemesanan atau hubungi kami jika membutuhkan bantuan.</p>
        <a href="https://wa.me/{{ $phone }}" target="_blank" rel="noopener noreferrer" class="mt-5 inline-flex rounded-lg bg-emerald-700 px-5 py-3 font-semibold text-white">Chat WhatsApp</a>

        <div class="mt-8 divide-y rounded-2xl bg-white px-5 shadow-sm sm:px-7">
            <details class="py-5">
                <summary class="cursor-pointer font-semibold">Bagaimana cara memesan beras?</summary>
                <p class="mt-3 text-sm leading-6 text-slate-600">Pilih produk dan kemasan di katalog, tentukan jumlah, lalu isi nama, nomor WhatsApp, dan informasi pengiriman. Pesanan akan menunggu konfirmasi.</p>
            </details>
            <details class="py-5">
                <summary class="cursor-pointer font-semibold">Bagaimana cara mengetahui status pesanan?</summary>
                <p class="mt-3 text-sm leading-6 text-slate-600">Gunakan menu Lacak Pesanan dengan memasukkan nomor pesanan dan nomor WhatsApp yang sama dengan data pemesanan.</p>
            </details>
            <details class="py-5">
                <summary class="cursor-pointer font-semibold">Apakah harga dan stok langsung final?</summary>
                <p class="mt-3 text-sm leading-6 text-slate-600">Harga yang tampil merupakan estimasi. Harga final dan ketersediaan akan dikonfirmasi sebelum pesanan diproses.</p>
            </details>
            <details class="py-5">
                <summary class="cursor-pointer font-semibold">Bagaimana jika ingin mengubah atau membatalkan pesanan?</summary>
                <p class="mt-3 text-sm leading-6 text-slate-600">Hubungi kami melalui WhatsApp dan sertakan nomor pesanan agar kami dapat membantu memeriksa permintaan Anda.</p>
            </details>
        </div>
        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ route('public.order.track') }}" class="rounded-lg border border-emerald-700 px-4 py-2.5 text-sm font-semibold text-emerald-800">Lacak Pesanan</a>
            <a href="{{ route('public.order.create') }}" class="rounded-lg border px-4 py-2.5 text-sm font-semibold">Mulai Memesan</a>
        </div>
    </section>
@endsection
