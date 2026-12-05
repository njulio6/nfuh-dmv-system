<?php

namespace App\Console\Commands;

use App\Services\DemoCleanupService;
use Illuminate\Console\Command;

class CleanupDemoTransactions extends Command
{
    protected $signature = 'demo:cleanup-transactions {--apply : Actually run the cleanup instead of a dry-run preview}';

    protected $description = 'Remove incomplete demo transactions (savings, loans, repayments, Njangi) while keeping members, roles, settings and completed records';

    public function handle(DemoCleanupService $service): int
    {
        $apply = (bool) $this->option('apply');
        $this->info($apply ? 'APPLY mode: cleanup will be committed.' : 'DRY-RUN mode: nothing will be changed. Add --apply to commit.');
        $this->newLine();

        try {
            if (!$apply) {
                $preview = $service->preview();

                $this->table(
                    ['Rows to delete', 'Count'],
                    collect($preview['to_delete'])->map(fn ($count, $label) => [$label, $count])->values()->all()
                );
                $this->table(
                    ['Records kept', 'Count'],
                    collect($preview['to_keep'])->map(fn ($count, $label) => [$label, $count])->values()->all()
                );
                $this->info('Current ledger mismatches (will be fixed on apply): ' . $preview['ledger_mismatches_now']);
                $this->warn('Dry-run complete. Database untouched.');
                return self::SUCCESS;
            }

            $result = $service->execute();

            $this->table(
                ['Deleted rows', 'Count'],
                collect($result['deleted'])->map(fn ($count, $label) => [$label, $count])->values()->all()
            );
            $this->table(
                ['Records kept', 'Count'],
                collect($result['to_keep'])->map(fn ($count, $label) => [$label, $count])->values()->all()
            );

            $this->info("Ledger snapshot rows corrected: {$result['ledger_rows_corrected']}");
            $this->info("Proof upload files removed: {$result['proof_files_removed']}");
            $this->info($result['ledger_mismatches_remaining'] === 0
                ? 'Reconciliation check: all member balances tie to their ledgers. Zero discrepancies.'
                : 'Reconciliation check: ' . $result['ledger_mismatches_remaining'] . ' mismatches remain!');

            $this->info('Cleanup committed.');
            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Failed, rolled back: ' . $e->getMessage());
            return self::FAILURE;
        }
    }
}
