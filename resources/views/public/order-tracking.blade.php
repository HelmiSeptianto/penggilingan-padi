@extends('public.layout')
@section('title', 'Lacak Pesanan')
@section('content')
    <section class="mx-auto max-w-3xl px-4 py-8 sm:py-14">
        <h1 class="text-3xl font-bold sm:text-4xl">Lacak Pesanan</h1>
        <p class="mt-2 text-slate-600">Masukkan nomor pesanan dan nomor WhatsApp yang digunakan saat memesan.</p>

        <form method="POST" action="{{ route('public.order.track.lookup') }}" class="mt-6 grid gap-4 rounded-2xl bg-white p-5 shadow-sm sm:grid-cols-2 sm:p-7">
            @csrf
            <div>
                <label for="order_number" class="mb-2 block text-sm font-medium">Nomor pesanan</label>
                <input id="order_number" name="order_number" value="{{ old('order_number') }}" required autocomplete="off" class="w-full rounded-lg border border-slate-300 px-3 py-2.5" placeholder="Contoh: WEB-YYYYMMDD-XXXX">
            </div>
            <div>
                <label for="phone" class="mb-2 block text-sm font-medium">Nomor WhatsApp</label>
                <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" required autocomplete="tel" class="w-full rounded-lg border border-slate-300 px-3 py-2.5" placeholder="Nomor yang digunakan saat memesan">
            </div>
            @if ($errors->any())
                <div class="sm:col-span-2 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                </div>
            @endif
            <div class="sm:col-span-2">
                <button type="submit" class="w-full rounded-lg bg-emerald-700 px-4 py-3 font-semibold text-white sm:w-auto">Cari Pesanan</button>
            </div>
        </form>

        @if ($searched && ! $order)
            <div role="status" class="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                Pesanan tidak ditemukan atau data yang dimasukkan tidak cocok. Periksa kembali nomor pesanan dan WhatsApp Anda.
            </div>
        @endif

        @if ($order)
            @php
                $statusLabels = [
                    'pending' => 'Menunggu konfirmasi',
                    'approved' => 'Pesanan disetujui',
                    'rejected' => 'Pesanan ditolak',
                    'cancelled' => 'Pesanan dibatalkan',
                    'converted' => 'Pesanan sudah diproses',
                ];
                $statusStyles = in_array($order->status, ['approved', 'converted'], true)
                    ? 'bg-emerald-100 text-emerald-800'
                    : (in_array($order->status, ['rejected', 'cancelled'], true)
                        ? 'bg-red-100 text-red-800'
                        : 'bg-amber-100 text-amber-900');
            @endphp
            <section class="mt-6 rounded-2xl bg-white p-5 shadow-sm sm:p-7" aria-label="Detail pesanan">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-sm text-slate-500">Nomor pesanan</p>
                        <h2 class="mt-1 text-xl font-bold">{{ $order->order_number }}</h2>
                    </div>
                    <span class="rounded-full px-3 py-1 text-sm font-semibold {{ $statusStyles }}">{{ $statusLabels[$order->status] ?? 'Status diperbarui' }}</span>
                </div>
                @if ($order->requested_delivery_date)
                    <p class="mt-4 text-sm text-slate-600">Tanggal pengiriman yang diminta: <strong>{{ $order->requested_delivery_date->format('d/m/Y') }}</strong></p>
                @endif
                <div class="mt-5 divide-y border-y">
                    @foreach ($order->items as $item)
                        <div class="flex items-start justify-between gap-4 py-3 text-sm">
                            <div>
                                <p class="font-semibold">{{ $item->product->name }}</p>
                                <p class="mt-1 text-slate-500">{{ number_format($item->quantity, 3, ',', '.') }} {{ $item->productUnit->unit->name }}</p>
                            </div>
                            <p class="shrink-0 font-semibold">Rp {{ number_format($item->line_total, 0, ',', '.') }}</p>
                        </div>
                    @endforeach
                </div>
                <div class="mt-4 flex justify-between gap-4 text-base font-bold">
                    <span>Estimasi total</span>
                    <span>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
                </div>
                <p class="mt-4 text-sm leading-6 text-slate-600">Untuk pertanyaan atau perubahan pesanan, silakan hubungi kami melalui WhatsApp.</p>
                <a href="https://wa.me/6288227660656" target="_blank" rel="noopener noreferrer" class="mt-4 inline-flex rounded-lg border border-emerald-700 px-4 py-2.5 text-sm font-semibold text-emerald-800">Hubungi via WhatsApp</a>
            </section>
        @endif
    </section>
@endsection
