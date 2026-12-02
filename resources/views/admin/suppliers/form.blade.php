@extends('admin.layout')
@php
    $editing = isset($supplier);
@endphp
@section('title', $editing ? 'Edit Supplier' : 'Tambah Supplier')

@section('content')
    <h1 class="text-2xl font-bold">{{ $editing ? 'Edit Supplier/Petani' : 'Tambah Supplier/Petani' }}</h1>
    <form method="POST" action="{{ $editing ? route('admin.suppliers.update', $supplier) : route('admin.suppliers.store') }}" class="mt-6 grid gap-5 rounded-xl bg-white p-5 shadow-sm sm:grid-cols-2">
        @csrf
        @if ($editing) @method('PUT') @endif
        @foreach ([
            'name' => ['Nama', 'text', true],
            'contact_person' => ['Nama Kontak', 'text', false],
            'phone' => ['Telepon/WhatsApp', 'text', false],
            'email' => ['Email', 'email', false],
        ] as $field => $meta)
            <div>
                <label for="{{ $field }}" class="mb-2 block text-sm font-medium">{{ $meta[0] }}</label>
                <input id="{{ $field }}" name="{{ $field }}" type="{{ $meta[1] }}" value="{{ old($field, $supplier->{$field} ?? '') }}" @required($meta[2]) class="w-full rounded-lg border border-slate-300 px-3 py-2.5">
                @error($field)<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
        @endforeach
        <div class="sm:col-span-2">
            <label for="address" class="mb-2 block text-sm font-medium">Alamat</label>
            <textarea id="address" name="address" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2.5">{{ old('address', $supplier->address ?? '') }}</textarea>
        </div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $supplier->is_active ?? true))> Aktif</label>
        <div class="flex gap-3 sm:col-span-2">
            <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2.5 font-semibold text-white">Simpan</button>
            <a href="{{ route('admin.suppliers.index') }}" class="rounded-lg border px-4 py-2.5">Batal</a>
        </div>
    </form>
@endsection
