<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EnterpriseDebtPayment extends Model
{
    protected $fillable = [
        'debt_id',
        'reference',
        'amount',
        'payment_date',
        'payment_method',
        'deducted_from_vault',
        'treasury_movement_id',
        'notes',
        'processed_by',
    ];

    protected $casts = [
        'amount'              => 'decimal:2',
        'payment_date'        => 'date',
        'deducted_from_vault' => 'boolean',
    ];

    public function debt()
    {
        return $this->belongsTo(EnterpriseDebt::class, 'debt_id');
    }

    public function processedBy()
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function treasuryMovement()
    {
        return $this->belongsTo(TreasuryMovement::class, 'treasury_movement_id');
    }

    public function getPaymentMethodLabelAttribute(): string
    {
        return EnterpriseExpense::PAYMENT_METHODS[$this->payment_method] ?? ucfirst($this->payment_method);
    }
}
