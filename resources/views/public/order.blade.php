@extends('public.layout')
@section('title', 'Pemesanan - '.config('app.name'))
@section('content')
    <section class="mx-auto max-w-4xl px-4 py-8 sm:py-14">
        <h1 class="text-3xl font-bold sm:text-4xl">Pesan Beras</h1>
        <p class="mt-2 text-sm text-slate-600 sm:text-base">Pilih produk dan kemasan. Pesanan akan dikonfirmasi sebelum diproses.</p>
        <form method="POST" action="{{ route('public.order.store') }}" x-data="publicOrder()" class="mt-6 grid gap-5 rounded-2xl bg-white p-4 shadow-sm sm:mt-8 sm:grid-cols-2 sm:gap-6 sm:p-7">
            @csrf
            <div><label for="customer_name" class="mb-2 block text-sm font-medium">Nama lengkap</label><input id="customer_name" name="customer_name" value="{{ old('customer_name') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2.5"></div>
            <div><label for="phone" class="mb-2 block text-sm font-medium">Nomor WhatsApp</label><input id="phone" name="phone" type="tel" autocomplete="tel" value="{{ old('phone') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2.5" placeholder="Contoh: 081234567890"></div>
            <div><label for="email" class="mb-2 block text-sm font-medium">Email (opsional)</label><input id="email" name="email" type="email" value="{{ old('email') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2.5"></div>
            <div><label for="requested_delivery_date" class="mb-2 block text-sm font-medium">Tanggal kirim</label><input id="requested_delivery_date" name="requested_delivery_date" type="date" value="{{ old('requested_delivery_date') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2.5"></div>
            <div class="sm:col-span-2"><label for="delivery_address" class="mb-2 block text-sm font-medium">Alamat pengiriman</label><textarea id="delivery_address" name="delivery_address" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2.5">{{ old('delivery_address') }}</textarea></div>
            <div class="sm:col-span-2">
                <h2 class="font-semibold">Keranjang pesanan</h2>
                <p class="mt-1 text-sm text-slate-500">Periksa pilihan kemasan dan jumlah sebelum mengirim.</p>
                <div class="mt-3 space-y-3">
                    <template x-for="(item,index) in items" :key="index">
                        <div class="grid gap-3 rounded-xl border border-slate-200 p-3 sm:grid-cols-[minmax(0,1fr)_130px_auto] sm:items-start">
                            <div>
                                <label x-bind:for="`product-unit-${index}`" class="mb-1 block text-xs font-medium text-slate-600">Produk dan kemasan</label>
                                <select x-bind:id="`product-unit-${index}`" x-bind:name="`items[${index}][product_unit_id]`" x-model="item.product_unit_id" x-on:change="updateProductUnit(item,$event.target)" x-init="updateProductUnit(item,$el)" required class="w-full rounded border border-slate-300 px-3 py-2">
                                <option value="">Pilih beras dan kemasan</option>
                                @foreach ($products as $product)
                                    @foreach ($product->units as $unit)
                                        @if ($unit->is_sale_unit)
                                            <option value="{{ $unit->id }}" data-kg="{{ $unit->kg_per_unit }}" data-price="{{ $product->default_sale_price ?? 0 }}" data-unit="{{ $unit->unit->name }}" @selected((string) $unit->id === (string) $selectedProductUnitId)>{{ $product->name }} - {{ $unit->unit->name }} ({{ $unit->kg_per_unit }} kg)</option>
                                        @endif
                                    @endforeach
                                @endforeach
                            </select>
                                <p class="mt-2 text-xs text-slate-600">Harga: <span class="font-semibold" x-text="rupiah(item.price * item.kg_per_unit) + ' / ' + (item.unit_label || 'kemasan')"></span></p>
                            </div>
                            <div>
                                <label x-bind:for="`quantity-${index}`" class="mb-1 block text-xs font-medium text-slate-600">Jumlah</label>
                                <input x-bind:id="`quantity-${index}`" type="number" x-bind:name="`items[${index}][quantity]`" x-model.number="item.quantity" x-on:input="recalculate()" min="0.001" step="0.001" required class="w-full rounded border border-slate-300 px-3 py-2" placeholder="Jumlah">
                                <p class="mt-2 text-xs font-semibold text-slate-700" x-text="rupiah(item.quantity * item.kg_per_unit * item.price)"></p>
                            </div>
                            <button type="button" x-on:click="items.splice(index,1);recalculate()" x-show="items.length>1" class="justify-self-start rounded border border-red-200 px-3 py-2 text-sm font-semibold text-red-700 sm:mt-5">Hapus</button>
                        </div>
                    </template>
                    <button type="button" x-on:click="items.push({product_unit_id:'',quantity:1,kg_per_unit:1,price:0,unit_label:''});recalculate()" class="w-full rounded-lg border border-emerald-700 px-3 py-2.5 text-sm font-semibold text-emerald-700 sm:w-auto">+ Tambah Produk</button>
                </div>
            </div>
            <div class="sm:col-span-2"><label for="notes" class="mb-2 block text-sm font-medium">Catatan</label><textarea id="notes" name="notes" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2.5">{{ old('notes') }}</textarea></div>
            <div class="sm:col-span-2 rounded-xl bg-emerald-50 p-4">
                <div class="flex items-center justify-between gap-4"><p class="text-sm text-emerald-800">Estimasi total</p><p class="text-xl font-bold text-emerald-900" x-text="rupiah(total)"></p></div>
                <p class="mt-2 text-xs leading-5 text-emerald-700">Total dihitung dari pilihan kemasan dan harga per kg. Harga final serta ketersediaan akan dikonfirmasi sebelum pesanan diproses.</p>
            </div>
            @if ($errors->any())<div class="sm:col-span-2 rounded border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><ul class="list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            <div class="sm:col-span-2"><button type="submit" class="w-full rounded-lg bg-emerald-700 px-4 py-3 font-semibold text-white sm:w-auto">Kirim Permintaan Pesanan</button></div>
        </form>
    </section>
    <script>
        function publicOrder(){return{items:[{product_unit_id:@json((string) $selectedProductUnitId),quantity:1,kg_per_unit:1,price:0,unit_label:''}],total:0,updateProductUnit(item,select){const option=select.selectedOptions[0];item.kg_per_unit=Number(option?.dataset.kg||1);item.price=Number(option?.dataset.price||0);item.unit_label=option?.dataset.unit||'';this.recalculate()},recalculate(){this.total=this.items.reduce((sum,item)=>sum+Number(item.quantity||0)*Number(item.kg_per_unit||1)*Number(item.price||0),0)},rupiah(value){return 'Rp '+Number(value||0).toLocaleString('id-ID')}}}
    </script>
@endsection
