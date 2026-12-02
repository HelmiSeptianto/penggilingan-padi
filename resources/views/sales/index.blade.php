@extends('admin.layout')
@section('title', 'Penjualan')
@section('content')
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div><h1 class="text-2xl font-bold">Penjualan Beras</h1><p class="mt-1 text-sm text-slate-500">Invoice tunai, tempo, HPP, dan piutang pelanggan.</p></div>
        <a href="{{ route('sales.create') }}" class="rounded-lg bg-emerald-700 px-4 py-2 text-center text-sm font-semibold text-white">Tambah Penjualan</a>
    </div>
    <div class="mt-6 overflow-x-auto rounded-xl bg-white shadow-sm">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-600"><tr><th class="px-4 py-3">Invoice</th><th class="px-4 py-3">Pelanggan</th><th class="px-4 py-3">Tanggal</th><th class="px-4 py-3">Total</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Aksi</th></tr></thead>
            <tbody class="divide-y">
            @forelse ($sales as $sale)
                <tr>
                    <td class="px-4 py-3 font-medium">{{ $sale->invoice_number }}</td>
                    <td class="px-4 py-3">{{ $sale->customer?->name ?? 'Umum' }}</td>
                    <td class="px-4 py-3">{{ $sale->sold_at->format('d/m/Y H:i') }}</td>
                    <td class="px-4 py-3">Rp {{ number_format($sale->total_amount, 0, ',', '.') }}</td>
                    <td class="px-4 py-3">{{ ucfirst($sale->status) }}</td>
                    <td class="px-4 py-3"><a href="{{ route('sales.show', $sale) }}" class="font-semibold text-emerald-700">Detail</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">Belum ada penjualan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $sales->links() }}</div>
@endsection
