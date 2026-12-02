@extends('admin.layout')
@section('title', 'Pelanggan')
@section('content')
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="text-2xl font-bold">Pelanggan</h1>
        <a href="{{ route('admin.customers.create') }}" class="rounded-lg bg-emerald-700 px-4 py-2 text-center text-sm font-semibold text-white">Tambah Pelanggan</a>
    </div>
    <div class="mt-6 overflow-x-auto rounded-xl bg-white shadow-sm">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-600"><tr><th class="px-4 py-3">Nama</th><th class="px-4 py-3">Telepon</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Aksi</th></tr></thead>
            <tbody class="divide-y">
            @forelse ($customers as $customer)
                <tr><td class="px-4 py-3 font-medium">{{ $customer->name }}</td><td class="px-4 py-3">{{ $customer->phone ?? '-' }}</td><td class="px-4 py-3">{{ $customer->is_active ? 'Aktif' : 'Nonaktif' }}</td><td class="px-4 py-3"><a href="{{ route('admin.customers.edit', $customer) }}" class="font-semibold text-emerald-700">Edit</a></td></tr>
            @empty
                <tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">Belum ada pelanggan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $customers->links() }}</div>
@endsection
