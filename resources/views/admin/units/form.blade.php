@extends('admin.layout')
@php
    $editing = isset($unit);
@endphp
@section('title', $editing ? 'Edit Satuan' : 'Tambah Satuan')
@section('content')
    <h1 class="text-2xl font-bold">{{ $editing ? 'Edit Satuan' : 'Tambah Satuan' }}</h1>
    <form method="POST" action="{{ $editing ? route('admin.units.update', $unit) : route('admin.units.store') }}" class="mt-6 grid gap-5 rounded-xl bg-white p-5 shadow-sm sm:grid-cols-2">
        @csrf @if ($editing) @method('PUT') @endif
        <div><label for="name" class="mb-2 block text-sm font-medium">Nama</label><input id="name" name="name" value="{{ old('name', $unit->name ?? '') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2.5"></div>
        <div><label for="symbol" class="mb-2 block text-sm font-medium">Simbol</label><input id="symbol" name="symbol" value="{{ old('symbol', $unit->symbol ?? '') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2.5"></div>
        @foreach (['name', 'symbol'] as $field) @error($field)<p class="text-sm text-red-600">{{ $message }}</p>@enderror @endforeach
        <div class="flex gap-3 sm:col-span-2"><button class="rounded-lg bg-emerald-700 px-4 py-2.5 font-semibold text-white">Simpan</button><a href="{{ route('admin.units.index') }}" class="rounded-lg border px-4 py-2.5">Batal</a></div>
    </form>
@endsection
