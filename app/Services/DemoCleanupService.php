<?php

namespace App\Services;

use App\Models\Member;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DemoCleanupService
{
    protected SavingsBalanceReconciler $reconciler;

    public function __construct(SavingsBalanceReconciler $reconciler)
    {
        $this->reconciler = $reconciler;
    }

    /**
     * Read-only preview: what would be deleted and what would remain.
     */
    public function preview(): array
    {
        return [
            'to_delete' => $this->deleteTargets()->map(fn ($q) => $q->clone()->count())->all(),
            'to_keep' => $this->keptCounts()->all(),
            'ledger_mismatches_now' => $this->reconciler->report()->count(),
        ];
    }

    /**
     * Run the cleanup inside one transaction, reconcile, commit, then purge orphan proof files.
     */
    public function execute(): array
    {
        $proofFiles = [];

        DB::beginTransaction();

        try {
            $withdrawals = DB::table('savings_withdrawal_requests')->where('status', '!=', 'disbursed')->get();
            $proofFiles = array_merge($proofFiles, $withdrawals->pluck('disbursement_proof')->filter()->all());
            $txnIds = $withdrawals->pluck('savings_transaction_id')->filter()->all();

            $loanIds = DB::table('loan_requests')->where('status', '!=', 'completed')->pluck('id')->all();
            if (!empty($loanIds)) {
                $loans = DB::table('loan_requests')->whereIn('id', $loanIds)->get();
                $proofFiles = array_merge($proofFiles, $loans->pluck('disbursement_proof')->filter()->all());
            }

            $deleted = [];
            foreach ($this->deleteTargets($txnIds, $loanIds) as $label => $query) {
                $deleted[$label] = $query->delete();
            }

            $fixed = $this->reconciler->fix();
            $remaining = $this->reconciler->report()->count();

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        $removed = 0;
        foreach (array_unique($proofFiles) as $path) {
            if (Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
                $removed++;
            }
        }

        return [
            'deleted' => $deleted,
            'ledger_rows_corrected' => $fixed,
            'ledger_mismatches_remaining' => $remaining,
            'proof_files_removed' => $removed,
            'to_keep' => $this->keptCounts()->all(),
        ];
    }

    /**
     * Named queries describing every row group targeted for deletion.
     *
     * @return \Illuminate\Support\Collection<string, \Illuminate\Database\Query\Builder>
     */
    protected function deleteTargets(?array $txnIds = null, ?array $loanIds = null): \Illuminate\Support\Collection
    {
        $txnIds = $txnIds ?? DB::table('savings_withdrawal_requests')->where('status', '!=', 'disbursed')->pluck('savings_transaction_id')->filter()->all();
        $loanIds = $loanIds ?? DB::table('loan_requests')->where('status', '!=', 'completed')->pluck('id')->all();

        $targets = collect();
        $targets['Withdrawal requests awaiting action'] = DB::table('savings_withdrawal_requests')->where('status', '!=', 'disbursed');
        $targets['Deposit requests not approved'] = DB::table('savings_deposit_requests')->where('status', '!=', 'approved');

        $txnQuery = DB::table('savings_transactions')->where('status', '!=', 'approved');
        if (!empty($txnIds)) {
            $txnQuery->orWhereIn('id', $txnIds);
        }
        $targets['Savings ledger rows (pending/rejected)'] = $txnQuery;

        if (!empty($loanIds)) {
            $targets['Repayment requests on removed loans'] = DB::table('loan_repayment_requests')->whereIn('loan_request_id', $loanIds);
            $targets['Repayments on removed loans'] = DB::table('loan_repayments')->whereIn('loan_request_id', $loanIds);
            $targets['Guarantors on removed loans'] = DB::table('loan_guarantors')->whereIn('loan_request_id', $loanIds);
            $targets['Loans not fully repaid'] = DB::table('loan_requests')->whereIn('id', $loanIds);
        } else {
            $targets['Repayment requests on removed loans'] = DB::table('loan_repayment_requests')->whereRaw('1 = 0');
            $targets['Repayments on removed loans'] = DB::table('loan_repayments')->whereRaw('1 = 0');
            $targets['Guarantors on removed loans'] = DB::table('loan_guarantors')->whereRaw('1 = 0');
            $targets['Loans not fully repaid'] = DB::table('loan_requests')->whereRaw('1 = 0');
        }

        $targets['Pending repayment requests on kept loans'] = DB::table('loan_repayment_requests')->where('status', '!=', 'approved');
        $targets['Njangi submissions pending/rejected'] = DB::table('njangi_payment_submissions')->whereIn('status', ['pending', 'rejected']);
        $targets['Njangi payouts not yet paid'] = DB::table('njangi_disbursements')->where('status', '!=', 'paid');

        return $targets;
    }

    protected function keptCounts(): \Illuminate\Support\Collection
    {
        return collect([
            'Members' => Member::count(),
            'Disbursed withdrawals' => DB::table('savings_withdrawal_requests')->where('status', 'disbursed')->count(),
            'Approved deposit requests' => DB::table('savings_deposit_requests')->where('status', 'approved')->count(),
            'Approved savings transactions' => DB::table('savings_transactions')->where('status', 'approved')->count(),
            'Completed loans' => DB::table('loan_requests')->where('status', 'completed')->count(),
            'Repayments on completed loans' => DB::table('loan_repayments')->whereIn('loan_request_id', DB::table('loan_requests')->where('status', 'completed')->pluck('id'))->count(),
            'Approved Njangi submissions' => DB::table('njangi_payment_submissions')->where('status', 'approved')->count(),
            'Paid Njangi disbursements' => DB::table('njangi_disbursements')->where('status', 'paid')->count(),
        ]);
    }
}
