@extends('admin.layout')
@section('title', 'Detail Penjualan')
@section('content')
    @php
        $paid = $sale->paidAmount();
        $remaining = $sale->remainingAmount();
    @endphp
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div><p class="text-sm text-slate-500">Invoice penjualan</p><h1 class="text-2xl font-bold">{{ $sale->invoice_number }}</h1></div>
        <span class="w-fit rounded-full bg-slate-200 px-3 py-1 text-sm font-semibold">{{ ucfirst($sale->status) }}</span>
    </div>
    <section class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <article class="rounded-xl bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Pelanggan</p><p class="mt-2 font-bold">{{ $sale->customer?->name ?? 'Umum' }}</p></article>
        <article class="rounded-xl bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Total</p><p class="mt-2 font-bold">Rp {{ number_format($sale->total_amount, 0, ',', '.') }}</p></article>
        <article class="rounded-xl bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Sudah dibayar</p><p class="mt-2 font-bold">Rp {{ number_format($paid, 0, ',', '.') }}</p></article>
        <article class="rounded-xl bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Sisa piutang</p><p class="mt-2 font-bold text-red-700">Rp {{ number_format($remaining, 0, ',', '.') }}</p></article>
    </section>
    <section class="mt-6 overflow-x-auto rounded-xl bg-white p-5 shadow-sm">
        <table class="min-w-full text-sm">
            <thead class="text-left text-slate-600"><tr><th class="py-2">Produk</th><th>Berat</th><th>Harga/kg</th><th>HPP/kg</th><th>Total</th><th>HPP total</th></tr></thead>
            <tbody class="divide-y">@foreach ($sale->items as $item)<tr><td class="py-3 font-medium">{{ $item->product->name }}</td><td>{{ number_format($item->quantity_kg, 3, ',', '.') }} kg</td><td>Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td><td>Rp {{ number_format($item->unit_cost_per_kg, 0, ',', '.') }}</td><td>Rp {{ number_format($item->line_total, 0, ',', '.') }}</td><td>Rp {{ number_format($item->cost_total, 0, ',', '.') }}</td></tr>@endforeach</tbody>
        </table>
    </section>
    @if ($sale->status === 'posted' && $remaining > 0)
        <section class="mt-6 max-w-xl rounded-xl bg-white p-5 shadow-sm">
            <h2 class="font-semibold">Catat Pembayaran Piutang</h2>
            <form method="POST" action="{{ route('sales.payments.store', $sale) }}" class="mt-4 flex flex-col gap-3 sm:flex-row">@csrf<input name="amount" type="number" min="0.01" max="{{ $remaining }}" step="0.01" required class="w-full rounded-lg border border-slate-300 px-3 py-2.5" placeholder="Nominal pembayaran"><button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2.5 font-semibold text-white">Simpan</button></form>
        </section>
    @endif
    <section class="mt-6 rounded-xl bg-white p-5 shadow-sm"><h2 class="font-semibold">Riwayat Pembayaran</h2>@forelse ($sale->payments as $payment)<div class="mt-3 flex justify-between border-t pt-3 text-sm"><span>{{ $payment->cashTransaction->occurred_at->format('d/m/Y H:i') }}</span><strong>Rp {{ number_format($payment->cashTransaction->amount, 0, ',', '.') }}</strong></div>@empty<p class="mt-3 text-sm text-slate-500">Belum ada pembayaran.</p>@endforelse</section>
@endsection
