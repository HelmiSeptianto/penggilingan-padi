@extends('admin.layout')
@php
    $editing = isset($product);
@endphp
@section('title', $editing ? 'Edit Produk' : 'Tambah Produk')
@section('content')
    <h1 class="text-2xl font-bold">{{ $editing ? 'Edit Produk' : 'Tambah Produk' }}</h1>
    <form method="POST" action="{{ $editing ? route('admin.products.update', $product) : route('admin.products.store') }}" class="mt-6 space-y-6 rounded-xl bg-white p-5 shadow-sm">
        @csrf @if ($editing) @method('PUT') @endif
        <div class="grid gap-5 sm:grid-cols-2">
            <div><label for="name" class="mb-2 block text-sm font-medium">Nama Produk</label><input id="name" name="name" value="{{ old('name', $product->name ?? '') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2.5"></div>
            <div><label for="sku" class="mb-2 block text-sm font-medium">SKU</label><input id="sku" name="sku" value="{{ old('sku', $product->sku ?? '') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2.5"></div>
            <div>
                <label for="category" class="mb-2 block text-sm font-medium">Kategori</label>
                <select id="category" name="category" required class="w-full rounded-lg border border-slate-300 px-3 py-2.5">
                    @foreach (['gabah', 'beras', 'menir', 'dedak', 'sekam'] as $category)
                        <option value="{{ $category }}" @selected(old('category', $product->category ?? '') === $category)>{{ ucfirst($category) }}</option>
                    @endforeach
                </select>
            </div>
            <div><label for="default_sale_price" class="mb-2 block text-sm font-medium">Harga jual default/kg</label><input id="default_sale_price" name="default_sale_price" type="number" min="0" step="1" value="{{ old('default_sale_price', $product->default_sale_price ?? '') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2.5"></div>
            <div class="sm:col-span-2"><label for="description" class="mb-2 block text-sm font-medium">Deskripsi</label><textarea id="description" name="description" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2.5">{{ old('description', $product->description ?? '') }}</textarea></div>
        </div>
        <fieldset>
            <legend class="font-semibold">Satuan dan konversi kg</legend>
            <p class="mt-1 text-sm text-slate-500">Isi satu baris untuk satuan yang dipakai produk. Stok dasar tetap dihitung dalam kg.</p>
            <div class="mt-4 overflow-x-auto">
                <table class="min-w-[760px] w-full text-sm">
                    <thead class="text-left text-slate-600"><tr><th class="pb-2">Gunakan</th><th class="pb-2">Satuan</th><th class="pb-2">kg per satuan</th><th class="pb-2">Pembelian</th><th class="pb-2">Penjualan</th><th class="pb-2">Default jual</th></tr></thead>
                    <tbody>
                    @foreach ($units as $unit)
                        @php
                            $productUnit = $editing ? $product->units->firstWhere('unit_id', $unit->id) : null;
                            $unitOld = old("units.{$unit->id}");
                        @endphp
                        <tr class="border-t">
                            <td class="py-3"><input type="checkbox" name="units[{{ $unit->id }}][enabled]" value="1" @checked($unitOld['enabled'] ?? (bool) $productUnit)></td>
                            <td class="py-3 font-medium">{{ $unit->name }} ({{ $unit->symbol }})</td>
                            <td class="py-3"><input type="number" name="units[{{ $unit->id }}][kg_per_unit]" min="0.001" step="0.001" value="{{ $unitOld['kg_per_unit'] ?? $productUnit?->kg_per_unit ?? '1' }}" class="w-32 rounded border border-slate-300 px-2 py-2"></td>
                            <td class="py-3"><input type="checkbox" name="units[{{ $unit->id }}][purchase]" value="1" @checked($unitOld['purchase'] ?? $productUnit?->is_purchase_unit)></td>
                            <td class="py-3"><input type="checkbox" name="units[{{ $unit->id }}][sale]" value="1" @checked($unitOld['sale'] ?? $productUnit?->is_sale_unit)></td>
                            <td class="py-3"><input type="checkbox" name="units[{{ $unit->id }}][default_sale]" value="1" @checked($unitOld['default_sale'] ?? $productUnit?->is_default_sale_unit)></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </fieldset>
        <div class="grid gap-3 sm:grid-cols-3">
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_sellable" value="1" @checked(old('is_sellable', $product->is_sellable ?? true))> Bisa dijual</label>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_public" value="1" @checked(old('is_public', $product->is_public ?? false))> Tampil publik</label>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active ?? true))> Aktif</label>
        </div>
        @if ($errors->any())
            <div class="rounded border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                <ul class="list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        <div class="flex gap-3"><button class="rounded-lg bg-emerald-700 px-4 py-2.5 font-semibold text-white">Simpan</button><a href="{{ route('admin.products.index') }}" class="rounded-lg border px-4 py-2.5">Batal</a></div>
    </form>
@endsection
