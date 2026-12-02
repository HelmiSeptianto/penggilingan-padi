@extends('admin.layout')
@section('title', 'Kas dan Keuangan')
@section('content')
    <div>
        <h1 class="text-2xl font-bold">Kas dan Keuangan</h1>
        <p class="mt-1 text-sm text-slate-500">Ringkasan kas, hutang supplier, piutang pelanggan, dan transaksi kas umum.</p>
    </div>

    <section class="mt-6 grid gap-4 sm:grid-cols-3">
        <article class="rounded-xl bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Saldo kas</p><p class="mt-2 text-2xl font-bold {{ $cashBalance < 0 ? 'text-red-700' : 'text-emerald-700' }}">Rp {{ number_format($cashBalance, 0, ',', '.') }}</p></article>
        <article class="rounded-xl bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Hutang supplier</p><p class="mt-2 text-2xl font-bold text-red-700">Rp {{ number_format($accountsPayable, 0, ',', '.') }}</p></article>
        <article class="rounded-xl bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Piutang pelanggan</p><p class="mt-2 text-2xl font-bold text-amber-700">Rp {{ number_format($accountsReceivable, 0, ',', '.') }}</p></article>
    </section>

    <section class="mt-8 rounded-xl bg-white p-5 shadow-sm" x-data="{open:false}">
        <div class="flex items-center justify-between">
            <div><h2 class="font-semibold">Tambah Transaksi Kas Umum</h2><p class="mt-1 text-sm text-slate-500">Gunakan untuk biaya atau pemasukan di luar pembayaran invoice.</p></div>
            <button type="button" x-on:click="open=!open" class="rounded border border-emerald-700 px-3 py-2 text-sm font-semibold text-emerald-700" x-text="open ? 'Tutup' : 'Tambah Transaksi'"></button>
        </div>
        <form method="POST" action="{{ route('finance.cash.store') }}" x-show="open" x-transition class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @csrf
            <div><label for="direction" class="mb-2 block text-sm font-medium">Arah kas</label><select id="direction" name="direction" required class="w-full rounded border border-slate-300 px-3 py-2"><option value="in">Kas masuk</option><option value="out">Kas keluar</option></select></div>
            <div><label for="category" class="mb-2 block text-sm font-medium">Kategori</label><input id="category" name="category" required class="w-full rounded border border-slate-300 px-3 py-2" placeholder="Operasional / lain-lain"></div>
            <div><label for="amount" class="mb-2 block text-sm font-medium">Nominal Rp</label><input id="amount" name="amount" type="number" min="0.01" step="0.01" required class="w-full rounded border border-slate-300 px-3 py-2"></div>
            <div><label for="payment_method" class="mb-2 block text-sm font-medium">Metode</label><select id="payment_method" name="payment_method" required class="w-full rounded border border-slate-300 px-3 py-2"><option value="tunai">Tunai</option><option value="transfer">Transfer</option><option value="qris">QRIS</option></select></div>
            <div><label for="occurred_at" class="mb-2 block text-sm font-medium">Tanggal/waktu</label><input id="occurred_at" name="occurred_at" type="datetime-local" value="{{ now()->format('Y-m-d\TH:i') }}" required class="w-full rounded border border-slate-300 px-3 py-2"></div>
            <div><label for="reference_number" class="mb-2 block text-sm font-medium">Nomor referensi</label><input id="reference_number" name="reference_number" class="w-full rounded border border-slate-300 px-3 py-2"></div>
            <div class="lg:col-span-3"><label for="description" class="mb-2 block text-sm font-medium">Keterangan</label><textarea id="description" name="description" rows="2" class="w-full rounded border border-slate-300 px-3 py-2"></textarea></div>
            <div class="lg:col-span-3"><button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2.5 font-semibold text-white">Simpan Transaksi</button></div>
        </form>
        @if ($errors->any())<div class="mt-4 rounded border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><ul class="list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    </section>

    <section class="mt-8 grid gap-6 xl:grid-cols-2">
        <div class="overflow-x-auto rounded-xl bg-white p-5 shadow-sm">
            <h2 class="font-semibold">Hutang Supplier</h2>
            <table class="mt-4 min-w-[620px] w-full text-sm"><thead class="text-left text-slate-600"><tr><th class="py-2">Nomor</th><th>Supplier</th><th>Total</th><th>Dibayar</th><th>Sisa</th></tr></thead>
                <tbody class="divide-y">@forelse ($payableRows as $row)<tr><td class="py-3 font-medium">{{ $row['number'] }}</td><td>{{ $row['party'] }}</td><td>Rp {{ number_format($row['total'], 0, ',', '.') }}</td><td>Rp {{ number_format($row['paid'], 0, ',', '.') }}</td><td class="text-red-700">Rp {{ number_format($row['remaining'], 0, ',', '.') }}</td></tr>@empty<tr><td colspan="5" class="py-6 text-center text-slate-500">Tidak ada hutang aktif.</td></tr>@endforelse</tbody>
            </table>
        </div>
        <div class="overflow-x-auto rounded-xl bg-white p-5 shadow-sm">
            <h2 class="font-semibold">Piutang Pelanggan</h2>
            <table class="mt-4 min-w-[620px] w-full text-sm"><thead class="text-left text-slate-600"><tr><th class="py-2">Invoice</th><th>Pelanggan</th><th>Total</th><th>Dibayar</th><th>Sisa</th></tr></thead>
                <tbody class="divide-y">@forelse ($receivableRows as $row)<tr><td class="py-3 font-medium">{{ $row['number'] }}</td><td>{{ $row['party'] }}</td><td>Rp {{ number_format($row['total'], 0, ',', '.') }}</td><td>Rp {{ number_format($row['paid'], 0, ',', '.') }}</td><td class="text-amber-700">Rp {{ number_format($row['remaining'], 0, ',', '.') }}</td></tr>@empty<tr><td colspan="5" class="py-6 text-center text-slate-500">Tidak ada piutang aktif.</td></tr>@endforelse</tbody>
            </table>
        </div>
    </section>

    <section class="mt-8">
        <h2 class="font-semibold">Riwayat Kas</h2>
        <div class="mt-4 overflow-x-auto rounded-xl bg-white shadow-sm">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-slate-600"><tr><th class="px-4 py-3">Waktu</th><th class="px-4 py-3">Arah</th><th class="px-4 py-3">Kategori</th><th class="px-4 py-3">Metode</th><th class="px-4 py-3">Nominal</th><th class="px-4 py-3">Petugas</th></tr></thead>
                <tbody class="divide-y">@forelse ($transactions as $transaction)<tr><td class="px-4 py-3">{{ $transaction->occurred_at->format('d/m/Y H:i') }}</td><td class="px-4 py-3">{{ $transaction->direction === 'in' ? 'Masuk' : 'Keluar' }}</td><td class="px-4 py-3">{{ $transaction->category }}</td><td class="px-4 py-3">{{ ucfirst($transaction->payment_method) }}</td><td class="px-4 py-3 {{ $transaction->direction === 'in' ? 'text-emerald-700' : 'text-red-700' }}">{{ $transaction->direction === 'in' ? '+' : '-' }} Rp {{ number_format($transaction->amount, 0, ',', '.') }}</td><td class="px-4 py-3">{{ $transaction->recorder?->name ?? '-' }}</td></tr>@empty<tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">Belum ada transaksi kas.</td></tr>@endforelse</tbody>
            </table>
        </div>
        <div class="mt-4">{{ $transactions->links() }}</div>
    </section>
@endsection
