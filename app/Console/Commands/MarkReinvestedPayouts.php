<?php

namespace App\Console\Commands;

use App\Services\Investment\InvestorPaymentDistributionService;
use DateTimeImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PDOException;
use RuntimeException;
use Throwable;

class MarkReinvestedPayouts extends Command
{
    protected $signature = 'profit:mark-reinvested
        {file : Path to the tab-separated reinvestment list}
        {--apply : Save the verified payout rows}
        {--reconcile-processed : Repair settled reinvestments without recording payments}
        {--paid-by= : Payment user ID}
        {--paid-mode= : Payment mode ID}';

    protected $description = 'Match historical payouts and record their reinvestment';

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');
        $reconcile = (bool) $this->option('reconcile-processed');
        $paidBy = $this->option('paid-by');
        $paidMode = $this->option('paid-mode');
        $file = $this->argument('file');
        // dd($file);
        if (!is_file($file) || !is_readable($file)) {
            $this->error('The input file must be a readable UTF-8 tab-separated file.');
            return self::FAILURE;
        }

        $handle = fopen($file, 'r');
        $failed = false;
        try {
            $header = array_map(
                fn($value) => strtolower(trim($value ?? '', "\xEF\xBB\xBF \r\n\t")),
                fgetcsv($handle, 0, "\t", '"', '') ?: []
            );
            $columns = array_flip($header);

            // $this->table(
            //     ['Column', 'Header'],
            //     collect($header)
            //         ->map(fn($name, $index) => [$index + 1, $name])
            //         ->all()
            // );

            // return self::SUCCESS;
            // dd($columns);
            $required = ['parent investment code', 'inv code', 'payout date', 'payout type', 'payout amount', 'remark'];
            if (array_diff($required, $header)) {
                $this->error('The file must contain Parent Investment Code, Inv Code, Payout Date, Payout Type, Payout Amount and Remark.');
                return self::FAILURE;
            }

            $rows = [];
            $results = [];
            for ($line = 2; ($fields = fgetcsv($handle, 0, "\t", '"', '')) !== false; $line++) {
                // for ($line = 2; $line <= 9 && ($fields = fgetcsv($handle, 0, "\t", '"', '')) !== false; $line++) {
                if ($fields === [null]) {
                    continue;
                }
                $value = fn($name) => trim($fields[$columns[$name]] ?? '');
                $oldCode = $value('parent investment code');
                $newCode = $value('inv code');
                $type = $value('payout type');
                $date = $value('payout date');
                $remark = $value('remark');
                // $dateFormat = preg_match('/^\d{4}-/', $date) ? 'Y-m-d' : 'd-m-Y';
                $dateFormat = preg_match('/^\d{4}-/', $date) ? 'Y-m-d' : (str_contains($date, '/') ? 'd/m/Y' : 'd-m-Y');
                $parsed = DateTimeImmutable::createFromFormat('!' . $dateFormat, $date);
                $amount = $value('payout amount');
                $results[$line] = [$line, $oldCode, $newCode, $date, $amount, '', ''];

                $payoutType = match (strtolower($type)) {
                    'profit' => 1,
                    'withdrawal', 'settlement' => 6,
                    default => null,
                };

                if ($payoutType === null) {
                    $results[$line][6] = 'Skipped payout type ' . $type;
                    continue;
                }
                if (
                    !$parsed || $parsed->format($dateFormat) !== $date ||
                    !preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $amount) || (float) $amount <= 0
                ) {
                    $results[$line][6] = 'Invalid date or amount';
                    continue;
                }

                try {
                    $allocations = $this->parseAllocations($newCode, $value('reinvestment allocations'), $amount);
                    $rows[$line] = $this->matchPayout(
                        $oldCode,
                        $allocations,
                        $parsed->format('Y-m-d'),
                        $amount,
                        $payoutType,
                        $remark === '' ? null : $remark,
                        $reconcile
                    );
                    $results[$line][2] = implode(' | ', array_map(
                        fn($allocation) => $allocation['code'] . ':' . $allocation['amount'],
                        $rows[$line]['children']
                    ));
                    $results[$line][5] = $rows[$line]['payoutId'];
                } catch (PDOException $error) {
                    $results[$line][6] = $this->showDatabaseError($line, $error);
                    $failed = true;
                } catch (RuntimeException $error) {
                    $results[$line][6] = $error->getMessage();
                    $failed = true;
                }
            }
        } finally {
            fclose($handle);
        }
        // dd($rows);
        $matches = array_count_values(array_column($rows, 'payoutId'));
        $column = DB::table('information_schema.columns')
            ->where('table_schema', DB::connection()->getDatabaseName())
            ->where('table_name', 'investments')
            ->where('column_name', 'parent_investment_id')
            ->value('data_type');
        $jsonCapable = in_array($column, ['json', 'longtext'], true);
        if ($apply && !Schema::hasTable('investment_reinvestment_allocations')) {
            $this->error('Run the investment reinvestment allocations migration before applying.');
            return self::FAILURE;
        }
        $canApply = !$apply || ($jsonCapable && ($reconcile || (ctype_digit((string) $paidBy) &&
            (int) $paidBy > 0 && ctype_digit((string) $paidMode))));

        if ($apply && $canApply && !$reconcile && !auth()->onceUsingId((int) $paidBy)) {
            $this->error('The selected payment user does not exist.');
            return self::FAILURE;
        }

        $applied = 0;
        foreach ($rows as $line => $row) {
            if ($matches[$row['payoutId']] > 1) {
                $results[$line][6] = 'Payout matched more than one input row';
                $failed = true;
                continue;
            }
            try {
                $status = DB::transaction(function () use ($row, $apply, $canApply, $paidMode, $reconcile) {
                    return $this->processPayout($row, $apply && $canApply, $paidMode, $reconcile);
                }, 3);
                $results[$line][6] = $status;
                $applied += (int) in_array($status, ['Applied', 'Reconciled'], true);
            } catch (PDOException $error) {
                $results[$line][6] = $this->showDatabaseError($line, $error);
                $failed = true;
            } catch (RuntimeException $error) {
                $results[$line][6] = $error->getMessage();
                $failed = true;
            } catch (Throwable $error) {
                report($error);
                $results[$line][6] = 'Unexpected error. See Laravel log.';
                $failed = true;
            }
        }

        $this->table(['Row', 'Old code', 'New code', 'Date', 'Amount', 'Payout ID', 'Result'], $results);
        $this->info("Applied {$applied} payouts.");
        if (!$jsonCapable) {
            $this->warn('Applying requires an array-capable parent_investment_id column and application support for JSON arrays.');
        }
        if (!$canApply) {
            $this->error($reconcile ? 'Apply blocked. Check the parent investment column.'
                : 'Apply blocked. Check the parent column and supply valid --paid-by and --paid-mode IDs.');
        }
        return $canApply && !$failed ? self::SUCCESS : self::FAILURE;
    }

    private function showDatabaseError(int $line, PDOException $error): string
    {
        $sqlState = $error->errorInfo[0] ?? $error->getCode();
        $driverMessage = $error->errorInfo[2] ?? 'No database driver message available.';

        $this->error("Row {$line} | SQLSTATE {$sqlState} | {$driverMessage}");

        return "Database error ({$sqlState})";
    }

    private function parseAllocations(string $newCode, string $split, string $amount): array
    {
        if ($split === '') {
            return [$newCode => $amount];
        }

        $allocations = [];
        foreach (explode('|', $split) as $index => $entry) {
            $position = $index + 1;
            $parts = array_map('trim', explode(':', $entry, 2));
            if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') {
                throw new RuntimeException("Allocation #{$position} is missing a code or amount. Use CODE:160000.00.");
            }

            [$code, $allocated] = $parts;
            if (isset($allocations[$code])) {
                throw new RuntimeException("Allocation #{$position} repeats destination {$code}.");
            }

            if (preg_match('/^\d{1,3}(?:,\d{3})+(?:\.\d{1,2})?$/D', $allocated)) {
                $allocated = str_replace(',', '', $allocated);
            }
            if (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $allocated) || $this->cents($allocated) <= 0) {
                throw new RuntimeException(
                    "Allocation #{$position} for {$code} has invalid amount '{$allocated}'. Use a positive amount such as 160000.00."
                );
            }
            $allocations[$code] = $allocated;
        }

        if (array_sum(array_map($this->cents(...), $allocations)) !== $this->cents($amount)) {
            throw new RuntimeException('Allocation amounts must add up to the payout amount in the sheet.');
        }

        return $allocations;
    }

    private function cents($amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', (string) $amount, 2), 2, '');
        return (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
    }

    private function matchPayout(
        string $oldCode,
        array $allocations,
        string $date,
        string $amount,
        int $payoutType,
        ?string $remark,
        bool $reconcile
    ): array {
        $investments = DB::table('investments')->whereNull('deleted_at');
        $old = (clone $investments)->where('investment_code', $oldCode)->limit(2)->get();
        if ($old->count() !== 1) {
            throw new RuntimeException('Parent code must identify exactly one investment.');
        }
        $children = [];
        foreach ($allocations as $code => $allocated) {
            $child = (clone $investments)->where('investment_code', $code)->limit(2)->get();
            if ($child->count() !== 1 || $child[0]->id === $old[0]->id || isset($children[$child[0]->id])) {
                throw new RuntimeException("Destination {$code} must identify a unique, distinct investment.");
            }
            $children[$child[0]->id] = ['code' => $child[0]->investment_code, 'amount' => $allocated];
        }
        $query = DB::table('investor_payouts')
            ->where('investment_id', $old[0]->id)
            ->where('investor_id', $old[0]->investor_id)
            ->where('payout_type', $payoutType)
            ->where('original_profit_date', $date)
            ->whereNull('deleted_at');
        if ($reconcile) {
            $query->where('is_processed', 1)->where('amount_pending', 0)
                // ->whereExists(function ($query) use ($date, $amount, $remark) {
                ->whereExists(function ($query) use ($date, $amount) {
                    $query->selectRaw('1')->from('investor_payment_distributions as distribution')
                        ->whereColumn('distribution.payout_id', 'investor_payouts.id')
                        // ->whereDate('distribution.paid_date', $date)
                        ->where('distribution.amount_paid', $amount)->whereNull('distribution.deleted_at');
                    // if ($remark !== null) {
                    //     $query->where('distribution.payment_remarks', $remark);
                    // }
                });
        } else {
            $query->where('amount_pending', $amount);
        }
        $payouts = $query->limit(2)->pluck('id');
        if ($payouts->count() !== 1) {
            throw new RuntimeException($payouts->isEmpty()
                ? ($reconcile ? 'No settled payout with a matching recorded distribution.'
                    : 'No exact payout match. Enter the current pending amount in the sheet.')
                : 'Multiple exact payouts for this type, date and amount');
        }

        return [
            'oldId' => $old[0]->id,
            'children' => $children,
            'oldCode' => $oldCode,
            'date' => $date,
            'amount' => $amount,
            'payoutId' => $payouts[0],
            'payoutType' => $payoutType,
            'remark' => $remark,
        ];
    }

    private function processPayout(array $row, bool $apply, $paidMode, bool $reconcile): string
    {
        // dd($row);
        $investments = DB::table('investments')->whereIn('id', [$row['oldId'], ...array_keys($row['children'])])
            ->whereNull('deleted_at')->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $old = $investments->get($row['oldId']);
        $payout = DB::table('investor_payouts')
            ->where('id', $row['payoutId'])
            ->where('investment_id', $row['oldId'])
            ->where('payout_type', $row['payoutType'])
            ->where('original_profit_date', $row['date'])
            ->where('amount_pending', $reconcile ? 0 : $row['amount'])
            ->whereNull('deleted_at')->lockForUpdate()->first();
        if (
            !$old || !$payout || $old->investment_code !== $row['oldCode'] ||
            $old->investor_id !== $payout->investor_id
        ) {
            return 'Investment or payout changed since matching';
        }

        // savePayout may complete the termination itself. Keep the pre-payment status.
        $requested = (int) $payout->payout_type === 6 && (int) $old->terminate_status === 1;
        if ($requested) {
            $withdrawal = DB::table('partial_withdrawal_bifurcations')
                ->where('id', $payout->bifurcation_id)->where('investment_id', $old->id)
                ->whereNull('deleted_at')->lockForUpdate()->first();
            if (
                !$withdrawal || $withdrawal->balance_amount === null
                || $this->cents($withdrawal->balance_amount) !== 0
                || $this->cents($withdrawal->withdrawal_amount) !== $this->cents($payout->payout_amount)
            ) {
                throw new RuntimeException("Verify the final withdrawal for payout {$payout->id} before terminating.");
            }
        }

        if ($reconcile) {
            // return $this->reconcileProcessedPayout($row, $old, $payout, $investments, $apply);
            $result = $this->reconcileProcessedPayout($row, $old, $payout, $investments, $apply);
            if ($requested && $apply) {
                $this->finishTermination($old, $payout);
            }
            return $result . ($requested && !$apply ? ' · will terminate parent' : '');
        }

        $distributions = DB::table('investor_payment_distributions')
            ->where('payout_id', $payout->id)->whereNull('deleted_at');
        $total = (int) round((float) $payout->payout_amount * 100);
        $paid = (int) round((float) $payout->amount_paid * 100);
        $pending = (int) round((float) $payout->amount_pending * 100);
        if (
            (int) $payout->is_processed !== 0 || $pending <= 0 ||
            $paid < 0 || $paid + $pending !== $total
        ) {
            return 'Payout already processed or balance inconsistent';
        }
        if ($paid > 0) {
            $distributed = (int) round((float) $distributions->sum('amount_paid') * 100);
            if ($distributed !== $paid) {
                return 'Previous distributions do not match the amount already paid';
            }
        } elseif ($distributions->exists()) {
            return 'Existing payment or distribution';
        }

        $parentsByChild = $this->parentsByChild($row, $old->id, $investments);
        $profitRecord = $this->resolveProfitRecord($payout);
        if (!$apply) {
            // return 'Eligible in preview' . ($profitRecord ? " · profit record #{$profitRecord->id}" : '');
            return 'Eligible in preview' . ($profitRecord ? " · profit record #{$profitRecord->id}" : '')
                . ($requested ? ' · will terminate parent' : '');
        }

        if ($profitRecord && !$payout->investment_profit_record_id) {
            DB::table('investor_payouts')->where('id', $payout->id)
                ->update(['investment_profit_record_id' => $profitRecord->id]);
        }
        app(InvestorPaymentDistributionService::class)->savePayout([
            'method' => 'single',
            'payout_ids' => [$payout->id],
            'paid_amount' => $payout->amount_pending,
            'paid_date' => DateTimeImmutable::createFromFormat('!Y-m-d', $row['date'])->format('d-m-Y'),
            'paid_mode' => $paidMode,
            'paid_company_id' => $old->company_id,
            'paid_bank' => $old->company_bank_id,
            'payment_remarks' => $row['remark'],
        ]);

        $settled = DB::table('investor_payouts')->where('id', $payout->id)->first();
        if ((int) $settled->is_processed !== 1 || $this->cents($settled->amount_pending) !== 0) {
            throw new RuntimeException("Payout {$payout->id} was not fully settled.");
        }
        if ($profitRecord) {
            $updated = DB::table('investment_profit_records')->where('id', $profitRecord->id)->first();
            $expected = $this->cents($profitRecord->released_total_amount) + $pending;
            $status = $expected === $this->cents($profitRecord->profit_amount) ? 'released' : 'partially_released';
            if ($this->cents($updated->released_total_amount) !== $expected || $updated->release_status !== $status) {
                throw new RuntimeException("Profit record {$profitRecord->id} did not sync after payment.");
            }
        }

        $now = now();
        DB::table('investments')->where('id', $old->id)->update([
            'has_reinvestment' => 1,
            'reinvested_count' => (int) $old->reinvested_count + 1,
            'updated_at' => $now,
        ]);
        foreach ($row['children'] as $childId => $allocation) {
            DB::table('investment_reinvestment_allocations')->insert([
                'payout_id' => $payout->id,
                'parent_investment_id' => $old->id,
                'child_investment_id' => $childId,
                'allocated_amount' => $allocation['amount'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('investments')->where('id', $childId)->update([
                'reinvestment_or_not' => 1,
                'parent_investment_id' => json_encode($parentsByChild[$childId], JSON_THROW_ON_ERROR),
                'updated_at' => $now,
            ]);
        }

        if ($requested) {
            $this->finishTermination($old, $settled);
        } elseif ((int) $payout->payout_type === 6 && $payout->bifurcation_id) {
            // if ((int) $payout->payout_type === 6 && $payout->bifurcation_id) {
            $withdrawal = DB::table('partial_withdrawal_bifurcations')
                ->where('id', $payout->bifurcation_id)->where('investment_id', $old->id)
                ->whereNull('deleted_at')->lockForUpdate()->first();
            $source = DB::table('investments')->where('id', $old->id)->first();
            if (
                $withdrawal && $withdrawal->balance_amount !== null && $source->investment_amount !== null
                && $this->cents($withdrawal->balance_amount) === 0
                && $this->cents($source->investment_amount) === 0
                && $this->cents($withdrawal->withdrawal_amount) === $pending
                && (int) $source->terminate_status !== 2
            ) {
                terminateStatusChange($old->id);
            }
        }

        return 'Applied';
    }

    private function finishTermination(object $parent, object $payout): void
    {
        if (
            (int) $payout->is_processed !== 1 || $this->cents($payout->amount_pending) !== 0
            || $this->cents($payout->amount_paid) !== $this->cents($payout->payout_amount)
        ) {
            throw new RuntimeException("Withdrawal {$payout->id} is not settled.");
        }
        $now = now();
        $changes = [
            'investment_status' => 0,
            'terminate_status' => 2,
            'investment_amount_arabic' => 'صفر درهم فقط',
            'updated_at' => $now,
        ];
        if (!$parent->terminated_by && auth()->id()) {
            $changes['terminated_by'] = auth()->id();
        }
        DB::table('investments')->where('id', $parent->id)->update($changes);
        DB::table('partial_withdrawal_bifurcations')
            ->where('id', $payout->bifurcation_id)->where('investment_id', $parent->id)
            ->whereNull('deleted_at')->update(['payout_status' => 2, 'updated_at' => $now]);
    }


    private function reconcileProcessedPayout(array $row, object $old, object $payout, $investments, bool $apply): string
    {
        $distributions = DB::table('investor_payment_distributions')->where('payout_id', $payout->id)
            ->whereNull('deleted_at')->orderByDesc('paid_date')->orderByDesc('id')->lockForUpdate()->get();
        // $matches = $distributions->filter(
        //     fn($payment) =>
        //     substr((string) $payment->paid_date, 0, 10) === $row['date']
        //         && $this->cents($payment->amount_paid) === $this->cents($row['amount'])
        //     // && ($row['remark'] === null || $payment->payment_remarks === $row['remark'])
        // );

        $matches = $distributions->filter(
            fn($payment) =>
            $this->cents($payment->amount_paid)
                === $this->cents($row['amount'])
        );
        $paid = $this->cents($payout->amount_paid);
        if (
            (int) $payout->is_processed !== 1 || $matches->count() !== 1
            || $paid !== $this->cents($payout->payout_amount)
            || $paid !== $distributions->sum(fn($payment) => $this->cents($payment->amount_paid))
        ) {
            throw new RuntimeException("Payout {$payout->id} needs one matching distribution and a reconciled payment total.");
        }

        $parentsByChild = $this->parentsByChild($row, $old->id, $investments);
        $allocations = DB::table('investment_reinvestment_allocations')->where('payout_id', $payout->id);
        $existing = Schema::hasTable('investment_reinvestment_allocations')
            ? (clone $allocations)->lockForUpdate()->get()->keyBy('child_investment_id')
            : collect();
        foreach ($existing as $childId => $allocation) {
            if (
                (int) $allocation->parent_investment_id !== (int) $old->id || !isset($row['children'][$childId])
                || $this->cents($allocation->allocated_amount) !== $this->cents($row['children'][$childId]['amount'])
            ) {
                throw new RuntimeException("Payout {$payout->id} has a conflicting recorded allocation.");
            }
        }

        $profitRecord = $this->findProfitRecord($payout);
        $releaseStatus = null;
        if ($profitRecord) {
            $monthStart = substr($profitRecord->profit_release_month, 0, 7) . '-01';
            $nextMonth = (new DateTimeImmutable($monthStart))->modify('+1 month')->format('Y-m-d');
            $otherPayouts = DB::table('investor_payouts')
                ->where('investment_id', $old->id)->where('payout_type', 1)
                ->whereNull('bifurcation_id')->whereNull('deleted_at')->where('id', '!=', $payout->id)
                ->where(function ($query) use ($profitRecord, $monthStart, $nextMonth) {
                    $query->where('investment_profit_record_id', $profitRecord->id)
                        ->orWhere(function ($query) use ($monthStart, $nextMonth) {
                            $query->whereNull('investment_profit_record_id')
                                ->where('original_profit_date', '>=', $monthStart)
                                ->where('original_profit_date', '<', $nextMonth);
                        });
                })->exists();
            $profit = $this->cents($profitRecord->profit_amount);
            if (
                $otherPayouts || in_array($profitRecord->release_status, ['hold', 'cancelled'], true)
                || $paid > $profit || $this->cents($profitRecord->released_total_amount) > $paid
                || ($profitRecord->release_status === 'released' && $paid !== $profit)
            ) {
                throw new RuntimeException("Profit record {$profitRecord->id} needs manual reconciliation.");
            }
            $releaseStatus = $paid === $profit ? 'released' : 'partially_released';
        }

        if (!$apply) {
            return 'Eligible for reconciliation' . ($profitRecord ? " · profit record #{$profitRecord->id} → {$releaseStatus}" : '');
        }

        $now = now();
        if ($profitRecord) {
            if (!$payout->investment_profit_record_id) {
                DB::table('investor_payouts')->where('id', $payout->id)
                    ->update(['investment_profit_record_id' => $profitRecord->id, 'updated_at' => $now]);
            }
            if ($this->cents($profitRecord->released_total_amount) !== $paid || $profitRecord->release_status !== $releaseStatus) {
                $latest = $distributions->first();
                DB::table('investment_profit_records')->where('id', $profitRecord->id)->update([
                    'released_total_amount' => $payout->amount_paid,
                    'release_status' => $releaseStatus,
                    'last_released_at' => substr((string) $latest->paid_date, 0, 10) ?: null,
                    'last_released_by' => $latest->paid_by,
                    'updated_at' => $now,
                ]);
            }
        }

        foreach ($row['children'] as $childId => $allocation) {
            if (!$existing->has($childId)) {
                $allocations->insert([
                    'payout_id' => $payout->id,
                    'parent_investment_id' => $old->id,
                    'child_investment_id' => $childId,
                    'allocated_amount' => $allocation['amount'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            DB::table('investments')->where('id', $childId)->update([
                'reinvestment_or_not' => 1,
                'parent_investment_id' => json_encode($parentsByChild[$childId], JSON_THROW_ON_ERROR),
            ]);
        }
        DB::table('investments')->where('id', $old->id)->update(['has_reinvestment' => 1]);

        return 'Reconciled';
    }

    private function parentsByChild(array $row, int $parentId, $investments): array
    {
        $parentsByChild = [];
        foreach ($row['children'] as $childId => $allocation) {
            $child = $investments->get($childId);
            if (!$child || $child->investment_code !== $allocation['code']) {
                throw new RuntimeException("Destination {$allocation['code']} changed since matching.");
            }
            $parents = $child->parent_investment_id === null ? [] : json_decode($child->parent_investment_id);
            if (!is_array($parents)) {
                throw new RuntimeException("Destination {$allocation['code']} requires an array of parent investment IDs.");
            }
            if (!in_array((string) $parentId, array_map('strval', $parents), true)) {
                $parents[] = $parentId;
            }
            $parentsByChild[$childId] = $parents;
        }

        return $parentsByChild;
    }

    private function findProfitRecord(object $payout): ?object
    {
        if ((int) $payout->payout_type !== 1 || $payout->bifurcation_id) {
            return null;
        }

        $query = DB::table('investment_profit_records')
            ->where('investment_id', $payout->investment_id)
            ->where('investor_id', $payout->investor_id)
            ->where('profit_amount', '>', 0)
            ->whereNull('deleted_at');

        if ($payout->investment_profit_record_id) {
            $query->where('id', $payout->investment_profit_record_id);
        } else {
            $query->whereDate('profit_release_month', $payout->original_profit_date);
        }
        $matches = $query->orderBy('id')->limit(2)->lockForUpdate()->get();
        if ($matches->count() !== 1) {
            throw new RuntimeException("Payout {$payout->id} requires one verified profit record.");
        }
        return $matches->first();
    }

    private function resolveProfitRecord(object $payout): ?object
    {
        $record = $this->findProfitRecord($payout);
        if (!$record) {
            return null;
        }
        $released = $this->cents($record->released_total_amount);
        if (
            in_array($record->release_status, ['hold', 'cancelled', 'released'], true)
            || $released < $this->cents($payout->amount_paid)
            || $released + $this->cents($payout->amount_pending) > $this->cents($record->profit_amount)
        ) {
            throw new RuntimeException("Reconcile profit record {$record->id} before reinvesting this payout.");
        }

        return $record;
    }
}
