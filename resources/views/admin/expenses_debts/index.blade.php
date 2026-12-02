@extends('layouts.app_admin')

@section('title', 'Dépenses, Dettes & Traçabilité Entreprise')
@section('page-title', 'Dépenses & Dettes de la Microfinance')

@section('content')
<div class="space-y-8">

    {{-- En-tête --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div>
            <h2 class="text-2xl font-black text-slate-900 tracking-tight uppercase">Dépenses, Dettes & Passifs</h2>
            <p class="text-slate-500 text-[10px] font-black uppercase tracking-widest mt-1">
                Suivi intégral des charges d'exploitation, dettes créanciers, dépôts clients dus & traçabilité d'audit
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <button onclick="openExpenseModal()" class="px-5 py-3 bg-rose-600 text-white rounded-xl text-[10px] font-black uppercase tracking-widest hover:bg-rose-700 transition shadow-lg flex items-center gap-2">
                <i class="fas fa-plus-circle"></i> Enregistrer une Dépense
            </button>
            <button onclick="openDebtModal()" class="px-5 py-3 bg-amber-600 text-white rounded-xl text-[10px] font-black uppercase tracking-widest hover:bg-amber-700 transition shadow-lg flex items-center gap-2">
                <i class="fas fa-file-contract"></i> Déclarer une Dette
            </button>
        </div>
    </div>

    {{-- Alertes --}}
    @if(session('success'))
        <div class="flex items-center gap-3 p-4 bg-emerald-50 border border-emerald-200 rounded-xl text-emerald-800 text-xs font-bold">
            <i class="fas fa-check-circle text-emerald-500 text-base"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="flex items-center gap-3 p-4 bg-rose-50 border border-rose-200 rounded-xl text-rose-800 text-xs font-bold">
            <i class="fas fa-exclamation-circle text-rose-500 text-base"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif
    @if($errors->any())
        <div class="p-4 bg-rose-50 border border-rose-200 rounded-xl text-rose-800 text-xs font-bold">
            <ul class="list-disc pl-5 space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Cartes KPI Globales --}}
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-6">
        {{-- KPI 1 : Dépenses de l'Entreprise --}}
        <div class="bank-card p-6 border-l-4 border-rose-500">
            <div class="flex items-start justify-between mb-3">
                <div>
                    <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Dépenses Enregistrées</p>
                    <p class="text-2xl font-black text-rose-600 font-numeric mt-1">
                        {{ number_format($totalExpensesPaid, 0, ',', ' ') }} <span class="text-xs font-bold text-slate-400">XOF</span>
                    </p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-rose-50 border border-rose-100 flex items-center justify-center text-rose-600">
                    <i class="fas fa-receipt"></i>
                </div>
            </div>
            <div class="flex items-center justify-between text-[10px] font-bold text-slate-500 pt-2 border-t border-slate-100">
                <span>Ce mois : {{ number_format($expensesThisMonth, 0, ',', ' ') }} F</span>
                <span>Paie : {{ number_format($payrollThisMonth, 0, ',', ' ') }} F</span>
            </div>
        </div>

        {{-- KPI 2 : Dettes Externes de la Microfinance --}}
        <div class="bank-card p-6 border-l-4 border-amber-500">
            <div class="flex items-start justify-between mb-3">
                <div>
                    <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Dettes Externes Restantes</p>
                    <p class="text-2xl font-black text-amber-600 font-numeric mt-1">
                        {{ number_format($totalExternalDebtRemaining, 0, ',', ' ') }} <span class="text-xs font-bold text-slate-400">XOF</span>
                    </p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-amber-50 border border-amber-100 flex items-center justify-center text-amber-600">
                    <i class="fas fa-scale-unbalanced"></i>
                </div>
            </div>
            <div class="flex items-center justify-between text-[10px] font-bold text-slate-500 pt-2 border-t border-slate-100">
                <span>Déjà remboursé : {{ number_format($totalExternalDebtPaid, 0, ',', ' ') }} F</span>
                @if($overdueDebtsCount > 0)
                    <span class="text-rose-600">{{ $overdueDebtsCount }} en retard</span>
                @else
                    <span class="text-emerald-600">Aucune en retard</span>
                @endif
            </div>
        </div>

        {{-- KPI 3 : Passifs Clients (Épargne + Tontine dus aux clients) --}}
        <div class="bank-card p-6 border-l-4 border-indigo-500">
            <div class="flex items-start justify-between mb-3">
                <div>
                    <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Dû aux Clients (Passifs)</p>
                    <p class="text-2xl font-black text-indigo-700 font-numeric mt-1">
                        {{ number_format($totalClientLiabilities, 0, ',', ' ') }} <span class="text-xs font-bold text-slate-400">XOF</span>
                    </p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-indigo-50 border border-indigo-100 flex items-center justify-center text-indigo-600">
                    <i class="fas fa-users-between-lines"></i>
                </div>
            </div>
            <div class="flex items-center justify-between text-[10px] font-bold text-slate-500 pt-2 border-t border-slate-100">
                <span>Épargne : {{ number_format($clientSavingsLiability, 0, ',', ' ') }} F</span>
                <span>Tontine : {{ number_format($clientTontineLiability, 0, ',', ' ') }} F</span>
            </div>
        </div>

        {{-- KPI 4 : Engagement Total vs Trésorerie & Créances --}}
        <div class="bank-card p-6 border-l-4 border-slate-800">
            <div class="flex items-start justify-between mb-3">
                <div>
                    <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Passif Total Microfinance</p>
                    <p class="text-2xl font-black text-slate-900 font-numeric mt-1">
                        {{ number_format($totalMicrofinanceLiabilities, 0, ',', ' ') }} <span class="text-xs font-bold text-slate-400">XOF</span>
                    </p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-slate-100 border border-slate-200 flex items-center justify-center text-slate-700">
                    <i class="fas fa-landmark"></i>
                </div>
            </div>
            <div class="flex items-center justify-between text-[10px] font-bold text-slate-500 pt-2 border-t border-slate-100">
                <span>Coffres : {{ number_format($totalVaultBalance, 0, ',', ' ') }} F</span>
                <span>Prêts à recouvrer : {{ number_format($totalLoansReceivable, 0, ',', ' ') }} F</span>
            </div>
        </div>
    </div>

    {{-- Filtres de recherche --}}
    <form method="GET" action="{{ route('admin.expenses-debts.index') }}" class="bank-card p-5">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <div class="grid grid-cols-1 md:grid-cols-6 gap-4 items-end">
            <div class="md:col-span-2">
                <label class="block text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1.5">Recherche (Réf, Libellé, Bénéficiaire, Créancier)</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Ex: Loyer, DEP-, Fournisseur..."
                       class="w-full px-3.5 py-2.5 text-xs font-bold bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-slate-900">
            </div>
            <div>
                <label class="block text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1.5">Agence</label>
                <select name="agency_id" class="w-full px-3 py-2.5 text-xs font-bold bg-slate-50 border border-slate-200 rounded-xl">
                    <option value="">Toutes les agences</option>
                    @foreach($agencies as $agency)
                        <option value="{{ $agency->id }}" {{ request('agency_id') == $agency->id ? 'selected' : '' }}>{{ $agency->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1.5">Du</label>
                <input type="date" name="date_start" value="{{ request('date_start') }}" class="w-full px-3 py-2.5 text-xs font-bold bg-slate-50 border border-slate-200 rounded-xl">
            </div>
            <div>
                <label class="block text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1.5">Au</label>
                <input type="date" name="date_end" value="{{ request('date_end') }}" class="w-full px-3 py-2.5 text-xs font-bold bg-slate-50 border border-slate-200 rounded-xl">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 px-4 py-2.5 bg-slate-900 text-white rounded-xl text-[10px] font-black uppercase tracking-widest hover:bg-slate-800 transition">
                    <i class="fas fa-filter mr-1"></i> Filtrer
                </button>
                <a href="{{ route('admin.expenses-debts.index', ['tab' => $tab]) }}" class="px-3 py-2.5 bg-slate-100 text-slate-600 rounded-xl text-[10px] font-black uppercase hover:bg-slate-200 transition">
                    <i class="fas fa-rotate-left"></i>
                </a>
            </div>
        </div>
    </form>

    {{-- Onglets de navigation --}}
    <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-3">
        <a href="{{ route('admin.expenses-debts.index', array_merge(request()->except('tab'), ['tab' => 'expenses'])) }}"
           class="px-5 py-2.5 rounded-xl text-[10px] font-black uppercase tracking-widest transition {{ $tab === 'expenses' ? 'bg-slate-900 text-white shadow' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
            <i class="fas fa-receipt mr-1.5 text-rose-400"></i> Dépenses de l'Entreprise ({{ $expenses->total() }})
        </a>
        <a href="{{ route('admin.expenses-debts.index', array_merge(request()->except('tab'), ['tab' => 'debts'])) }}"
           class="px-5 py-2.5 rounded-xl text-[10px] font-black uppercase tracking-widest transition {{ $tab === 'debts' ? 'bg-slate-900 text-white shadow' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
            <i class="fas fa-file-invoice-dollar mr-1.5 text-amber-400"></i> Dettes & Créanciers ({{ $debts->total() }})
        </a>
        <a href="{{ route('admin.expenses-debts.index', array_merge(request()->except('tab'), ['tab' => 'liabilities'])) }}"
           class="px-5 py-2.5 rounded-xl text-[10px] font-black uppercase tracking-widest transition {{ $tab === 'liabilities' ? 'bg-slate-900 text-white shadow' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
            <i class="fas fa-balance-scale mr-1.5 text-indigo-400"></i> Situation Globale & Passifs
        </a>
        <a href="{{ route('admin.expenses-debts.index', array_merge(request()->except('tab'), ['tab' => 'audit'])) }}"
           class="px-5 py-2.5 rounded-xl text-[10px] font-black uppercase tracking-widest transition {{ $tab === 'audit' ? 'bg-slate-900 text-white shadow' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
            <i class="fas fa-shield-halved mr-1.5 text-emerald-400"></i> Journal de Traçabilité ({{ $auditLogs->total() }})
        </a>
    </div>

    {{-- CONTENU ONGLET 1 : DÉPENSES --}}
    @if($tab === 'expenses')
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
            {{-- Tableau des Dépenses --}}
            <div class="lg:col-span-3 bank-card overflow-hidden">
                <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="text-xs font-black text-slate-900 uppercase tracking-widest">Registre des Dépenses d'Exploitation</h3>
                    <span class="text-[10px] font-bold text-slate-400">{{ $expenses->total() }} écriture(s)</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-100 text-[9px] font-black text-slate-400 uppercase tracking-widest">
                                <th class="py-3.5 px-4">Date & Référence</th>
                                <th class="py-3.5 px-4">Catégorie & Libellé</th>
                                <th class="py-3.5 px-4">Bénéficiaire / Agence</th>
                                <th class="py-3.5 px-4">Mode & Coffre</th>
                                <th class="py-3.5 px-4 text-right">Montant</th>
                                <th class="py-3.5 px-4 text-center">Statut / Trace</th>
                                <th class="py-3.5 px-4 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                            @forelse($expenses as $expense)
                                <tr class="hover:bg-slate-50/70 transition {{ $expense->status === 'cancelled' ? 'opacity-60' : '' }}">
                                    <td class="py-3.5 px-4">
                                        <p class="font-black text-slate-800">{{ $expense->expense_date->format('d/m/Y') }}</p>
                                        <p class="text-[10px] font-mono text-slate-400">{{ $expense->reference }}</p>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <span class="inline-block px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 text-[9px] font-black uppercase mb-1">
                                            {{ $expense->category_label }}
                                        </span>
                                        <p class="font-bold text-slate-900">{{ $expense->title }}</p>
                                        @if($expense->description)
                                            <p class="text-[10px] text-slate-500 truncate max-w-xs" title="{{ $expense->description }}">{{ $expense->description }}</p>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <p class="font-bold text-slate-800">{{ $expense->beneficiary ?? '—' }}</p>
                                        <p class="text-[10px] text-slate-400">{{ $expense->agency?->name ?? 'Siège / Global' }}</p>
                                        @if($expense->receipt_number)
                                            <p class="text-[9px] font-mono text-indigo-600">Facture: {{ $expense->receipt_number }}</p>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <p class="font-bold text-slate-700 text-[11px]">{{ $expense->payment_method_label }}</p>
                                        @if($expense->deducted_from_vault)
                                            <span class="inline-flex items-center gap-1 text-[9px] font-black text-amber-700 bg-amber-50 px-2 py-0.5 rounded-full mt-0.5">
                                                <i class="fas fa-vault"></i> Déduit Coffre
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-right font-black font-numeric {{ $expense->status === 'cancelled' ? 'line-through text-slate-400' : 'text-rose-600' }}">
                                        -{{ number_format($expense->amount, 0, ',', ' ') }} XOF
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        @if($expense->status === 'paid')
                                            <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 text-[9px] font-black uppercase">Payée</span>
                                        @elseif($expense->status === 'cancelled')
                                            <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-600 text-[9px] font-black uppercase" title="{{ $expense->cancellation_reason }}">Annulée</span>
                                        @else
                                            <span class="px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 text-[9px] font-black uppercase">En attente</span>
                                        @endif
                                        <p class="text-[9px] text-slate-400 mt-1">Par {{ $expense->creator?->full_name ?? 'Admin' }}</p>
                                    </td>
                                    <td class="py-3.5 px-4 text-right">
                                        @if($expense->status !== 'cancelled')
                                            <button onclick="openCancelExpenseModal({{ $expense->id }}, '{{ $expense->reference }}')"
                                                    class="px-2.5 py-1.5 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 text-[10px] font-black uppercase transition"
                                                    title="Annuler cette dépense">
                                                <i class="fas fa-ban"></i>
                                            </button>
                                        @else
                                            <span class="text-[9px] text-slate-400 italic">Clos</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-12 text-center text-slate-400 text-xs font-bold">
                                        <i class="fas fa-receipt text-3xl mb-2 block text-slate-200"></i>
                                        Aucune dépense enregistrée pour ces critères.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($expenses->hasPages())
                    <div class="p-4 border-t border-slate-100">
                        {{ $expenses->links() }}
                    </div>
                @endif
            </div>

            {{-- Répartition par Catégorie --}}
            <div class="bank-card p-5 h-fit">
                <h3 class="text-xs font-black text-slate-900 uppercase tracking-widest mb-4 pb-3 border-b border-slate-100">
                    Répartition par Catégorie
                </h3>
                <div class="space-y-3">
                    @forelse($expensesByCategory as $cat)
                        @php
                            $pct = $totalExpensesPaid > 0 ? round(($cat->total_amount / $totalExpensesPaid) * 100, 1) : 0;
                        @endphp
                        <div>
                            <div class="flex justify-between text-[11px] font-bold mb-1">
                                <span class="text-slate-700">{{ \App\Models\EnterpriseExpense::CATEGORIES[$cat->category] ?? $cat->category }}</span>
                                <span class="text-slate-900 font-numeric">{{ number_format($cat->total_amount, 0, ',', ' ') }} F</span>
                            </div>
                            <div class="w-full bg-slate-100 rounded-full h-1.5 overflow-hidden">
                                <div class="bg-rose-500 h-full rounded-full" style="width: {{ min($pct, 100) }}%"></div>
                            </div>
                            <p class="text-[9px] text-slate-400 font-bold mt-0.5">{{ $cat->tx_count }} opération(s) • {{ $pct }}%</p>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400 italic">Aucune donnée disponible.</p>
                    @endforelse
                </div>
            </div>
        </div>
    @endif

    {{-- CONTENU ONGLET 2 : DETTES & CRÉANCIERS --}}
    @if($tab === 'debts')
        <div class="bank-card overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-xs font-black text-slate-900 uppercase tracking-widest">Dettes Contractées par la Microfinance</h3>
                <span class="text-[10px] font-bold text-slate-400">{{ $debts->total() }} dossier(s)</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-100 text-[9px] font-black text-slate-400 uppercase tracking-widest">
                            <th class="py-3.5 px-4">Référence & Date</th>
                            <th class="py-3.5 px-4">Créancier & Motif</th>
                            <th class="py-3.5 px-4 text-right">Total Dû</th>
                            <th class="py-3.5 px-4 text-right">Déjà Payé</th>
                            <th class="py-3.5 px-4 text-right">Reste à Payer</th>
                            <th class="py-3.5 px-4 text-center">Échéance & Statut</th>
                            <th class="py-3.5 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @forelse($debts as $debt)
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="py-3.5 px-4">
                                    <p class="font-mono font-black text-slate-900">{{ $debt->reference }}</p>
                                    <p class="text-[10px] text-slate-400">Contractée le {{ $debt->incurred_date->format('d/m/Y') }}</p>
                                    <p class="text-[9px] text-slate-400">Par {{ $debt->creator?->full_name ?? 'Admin' }}</p>
                                </td>
                                <td class="py-3.5 px-4">
                                    <span class="inline-block px-2 py-0.5 rounded-md bg-amber-50 text-amber-800 text-[9px] font-black uppercase mb-1">
                                        {{ $debt->creditor_type_label }}
                                    </span>
                                    <p class="font-black text-slate-900">{{ $debt->creditor_name }}
                                        @if($debt->creditor_phone)
                                            <span class="text-[10px] font-normal text-slate-400">({{ $debt->creditor_phone }})</span>
                                        @endif
                                    </p>
                                    <p class="font-bold text-slate-700">{{ $debt->title }}</p>
                                    @if($debt->description)
                                        <p class="text-[10px] text-slate-500 max-w-xs">{{ $debt->description }}</p>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-right font-numeric">
                                    <p class="font-black text-slate-900">{{ number_format($debt->total_amount, 0, ',', ' ') }} XOF</p>
                                    @if($debt->interest_amount > 0)
                                        <p class="text-[9px] text-slate-400">dont {{ number_format($debt->interest_amount, 0, ',', ' ') }} F d'intérêts</p>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-right font-numeric font-bold text-emerald-600">
                                    {{ number_format($debt->paid_amount, 0, ',', ' ') }} XOF
                                    <div class="w-20 ml-auto bg-slate-100 rounded-full h-1.5 mt-1 overflow-hidden">
                                        <div class="bg-emerald-500 h-full" style="width: {{ $debt->progress_percent }}%"></div>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4 text-right font-numeric font-black {{ $debt->remaining_amount > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                                    {{ number_format($debt->remaining_amount, 0, ',', ' ') }} XOF
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    @if($debt->status === 'paid')
                                        <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 text-[9px] font-black uppercase">Soldée</span>
                                    @elseif($debt->status === 'partial')
                                        <span class="px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 text-[9px] font-black uppercase">Partielle</span>
                                    @elseif($debt->status === 'cancelled')
                                        <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-500 text-[9px] font-black uppercase">Annulée</span>
                                    @else
                                        <span class="px-2.5 py-1 rounded-full bg-rose-50 text-rose-700 text-[9px] font-black uppercase">Impayée</span>
                                    @endif

                                    @if($debt->due_date)
                                        <p class="text-[9px] font-bold mt-1 {{ $debt->is_overdue ? 'text-rose-600' : 'text-slate-400' }}">
                                            Échéance : {{ $debt->due_date->format('d/m/Y') }}
                                            @if($debt->is_overdue) (En retard) @endif
                                        </p>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-right space-x-1">
                                    @if(in_array($debt->status, ['unpaid', 'partial']))
                                        <button onclick="openPayDebtModal({{ $debt->id }}, '{{ $debt->reference }}', '{{ addslashes($debt->creditor_name) }}', {{ (float)$debt->remaining_amount }}, {{ $debt->agency_id ?? 'null' }})"
                                                class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white hover:bg-emerald-700 text-[10px] font-black uppercase transition">
                                            <i class="fas fa-money-bill-wave mr-1"></i> Payer
                                        </button>
                                    @endif
                                    @if((float)$debt->paid_amount <= 0 && $debt->status !== 'cancelled')
                                        <form method="POST" action="{{ route('admin.expenses-debts.debts.cancel', $debt) }}" class="inline" onsubmit="return confirm('Confirmer l\'annulation de cette dette ?')">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-slate-100 text-slate-600 hover:bg-rose-50 hover:text-rose-600 text-[10px] font-black uppercase transition">
                                                <i class="fas fa-ban"></i>
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                            @if($debt->payments->isNotEmpty())
                                <tr class="bg-slate-50/50">
                                    <td colspan="7" class="px-6 py-2.5">
                                        <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1.5">
                                            Historique des remboursements ({{ $debt->payments->count() }}) :
                                        </p>
                                        <div class="flex flex-wrap gap-2">
                                            @foreach($debt->payments as $pay)
                                                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-lg bg-white border border-slate-200 text-[10px] font-bold text-slate-700">
                                                    <span class="font-mono text-emerald-700">{{ $pay->reference }}</span>
                                                    <span>• {{ $pay->payment_date->format('d/m/Y') }}</span>
                                                    <span class="font-black text-slate-900">{{ number_format($pay->amount, 0, ',', ' ') }} XOF</span>
                                                    <span class="text-slate-400">({{ $pay->payment_method_label }} • {{ $pay->processedBy?->full_name }})</span>
                                                </span>
                                            @endforeach
                                        </div>
                                    </td>
                                </tr>
                            @endif
                        @empty
                            <tr>
                                <td colspan="7" class="py-12 text-center text-slate-400 text-xs font-bold">
                                    <i class="fas fa-file-contract text-3xl mb-2 block text-slate-200"></i>
                                    Aucune dette enregistrée pour le moment.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($debts->hasPages())
                <div class="p-4 border-t border-slate-100">
                    {{ $debts->links() }}
                </div>
            @endif
        </div>
    @endif

    {{-- CONTENU ONGLET 3 : PASSIFS CLIENTS & BILAN GLOBAL --}}
    @if($tab === 'liabilities')
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bank-card p-6">
                <h3 class="text-xs font-black text-slate-900 uppercase tracking-widest mb-4 pb-3 border-b border-slate-100">
                    Ce que la Microfinance Doit (Passifs)
                </h3>
                <div class="space-y-4 text-xs">
                    <div class="flex justify-between items-center p-4 rounded-xl bg-indigo-50/70 border border-indigo-100">
                        <div>
                            <p class="font-black text-indigo-900">Dépôts Épargne des Clients</p>
                            <p class="text-[10px] text-indigo-600">Somme disponible sur les comptes épargne actifs</p>
                        </div>
                        <p class="text-lg font-black text-indigo-900 font-numeric">{{ number_format($clientSavingsLiability, 0, ',', ' ') }} XOF</p>
                    </div>
                    <div class="flex justify-between items-center p-4 rounded-xl bg-purple-50/70 border border-purple-100">
                        <div>
                            <p class="font-black text-purple-900">Cotisations Tontine des Clients</p>
                            <p class="text-[10px] text-purple-600">Fonds tontines collectés à restituer aux adhérents</p>
                        </div>
                        <p class="text-lg font-black text-purple-900 font-numeric">{{ number_format($clientTontineLiability, 0, ',', ' ') }} XOF</p>
                    </div>
                    <div class="flex justify-between items-center p-4 rounded-xl bg-amber-50/70 border border-amber-100">
                        <div>
                            <p class="font-black text-amber-900">Dettes Externes (Fournisseurs, Banques, Partenaires)</p>
                            <p class="text-[10px] text-amber-700">Reste à rembourser sur les dettes déclarées</p>
                        </div>
                        <p class="text-lg font-black text-amber-900 font-numeric">{{ number_format($totalExternalDebtRemaining, 0, ',', ' ') }} XOF</p>
                    </div>
                    <div class="flex justify-between items-center p-4 rounded-xl bg-slate-900 text-white">
                        <p class="font-black uppercase tracking-widest text-[11px]">Total des Engagements (Passif Global)</p>
                        <p class="text-xl font-black font-numeric">{{ number_format($totalMicrofinanceLiabilities, 0, ',', ' ') }} XOF</p>
                    </div>
                </div>
            </div>

            <div class="bank-card p-6">
                <h3 class="text-xs font-black text-slate-900 uppercase tracking-widest mb-4 pb-3 border-b border-slate-100">
                    Couverture & Ressources Disponibles (Actifs)
                </h3>
                <div class="space-y-4 text-xs">
                    <div class="flex justify-between items-center p-4 rounded-xl bg-emerald-50/70 border border-emerald-100">
                        <div>
                            <p class="font-black text-emerald-900">Liquidités dans les Coffres-forts</p>
                            <p class="text-[10px] text-emerald-700">Solde cumulé des coffres d'agences</p>
                        </div>
                        <p class="text-lg font-black text-emerald-900 font-numeric">{{ number_format($totalVaultBalance, 0, ',', ' ') }} XOF</p>
                    </div>
                    <div class="flex justify-between items-center p-4 rounded-xl bg-blue-50/70 border border-blue-100">
                        <div>
                            <p class="font-black text-blue-900">Créances Prêts Clients (Capital Restant Dû)</p>
                            <p class="text-[10px] text-blue-700">Montants prêtés que les clients doivent rembourser</p>
                        </div>
                        <p class="text-lg font-black text-blue-900 font-numeric">{{ number_format($totalLoansReceivable, 0, ',', ' ') }} XOF</p>
                    </div>
                    <div class="flex justify-between items-center p-4 rounded-xl bg-rose-50/70 border border-rose-100">
                        <div>
                            <p class="font-black text-rose-900">Charges / Dépenses Payées</p>
                            <p class="text-[10px] text-rose-700">Total des dépenses de fonctionnement enregistrées</p>
                        </div>
                        <p class="text-lg font-black text-rose-900 font-numeric">{{ number_format($totalExpensesPaid, 0, ',', ' ') }} XOF</p>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- CONTENU ONGLET 4 : JOURNAL D'AUDIT & TRAÇABILITÉ --}}
    @if($tab === 'audit')
        <div class="bank-card overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-xs font-black text-slate-900 uppercase tracking-widest">Journal de Traçabilité Complète (Audit)</h3>
                    <p class="text-[10px] text-slate-400 font-bold mt-0.5">Toutes les écritures de dépenses, dettes, remboursements, trésorerie et paie sont enregistrées avec auteur et horodatage.</p>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-100 text-[9px] font-black text-slate-400 uppercase tracking-widest">
                            <th class="py-3.5 px-4">Date & Heure</th>
                            <th class="py-3.5 px-4">Auteur</th>
                            <th class="py-3.5 px-4">Action</th>
                            <th class="py-3.5 px-4">Module / Table</th>
                            <th class="py-3.5 px-4">Description Détaillée</th>
                            <th class="py-3.5 px-4">Adresse IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @forelse($auditLogs as $log)
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-3 px-4 font-mono text-[11px] text-slate-700">
                                    {{ $log->created_at ? \Carbon\Carbon::parse($log->created_at)->format('d/m/Y H:i:s') : '—' }}
                                </td>
                                <td class="py-3 px-4 font-bold text-slate-900">
                                    {{ $log->user?->full_name ?? 'Système' }}
                                </td>
                                <td class="py-3 px-4">
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-[9px] font-black uppercase">
                                        {{ $log->action }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 font-mono text-[10px] text-slate-500">
                                    {{ $log->table_name }} #{{ $log->record_id }}
                                </td>
                                <td class="py-3 px-4 text-slate-800 font-medium">
                                    {{ $log->description }}
                                </td>
                                <td class="py-3 px-4 font-mono text-[10px] text-slate-400">
                                    {{ $log->ip_address ?? '—' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-12 text-center text-slate-400 text-xs font-bold">
                                    Aucune trace d'audit enregistrée pour le moment.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($auditLogs->hasPages())
                <div class="p-4 border-t border-slate-100">
                    {{ $auditLogs->links() }}
                </div>
            @endif
        </div>
    @endif

</div>

{{-- MODAL 1 : ENREGISTRER UNE DÉPENSE --}}
<div id="expenseModal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-xl overflow-hidden">
        <div class="p-5 bg-rose-600 text-white flex items-center justify-between">
            <h3 class="text-sm font-black uppercase tracking-widest"><i class="fas fa-receipt mr-2"></i> Enregistrer une Dépense Entreprise</h3>
            <button onclick="closeModal('expenseModal')" class="text-white/80 hover:text-white"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" action="{{ route('admin.expenses-debts.expenses.store') }}" class="p-6 space-y-4">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] font-black text-slate-500 uppercase mb-1">Catégorie *</label>
                    <select name="category" required class="w-full px-3 py-2.5 text-xs font-bold border border-slate-200 rounded-xl bg-slate-50">
                        @foreach(\App\Models\EnterpriseExpense::CATEGORIES as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-black text-slate-500 uppercase mb-1">Agence concernée</label>
                    <select name="agency_id" class="w-full px-3 py-2.5 text-xs font-bold border border-slate-200 rounded-xl bg-slate-50">
                        <option value="">Siège / Global</option>
                        @foreach($agencies as $agency)
                            <option value="{{ $agency->id }}">{{ $agency->name }} (Coffre: {{ number_format($agency->vault_balance, 0, ',', ' ') }} F)</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-[10px] font-black text-slate-500 uppercase mb-1">Libellé de la dépense *</label>
                <input type="text" name="title" required placeholder="Ex: Paiement Loyer Agence Agoè Novembre" class="w-full px-3.5 py-2.5 text-xs font-bold border border-slate-200 rounded-xl bg-slate-50">
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-[10px] font-black text-slate-500 uppercase mb-1">Montant (XOF) *</label>
                    <input type="number" name="amount" min="1" step="any" required placeholder="50000" class="w-full px-3.5 py-2.5 text-xs font-black border border-slate-200 rounded-xl bg-slate-50">
                </div>
                <div>
                    <label class="block text-[10px] font-black text-slate-500 uppercase mb-1">Date *</label>
                    <input type="date" name="expense_date" value="{{ date('Y-m-d') }}" required class="w-full px-3.5 py-2.5 text-xs font-bold border border-slate-200 rounded-xl bg-slate-50">
                </div>
                <div>
                    <label class="block text-[10px] font-black text-slate-500 uppercase mb-1">Mode de paiement *</label>
                    <select name="payment_method" required class="w-full px-3 py-2.5 text-xs font-bold border border-slate-200 rounded-xl bg-slate-50">
                        @foreach(\App\Models\EnterpriseExpense::PAYMENT_METHODS as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] font-black text-slate-500 uppercase mb-1">Bénéficiaire / Fournisseur</label>
                    <input type="text" name="beneficiary" placeholder="Ex: CEET, Togocom, Bailleur..." class="w-full px-3.5 py-2.5 text-xs font-bold border border-slate-200 rounded-xl bg-slate-50">
                </div>
                <div>
                    <label class="block text-[10px] font-black text-slate-500 uppercase mb-1">N° Facture / Reçu</label>
                    <input type="text" name="receipt_number" placeholder="Ex: FAC-2026-089" class="w-full px-3.5 py-2.5 text-xs font-bold border border-slate-200 rounded-xl bg-slate-50">
                </div>
            </div>

            <div>
                <label class="block text-[10px] font-black text-slate-500 uppercase mb-1">Détails / Justification</label>
                <textarea name="description" rows="2" placeholder="Commentaire pour l'audit..." class="w-full px-3.5 py-2.5 text-xs font-medium border border-slate-200 rounded-xl bg-slate-50"></textarea>
            </div>

            <label class="flex items-center gap-2.5 p-3 rounded-xl bg-amber-50 border border-amber-200 cursor-pointer">
                <input type="checkbox" name="deduct_from_vault" value="1" class="rounded text-amber-600">
                <span class="text-[11px] font-bold text-amber-900">Déduire automatiquement ce montant du coffre-fort de l'agence sélectionnée (crée un mouvement de trésorerie)</span>
            </label>

            <div class="flex justify-end gap-3 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeModal('expenseModal')" class="px-4 py-2.5 rounded-xl bg-slate-100 text-slate-600 text-[10px] font-black uppercase">Annuler</button>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-rose-600 text-white text-[10px] font-black uppercase hover:bg-rose-700 shadow">Valider la Dépense</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL 2 : DÉCLARER UNE DETTE --}}
<div id="debtModal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-xl overflow-hidden">
        <div class="p-5 bg-amber-600 text-white flex items-center justify-between">
            <h3 class="text-sm font-black uppercase tracking-widest"><i class="fas fa-file-contract mr-2"></i> Déclarer une Dette de la Microfinance</h3>
            <button onclick="closeModal('debtModal')" class="text-white/80 hover:text-white"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" action="{{ route('admin.expenses-debts.debts.store') }}" class="p-6 space-y-4">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] font-black text-slate-500 uppercase mb-1">Type de créancier *</label>
                    <select name="creditor_type" required class="w-full px-3 py-2.5 text-xs font-bold border border-slate-200 rounded-xl bg-slate-50">
                        @foreach(\App\Models\EnterpriseDebt::CREDITOR_TYPES as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-black text-slate-500 uppercase mb-1">Agence concernée</label>
                    <select name="agency_id" class="w-full px-3 py-2.5 text-xs font-bold border border-slate-200 rounded-xl bg-slate-50">
                        <option value="">Siège / Global</option>
                        @foreach($agencies as $agency)
                            <option value="{{ $agency->id }}">{{ $agency->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] font-black text-slate-500 uppercase mb-1">Nom du créancier *</label>
                    <input type="text" name="creditor_name" required placeholder="Ex: Banque Atlantique / Fournisseur X" class="w-full px-3.5 py-2.5 text-xs font-bold border border-slate-200 rounded-xl bg-slate-50">
                </div>
                <div>
                    <label class="block text-[10px] font-black text-slate-500 uppercase mb-1">Téléphone créancier</label>
                    <input type="text" name="creditor_phone" placeholder="Ex: 90 00 00 00" class="w-full px-3.5 py-2.5 text-xs font-bold border border-slate-200 rounded-xl bg-slate-50">
                </div>
            </div>

            <div>
                <label class="block text-[10px] font-black text-slate-500 uppercase mb-1">Objet de la dette *</label>
                <input type="text" name="title" required placeholder="Ex: Achat matériel informatique à crédit" class="w-full px-3.5 py-2.5 text-xs font-bold border border-slate-200 rounded-xl bg-slate-50">
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] font-black text-slate-500 uppercase mb-1">Montant Principal Dû (XOF) *</label>
                    <input type="number" name="principal_amount" min="1" step="any" required placeholder="500000" class="w-full px-3.5 py-2.5 text-xs font-black border border-slate-200 rounded-xl bg-slate-50">
                </div>
                <div>
                    <label class="block text-[10px] font-black text-slate-500 uppercase mb-1">Intérêts convenus (XOF)</label>
                    <input type="number" name="interest_amount" min="0" step="any" value="0" class="w-full px-3.5 py-2.5 text-xs font-bold border border-slate-200 rounded-xl bg-slate-50">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] font-black text-slate-500 uppercase mb-1">Date de la dette *</label>
                    <input type="date" name="incurred_date" value="{{ date('Y-m-d') }}" required class="w-full px-3.5 py-2.5 text-xs font-bold border border-slate-200 rounded-xl bg-slate-50">
                </div>
                <div>
                    <label class="block text-[10px] font-black text-slate-500 uppercase mb-1">Date d'échéance (Optionnel)</label>
                    <input type="date" name="due_date" class="w-full px-3.5 py-2.5 text-xs font-bold border border-slate-200 rounded-xl bg-slate-50">
                </div>
            </div>

            <div>
                <label class="block text-[10px] font-black text-slate-500 uppercase mb-1">Comment la dette est née / Modalités</label>
                <textarea name="description" rows="2" placeholder="Expliquer l'origine de la dette et les conditions de remboursement..." class="w-full px-3.5 py-2.5 text-xs font-medium border border-slate-200 rounded-xl bg-slate-50"></textarea>
            </div>

            <div class="flex justify-end gap-3 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeModal('debtModal')" class="px-4 py-2.5 rounded-xl bg-slate-100 text-slate-600 text-[10px] font-black uppercase">Annuler</button>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-amber-600 text-white text-[10px] font-black uppercase hover:bg-amber-700 shadow">Enregistrer la Dette</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL 3 : REMBOURSER UNE DETTE --}}
<div id="payDebtModal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden">
        <div class="p-5 bg-emerald-600 text-white flex items-center justify-between">
            <h3 class="text-sm font-black uppercase tracking-widest"><i class="fas fa-money-bill-wave mr-2"></i> Rembourser une Dette</h3>
            <button onclick="closeModal('payDebtModal')" class="text-white/80 hover:text-white"><i class="fas fa-times"></i></button>
        </div>
        <form id="payDebtForm" method="POST" action="" class="p-6 space-y-4">
            @csrf
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                <p class="font-black text-slate-900" id="payDebtTitle">Dette</p>
                <p class="text-[11px] font-bold text-rose-600 mt-0.5" id="payDebtRemaining"></p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] font-black text-slate-500 uppercase mb-1">Montant payé (XOF) *</label>
                    <input type="number" name="amount" id="payDebtAmount" min="1" step="any" required class="w-full px-3.5 py-2.5 text-xs font-black border border-slate-200 rounded-xl bg-slate-50">
                </div>
                <div>
                    <label class="block text-[10px] font-black text-slate-500 uppercase mb-1">Date *</label>
                    <input type="date" name="payment_date" value="{{ date('Y-m-d') }}" required class="w-full px-3.5 py-2.5 text-xs font-bold border border-slate-200 rounded-xl bg-slate-50">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] font-black text-slate-500 uppercase mb-1">Mode de paiement *</label>
                    <select name="payment_method" required class="w-full px-3 py-2.5 text-xs font-bold border border-slate-200 rounded-xl bg-slate-50">
                        @foreach(\App\Models\EnterpriseExpense::PAYMENT_METHODS as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-black text-slate-500 uppercase mb-1">Agence (si coffre)</label>
                    <select name="agency_id" id="payDebtAgency" class="w-full px-3 py-2.5 text-xs font-bold border border-slate-200 rounded-xl bg-slate-50">
                        <option value="">Sélectionner...</option>
                        @foreach($agencies as $agency)
                            <option value="{{ $agency->id }}">{{ $agency->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-[10px] font-black text-slate-500 uppercase mb-1">Notes / Justificatif</label>
                <textarea name="notes" rows="2" placeholder="Référence virement ou reçu..." class="w-full px-3.5 py-2.5 text-xs font-medium border border-slate-200 rounded-xl bg-slate-50"></textarea>
            </div>

            <label class="flex items-center gap-2.5 p-3 rounded-xl bg-amber-50 border border-amber-200 cursor-pointer">
                <input type="checkbox" name="deduct_from_vault" value="1" class="rounded text-amber-600">
                <span class="text-[11px] font-bold text-amber-900">Déduire ce remboursement du coffre-fort de l'agence</span>
            </label>

            <div class="flex justify-end gap-3 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeModal('payDebtModal')" class="px-4 py-2.5 rounded-xl bg-slate-100 text-slate-600 text-[10px] font-black uppercase">Annuler</button>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-[10px] font-black uppercase hover:bg-emerald-700 shadow">Confirmer le Paiement</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL 4 : ANNULER UNE DÉPENSE --}}
<div id="cancelExpenseModal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden">
        <div class="p-5 bg-slate-900 text-white flex items-center justify-between">
            <h3 class="text-sm font-black uppercase tracking-widest">Annuler une Dépense</h3>
            <button onclick="closeModal('cancelExpenseModal')" class="text-white/80 hover:text-white"><i class="fas fa-times"></i></button>
        </div>
        <form id="cancelExpenseForm" method="POST" action="" class="p-6 space-y-4">
            @csrf
            <p class="text-xs font-bold text-slate-700" id="cancelExpenseLabel"></p>
            <div>
                <label class="block text-[10px] font-black text-slate-500 uppercase mb-1">Motif obligatoire d'annulation *</label>
                <textarea name="cancellation_reason" required rows="3" placeholder="Expliquer pourquoi cette dépense est annulée..." class="w-full px-3.5 py-2.5 text-xs font-medium border border-slate-200 rounded-xl bg-slate-50"></textarea>
            </div>
            <div class="flex justify-end gap-3 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeModal('cancelExpenseModal')" class="px-4 py-2.5 rounded-xl bg-slate-100 text-slate-600 text-[10px] font-black uppercase">Fermer</button>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-rose-600 text-white text-[10px] font-black uppercase hover:bg-rose-700">Confirmer l'Annulation</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function openExpenseModal() {
        document.getElementById('expenseModal').classList.remove('hidden');
    }
    function openDebtModal() {
        document.getElementById('debtModal').classList.remove('hidden');
    }
    function closeModal(id) {
        document.getElementById(id).classList.add('hidden');
    }
    function openPayDebtModal(debtId, ref, creditor, remaining, agencyId) {
        document.getElementById('payDebtForm').action = `/admin/expenses-debts/debts/${debtId}/payment`;
        document.getElementById('payDebtTitle').innerText = `${ref} — ${creditor}`;
        document.getElementById('payDebtRemaining').innerText = `Reste à payer : ${remaining.toLocaleString('fr-FR')} XOF`;
        document.getElementById('payDebtAmount').value = remaining;
        document.getElementById('payDebtAmount').max = remaining;
        if (agencyId) {
            document.getElementById('payDebtAgency').value = agencyId;
        }
        document.getElementById('payDebtModal').classList.remove('hidden');
    }
    function openCancelExpenseModal(expenseId, ref) {
        document.getElementById('cancelExpenseForm').action = `/admin/expenses-debts/expenses/${expenseId}/cancel`;
        document.getElementById('cancelExpenseLabel').innerText = `Vous êtes sur le point d'annuler la dépense ${ref}. Si elle a été déduite d'un coffre-fort, le montant sera automatiquement recrédité.`;
        document.getElementById('cancelExpenseModal').classList.remove('hidden');
    }
</script>
@endpush
@endsection
