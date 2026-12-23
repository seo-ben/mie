<!-- Modal Modification Date (Admin uniquement) -->
<div id="edit-date-modal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden">
        <div class="p-5 bg-slate-900 text-white flex items-center justify-between">
            <h3 class="text-xs font-black uppercase tracking-widest">
                <i class="fas fa-calendar-day mr-2 text-amber-400"></i> Modifier la Date de l'Opération
            </h3>
            <button type="button" onclick="closeEditDateModal()" class="text-white/70 hover:text-white">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form id="edit-date-form" onsubmit="submitEditDate(event)" class="p-6 space-y-4">
            <input type="hidden" id="edit-date-tx-id">
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                <span class="text-slate-400 font-bold uppercase text-[9px]">Référence :</span>
                <span class="font-mono font-black text-slate-900 ml-1" id="edit-date-tx-ref"></span>
            </div>
            <div>
                <label class="block text-[10px] font-black text-slate-500 uppercase tracking-widest mb-1.5">Nouvelle Date *</label>
                <input type="date" id="edit-date-input" name="transaction_date" required
                       class="w-full px-3.5 py-2.5 text-sm font-bold border border-slate-200 rounded-xl bg-slate-50 focus:outline-none focus:border-slate-900">
            </div>
            <div class="flex justify-end gap-3 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeEditDateModal()" class="px-4 py-2.5 rounded-xl bg-slate-100 text-slate-600 text-[10px] font-black uppercase">Annuler</button>
                <button type="submit" id="edit-date-submit" class="px-5 py-2.5 rounded-xl bg-slate-900 text-white text-[10px] font-black uppercase hover:bg-slate-800 shadow">
                    Enregistrer la Date
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openEditDateModal(txId, txRef, currentDate) {
        document.getElementById('edit-date-tx-id').value = txId;
        document.getElementById('edit-date-tx-ref').innerText = txRef;
        document.getElementById('edit-date-input').value = currentDate;
        document.getElementById('edit-date-modal').classList.remove('hidden');
    }

    function closeEditDateModal() {
        document.getElementById('edit-date-modal').classList.add('hidden');
    }

    function submitEditDate(e) {
        e.preventDefault();
        const txId = document.getElementById('edit-date-tx-id').value;
        const newDate = document.getElementById('edit-date-input').value;
        const btn = document.getElementById('edit-date-submit');
        btn.disabled = true;
        btn.innerText = 'Enregistrement...';

        fetch(`/admin/transactions/${txId}/update-date`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ transaction_date: newDate })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                const dateEl = document.getElementById(`tx-date-${txId}`);
                if (dateEl) dateEl.innerText = data.formatted_date;
                closeEditDateModal();
                window.location.reload();
            } else {
                alert(data.message || 'Erreur lors de la mise à jour.');
            }
        })
        .catch(() => alert('Erreur réseau lors de la modification de la date.'))
        .finally(() => {
            btn.disabled = false;
            btn.innerText = 'Enregistrer la Date';
        });
    }
</script>
