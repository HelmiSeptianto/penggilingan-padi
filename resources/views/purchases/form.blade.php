@extends('admin.layout')
@section('title', 'Tambah Pembelian Gabah')
@section('content')
    <h1 class="text-2xl font-bold">Tambah Pembelian Gabah</h1>
    <form
        method="POST"
        action="{{ route('purchases.store') }}"
        x-data="purchaseForm()"
        x-init="recalculate()"
        class="mt-6 space-y-6"
    >
        @csrf
        <section class="grid gap-5 rounded-xl bg-white p-5 shadow-sm sm:grid-cols-2">
            <div>
                <label for="supplier_id" class="mb-2 block text-sm font-medium">Supplier/Petani</label>
                <select id="supplier_id" name="supplier_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2.5">
                    <option value="">Pilih supplier</option>
                    @foreach ($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" @selected(old('supplier_id') == $supplier->id)>{{ $supplier->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="purchased_at" class="mb-2 block text-sm font-medium">Tanggal dan waktu timbang</label>
                <input id="purchased_at" name="purchased_at" type="datetime-local" value="{{ old('purchased_at', now()->format('Y-m-d\TH:i')) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2.5">
            </div>
            <div class="sm:col-span-2">
                <label for="notes" class="mb-2 block text-sm font-medium">Catatan</label>
                <textarea id="notes" name="notes" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2.5">{{ old('notes') }}</textarea>
            </div>
        </section>

        <section class="rounded-xl bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <h2 class="font-semibold">Item Timbangan</h2>
                <button type="button" x-on:click="addItem()" class="rounded border border-emerald-700 px-3 py-2 text-sm font-semibold text-emerald-700">Tambah Item</button>
            </div>

            <div class="mt-4 space-y-4">
                <template x-for="(item, index) in items" :key="index">
                    <div class="grid gap-3 rounded-lg border border-slate-200 p-4 md:grid-cols-3 xl:grid-cols-7">
                        <div class="xl:col-span-2">
                            <label class="mb-2 block text-xs font-medium">Satuan gabah</label>
                            <select x-bind:name="`items[${index}][product_unit_id]`" x-model="item.product_unit_id" x-on:change="item.kg_per_unit = Number($event.target.selectedOptions[0]?.dataset.kg || 1); recalculate()" required class="w-full rounded border border-slate-300 px-2 py-2">
                                <option value="">Pilih satuan</option>
                                @foreach ($products as $product)
                                    @foreach ($product->units as $productUnit)
                                        @if ($productUnit->is_purchase_unit)
                                            <option value="{{ $productUnit->id }}" data-kg="{{ $productUnit->kg_per_unit }}">{{ $product->name }} - {{ $productUnit->unit->name }} ({{ $productUnit->kg_per_unit }} kg)</option>
                                        @endif
                                    @endforeach
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-2 block text-xs font-medium">Jumlah kemasan</label>
                            <input type="number" x-bind:name="`items[${index}][quantity]`" x-model.number="item.quantity" x-on:input="recalculate()" min="0.001" step="0.001" class="w-full rounded border border-slate-300 px-2 py-2">
                        </div>
                        <div>
                            <label class="mb-2 block text-xs font-medium">Berat bruto kg</label>
                            <input type="number" x-bind:name="`items[${index}][gross_weight_kg]`" x-model.number="item.gross" x-on:input="recalculate()" min="0" step="0.001" class="w-full rounded border border-slate-300 px-2 py-2">
                        </div>
                        <div>
                            <label class="mb-2 block text-xs font-medium">Tara kg</label>
                            <input type="number" x-bind:name="`items[${index}][tare_weight_kg]`" x-model.number="item.tare" x-on:input="recalculate()" min="0" step="0.001" class="w-full rounded border border-slate-300 px-2 py-2">
                        </div>
                        <div>
                            <label class="mb-2 block text-xs font-medium">Kadar air %</label>
                            <input type="number" x-bind:name="`items[${index}][moisture_percent]`" x-model.number="item.moisture" min="0" max="100" step="0.01" class="w-full rounded border border-slate-300 px-2 py-2">
                        </div>
                        <div>
                            <label class="mb-2 block text-xs font-medium">Harga/kg</label>
                            <input type="number" x-bind:name="`items[${index}][unit_price_per_kg]`" x-model.number="item.price" x-on:input="recalculate()" min="0" step="1" required class="w-full rounded border border-slate-300 px-2 py-2">
                        </div>
                        <div>
                            <label class="mb-2 block text-xs font-medium">Mutu</label>
                            <input type="text" x-bind:name="`items[${index}][quality]`" x-model="item.quality" class="w-full rounded border border-slate-300 px-2 py-2" placeholder="A/B/C">
                        </div>
                        <div class="md:col-span-3 xl:col-span-6">
                            <p class="text-sm text-slate-600">Berat bersih estimasi: <strong x-text="netWeight(item) + ' kg'"></strong></p>
                            <p class="text-sm text-slate-600">Nilai item: <strong x-text="rupiah(itemTotal(item))"></strong></p>
                        </div>
                        <button type="button" x-on:click="removeItem(index)" x-show="items.length > 1" class="text-left text-sm font-semibold text-red-600">Hapus</button>
                    </div>
                </template>
            </div>
        </section>

        <section class="grid gap-5 rounded-xl bg-white p-5 shadow-sm sm:grid-cols-2">
            <div>
                <label for="initial_payment" class="mb-2 block text-sm font-medium">Pembayaran awal</label>
                <input id="initial_payment" name="initial_payment" type="number" min="0" step="1" x-model.number="initialPayment" x-on:input="recalculate()" class="w-full rounded-lg border border-slate-300 px-3 py-2.5">
            </div>
            <div class="rounded-lg bg-slate-50 p-4">
                <p class="text-sm text-slate-500">Estimasi total</p>
                <p class="mt-1 text-xl font-bold" x-text="rupiah(total)"></p>
                <p class="mt-2 text-sm text-slate-600">Sisa hutang: <strong x-text="rupiah(Math.max(total - initialPayment, 0))"></strong></p>
            </div>
        </section>

        @if ($errors->any())
            <div class="rounded border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                <ul class="list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="flex flex-wrap gap-3">
            <button type="submit" name="action" value="draft" class="rounded-lg border border-slate-300 px-4 py-2.5 font-semibold">Simpan Draft</button>
            <button type="submit" name="action" value="post" class="rounded-lg bg-emerald-700 px-4 py-2.5 font-semibold text-white">Posting &amp; Tambah Stok</button>
            <a href="{{ route('purchases.index') }}" class="rounded-lg border px-4 py-2.5">Batal</a>
        </div>
    </form>

    <script>
        function purchaseForm() {
            return {
                items: [{ product_unit_id: '', quantity: 1, gross: 25, tare: 0, moisture: null, price: 0, quality: '', kg_per_unit: 1 }],
                initialPayment: 0,
                total: 0,
                addItem() {
                    this.items.push({ product_unit_id: '', quantity: 1, gross: 25, tare: 0, moisture: null, price: 0, quality: '', kg_per_unit: 1 });
                    this.recalculate();
                },
                removeItem(index) {
                    this.items.splice(index, 1);
                    this.recalculate();
                },
                netWeight(item) {
                    if (item.gross !== null && item.gross !== '') return Math.max(Number(item.gross) - Number(item.tare || 0), 0);
                    return Number(item.quantity || 0) * Number(item.kg_per_unit || 1);
                },
                itemTotal(item) {
                    return this.netWeight(item) * Number(item.price || 0);
                },
                recalculate() {
                    this.total = this.items.reduce((sum, item) => sum + this.itemTotal(item), 0);
                },
                rupiah(value) {
                    return 'Rp ' + Number(value || 0).toLocaleString('id-ID');
                },
            };
        }
    </script>
@endsection
