@extends('admin.layout')
@section('title', 'Tambah Batch Produksi')
@section('content')
    <h1 class="text-2xl font-bold">Tambah Batch Produksi/Giling</h1>
    <form method="POST" action="{{ route('productions.store') }}" x-data="productionForm()" class="mt-6 space-y-6">
        @csrf
        <section class="grid gap-5 rounded-xl bg-white p-5 shadow-sm sm:grid-cols-2">
            <div>
                <label for="produced_at" class="mb-2 block text-sm font-medium">Tanggal produksi</label>
                <input id="produced_at" name="produced_at" type="datetime-local" value="{{ old('produced_at', now()->format('Y-m-d\TH:i')) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2.5">
            </div>
            <div>
                <label for="notes" class="mb-2 block text-sm font-medium">Catatan batch</label>
                <input id="notes" name="notes" value="{{ old('notes') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2.5">
            </div>
        </section>

        <section class="rounded-xl bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between"><h2 class="font-semibold">Input Gabah</h2><button type="button" x-on:click="inputs.push({product_id:'', quantity_kg:''}); recalculate()" class="rounded border border-emerald-700 px-3 py-2 text-sm font-semibold text-emerald-700">Tambah Input</button></div>
            <div class="mt-4 space-y-3">
                <template x-for="(input, index) in inputs" :key="index">
                    <div class="grid gap-3 border-t pt-3 sm:grid-cols-[1fr_180px_auto]">
                        <select x-bind:name="`inputs[${index}][product_id]`" x-model="input.product_id" required class="w-full rounded border border-slate-300 px-3 py-2">
                            <option value="">Pilih gabah</option>
                            @foreach ($inputProducts as $product)<option value="{{ $product->id }}">{{ $product->name }}</option>@endforeach
                        </select>
                        <input type="number" x-bind:name="`inputs[${index}][quantity_kg]`" x-model.number="input.quantity_kg" x-on:input="recalculate()" min="0.001" step="0.001" required class="w-full rounded border border-slate-300 px-3 py-2" placeholder="Berat kg">
                        <button type="button" x-on:click="inputs.splice(index,1); recalculate()" x-show="inputs.length > 1" class="text-sm font-semibold text-red-600">Hapus</button>
                    </div>
                </template>
            </div>
        </section>

        <section class="rounded-xl bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between"><h2 class="font-semibold">Output Hasil Giling</h2><button type="button" x-on:click="outputs.push({product_id:'', quantity_kg:'', estimated_sale_price_per_kg:''}); recalculate()" class="rounded border border-emerald-700 px-3 py-2 text-sm font-semibold text-emerald-700">Tambah Output</button></div>
            <div class="mt-4 space-y-3">
                <template x-for="(output, index) in outputs" :key="index">
                    <div class="grid gap-3 border-t pt-3 sm:grid-cols-[1fr_180px_220px_auto]">
                        <select x-bind:name="`outputs[${index}][product_id]`" x-model="output.product_id" required class="w-full rounded border border-slate-300 px-3 py-2">
                            <option value="">Pilih hasil</option>
                            @foreach ($outputProducts as $product)<option value="{{ $product->id }}">{{ $product->name }} ({{ ucfirst($product->category) }})</option>@endforeach
                        </select>
                        <input type="number" x-bind:name="`outputs[${index}][quantity_kg]`" x-model.number="output.quantity_kg" x-on:input="recalculate()" min="0.001" step="0.001" required class="w-full rounded border border-slate-300 px-3 py-2" placeholder="Berat kg">
                        <input type="number" x-bind:name="`outputs[${index}][estimated_sale_price_per_kg]`" x-model.number="output.estimated_sale_price_per_kg" x-on:input="recalculate()" min="0" step="1" required class="w-full rounded border border-slate-300 px-3 py-2" placeholder="Estimasi harga/kg">
                        <button type="button" x-on:click="outputs.splice(index,1); recalculate()" x-show="outputs.length > 1" class="text-sm font-semibold text-red-600">Hapus</button>
                    </div>
                </template>
            </div>
        </section>

        <section class="rounded-xl bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between"><h2 class="font-semibold">Biaya Produksi</h2><button type="button" x-on:click="costs.push({category:'', amount:''})" class="rounded border border-emerald-700 px-3 py-2 text-sm font-semibold text-emerald-700">Tambah Biaya</button></div>
            <div class="mt-4 space-y-3">
                <template x-for="(cost, index) in costs" :key="index">
                    <div class="grid gap-3 border-t pt-3 sm:grid-cols-[1fr_180px_auto]">
                        <input type="text" x-bind:name="`costs[${index}][category]`" x-model="cost.category" class="w-full rounded border border-slate-300 px-3 py-2" placeholder="Listrik, solar, tenaga kerja...">
                        <input type="number" x-bind:name="`costs[${index}][amount]`" x-model.number="cost.amount" min="0" step="1" class="w-full rounded border border-slate-300 px-3 py-2" placeholder="Nominal">
                        <button type="button" x-on:click="costs.splice(index,1)" class="text-sm font-semibold text-red-600">Hapus</button>
                    </div>
                </template>
            </div>
        </section>

        <section class="grid gap-4 rounded-xl bg-slate-50 p-5 sm:grid-cols-3">
            <article><p class="text-sm text-slate-500">Total gabah masuk</p><p class="mt-1 text-xl font-bold" x-text="formatKg(inputKg)"></p></article>
            <article><p class="text-sm text-slate-500">Total hasil keluar</p><p class="mt-1 text-xl font-bold" x-text="formatKg(outputKg)"></p></article>
            <article><p class="text-sm text-slate-500">Rendemen / Susut</p><p class="mt-1 text-xl font-bold" x-text="yieldText()"></p></article>
        </section>

        @if ($errors->any())
            <div class="rounded border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><ul class="list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <div class="flex flex-wrap gap-3">
            <button type="submit" name="action" value="draft" class="rounded-lg border border-slate-300 px-4 py-2.5 font-semibold">Simpan Draft</button>
            <button type="submit" name="action" value="post" class="rounded-lg bg-emerald-700 px-4 py-2.5 font-semibold text-white">Posting Batch</button>
        </div>
    </form>
    <script>
        function productionForm() {
            return {
                inputs: [{product_id:'', quantity_kg:''}],
                outputs: [{product_id:'', quantity_kg:'', estimated_sale_price_per_kg:''}],
                costs: [],
                inputKg: 0,
                outputKg: 0,
                recalculate() {
                    this.inputKg = this.inputs.reduce((sum, item) => sum + Number(item.quantity_kg || 0), 0);
                    this.outputKg = this.outputs.reduce((sum, item) => sum + Number(item.quantity_kg || 0), 0);
                },
                formatKg(value) { return Number(value || 0).toLocaleString('id-ID') + ' kg'; },
                yieldText() {
                    const yieldValue = this.inputKg > 0 ? this.outputKg / this.inputKg * 100 : 0;
                    return yieldValue.toLocaleString('id-ID', {maximumFractionDigits:2}) + '% / ' + Math.max(this.inputKg - this.outputKg, 0).toLocaleString('id-ID') + ' kg';
                },
            };
        }
    </script>
@endsection
