<?php

namespace App\Http\Controllers;

use App\Http\Requests\CashTransactionRequest;
use App\Models\CashTransaction;
use App\Services\FinanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class FinanceController extends Controller
{
    public function __construct(private readonly FinanceService $finance) {}

    public function index(): View
    {
        $transactions = CashTransaction::with('recorder')
            ->latest('occurred_at')
            ->paginate(30);

        return view('finance.index', [
            'transactions' => $transactions,
            'cashBalance' => $this->finance->cashBalance(),
            'accountsPayable' => $this->finance->accountsPayable(),
            'accountsReceivable' => $this->finance->accountsReceivable(),
            'payableRows' => $this->finance->payableRows(),
            'receivableRows' => $this->finance->receivableRows(),
        ]);
    }

    public function store(CashTransactionRequest $request): RedirectResponse
    {
        $this->finance->recordGeneralTransaction(
            $request->validated(),
            $request->user(),
        );

        return redirect()->route('finance.index')->with('success', 'Transaksi kas berhasil dicatat.');
    }
}
