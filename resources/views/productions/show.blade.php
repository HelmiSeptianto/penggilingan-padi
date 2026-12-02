@extends('admin.layout')
@section('title', 'Detail Batch Produksi')
@section('content')
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div><p class="text-sm text-slate-500">Batch produksi</p><h1 class="text-2xl font-bold">{{ $batch->batch_number }}</h1></div>
        <span class="w-fit rounded-full bg-slate-200 px-3 py-1 text-sm font-semibold">{{ ucfirst($batch->status) }}</span>
    </div>
    <section class="mt-6 grid gap-4 sm:grid-cols-3">
        <article class="rounded-xl bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Input gabah</p><p class="mt-2 text-xl font-bold">{{ number_format($batch->inputKg(), 3, ',', '.') }} kg</p></article>
        <article class="rounded-xl bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Rendemen</p><p class="mt-2 text-xl font-bold">{{ number_format($batch->yieldPercent(), 2, ',', '.') }}%</p></article>
        <article class="rounded-xl bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Susut</p><p class="mt-2 text-xl font-bold">{{ number_format($batch->shrinkKg(), 3, ',', '.') }} kg</p></article>
    </section>
    <section class="mt-6 overflow-x-auto rounded-xl bg-white p-5 shadow-sm">
        <h2 class="font-semibold">Input Gabah</h2>
        <table class="mt-3 min-w-full text-sm"><thead class="text-left text-slate-600"><tr><th class="py-2">Produk</th><th>Berat</th><th>HPP/kg</th><th>Total biaya</th></tr></thead>
        <tbody class="divide-y">@foreach ($batch->inputs as $input)<tr><td class="py-3">{{ $input->product->name }}</td><td>{{ number_format($input->quantity_kg, 3, ',', '.') }} kg</td><td>Rp {{ number_format($input->unit_cost_per_kg, 0, ',', '.') }}</td><td>Rp {{ number_format($input->total_cost, 0, ',', '.') }}</td></tr>@endforeach</tbody></table>
    </section>
    <section class="mt-6 overflow-x-auto rounded-xl bg-white p-5 shadow-sm">
        <h2 class="font-semibold">Output dan HPP</h2>
        <table class="mt-3 min-w-full text-sm"><thead class="text-left text-slate-600"><tr><th class="py-2">Produk</th><th>Berat</th><th>Estimasi/kg</th><th>Biaya dialokasikan</th><th>HPP/kg</th></tr></thead>
        <tbody class="divide-y">@foreach ($batch->outputs as $output)<tr><td class="py-3">{{ $output->product->name }}</td><td>{{ number_format($output->quantity_kg, 3, ',', '.') }} kg</td><td>Rp {{ number_format($output->estimated_sale_price_per_kg, 0, ',', '.') }}</td><td>Rp {{ number_format($output->allocated_cost_total, 0, ',', '.') }}</td><td>Rp {{ number_format($output->unit_cost_per_kg, 0, ',', '.') }}</td></tr>@endforeach</tbody></table>
    </section>
    <section class="mt-6 rounded-xl bg-white p-5 shadow-sm">
        <h2 class="font-semibold">Biaya Produksi</h2>
        @forelse ($batch->costs as $cost)<div class="mt-3 flex justify-between border-t pt-3 text-sm"><span>{{ $cost->category }}</span><strong>Rp {{ number_format($cost->amount, 0, ',', '.') }}</strong></div>@empty<p class="mt-3 text-sm text-slate-500">Tidak ada biaya proses.</p>@endforelse
    </section>
@endsection
