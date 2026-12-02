@extends('admin.layout')
@section('title', 'Produksi/Giling')
@section('content')
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold">Produksi/Giling</h1>
            <p class="mt-1 text-sm text-slate-500">Batch giling gabah menjadi beras dan hasil samping.</p>
        </div>
        <a href="{{ route('productions.create') }}" class="rounded-lg bg-emerald-700 px-4 py-2 text-center text-sm font-semibold text-white">Tambah Batch</a>
    </div>
    <div class="mt-6 overflow-x-auto rounded-xl bg-white shadow-sm">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-600"><tr><th class="px-4 py-3">Nomor Batch</th><th class="px-4 py-3">Tanggal</th><th class="px-4 py-3">Rendemen</th><th class="px-4 py-3">Susut</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Aksi</th></tr></thead>
            <tbody class="divide-y">
            @forelse ($batches as $batch)
                <tr>
                    <td class="px-4 py-3 font-medium">{{ $batch->batch_number }}</td>
                    <td class="px-4 py-3">{{ $batch->produced_at->format('d/m/Y H:i') }}</td>
                    <td class="px-4 py-3">{{ number_format($batch->yieldPercent(), 2, ',', '.') }}%</td>
                    <td class="px-4 py-3">{{ number_format($batch->shrinkKg(), 3, ',', '.') }} kg</td>
                    <td class="px-4 py-3">{{ ucfirst($batch->status) }}</td>
                    <td class="px-4 py-3"><a href="{{ route('productions.show', $batch) }}" class="font-semibold text-emerald-700">Detail</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">Belum ada batch produksi.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $batches->links() }}</div>
@endsection
