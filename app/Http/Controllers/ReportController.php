<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reports) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()->hasRole(['admin']), 403);

        $from = $request->string('from')->toString() ?: null;
        $to = $request->string('to')->toString() ?: null;
        $type = $request->string('type', 'penjualan')->toString();

        $data = match ($type) {
            'pembelian' => $this->reports->purchaseReport($from, $to),
            'stok' => ['rows' => $this->reports->stockReport()],
            'hpp' => ['rows' => $this->reports->hppRows($from, $to)],
            default => $this->reports->salesReport($from, $to),
        };

        return view('reports.index', [
            'type' => $type,
            'from' => $from,
            'to' => $to,
            'data' => $data,
        ]);
    }

    public function print(Request $request): View
    {
        abort_unless($request->user()->hasRole(['admin']), 403);

        $from = $request->string('from')->toString() ?: null;
        $to = $request->string('to')->toString() ?: null;
        $type = $request->string('type', 'penjualan')->toString();
        $data = match ($type) {
            'pembelian' => $this->reports->purchaseReport($from, $to),
            'stok' => ['rows' => $this->reports->stockReport()],
            'hpp' => ['rows' => $this->reports->hppRows($from, $to)],
            default => $this->reports->salesReport($from, $to),
        };

        return view('reports.print', compact('type', 'from', 'to', 'data'));
    }

    public function export(Request $request): Response
    {
        abort_unless($request->user()->hasRole(['admin']), 403);

        $from = $request->string('from')->toString() ?: null;
        $to = $request->string('to')->toString() ?: null;
        $type = $request->string('type', 'penjualan')->toString();
        $csvRows = [];

        if ($type === 'pembelian') {
            $report = $this->reports->purchaseReport($from, $to);
            $csvRows[] = ['Nomor', 'Tanggal', 'Supplier', 'Berat kg', 'Total'];
            foreach ($report['rows'] as $purchase) {
                $csvRows[] = [
                    $purchase->purchase_number,
                    $purchase->purchased_at->format('Y-m-d'),
                    $purchase->supplier->name,
                    $purchase->items->sum('quantity_kg'),
                    $purchase->total_amount,
                ];
            }
        } elseif ($type === 'stok') {
            $csvRows[] = ['Produk', 'Kategori', 'Saldo kg', 'HPP rata-rata/kg', 'Nilai stok'];
            foreach ($this->reports->stockReport() as $row) {
                $csvRows[] = [
                    $row['product']->name,
                    $row['product']->category,
                    $row['balance_kg'],
                    $row['average_cost_per_kg'],
                    $row['stock_value'],
                ];
            }
        } elseif ($type === 'hpp') {
            $csvRows[] = ['Produk', 'Berat terjual kg', 'HPP rata-rata/kg', 'Total HPP'];
            foreach ($this->reports->hppRows($from, $to) as $row) {
                $csvRows[] = [
                    $row['product']->name,
                    $row['quantity_kg'],
                    $row['weighted_hpp_per_kg'],
                    $row['cost_total'],
                ];
            }
        } else {
            $report = $this->reports->salesReport($from, $to);
            $csvRows[] = ['Invoice', 'Tanggal', 'Pelanggan', 'Berat kg', 'Pendapatan', 'HPP', 'Laba kotor'];
            foreach ($report['rows'] as $sale) {
                $hpp = $sale->items->sum('cost_total');
                $csvRows[] = [
                    $sale->invoice_number,
                    $sale->sold_at->format('Y-m-d'),
                    $sale->customer?->name ?? 'Umum',
                    $sale->items->sum('quantity_kg'),
                    $sale->total_amount,
                    $hpp,
                    (float) $sale->total_amount - $hpp,
                ];
            }
        }

        $stream = fopen('php://temp', 'r+');
        foreach ($csvRows as $row) {
            fputcsv($stream, $row);
        }
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);

        $filename = 'laporan-'.$type.'-'.now()->format('Ymd-His').'.csv';

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
