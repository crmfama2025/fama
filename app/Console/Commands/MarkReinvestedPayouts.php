<?php

namespace App\Console\Commands;

use App\Services\Investment\InvestorPaymentDistributionService;
use DateTimeImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class MarkReinvestedPayouts extends Command
{
    protected $signature = 'profit:mark-reinvested
        {file : Path to the tab-separated reinvestment list}
        {--apply : Save the verified payout rows}
        {--paid-by= : Payment user ID}
        {--paid-mode= : Payment mode ID}';

    protected $description = 'Match historical payouts and record their reinvestment';

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');
        $paidBy = $this->option('paid-by');
        $paidMode = $this->option('paid-mode');
        $file = $this->argument('file');
        // dd($file);
        if (!is_file($file) || !is_readable($file)) {
            $this->error('The input file must be a readable UTF-8 tab-separated file.');
            return self::FAILURE;
        }

        $handle = fopen($file, 'r');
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
                $dateFormat = preg_match('/^\d{4}-/', $date) ? 'Y-m-d' : 'd-m-Y';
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
                    $rows[$line] = $this->matchPayout($oldCode, $newCode, $parsed->format('Y-m-d'), $amount, $payoutType);
                    $rows[$line]['remark'] = $remark === '' ? null : $remark;
                    $results[$line][5] = $rows[$line]['payoutId'];
                } catch (RuntimeException $error) {
                    $results[$line][6] = $error->getMessage();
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
        $canApply = !$apply || ($jsonCapable && ctype_digit((string) $paidBy) &&
            (int) $paidBy > 0 && ctype_digit((string) $paidMode));

        if ($apply && $canApply && !auth()->onceUsingId((int) $paidBy)) {
            $this->error('The selected payment user does not exist.');
            return self::FAILURE;
        }

        $applied = 0;
        $failed = false;
        foreach ($rows as $line => $row) {
            if ($matches[$row['payoutId']] > 1) {
                $results[$line][6] = 'Payout matched more than one input row';
                continue;
            }
            try {
                $status = DB::transaction(function () use ($row, $apply, $canApply, $paidMode) {
                    return $this->processPayout($row, $apply && $canApply, $paidMode);
                }, 3);
                $results[$line][6] = $status;
                $applied += (int) ($status === 'Applied');
            } catch (RuntimeException $error) {
                $results[$line][6] = $error->getMessage();
                $failed = true;
            } catch (Throwable $error) {
                report($error);
                $results[$line][6] = 'Database error. See Laravel log.';
                $failed = true;
            }
        }

        $this->table(['Row', 'Old code', 'New code', 'Date', 'Amount', 'Payout ID', 'Result'], $results);
        $this->info("Applied {$applied} payouts.");
        if (!$jsonCapable) {
            $this->warn('Applying requires an array-capable parent_investment_id column and application support for JSON arrays.');
        }
        if (!$canApply) {
            $this->error('Apply blocked. Check the parent column and supply valid --paid-by and --paid-mode IDs.');
        }
        return $canApply && !$failed ? self::SUCCESS : self::FAILURE;
    }

    private function matchPayout(string $oldCode, string $newCode, string $date, string $amount, int $payoutType): array
    {
        $investments = DB::table('investments')->whereNull('deleted_at');
        $old = (clone $investments)->where('investment_code', $oldCode)->limit(2)->get();
        $new = (clone $investments)->where('investment_code', $newCode)->limit(2)->get();
        if ($old->count() !== 1 || $new->count() !== 1 || $old[0]->id === $new[0]->id) {
            throw new RuntimeException('Old and new codes must each identify a distinct active investment record');
        }
        $payouts = DB::table('investor_payouts')
            ->where('investment_id', $old[0]->id)
            ->where('investor_id', $old[0]->investor_id)
            ->where('payout_type', $payoutType)
            ->where('original_profit_date', $date)
            // ->where($payoutType === 1 ? 'amount_pending' : 'payout_amount', $amount)
            ->where('amount_pending', $amount)
            ->whereNull('deleted_at')
            ->limit(2)->pluck('id');
        if ($payouts->count() !== 1) {
            throw new RuntimeException($payouts->isEmpty()
                // ? 'No exact payout match. For profit, enter the pending amount in the sheet.'
                ? 'No exact payout match. Enter the current pending amount in the sheet.'
                : 'Multiple exact payouts for this type, date and amount');
        }

        return [
            'oldId' => $old[0]->id,
            'newId' => $new[0]->id,
            'oldCode' => $oldCode,
            'newCode' => $newCode,
            'date' => $date,
            'amount' => $amount,
            'payoutId' => $payouts[0],
            'payoutType' => $payoutType,
        ];
    }

    private function processPayout(array $row, bool $apply, $paidMode): string
    {
        // dd($row);
        $investments = DB::table('investments')->whereIn('id', [$row['oldId'], $row['newId']])
            ->whereNull('deleted_at')->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $old = $investments->get($row['oldId']);
        $new = $investments->get($row['newId']);
        $payout = DB::table('investor_payouts')
            ->where('id', $row['payoutId'])
            ->where('investment_id', $row['oldId'])
            ->where('payout_type', $row['payoutType'])
            ->where('original_profit_date', $row['date'])
            // ->where($row['payoutType'] === 1 ? 'amount_pending' : 'payout_amount', $row['amount'])
            ->where('amount_pending', $row['amount'])
            ->whereNull('deleted_at')->lockForUpdate()->first();
        if (
            !$old || !$new || !$payout || $old->investment_code !== $row['oldCode'] ||
            $new->investment_code !== $row['newCode'] || $old->investor_id !== $payout->investor_id
        ) {
            return 'Investment or payout changed since matching';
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
        // if ($row['payoutType'] === 1 && $paid > 0) {
        if ($row['payoutType'] === 1 && $paid > 0) {
            $distributed = (int) round((float) $distributions->sum('amount_paid') * 100);
            if ($distributed !== $paid) {
                return 'Previous distributions do not match the amount already paid';
            }
            // } elseif ($paid > 0 || $distributions->exists()) {
        } elseif ($distributions->exists()) {
            return 'Existing payment or distribution';
        }

        $parents = $new->parent_investment_id === null ? [] : json_decode($new->parent_investment_id);
        if (!is_array($parents)) {
            return 'Existing parent value must be migrated to a JSON array';
        }
        if (!$apply) {
            return 'Eligible in preview';
        }
        if (!in_array((string) $old->id, array_map('strval', $parents), true)) {
            $parents[] = (int) $old->id;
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

        $now = now();
        DB::table('investments')->where('id', $old->id)->update([
            'has_reinvestment' => 1,
            'reinvested_count' => (int) $old->reinvested_count + 1,
            'updated_at' => $now,
        ]);
        DB::table('investments')->where('id', $new->id)->update([
            'reinvestment_or_not' => 1,
            'parent_investment_id' => json_encode($parents, JSON_THROW_ON_ERROR),
            'updated_at' => $now,
        ]);

        return 'Applied';
    }
}
