<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Agency;
use App\Models\AuditLog;
use App\Models\EnterpriseDebt;
use App\Models\EnterpriseDebtPayment;
use App\Models\EnterpriseExpense;
use App\Models\Loan;
use App\Models\StaffPayment;
use App\Models\TreasuryMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminExpenseDebtController extends Controller
{
    /**
     * Tableau de bord unifié : Dépenses, Dettes, Passifs Clients & Journal de Traçabilité
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $tab = $request->get('tab', 'expenses');

        // Agences accessibles
        $agenciesQuery = Agency::where('is_active', true);
        if ($user->role !== 'administrateur_systeme' && $user->role !== 'administrateur_reglementaire') {
            $agenciesQuery->where('id', $user->agency_id);
        }
        $agencies = $agenciesQuery->get();

        // Filtres communs
        $agencyFilter = $request->get('agency_id');
        if ($user->role !== 'administrateur_systeme' && $user->role !== 'administrateur_reglementaire') {
            $agencyFilter = $user->agency_id;
        }
        $dateStart = $request->get('date_start');
        $dateEnd = $request->get('date_end');
        $search = trim((string) $request->get('search', ''));

        // 1. Requête Dépenses
        $expensesQuery = EnterpriseExpense::with(['agency', 'creator', 'canceller', 'treasuryMovement'])
            ->when($agencyFilter, fn($q, $id) => $q->where('agency_id', $id))
            ->when($request->category, fn($q, $c) => $q->where('category', $c))
            ->when($request->expense_status, fn($q, $s) => $q->where('status', $s))
            ->when($dateStart, fn($q, $d) => $q->whereDate('expense_date', '>=', $d))
            ->when($dateEnd, fn($q, $d) => $q->whereDate('expense_date', '<=', $d))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('reference', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%")
                        ->orWhere('beneficiary', 'like', "%{$search}%")
                        ->orWhere('receipt_number', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('expense_date')
            ->orderByDesc('id');

        $expenses = $expensesQuery->paginate(20, ['*'], 'expenses_page')->withQueryString();

        // 2. Requête Dettes de la Microfinance
        $debtsQuery = EnterpriseDebt::with(['agency', 'creator', 'payments.processedBy'])
            ->when($agencyFilter, fn($q, $id) => $q->where('agency_id', $id))
            ->when($request->creditor_type, fn($q, $t) => $q->where('creditor_type', $t))
            ->when($request->debt_status, fn($q, $s) => $q->where('status', $s))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('reference', 'like', "%{$search}%")
                        ->orWhere('creditor_name', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%");
                });
            })
            ->orderByRaw("FIELD(status, 'unpaid', 'partial', 'paid', 'cancelled')")
            ->orderByDesc('incurred_date')
            ->orderByDesc('id');

        $debts = $debtsQuery->paginate(20, ['*'], 'debts_page')->withQueryString();

        // 3. KPIs Financiers & Passifs Globaux
        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();

        $totalExpensesPaid = (float) EnterpriseExpense::where('status', 'paid')
            ->when($agencyFilter, fn($q, $id) => $q->where('agency_id', $id))
            ->when($dateStart, fn($q, $d) => $q->whereDate('expense_date', '>=', $d))
            ->when($dateEnd, fn($q, $d) => $q->whereDate('expense_date', '<=', $d))
            ->sum('amount');

        $expensesThisMonth = (float) EnterpriseExpense::where('status', 'paid')
            ->when($agencyFilter, fn($q, $id) => $q->where('agency_id', $id))
            ->whereBetween('expense_date', [$monthStart, $monthEnd])
            ->sum('amount');

        $payrollThisMonth = (float) StaffPayment::where('status', 'paid')
            ->whereBetween('payment_date', [$monthStart, $monthEnd])
            ->sum('amount');

        $totalExternalDebtRemaining = (float) EnterpriseDebt::whereIn('status', ['unpaid', 'partial'])
            ->when($agencyFilter, fn($q, $id) => $q->where('agency_id', $id))
            ->sum('remaining_amount');

        $totalExternalDebtPaid = (float) EnterpriseDebt::where('status', '!=', 'cancelled')
            ->when($agencyFilter, fn($q, $id) => $q->where('agency_id', $id))
            ->sum('paid_amount');

        $overdueDebtsCount = EnterpriseDebt::whereIn('status', ['unpaid', 'partial'])
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', now()->toDateString())
            ->when($agencyFilter, fn($q, $id) => $q->where('agency_id', $id))
            ->count();

        // Passifs envers les clients (ce que la microfinance doit aux adhérents)
        $clientSavingsLiability = (float) Account::where('account_type', 'savings')
            ->where('status', 'active')
            ->when($agencyFilter, fn($q, $id) => $q->where('agency_id', $id))
            ->sum('balance');

        $clientTontineLiability = (float) Account::where('account_type', 'tontine')
            ->where('status', 'active')
            ->when($agencyFilter, fn($q, $id) => $q->where('agency_id', $id))
            ->sum('balance');

        $totalClientLiabilities = $clientSavingsLiability + $clientTontineLiability;
        $totalMicrofinanceLiabilities = $totalExternalDebtRemaining + $totalClientLiabilities;

        // Actifs liquides & créances (pour mise en perspective)
        $totalVaultBalance = (float) $agencies->sum('vault_balance');
        $totalLoansReceivable = (float) Loan::whereIn('status', ['active', 'disbursed', 'overdue'])
            ->sum('outstanding_principal');

        // Répartition des dépenses par catégorie
        $expensesByCategory = EnterpriseExpense::where('status', 'paid')
            ->when($agencyFilter, fn($q, $id) => $q->where('agency_id', $id))
            ->when($dateStart, fn($q, $d) => $q->whereDate('expense_date', '>=', $d))
            ->when($dateEnd, fn($q, $d) => $q->whereDate('expense_date', '<=', $d))
            ->select('category', DB::raw('SUM(amount) as total_amount'), DB::raw('COUNT(*) as tx_count'))
            ->groupBy('category')
            ->orderByDesc('total_amount')
            ->get();

        // 4. Journal de Traçabilité (Audit Logs liés aux dépenses, dettes, trésorerie, paie)
        $auditLogs = AuditLog::with('user')
            ->whereIn('table_name', ['enterprise_expenses', 'enterprise_debts', 'enterprise_debt_payments', 'treasury_movements', 'staff_payments'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25, ['*'], 'audit_page')
            ->withQueryString();

        return view('admin.expenses_debts.index', compact(
            'tab',
            'agencies',
            'expenses',
            'debts',
            'totalExpensesPaid',
            'expensesThisMonth',
            'payrollThisMonth',
            'totalExternalDebtRemaining',
            'totalExternalDebtPaid',
            'overdueDebtsCount',
            'clientSavingsLiability',
            'clientTontineLiability',
            'totalClientLiabilities',
            'totalMicrofinanceLiabilities',
            'totalVaultBalance',
            'totalLoansReceivable',
            'expensesByCategory',
            'auditLogs'
        ));
    }

    /**
     * Enregistrer une nouvelle dépense d'entreprise avec traçabilité complète
     */
    public function storeExpense(Request $request)
    {
        $request->validate([
            'agency_id'           => 'nullable|exists:agencies,id',
            'category'            => 'required|string|in:' . implode(',', array_keys(EnterpriseExpense::CATEGORIES)),
            'title'               => 'required|string|max:255',
            'description'         => 'nullable|string|max:2000',
            'amount'              => 'required|numeric|min:1',
            'expense_date'        => 'required|date',
            'payment_method'      => 'required|string|in:' . implode(',', array_keys(EnterpriseExpense::PAYMENT_METHODS)),
            'beneficiary'         => 'nullable|string|max:255',
            'receipt_number'      => 'nullable|string|max:100',
            'deduct_from_vault'   => 'nullable|boolean',
        ]);

        try {
            DB::beginTransaction();

            $user = Auth::user();
            $amount = (float) $request->amount;
            $deductFromVault = $request->boolean('deduct_from_vault') || $request->payment_method === 'treasury_vault';
            $treasuryMovementId = null;

            if ($deductFromVault) {
                if (!$request->agency_id) {
                    throw new \Exception("Veuillez sélectionner une agence pour déduire la dépense du coffre-fort.");
                }
                $agency = Agency::lockForUpdate()->findOrFail($request->agency_id);
                $balanceBefore = (float) $agency->vault_balance;

                if ($balanceBefore < $amount) {
                    throw new \Exception("Fonds insuffisants dans le coffre de {$agency->name} (Solde : " . number_format($balanceBefore, 0, ',', ' ') . " XOF).");
                }

                $agency->decrement('vault_balance', $amount);
                $agency->refresh();

                $movement = TreasuryMovement::create([
                    'agency_id'      => $agency->id,
                    'processed_by'   => $user->id,
                    'type'           => 'debit',
                    'amount'         => $amount,
                    'balance_before' => $balanceBefore,
                    'balance_after'  => (float) $agency->vault_balance,
                    'reference'      => 'TRES-DEP-' . date('YmdHis') . '-' . rand(100, 999),
                    'motive'         => "Dépense Entreprise : {$request->title}",
                    'notes'          => $request->description,
                ]);
                $treasuryMovementId = $movement->id;
            }

            $reference = 'DEP-' . date('Ym') . '-' . strtoupper(Str::random(5));

            $expense = EnterpriseExpense::create([
                'reference'            => $reference,
                'agency_id'            => $request->agency_id,
                'category'             => $request->category,
                'title'                => $request->title,
                'description'          => $request->description,
                'amount'               => $amount,
                'expense_date'         => $request->expense_date,
                'payment_method'       => $request->payment_method,
                'beneficiary'          => $request->beneficiary,
                'receipt_number'       => $request->receipt_number,
                'deducted_from_vault'  => $deductFromVault,
                'treasury_movement_id' => $treasuryMovementId,
                'status'               => 'paid',
                'created_by'           => $user->id,
            ]);

            $this->recordAudit(
                'create_enterprise_expense',
                'enterprise_expenses',
                $expense->id,
                null,
                $expense->toArray(),
                "Enregistrement dépense {$expense->reference} ({$expense->title}) : " . number_format($amount, 0, ',', ' ') . " XOF"
            );

            DB::commit();

            return redirect()->route('admin.expenses-debts.index', ['tab' => 'expenses'])
                ->with('success', "Dépense {$expense->reference} de " . number_format($amount, 0, ',', ' ') . " XOF enregistrée et tracée.");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Annuler une dépense et recréditer le coffre-fort si nécessaire
     */
    public function cancelExpense(Request $request, EnterpriseExpense $expense)
    {
        $request->validate([
            'cancellation_reason' => 'required|string|max:500',
        ]);

        if ($expense->status === 'cancelled') {
            return back()->with('error', 'Cette dépense est déjà annulée.');
        }

        try {
            DB::beginTransaction();

            $user = Auth::user();
            $oldValues = $expense->toArray();

            if ($expense->deducted_from_vault && $expense->agency_id) {
                $agency = Agency::lockForUpdate()->find($expense->agency_id);
                if ($agency) {
                    $balanceBefore = (float) $agency->vault_balance;
                    $agency->increment('vault_balance', (float) $expense->amount);
                    $agency->refresh();

                    TreasuryMovement::create([
                        'agency_id'      => $agency->id,
                        'processed_by'   => $user->id,
                        'type'           => 'credit',
                        'amount'         => (float) $expense->amount,
                        'balance_before' => $balanceBefore,
                        'balance_after'  => (float) $agency->vault_balance,
                        'reference'      => 'TRES-ANN-' . date('YmdHis') . '-' . rand(100, 999),
                        'motive'         => "Annulation Dépense {$expense->reference}",
                        'notes'          => $request->cancellation_reason,
                    ]);
                }
            }

            $expense->update([
                'status'              => 'cancelled',
                'cancellation_reason' => $request->cancellation_reason,
                'cancelled_by'        => $user->id,
                'cancelled_at'        => now(),
            ]);

            $this->recordAudit(
                'cancel_enterprise_expense',
                'enterprise_expenses',
                $expense->id,
                $oldValues,
                $expense->fresh()->toArray(),
                "Annulation dépense {$expense->reference} : {$request->cancellation_reason}"
            );

            DB::commit();

            return redirect()->route('admin.expenses-debts.index', ['tab' => 'expenses'])
                ->with('success', "Dépense {$expense->reference} annulée avec traçabilité complète.");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Enregistrer une nouvelle dette de la microfinance
     */
    public function storeDebt(Request $request)
    {
        $request->validate([
            'agency_id'        => 'nullable|exists:agencies,id',
            'creditor_name'    => 'required|string|max:255',
            'creditor_phone'   => 'nullable|string|max:40',
            'creditor_type'    => 'required|string|in:' . implode(',', array_keys(EnterpriseDebt::CREDITOR_TYPES)),
            'title'            => 'required|string|max:255',
            'description'      => 'nullable|string|max:2000',
            'principal_amount' => 'required|numeric|min:1',
            'interest_amount'  => 'nullable|numeric|min:0',
            'incurred_date'    => 'required|date',
            'due_date'         => 'nullable|date|after_or_equal:incurred_date',
        ]);

        try {
            DB::beginTransaction();

            $user = Auth::user();
            $principal = (float) $request->principal_amount;
            $interest = (float) ($request->interest_amount ?? 0);
            $total = $principal + $interest;
            $reference = 'DET-' . date('Ym') . '-' . strtoupper(Str::random(5));

            $debt = EnterpriseDebt::create([
                'reference'        => $reference,
                'agency_id'        => $request->agency_id,
                'creditor_name'    => $request->creditor_name,
                'creditor_phone'   => $request->creditor_phone,
                'creditor_type'    => $request->creditor_type,
                'title'            => $request->title,
                'description'      => $request->description,
                'principal_amount' => $principal,
                'interest_amount'  => $interest,
                'total_amount'     => $total,
                'paid_amount'      => 0,
                'remaining_amount' => $total,
                'incurred_date'    => $request->incurred_date,
                'due_date'         => $request->due_date,
                'status'           => 'unpaid',
                'created_by'       => $user->id,
            ]);

            $this->recordAudit(
                'create_enterprise_debt',
                'enterprise_debts',
                $debt->id,
                null,
                $debt->toArray(),
                "Enregistrement dette {$debt->reference} envers {$debt->creditor_name} : " . number_format($total, 0, ',', ' ') . " XOF"
            );

            DB::commit();

            return redirect()->route('admin.expenses-debts.index', ['tab' => 'debts'])
                ->with('success', "Dette {$debt->reference} enregistrée avec succès (" . number_format($total, 0, ',', ' ') . " XOF).");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Enregistrer un remboursement (partiel ou total) sur une dette
     */
    public function storeDebtPayment(Request $request, EnterpriseDebt $debt)
    {
        $request->validate([
            'amount'            => 'required|numeric|min:1',
            'payment_date'      => 'required|date',
            'payment_method'    => 'required|string|in:' . implode(',', array_keys(EnterpriseExpense::PAYMENT_METHODS)),
            'agency_id'         => 'nullable|exists:agencies,id',
            'deduct_from_vault' => 'nullable|boolean',
            'notes'             => 'nullable|string|max:1000',
        ]);

        try {
            DB::beginTransaction();

            $debt = EnterpriseDebt::lockForUpdate()->findOrFail($debt->id);
            if ($debt->status === 'paid' || $debt->status === 'cancelled') {
                throw new \Exception("Cette dette est déjà soldée ou annulée.");
            }

            $amount = (float) $request->amount;
            if ($amount > (float) $debt->remaining_amount) {
                throw new \Exception("Le montant saisi (" . number_format($amount, 0, ',', ' ') . " XOF) dépasse le reste dû (" . number_format($debt->remaining_amount, 0, ',', ' ') . " XOF).");
            }

            $user = Auth::user();
            $deductFromVault = $request->boolean('deduct_from_vault') || $request->payment_method === 'treasury_vault';
            $treasuryMovementId = null;

            if ($deductFromVault) {
                $agencyId = $request->agency_id ?? $debt->agency_id;
                if (!$agencyId) {
                    throw new \Exception("Veuillez sélectionner une agence pour déduire le remboursement du coffre-fort.");
                }
                $agency = Agency::lockForUpdate()->findOrFail($agencyId);
                $balanceBefore = (float) $agency->vault_balance;

                if ($balanceBefore < $amount) {
                    throw new \Exception("Fonds insuffisants dans le coffre de {$agency->name} (Solde : " . number_format($balanceBefore, 0, ',', ' ') . " XOF).");
                }

                $agency->decrement('vault_balance', $amount);
                $agency->refresh();

                $movement = TreasuryMovement::create([
                    'agency_id'      => $agency->id,
                    'processed_by'   => $user->id,
                    'type'           => 'debit',
                    'amount'         => $amount,
                    'balance_before' => $balanceBefore,
                    'balance_after'  => (float) $agency->vault_balance,
                    'reference'      => 'TRES-REMB-' . date('YmdHis') . '-' . rand(100, 999),
                    'motive'         => "Remboursement Dette {$debt->reference} ({$debt->creditor_name})",
                    'notes'          => $request->notes,
                ]);
                $treasuryMovementId = $movement->id;
            }

            $paymentRef = 'REMB-' . date('Ym') . '-' . strtoupper(Str::random(5));
            $payment = EnterpriseDebtPayment::create([
                'debt_id'              => $debt->id,
                'reference'            => $paymentRef,
                'amount'               => $amount,
                'payment_date'         => $request->payment_date,
                'payment_method'       => $request->payment_method,
                'deducted_from_vault'  => $deductFromVault,
                'treasury_movement_id' => $treasuryMovementId,
                'notes'                => $request->notes,
                'processed_by'         => $user->id,
            ]);

            $oldValues = $debt->toArray();
            $newPaid = (float) $debt->paid_amount + $amount;
            $newRemaining = max(0, (float) $debt->total_amount - $newPaid);
            $newStatus = $newRemaining <= 0 ? 'paid' : 'partial';

            $debt->update([
                'paid_amount'      => $newPaid,
                'remaining_amount' => $newRemaining,
                'status'           => $newStatus,
            ]);

            $this->recordAudit(
                'pay_enterprise_debt',
                'enterprise_debt_payments',
                $payment->id,
                $oldValues,
                $debt->fresh()->toArray(),
                "Remboursement {$payment->reference} de " . number_format($amount, 0, ',', ' ') . " XOF sur la dette {$debt->reference} ({$debt->creditor_name})"
            );

            DB::commit();

            return redirect()->route('admin.expenses-debts.index', ['tab' => 'debts'])
                ->with('success', "Remboursement de " . number_format($amount, 0, ',', ' ') . " XOF enregistré sur {$debt->reference}. Reste dû : " . number_format($newRemaining, 0, ',', ' ') . " XOF.");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Annuler une dette sans remboursements
     */
    public function cancelDebt(EnterpriseDebt $debt)
    {
        if ((float) $debt->paid_amount > 0) {
            return back()->with('error', "Impossible d'annuler une dette ayant déjà reçu des remboursements.");
        }

        $oldValues = $debt->toArray();
        $debt->update(['status' => 'cancelled', 'remaining_amount' => 0]);

        $this->recordAudit(
            'cancel_enterprise_debt',
            'enterprise_debts',
            $debt->id,
            $oldValues,
            $debt->fresh()->toArray(),
            "Annulation dette {$debt->reference} ({$debt->creditor_name})"
        );

        return redirect()->route('admin.expenses-debts.index', ['tab' => 'debts'])
            ->with('success', "Dette {$debt->reference} annulée.");
    }

    /**
     * Helper centralisé de traçabilité dans audit_logs
     */
    private function recordAudit(string $action, string $tableName, int $recordId, ?array $oldValues, ?array $newValues, string $description): void
    {
        try {
            AuditLog::create([
                'user_id'         => Auth::id(),
                'action'          => $action,
                'table_name'      => $tableName,
                'record_id'       => $recordId,
                'old_values'      => $oldValues,
                'new_values'      => $newValues,
                'ip_address'      => request()->ip(),
                'user_agent'      => request()->userAgent(),
                'additional_data' => ['description' => $description],
            ]);
        } catch (\Throwable $e) {
            // Ne jamais bloquer une écriture métier si la table audit_logs a une contrainte
        }
    }
}
