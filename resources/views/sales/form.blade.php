@extends('admin.layout')
@section('title', 'Tambah Penjualan')
@section('content')
    <h1 class="text-2xl font-bold">Tambah Penjualan</h1>
    <form method="POST" action="{{ route('sales.store') }}" x-data="saleForm()" class="mt-6 space-y-6">
        @csrf
        <section class="grid gap-5 rounded-xl bg-white p-5 shadow-sm sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label for="customer_id" class="mb-2 block text-sm font-medium">Pelanggan</label>
                <select id="customer_id" name="customer_id" class="w-full rounded-lg border border-slate-300 px-3 py-2.5"><option value="">Pelanggan umum</option>@foreach ($customers as $customer)<option value="{{ $customer->id }}">{{ $customer->name }}</option>@endforeach</select>
            </div>
            <div><label for="sold_at" class="mb-2 block text-sm font-medium">Tanggal penjualan</label><input id="sold_at" name="sold_at" type="datetime-local" value="{{ old('sold_at', now()->format('Y-m-d\TH:i')) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2.5"></div>
            <div>
                <label for="payment_type" class="mb-2 block text-sm font-medium">Jenis pembayaran</label>
                <select id="payment_type" name="payment_type" x-model="paymentType" required class="w-full rounded-lg border border-slate-300 px-3 py-2.5"><option value="tunai">Tunai</option><option value="tempo">Tempo/Piutang</option></select>
            </div>
            <div x-show="paymentType === 'tempo'"><label for="due_date" class="mb-2 block text-sm font-medium">Jatuh tempo</label><input id="due_date" name="due_date" type="date" value="{{ old('due_date', now()->addDays(7)->format('Y-m-d')) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2.5"></div>
            <div><label for="discount_amount" class="mb-2 block text-sm font-medium">Diskon Rp</label><input id="discount_amount" name="discount_amount" type="number" min="0" step="1" x-model.number="discount" x-on:input="recalculate()" class="w-full rounded-lg border border-slate-300 px-3 py-2.5"></div>
            <div><label for="initial_payment" class="mb-2 block text-sm font-medium">Pembayaran awal Rp</label><input id="initial_payment" name="initial_payment" type="number" min="0" step="1" x-model.number="initialPayment" class="w-full rounded-lg border border-slate-300 px-3 py-2.5"></div>
            <div class="sm:col-span-2"><label for="notes" class="mb-2 block text-sm font-medium">Catatan</label><input id="notes" name="notes" class="w-full rounded-lg border border-slate-300 px-3 py-2.5"></div>
        </section>

        <section class="rounded-xl bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between"><h2 class="font-semibold">Item Penjualan</h2><button type="button" x-on:click="items.push({product_unit_id:'', quantity:1, unit_price:0}); recalculate()" class="rounded border border-emerald-700 px-3 py-2 text-sm font-semibold text-emerald-700">Tambah Item</button></div>
            <div class="mt-4 space-y-3">
                <template x-for="(item, index) in items" :key="index">
                    <div class="grid gap-3 border-t pt-3 sm:grid-cols-[1fr_180px_180px_auto]">
                        <select x-bind:name="`items[${index}][product_unit_id]`" x-model="item.product_unit_id" x-on:change="item.kg_per_unit = Number($event.target.selectedOptions[0]?.dataset.kg || 1); item.unit_price = Number($event.target.selectedOptions[0]?.dataset.price || 0); recalculate()" required class="w-full rounded border border-slate-300 px-3 py-2">
                            <option value="">Pilih produk/satuan</option>
                            @foreach ($products as $product)
                                @foreach ($product->units as $productUnit)
                                    @if ($productUnit->is_sale_unit)
                                        <option value="{{ $productUnit->id }}" data-kg="{{ $productUnit->kg_per_unit }}" data-price="{{ $product->default_sale_price ?? 0 }}">{{ $product->name }} - {{ $productUnit->unit->name }} ({{ $productUnit->kg_per_unit }} kg)</option>
                                    @endif
                                @endforeach
                            @endforeach
                        </select>
                        <input type="number" x-bind:name="`items[${index}][quantity]`" x-model.number="item.quantity" x-on:input="recalculate()" min="0.001" step="0.001" required class="w-full rounded border border-slate-300 px-3 py-2" placeholder="Jumlah kemasan">
                        <input type="number" x-bind:name="`items[${index}][unit_price]`" x-model.number="item.unit_price" x-on:input="recalculate()" min="0" step="1" required class="w-full rounded border border-slate-300 px-3 py-2" placeholder="Harga/kg">
                        <button type="button" x-on:click="items.splice(index,1); recalculate()" x-show="items.length > 1" class="text-sm font-semibold text-red-600">Hapus</button>
                    </div>
                </template>
            </div>
        </section>

        <section class="grid gap-4 rounded-xl bg-slate-50 p-5 sm:grid-cols-4">
            <article><p class="text-sm text-slate-500">Subtotal</p><p class="mt-1 text-lg font-bold" x-text="rupiah(subtotal)"></p></article>
            <article><p class="text-sm text-slate-500">Diskon</p><p class="mt-1 text-lg font-bold" x-text="rupiah(discount)"></p></article>
            <article><p class="text-sm text-slate-500">Total</p><p class="mt-1 text-lg font-bold" x-text="rupiah(total)"></p></article>
            <article><p class="text-sm text-slate-500">Piutang</p><p class="mt-1 text-lg font-bold text-red-700" x-text="rupiah(Math.max(total - initialPayment, 0))"></p></article>
        </section>

        @if ($errors->any())<div class="rounded border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><ul class="list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <div class="flex flex-wrap gap-3">
            <button type="submit" name="action" value="draft" class="rounded-lg border border-slate-300 px-4 py-2.5 font-semibold">Simpan Draft</button>
            <button type="submit" name="action" value="post" class="rounded-lg bg-emerald-700 px-4 py-2.5 font-semibold text-white">Posting Invoice</button>
        </div>
    </form>
    <script>
        function saleForm() {
            return {
                paymentType: 'tunai', discount: 0, initialPayment: 0, subtotal: 0, total: 0,
                items: [{product_unit_id:'', quantity:1, unit_price:0, kg_per_unit:1}],
                recalculate() {
                    this.subtotal = this.items.reduce((sum, item) => sum + (Number(item.quantity || 0) * Number(item.kg_per_unit || 1) * Number(item.unit_price || 0)), 0);
                    this.total = Math.max(this.subtotal - Number(this.discount || 0), 0);
                },
                rupiah(value) { return 'Rp ' + Number(value || 0).toLocaleString('id-ID'); },
            };
        }
    </script>
@endsection
