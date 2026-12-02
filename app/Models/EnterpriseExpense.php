<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EnterpriseExpense extends Model
{
    public const CATEGORIES = [
        'loyer'              => 'Loyer & Immobilier',
        'electricite_eau'    => 'Électricité & Eau',
        'internet_telecom'   => 'Internet & Télécoms',
        'fournitures'        => 'Fournitures de Bureau',
        'transport_carburant'=> 'Transport & Carburant',
        'salaires_primes'    => 'Salaires, Primes & Indemnités',
        'maintenance'        => 'Maintenance & Équipements',
        'marketing_comm'     => 'Marketing & Communication',
        'impots_taxes'       => 'Impôts, Taxes & Cotisations',
        'frais_bancaires'    => 'Frais Bancaires & Mobiles',
        'autre'              => 'Autres Charges d\'Exploitation',
    ];

    public const PAYMENT_METHODS = [
        'cash'           => 'Espèces (Caisse)',
        'treasury_vault' => 'Coffre-fort d\'Agence',
        'bank_transfer'  => 'Virement Bancaire',
        'mobile_money'   => 'Mobile Money (TMoney/Flooz)',
        'cheque'         => 'Chèque',
    ];

    protected $fillable = [
        'reference',
        'agency_id',
        'category',
        'title',
        'description',
        'amount',
        'expense_date',
        'payment_method',
        'beneficiary',
        'receipt_number',
        'deducted_from_vault',
        'treasury_movement_id',
        'status',
        'cancellation_reason',
        'created_by',
        'cancelled_by',
        'cancelled_at',
    ];

    protected $casts = [
        'amount'              => 'decimal:2',
        'expense_date'        => 'date',
        'deducted_from_vault' => 'boolean',
        'cancelled_at'        => 'datetime',
    ];

    public function agency()
    {
        return $this->belongsTo(Agency::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function canceller()
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function treasuryMovement()
    {
        return $this->belongsTo(TreasuryMovement::class, 'treasury_movement_id');
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst($this->category);
    }

    public function getPaymentMethodLabelAttribute(): string
    {
        return self::PAYMENT_METHODS[$this->payment_method] ?? ucfirst($this->payment_method);
    }
}
