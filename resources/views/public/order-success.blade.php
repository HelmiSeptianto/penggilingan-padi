@extends('public.layout')
@section('title', 'Pesanan Terkirim')
@section('content')
    <section class="mx-auto max-w-3xl px-4 py-14">
        <div class="rounded-2xl bg-white p-6 shadow-sm sm:p-8">
            <div class="flex h-12 w-12 items-center justify-center rounded-full bg-emerald-100 text-xl font-bold text-emerald-700">✓</div>
            <h1 class="mt-5 text-3xl font-bold">Pesanan berhasil dikirim</h1>
            <p class="mt-2 text-slate-600">Simpan nomor pesanan ini untuk melihat statusnya kembali. Pesanan akan dikonfirmasi sebelum diproses.</p>
            <dl class="mt-6 grid gap-4 rounded-xl bg-slate-50 p-5 sm:grid-cols-2"><div><dt class="text-sm text-slate-500">Nomor pesanan</dt><dd class="mt-1 font-bold">{{ $order->order_number }}</dd></div><div><dt class="text-sm text-slate-500">Nama</dt><dd class="mt-1 font-bold">{{ $order->customer_name }}</dd></div><div><dt class="text-sm text-slate-500">Nomor WhatsApp</dt><dd class="mt-1 font-bold">{{ $order->phone }}</dd></div><div><dt class="text-sm text-slate-500">Estimasi total</dt><dd class="mt-1 font-bold">Rp {{ number_format($order->total_amount,0,',','.') }}</dd></div></dl>
            <div class="mt-6 overflow-x-auto"><table class="min-w-full text-sm"><thead class="text-left text-slate-600"><tr><th class="py-2">Produk</th><th>Berat</th><th>Harga/kg</th><th>Total</th></tr></thead><tbody class="divide-y">@foreach ($order->items as $item)<tr><td class="py-3">{{ $item->product->name }}</td><td>{{ number_format($item->quantity_kg,3,',','.') }} kg</td><td>Rp {{ number_format($item->unit_price,0,',','.') }}</td><td>Rp {{ number_format($item->line_total,0,',','.') }}</td></tr>@endforeach</tbody></table></div>
            <div class="mt-6 flex flex-wrap gap-3">
                <a href="{{ route('public.order.track') }}" class="inline-block rounded-lg bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white">Lacak Pesanan</a>
                <a href="{{ route('public.home') }}" class="inline-block rounded-lg border px-4 py-2.5 text-sm font-semibold">Kembali ke Beranda</a>
            </div>
        </div>
    </section>
@endsection
