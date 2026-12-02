<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    protected $fillable = [
        'invoice_number',
        'web_order_id',
        'customer_id',
        'sold_at',
        'due_date',
        'status',
        'subtotal',
        'discount_amount',
        'total_amount',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'sold_at' => 'datetime',
            'due_date' => 'date',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SalePayment::class);
    }

    public function paidAmount(): float
    {
        return (float) $this->payments()
            ->with('cashTransaction')
            ->get()
            ->sum(fn (SalePayment $payment) => (float) ($payment->cashTransaction?->amount ?? 0));
    }

    public function remainingAmount(): float
    {
        return max((float) $this->total_amount - $this->paidAmount(), 0);
    }
}
