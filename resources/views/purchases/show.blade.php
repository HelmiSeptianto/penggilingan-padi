@extends('admin.layout')
@section('title', 'Detail Pembelian')
@section('content')
    @php
        $paid = $purchase->paidAmount();
        $remaining = max((float) $purchase->total_amount - $paid, 0);
    @endphp
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-sm text-slate-500">Pembelian gabah</p>
            <h1 class="text-2xl font-bold">{{ $purchase->purchase_number }}</h1>
        </div>
        <span class="w-fit rounded-full bg-slate-200 px-3 py-1 text-sm font-semibold">{{ ucfirst($purchase->status) }}</span>
    </div>

    <section class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <article class="rounded-xl bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Supplier</p><p class="mt-2 font-bold">{{ $purchase->supplier->name }}</p></article>
        <article class="rounded-xl bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Total pembelian</p><p class="mt-2 font-bold">Rp {{ number_format($purchase->total_amount, 0, ',', '.') }}</p></article>
        <article class="rounded-xl bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Sudah dibayar</p><p class="mt-2 font-bold">Rp {{ number_format($paid, 0, ',', '.') }}</p></article>
        <article class="rounded-xl bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Sisa hutang</p><p class="mt-2 font-bold text-red-700">Rp {{ number_format($remaining, 0, ',', '.') }}</p></article>
    </section>

    <section class="mt-6 overflow-x-auto rounded-xl bg-white shadow-sm">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-600"><tr><th class="px-4 py-3">Produk</th><th class="px-4 py-3">Satuan</th><th class="px-4 py-3">Berat kg</th><th class="px-4 py-3">Kadar air</th><th class="px-4 py-3">Harga/kg</th><th class="px-4 py-3">Total</th></tr></thead>
            <tbody class="divide-y">
            @foreach ($purchase->items as $item)
                <tr>
                    <td class="px-4 py-3 font-medium">{{ $item->product->name }}</td>
                    <td class="px-4 py-3">{{ $item->productUnit->unit->name }}</td>
                    <td class="px-4 py-3">{{ number_format($item->quantity_kg, 3, ',', '.') }} kg</td>
                    <td class="px-4 py-3">{{ $item->moisture_percent !== null ? number_format($item->moisture_percent, 2, ',', '.').'%' : '-' }}</td>
                    <td class="px-4 py-3">Rp {{ number_format($item->unit_price_per_kg, 0, ',', '.') }}</td>
                    <td class="px-4 py-3">Rp {{ number_format($item->line_total, 0, ',', '.') }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </section>

    @if ($purchase->status === 'posted' && $remaining > 0)
        <section class="mt-6 max-w-xl rounded-xl bg-white p-5 shadow-sm">
            <h2 class="font-semibold">Catat Pembayaran</h2>
            <form method="POST" action="{{ route('purchases.payments.store', $purchase) }}" class="mt-4 flex flex-col gap-3 sm:flex-row">
                @csrf
                <input name="amount" type="number" min="0.01" max="{{ $remaining }}" step="0.01" required class="w-full rounded-lg border border-slate-300 px-3 py-2.5" placeholder="Nominal pembayaran">
                <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2.5 font-semibold text-white">Simpan</button>
            </form>
        </section>
    @endif

    <section class="mt-6 rounded-xl bg-white p-5 shadow-sm">
        <h2 class="font-semibold">Riwayat Pembayaran</h2>
        @forelse ($purchase->payments as $payment)
            <div class="mt-3 flex justify-between border-t pt-3 text-sm">
                <span>{{ $payment->cashTransaction->occurred_at->format('d/m/Y H:i') }} - {{ $payment->cashTransaction->payment_method }}</span>
                <strong>Rp {{ number_format($payment->cashTransaction->amount, 0, ',', '.') }}</strong>
            </div>
        @empty
            <p class="mt-3 text-sm text-slate-500">Belum ada pembayaran.</p>
        @endforelse
    </section>
@endsection
