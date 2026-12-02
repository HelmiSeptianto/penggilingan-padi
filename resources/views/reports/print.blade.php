<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Laporan {{ ucfirst($type) }}</title><style>body{font-family:Arial,sans-serif;color:#111;margin:24px}table{width:100%;border-collapse:collapse;margin-top:16px}th,td{border:1px solid #ccc;padding:7px;text-align:left;font-size:12px}.summary{display:flex;gap:16px;margin-top:16px}.summary div{border:1px solid #ccc;padding:10px}@media print{@page{margin:12mm}button{display:none}}</style></head>
<body>
<button type="button" onclick="window.print()">Cetak / Simpan sebagai PDF</button>
<h1>Laporan {{ ucfirst($type) }}</h1>
<p>Periode: {{ $from ?: 'Semua waktu' }} s.d. {{ $to ?: 'Semua waktu' }}</p>
@if ($type === 'penjualan')
<div class="summary"><div>Pendapatan: Rp {{ number_format($data['revenue'],0,',','.') }}</div><div>HPP: Rp {{ number_format($data['hpp'],0,',','.') }}</div><div>Laba kotor: Rp {{ number_format($data['gross_profit'],0,',','.') }}</div></div>
<table><thead><tr><th>Invoice</th><th>Tanggal</th><th>Pelanggan</th><th>Berat kg</th><th>Pendapatan</th><th>HPP</th><th>Laba</th></tr></thead><tbody>
@foreach ($data['rows'] as $sale)
    @php
        $hpp = $sale->items->sum('cost_total');
    @endphp
    <tr><td>{{ $sale->invoice_number }}</td><td>{{ $sale->sold_at->format('d/m/Y') }}</td><td>{{ $sale->customer?->name ?? 'Umum' }}</td><td>{{ number_format($sale->items->sum('quantity_kg'),3,',','.') }}</td><td>{{ number_format($sale->total_amount,0,',','.') }}</td><td>{{ number_format($hpp,0,',','.') }}</td><td>{{ number_format((float)$sale->total_amount-$hpp,0,',','.') }}</td></tr>
@endforeach
</tbody></table>
@elseif ($type === 'pembelian')
<div class="summary"><div>Berat gabah: {{ number_format($data['total_kg'],3,',','.') }} kg</div><div>Total pembelian: Rp {{ number_format($data['total_amount'],0,',','.') }}</div></div>
<table><thead><tr><th>Nomor</th><th>Tanggal</th><th>Supplier</th><th>Berat kg</th><th>Total</th></tr></thead><tbody>@foreach ($data['rows'] as $purchase)<tr><td>{{ $purchase->purchase_number }}</td><td>{{ $purchase->purchased_at->format('d/m/Y') }}</td><td>{{ $purchase->supplier->name }}</td><td>{{ number_format($purchase->items->sum('quantity_kg'),3,',','.') }}</td><td>{{ number_format($purchase->total_amount,0,',','.') }}</td></tr>@endforeach</tbody></table>
@elseif ($type === 'stok')
<table><thead><tr><th>Produk</th><th>Kategori</th><th>Saldo kg</th><th>HPP rata-rata/kg</th><th>Nilai stok</th></tr></thead><tbody>@foreach ($data['rows'] as $row)<tr><td>{{ $row['product']->name }}</td><td>{{ $row['product']->category }}</td><td>{{ number_format($row['balance_kg'],3,',','.') }}</td><td>{{ number_format($row['average_cost_per_kg'],0,',','.') }}</td><td>{{ number_format($row['stock_value'],0,',','.') }}</td></tr>@endforeach</tbody></table>
@else
<table><thead><tr><th>Produk</th><th>Berat terjual kg</th><th>HPP rata-rata/kg</th><th>Total HPP</th></tr></thead><tbody>@foreach ($data['rows'] as $row)<tr><td>{{ $row['product']->name }}</td><td>{{ number_format($row['quantity_kg'],3,',','.') }}</td><td>{{ number_format($row['weighted_hpp_per_kg'],0,',','.') }}</td><td>{{ number_format($row['cost_total'],0,',','.') }}</td></tr>@endforeach</tbody></table>
@endif
</body>
</html>
