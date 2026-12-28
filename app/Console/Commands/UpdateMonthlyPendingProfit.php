<?php

namespace App\Console\Commands;

use App\Models\Investment;
use App\Models\InvestmentProfitRecord;
use App\Models\InvestorPayout;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class UpdateMonthlyPendingProfit extends Command
{
    protected $signature = 'profit:update-monthly-pending';
    protected $description = 'Generate pending investment payout records';

    // 1. Command entry point and investment selection
    public function handle(): int
    {
        $today = CarbonImmutable::today();

        Investment::query()
            ->where('investment_status', 1)
            ->where('terminate_status', '!=', 2)
            ->chunkById(100, function ($investments) use ($today) {
                foreach ($investments as $candidate) {
                    DB::transaction(function () use ($candidate, $today) {
                        // Recheck eligibility under a write lock so overlapping runs
                        // of this command process an investment one at a time.
                        $investment = Investment::with('profitInterval', 'investmentReferral')
                            ->where('investment_status', 1)
                            ->where('terminate_status', '!=', 2)
                            ->lockForUpdate()
                            ->find($candidate->id);

                        if ($investment) {
                            $this->processInvestment($investment, $today);
                        }
                    }, 3);
                }
            });

        $this->info('Monthly profit payout records generated successfully.');

        return self::SUCCESS;
    }

    // 2. Decide which payout paths apply to this investment
    private function processInvestment(Investment $investment, CarbonImmutable $today): void
    {
        $rawTerminationDate = $investment->getRawOriginal('termination_date');
        $terminationDate = $rawTerminationDate
            ? CarbonImmutable::parse($rawTerminationDate)->startOfDay()
            : null;

        $withdrawals = DB::table('partial_withdrawal_bifurcations')
            ->where('investment_id', $investment->id)
            ->whereNull('deleted_at');

        $requestedLongTermTermination = (int) $investment->investment_term_type === 1
            && (int) $investment->terminate_status === 1;

        if ($requestedLongTermTermination && !$terminationDate) {
            $this->warn("Investment {$investment->id}: termination date is missing.");
            return;
        }

        $ordinaryWithdrawals = clone $withdrawals;

        if ($requestedLongTermTermination) {
            // The final withdrawal is handled separately on its effective date.
            $ordinaryWithdrawals->whereDate('withdrawal_date', '!=', $terminationDate->toDateString());
        }

        // Ordinary principal withdrawals retain the existing month-end cutoff.
        $principalRows = (clone $ordinaryWithdrawals)
            ->whereDate('withdrawal_date', '<=', $today->endOfMonth()->toDateString())
            ->where('payout_status', '!=', 2)
            ->orderBy('id')
            ->get();

        foreach ($principalRows as $row) {
            $this->queueWithdrawalPayout($investment, $row, 6, $today);
        }

        if ($requestedLongTermTermination) {
            // The termination month belongs to the settlement. Only earlier
            // months can generate payouts from the regular profit schedule.
            $eligible = $this->unpaidSchedule($investment)
                ->whereDate('profit_release_month', '<', $terminationDate->startOfMonth()->toDateString());

            if ($investment->profitInterval) {
                $this->queueDueSchedule($investment, $eligible, $today);
            }

            $this->syncNextProfitDate($investment, $eligible);

            // Queue final profit and settlement for the full current batch month.
            if ($terminationDate->lte($today->endOfMonth())) {
                $this->queueTerminationSettlement($investment, $withdrawals, $terminationDate, $today);
            }
        } elseif (
            (int) $investment->investment_term_type === 2
            && (int) $investment->terminate_status === 1
            && $terminationDate
            && $investment->profitInterval
        ) {
            $this->processShortTermTerminationProfit($investment, $withdrawals, $terminationDate, $today);
        } elseif ($investment->profitInterval) {
            $this->processRegularProfit($investment, $ordinaryWithdrawals, $terminationDate, $today);
        }

        // Recalculate outstanding profit from the payout rows, including
        // pending rows that were created in previous batches.
        $outstanding = InvestorPayout::where('investment_id', $investment->id)
            ->where('payout_type', 1)
            ->whereNull('deleted_at')
            ->sum('amount_pending');

        $investment->fill([
            'outstanding_profit' => $outstanding,
            'is_profit_processed' => $outstanding > 0 ? 1 : 0,
        ]);

        if ($investment->isDirty()) {
            $investment->save();
        }

        $this->processReferral($investment, $terminationDate, $today);
    }

    // 3a. Requested short-term termination uses the schedule through the final month
    private function processShortTermTerminationProfit(
        Investment $investment,
        $withdrawals,
        CarbonImmutable $terminationDate,
        CarbonImmutable $today
    ): void {
        $terminationMonthStart = $terminationDate->startOfMonth()->toDateString();
        $eligible = $this->unpaidSchedule($investment)
            ->whereDate('profit_release_month', '<=', $terminationDate->endOfMonth()->toDateString());

        // Older runs may already have queued final profit against the withdrawal.
        // Hold the same month's schedule for review if that payout still exists.
        $finalWithdrawalIds = (clone $withdrawals)
            ->whereDate('withdrawal_date', $terminationDate->toDateString())
            ->select('id');

        if (InvestorPayout::where('investment_id', $investment->id)
            ->where('payout_type', 1)
            ->whereNull('deleted_at')
            ->whereIn('bifurcation_id', $finalWithdrawalIds)
            ->exists()
        ) {
            $eligible->whereDate('profit_release_month', '<', $terminationMonthStart);
            $this->warn("Investment {$investment->id}: review existing withdrawal profit before paying the termination-month schedule.");
        }

        $this->queueDueSchedule($investment, $eligible, $today);
        $this->syncNextProfitDate($investment, $eligible);
    }

    // 3b. Regular profit for investments outside the requested termination paths
    private function processRegularProfit(
        Investment $investment,
        $withdrawals,
        ?CarbonImmutable $terminationDate,
        CarbonImmutable $today
    ): void {
        $eligible = $this->unpaidSchedule($investment);

        // A full ordinary withdrawal can leave the investment active without a termination date.
        $cutoff = (clone $withdrawals)
            ->where('withdrawal_amount', '>', 0)
            ->where('balance_amount', 0)
            ->whereNotNull('withdrawal_date')
            ->orderByDesc('withdrawal_date')
            ->orderByDesc('id')
            ->value('withdrawal_date');
        $fullyWithdrawn = $cutoff && is_numeric($investment->investment_amount)
            && (float) $investment->investment_amount === 0.0;
        if ($fullyWithdrawn) {
            // $eligible->whereDate('profit_release_month', '<', CarbonImmutable::parse($cutoff)->toDateString());
            $eligible->whereDate('profit_release_month', '<', CarbonImmutable::parse($cutoff)->startOfMonth()->toDateString());
        }

        if ($terminationDate) {
            $eligible->whereDate('profit_release_month', '<=', $terminationDate->toDateString());
        }

        // Preserve withdrawal-profit priority for ordinary withdrawals and short-term cases.
        // if (!$investment->next_profit_release_date && !$terminationDate) {
        if ($fullyWithdrawn || (!$investment->next_profit_release_date && !$terminationDate)) {
            $this->syncNextProfitDate($investment, $eligible);
        }

        $next = $investment->next_profit_release_date
            ? CarbonImmutable::parse($investment->next_profit_release_date)->startOfDay()
            : null;

        // if ($next && $next->lte($today->endOfMonth())) {
        // Final withdrawal profit can still be due after the schedule runs out.
        if ($fullyWithdrawn || ($next && $next->lte($today->endOfMonth()))) {
            $withdrawalProfits = (clone $withdrawals)
                ->whereDate('withdrawal_date', '<=', $today->endOfMonth()->toDateString())
                ->where('profit_payout_status', '!=', 2)
                ->orderBy('id')
                ->get();

            if ($withdrawalProfits->isNotEmpty()) {
                foreach ($withdrawalProfits as $row) {
                    $this->queueWithdrawalPayout($investment, $row, 1, $today);
                }
                // } elseif ($next->lt($today->startOfMonth())) {
            } elseif ($fullyWithdrawn || $next->lt($today->startOfMonth())) {
                // An overdue release date allows catch-up across earlier months.
                $this->queueDueSchedule($investment, $eligible, $today);
            } else {
                // Queue every eligible scheduled record in the current batch month.
                $currentMonthSchedule = (clone $eligible)
                    ->whereYear('profit_release_month', $today->year)
                    ->whereMonth('profit_release_month', $today->month)
                    ->orderBy('profit_release_month')
                    ->orderBy('id')
                    ->get();

                foreach ($currentMonthSchedule as $record) {
                    $this->queueScheduledProfit($investment, $record, $today);
                }
            }
        }

        $this->syncNextProfitDate($investment, $eligible);
    }

    // 4. Shared eligibility rules for scheduled profit and the next release date
    private function unpaidSchedule(Investment $investment)
    {
        return InvestmentProfitRecord::where('investment_id', $investment->id)
            ->where('has_profit_amount', 1)
            ->where('profit_amount', '>', 0)
            ->whereNotNull('profit_release_month')
            ->where(function ($query) {
                $query->whereNull('release_status')->orWhere('release_status', '!=', 'released');
            })
            // A linked payout in any batch already represents this record.
            ->whereNotExists(function ($query) {
                $query->selectRaw('1')
                    ->from('investor_payouts')
                    ->whereColumn('investor_payouts.investment_id', 'investment_profit_records.investment_id')
                    ->whereColumn('investor_payouts.investment_profit_record_id', 'investment_profit_records.id')
                    ->where('investor_payouts.payout_type', 1)
                    ->whereNull('investor_payouts.deleted_at');
            });
    }

    // 5. Advance or clear the next scheduled profit date
    private function syncNextProfitDate(Investment $investment, $eligible): void
    {
        $record = (clone $eligible)->orderBy('profit_release_month')->orderBy('id')
            ->first(['profit_release_month']);
        $date = $record?->getRawOriginal('profit_release_month');

        $investment->next_profit_release_date = $date
            ? CarbonImmutable::parse($date)->toDateString()
            : null;
    }

    // 6. Create scheduled payouts, using each record's own release date
    private function queueDueSchedule(Investment $investment, $eligible, CarbonImmutable $today): void
    {
        // Include arrears and scheduled profit through the end of the batch month.
        $records = (clone $eligible)
            ->whereDate('profit_release_month', '<=', $today->endOfMonth()->toDateString())
            ->orderBy('profit_release_month')
            ->orderBy('id')
            ->get();

        foreach ($records as $record) {
            $this->queueScheduledProfit($investment, $record, $today);
        }
    }

    private function queueScheduledProfit(
        Investment $investment,
        InvestmentProfitRecord $record,
        CarbonImmutable $today
    ): void {
        $this->createInvestorpayout(
            1,
            $today,
            $investment,
            null,
            null,
            CarbonImmutable::parse($record->getRawOriginal('profit_release_month')),
            $record
        );
    }

    // 7. Long-term termination settlement and final-month profit
    private function queueTerminationSettlement(
        Investment $investment,
        $withdrawals,
        CarbonImmutable $terminationDate,
        CarbonImmutable $today
    ): void {
        $matches = (clone $withdrawals)
            ->whereDate('withdrawal_date', $terminationDate->toDateString())
            ->limit(2)
            ->get();

        // An ambiguous match needs review before either final payout is created.
        if ($matches->count() !== 1) {
            $this->warn("Investment {$investment->id}: expected one withdrawal row for termination on "
                . $terminationDate->toDateString() . '. Final payouts need review.');
            return;
        }

        $row = $matches->first();

        // Principal and profit have separate payout statuses and can be processed separately.
        if ((int) $row->payout_status !== 2) {
            $this->queueWithdrawalPayout($investment, $row, 6, $today);
        }

        if ((int) $row->profit_payout_status !== 2) {
            // Check for an earlier scheduled payout for the same termination month.
            $monthStart = $terminationDate->startOfMonth()->toDateString();
            $monthEnd = $terminationDate->endOfMonth()->toDateString();
            $scheduledPayoutExists = InvestorPayout::where('investment_id', $investment->id)
                ->where('payout_type', 1)
                ->whereNotNull('investment_profit_record_id')
                ->whereNull('deleted_at')
                ->where(function ($query) use ($monthStart, $monthEnd) {
                    $query->whereBetween('original_profit_date', [$monthStart, $monthEnd])
                        ->orWhereExists(function ($schedule) use ($monthStart, $monthEnd) {
                            $schedule->selectRaw('1')
                                ->from('investment_profit_records')
                                ->whereColumn('investment_profit_records.id', 'investor_payouts.investment_profit_record_id')
                                ->whereDate('profit_release_month', '>=', $monthStart)
                                ->whereDate('profit_release_month', '<=', $monthEnd);
                        });
                })
                ->exists();

            if ($scheduledPayoutExists && $row->withdrawal_month_profit > 0) {
                $this->warn("Investment {$investment->id}: existing scheduled profit in the termination month. "
                    . "Review before generating final profit for withdrawal {$row->id}.");
                return;
            }

            $this->queueWithdrawalPayout($investment, $row, 1, $today);
        }
    }

    // 8. Read principal or profit from the per-investment withdrawal record
    private function queueWithdrawalPayout(
        Investment $investment,
        object $row,
        int $type,
        CarbonImmutable $today
    ): void {
        $amount = $type === 6 ? $row->balance_to_pay : $row->withdrawal_month_profit;

        if ($amount > 0) {
            $this->createInvestorpayout(
                $type,
                $today,
                $investment,
                $amount,
                $row->id,
                CarbonImmutable::parse($row->withdrawal_date)
            );
        }
    }

    // 9. Apply the referral commission timing and termination rules
    private function processReferral(
        Investment $investment,
        ?CarbonImmutable $terminationDate,
        CarbonImmutable $today
    ): void {
        $referral = $investment->investmentReferral;

        if (
            !$referral || !$investment->next_referral_commission_release_date
            || (int) $referral->referral_commission_status === 1
        ) {
            return;
        }

        $releaseDate = CarbonImmutable::parse($investment->next_referral_commission_release_date);

        if ($releaseDate->gt($today->endOfMonth())) {
            return;
        }

        if ($terminationDate && ($terminationDate->isSameMonth($today) || $terminationDate->lt($releaseDate))) {
            $investment->next_referral_commission_release_date = null;
            $investment->save();
            return;
        }

        $this->createInvestorpayout(2, $today, $investment);
    }

    // 10. Resolve payout amounts, check for existing rows, and save pending payouts
    public function createInvestorpayout(
        $payout_type,
        $currentMonth,
        $investment,
        $amountOverride = null,
        $bifurcationId = null,
        $originalDate = null,
        $profitRecord = null
    ) {
        $type = (int) $payout_type;
        $investorId = $investment->investor_id;
        $referenceId = $bifurcationId;
        $recordId = $profitRecord?->id;
        $batchMonth = $currentMonth->format('Y-m');
        $identity = ['investment_id' => $investment->id, 'payout_type' => $type];

        switch ($type) {
            case 1: // Profit: identify it by the schedule row or withdrawal row.
                $amount = $bifurcationId !== null ? $amountOverride : $profitRecord?->profit_amount;
                if ($bifurcationId !== null) {
                    $identity['bifurcation_id'] = $bifurcationId;
                } elseif ($recordId !== null) {
                    $identity['investment_profit_record_id'] = $recordId;
                } else {
                    return null;
                }
                break;

            case 2: // Referral commission: one payout per investment and batch.
                $referral = $investment->investmentReferral;
                if (!$referral) {
                    return null;
                }
                $divisor = match ((int) $referral->payment_terms_id) {
                    2 => 12,
                    4 => 6,
                    5 => 2,
                    default => 1,
                };
                $amount = $referral->referral_commission_amount / $divisor;
                $investorId = $referral->investor_referror_id;
                $referenceId = $referral->id;
                $identity['payout_release_month'] = $batchMonth;
                break;

            case 3: // Standalone termination principal, retained for existing callers.
                $amount = $investment->investment_amount;
                $identity['payout_release_month'] = $batchMonth;
                $identity['original_profit_date'] = $originalDate?->format('Y-m-d');
                break;

            case 6: // Withdrawal or settlement principal: one payout per withdrawal row.
                if ($bifurcationId === null) {
                    return null;
                }
                $amount = $amountOverride;
                $identity['bifurcation_id'] = $bifurcationId;
                break;

            default:
                return null;
        }

        if ($amount <= 0) {
            return null;
        }

        // The lookup uses the payout identity. The batch month and original
        // date are stored on creation for reporting.
        $payout = InvestorPayout::query()->whereNull('deleted_at')->firstOrCreate($identity, [
            'investor_id' => $investorId,
            'payout_reference_id' => $referenceId,
            'investment_profit_record_id' => $recordId,
            'bifurcation_id' => $bifurcationId,
            'payout_release_month' => $batchMonth,
            'original_profit_date' => $originalDate?->format('Y-m-d'),
            'payout_amount' => $amount,
            'amount_pending' => $amount,
            'is_processed' => 0,
        ]);

        if ($payout->wasRecentlyCreated) {
            $this->line("Created payout {$payout->id} for investment {$investment->id}, type {$type}, "
                . 'source ' . ($recordId ?? $bifurcationId ?? $referenceId ?? 'none'));
        }

        return $payout;
    }
}
