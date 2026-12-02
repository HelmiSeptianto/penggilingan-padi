@extends('admin.layout')
@section('title', 'Pesanan Website')
@section('content')
    <h1 class="text-2xl font-bold">Pesanan Website</h1>
    <p class="mt-1 text-sm text-slate-500">Pesanan pending belum mengurangi stok.</p>
    <div class="mt-6 overflow-x-auto rounded-xl bg-white shadow-sm"><table class="min-w-full text-sm"><thead class="bg-slate-50 text-left text-slate-600"><tr><th class="px-4 py-3">Nomor</th><th>Pelanggan</th><th>Telepon</th><th>Total</th><th>Status</th><th>Aksi</th></tr></thead><tbody class="divide-y">@forelse ($orders as $order)<tr><td class="px-4 py-3 font-medium">{{ $order->order_number }}</td><td>{{ $order->customer_name }}</td><td>{{ $order->phone }}</td><td>Rp {{ number_format($order->total_amount,0,',','.') }}</td><td>{{ ucfirst($order->status) }}</td><td><a href="{{ route('admin.web-orders.show',$order) }}" class="font-semibold text-emerald-700">Detail</a></td></tr>@empty<tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">Belum ada pesanan.</td></tr>@endforelse</tbody></table></div>
    <div class="mt-4">{{ $orders->links() }}</div>
@endsection
