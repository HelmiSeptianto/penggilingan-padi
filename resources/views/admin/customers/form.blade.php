@extends('admin.layout')
@php
    $editing = isset($customer);
@endphp
@section('title', $editing ? 'Edit Pelanggan' : 'Tambah Pelanggan')
@section('content')
    <h1 class="text-2xl font-bold">{{ $editing ? 'Edit Pelanggan' : 'Tambah Pelanggan' }}</h1>
    <form method="POST" action="{{ $editing ? route('admin.customers.update', $customer) : route('admin.customers.store') }}" class="mt-6 grid gap-5 rounded-xl bg-white p-5 shadow-sm sm:grid-cols-2">
        @csrf @if ($editing) @method('PUT') @endif
        <div><label for="name" class="mb-2 block text-sm font-medium">Nama</label><input id="name" name="name" value="{{ old('name', $customer->name ?? '') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2.5"></div>
        <div><label for="phone" class="mb-2 block text-sm font-medium">Telepon/WhatsApp</label><input id="phone" name="phone" value="{{ old('phone', $customer->phone ?? '') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2.5"></div>
        <div><label for="email" class="mb-2 block text-sm font-medium">Email</label><input id="email" name="email" type="email" value="{{ old('email', $customer->email ?? '') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2.5"></div>
        <div class="sm:col-span-2"><label for="address" class="mb-2 block text-sm font-medium">Alamat</label><textarea id="address" name="address" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2.5">{{ old('address', $customer->address ?? '') }}</textarea></div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $customer->is_active ?? true))> Aktif</label>
        <div class="flex gap-3 sm:col-span-2"><button class="rounded-lg bg-emerald-700 px-4 py-2.5 font-semibold text-white">Simpan</button><a href="{{ route('admin.customers.index') }}" class="rounded-lg border px-4 py-2.5">Batal</a></div>
    </form>
@endsection
