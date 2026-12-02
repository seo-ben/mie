<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EnterpriseDebt extends Model
{
    public const CREDITOR_TYPES = [
        'fournisseur'          => 'Fournisseur / Prestataire',
        'banque_institution'   => 'Banque / Institution Financière',
        'bailleur_investisseur'=> 'Bailleur / Investisseur / Associé',
        'personnel'            => 'Personnel / Salaires Dus',
        'etat_impots'          => 'État / Impôts / CNSS',
        'autre'                => 'Autre Créancier',
    ];

    protected $fillable = [
        'reference',
        'agency_id',
        'creditor_name',
        'creditor_phone',
        'creditor_type',
        'title',
        'description',
        'principal_amount',
        'interest_amount',
        'total_amount',
        'paid_amount',
        'remaining_amount',
        'incurred_date',
        'due_date',
        'status',
        'created_by',
    ];

    protected $casts = [
        'principal_amount' => 'decimal:2',
        'interest_amount'  => 'decimal:2',
        'total_amount'     => 'decimal:2',
        'paid_amount'      => 'decimal:2',
        'remaining_amount' => 'decimal:2',
        'incurred_date'    => 'date',
        'due_date'         => 'date',
    ];

    public function agency()
    {
        return $this->belongsTo(Agency::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function payments()
    {
        return $this->hasMany(EnterpriseDebtPayment::class, 'debt_id')->orderByDesc('payment_date')->orderByDesc('id');
    }

    public function getCreditorTypeLabelAttribute(): string
    {
        return self::CREDITOR_TYPES[$this->creditor_type] ?? ucfirst($this->creditor_type);
    }

    public function getProgressPercentAttribute(): float
    {
        if ((float) $this->total_amount <= 0) {
            return 0;
        }
        return min(100, round(((float) $this->paid_amount / (float) $this->total_amount) * 100, 1));
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->due_date
            && in_array($this->status, ['unpaid', 'partial'])
            && $this->due_date->isPast();
    }
}
