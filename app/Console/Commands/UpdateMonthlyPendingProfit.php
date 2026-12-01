<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Investment;
use App\Models\InvestmentProfitRecord;
use App\Models\InvestorPayout;
use Carbon\Carbon;
use DB;

class UpdateMonthlyPendingProfit extends Command
{
    protected $signature = 'profit:update-monthly-pending';
    protected $description = 'Update current month pending profit release for all investments';



    public function handle()
    {
        $now = now();


        // if ($now->day !== 1 || $now->hour !== 0 || $now->minute < 30) {
        //     return;
        // }

        $currentMonth = $now->startOfMonth();


        $currentMonthStart = $now->copy()->startOfMonth();
        // dd($currentMonthStart);
        $currentMonthEnd = $now->copy()->endOfMonth();

        // $investment = Investment::with('profitInterval')->find(525);

        // $rawTermDate = $investment?->getRawOriginal('termination_date');
        // $termDate = $rawTermDate ? Carbon::parse($rawTermDate)->startOfDay() : null;
        // $today = Carbon::today();
        // $cutoff = $termDate && $termDate->lt($today) ? $termDate : $today;

        // dd([
        //     'investment_status' => $investment?->investment_status,
        //     'terminate_status' => $investment?->terminate_status,
        //     'has_profit_interval' => $investment?->profitInterval !== null,
        //     'termination_date' => $rawTermDate,
        //     'catch_up_cutoff' => $cutoff->toDateString(),
        //     'bifurcation_handles_profit' => $termDate && DB::table('partial_withdrawal_bifurcations')
        //         ->where('investment_id', 525)
        //         ->whereDate('withdrawal_date', $termDate->toDateString())
        //         ->where('withdrawal_month_profit', '>', 0)
        //         ->whereNull('deleted_at')
        //         ->exists(),
        //     'march_record_passes_filters' => InvestmentProfitRecord::whereKey(10895)
        //         ->where('investment_id', 525)
        //         ->where('has_profit_amount', 1)
        //         ->where('profit_amount', '>', 0)
        //         ->whereDate('profit_release_month', '<=', $cutoff)
        //         ->exists(),
        // ]);

        Investment::with('profitInterval', 'investmentReferral')
            ->where('investment_status', 1)
            ->where('terminate_status', '!=', 2)
            ->chunkById(100, function ($investments) use ($currentMonthStart, $currentMonthEnd, $currentMonth) {
                // $found525 = $investments->contains(
                //     fn($investment) => (int) $investment->id === 525
                // );

                // $this->line('Investment 525 in this chunk: ' . ($found525 ? 'YES' : 'NO'));

                // return;

                foreach ($investments as $investment) {
                    // investor issue fix
                    // $termDate = $investment->termination_date
                    //     ? Carbon::parse($investment->termination_date)
                    //     : null;
                    $termDate = $investment->getRawOriginal('termination_date')
                        ? Carbon::parse($investment->getRawOriginal('termination_date'))->startOfDay()
                        : null;

                    // ----------------------------
                    // Partial withdrawal Payout
                    // ----------------------------

                    // Get partial withdrawal for current month partial  withdrawal
                    $withdrawal = DB::table('partial_withdrawal_bifurcations')
                        ->where('investment_id', $investment->id)
                        // ->whereMonth('withdrawal_date', $currentMonthStart->month)
                        // ->whereYear('withdrawal_date', $currentMonthStart->year)
                        ->whereDate('withdrawal_date', '<=', $currentMonthEnd)
                        ->where('payout_status', '!=', 2)
                        ->whereNull('deleted_at')
                        ->get();

                    if ($withdrawal->isNotEmpty()) {

                        foreach ($withdrawal as $wd) {

                            $exists = InvestorPayout::where('payout_type', 6)
                                ->where('investment_id', $investment->id)
                                ->where('bifurcation_id', $wd->id)
                                ->exists();

                            if (!$exists) {
                                print('withdraw 1 ---------------');
                                $this->createInvestorpayout(
                                    6,
                                    $currentMonthStart,
                                    $investment,
                                    $wd->balance_to_pay,
                                    $wd->id,
                                    Carbon::parse($wd->withdrawal_date),
                                    null
                                );
                            }
                        }
                    }
                    // ----------------------------
                    // PROFIT PAYOUT
                    // ----------------------------
                    // restore a missing next profit date from the profit records table
                    if ($investment->profitInterval && !$investment->next_profit_release_date && !$termDate) {

                        $nextRecord = InvestmentProfitRecord::where('investment_id', $investment->id)
                            ->where('has_profit_amount', 1)
                            ->whereNotExists(function ($q) {
                                $q->select(DB::raw(1))
                                    ->from('investor_payouts')
                                    ->whereColumn('investor_payouts.investment_profit_record_id', 'investment_profit_records.id')
                                    ->where('investor_payouts.payout_type', 1);
                                // add ->whereNull('investor_payouts.deleted_at') if InvestorPayout uses SoftDeletes
                            })
                            ->where('profit_amount', '>', 0)
                            ->orderBy('profit_release_month', 'asc')
                            ->first();

                        if ($nextRecord) {
                            $investment->next_profit_release_date = Carbon::parse($nextRecord->profit_release_month)->format('Y-m-d');
                            $investment->save();
                        }
                    }
                    // ----------------------------
                    // CATCH-UP: create payouts for due profit records that have none
                    // ----------------------------
                    // investor issue fix
                    // if ($investment->profitInterval && !$termDate) {
                    //     $dueRecords = InvestmentProfitRecord::where('investment_id', $investment->id)
                    //         ->where('has_profit_amount', 1)
                    //         ->where('profit_amount', '>', 0)
                    //         ->whereDate('profit_release_month', '<=', Carbon::today())
                    //         ->whereNotExists(function ($q) {
                    //             $q->select(DB::raw(1))
                    //                 ->from('investor_payouts')
                    //                 ->whereColumn('investor_payouts.investment_profit_record_id', 'investment_profit_records.id')
                    //                 ->where('investor_payouts.payout_type', 1)
                    //                 ->whereNull('investor_payouts.deleted_at');
                    //         })
                    //         ->get();

                    //     foreach ($dueRecords as $rec) {
                    //         print('catch-up profit record ' . $rec->id . ' ----------' . PHP_EOL);
                    //         $this->createInvestorpayout(
                    //             1,
                    //             $currentMonthStart,
                    //             $investment,
                    //             null,
                    //             null,
                    //             Carbon::parse($rec->getRawOriginal('profit_release_month')),
                    //             $rec
                    //         );
                    //     }
                    // }
                    $bifurcationHandlesProfit = $termDate && DB::table('partial_withdrawal_bifurcations')
                        ->where('investment_id', $investment->id)
                        ->whereDate('withdrawal_date', $termDate->toDateString())
                        ->where('withdrawal_month_profit', '>', 0)
                        ->whereNull('deleted_at')
                        ->exists();

                    // if ($investment->profitInterval && !$bifurcationHandlesProfit) {

                    // $runCatchUp = (int) $investment->investment_term_type === 2;

                    // if ($investment->profitInterval  && !$bifurcationHandlesProfit) {
                    //     // Never pay profit dated after today, or after the termination date
                    //     $cutoff = Carbon::today();
                    //     if ($termDate && $termDate->lt($cutoff)) {
                    //         $cutoff = $termDate->copy();
                    //     }

                    //     $dueRecords = InvestmentProfitRecord::where('investment_id', $investment->id)
                    //         ->where('has_profit_amount', 1)
                    //         ->where('profit_amount', '>', 0)
                    //         ->whereDate('profit_release_month', '<=', $cutoff)
                    //         ->whereNotExists(function ($q) {
                    //             $q->select(DB::raw(1))
                    //                 ->from('investor_payouts')
                    //                 ->whereColumn('investor_payouts.investment_profit_record_id', 'investment_profit_records.id')
                    //                 ->where('investor_payouts.payout_type', 1)
                    //                 ->whereNull('investor_payouts.deleted_at');
                    //         })
                    //         ->get();

                    //     foreach ($dueRecords as $rec) {
                    //         print('catch-up profit record ' . $rec->id . ' ----------' . PHP_EOL);

                    //         $this->createInvestorpayout(
                    //             1,                                   // payout type 1 = profit
                    //             $currentMonthStart,
                    //             $investment,
                    //             null,
                    //             null,
                    //             Carbon::parse($rec->getRawOriginal('profit_release_month')),
                    //             $rec
                    //         );
                    //     }
                    // }

                    if ($investment->profitInterval && $investment->next_profit_release_date) {
                        $nextProfitRelease = Carbon::parse($investment->next_profit_release_date);

                        // dd($investment);
                        // $monthsGap = 12 / $investment->profitInterval->no_of_installments;
                        // $monthsDiff = $nextProfitRelease->diffInMonths($currentMonth);

                        // if ($monthsDiff % $monthsGap !== 0) continue;
                        // if (!$nextProfitRelease->isSameMonth($currentMonth)) {
                        //     continue;
                        // }

                        // Check if next profit release is **within current month**
                        // if ($nextProfitRelease->between($currentMonthStart, $currentMonthEnd)) {
                        $payout = null;
                        $payoutMultiple = [];



                        // Get partial withdrawal for current month profit
                        $partialWithdrawal = DB::table('partial_withdrawal_bifurcations')
                            ->where('investment_id', $investment->id)
                            // ->whereMonth('withdrawal_date', $currentMonthStart->month)
                            // ->whereYear('withdrawal_date', $currentMonthStart->year)
                            ->whereDate('withdrawal_date', '<=', $currentMonthEnd)
                            ->where('profit_payout_status', '!=', 2)
                            ->whereNull('deleted_at')
                            ->get();

                        // @dump($partialWithdrawal, $investment->id);

                        // if ($nextProfitRelease->lt($currentMonthStart) || $nextProfitRelease->isSameMonth($currentMonth)) {
                        if (
                            ($nextProfitRelease->lt($currentMonthStart) || $nextProfitRelease->isSameMonth($currentMonth))
                            && $nextProfitRelease->lte(Carbon::today())
                        ) {
                            // @dump($partialWithdrawal, $investment->id);
                            // if ($termDate && ($termDate->isSameMonth($currentMonth) || $termDate->lt($nextProfitRelease))) {
                            //     // $investment->next_profit_release_date = $investment->next_profit_release_date;
                            //     $investment->next_profit_release_date = null;

                            //     $investment->save();
                            // } else {
                            //  CASE 1: Partial withdrawal in current month
                            if ($partialWithdrawal->isNotEmpty()) {
                                // @dump($partialWithdrawal);
                                // 👉 Profit from bifurcation
                                // $bifurcations = DB::table('partial_withdrawal_bifurcations')
                                //     ->where('investment_id', $investment->id)
                                //     ->whereMonth('withdrawal_date', $currentMonthStart->month)
                                //     ->whereYear('withdrawal_date', $currentMonthStart->year)
                                //     ->where('profit_payout_status', '!=', 2)
                                //     ->get();

                                foreach ($partialWithdrawal as $bifurcation) {
                                    // @dump($bifurcation);
                                    $exists = InvestorPayout::where('payout_type', 1)
                                        ->where('investment_id', $investment->id)
                                        ->where('bifurcation_id', $bifurcation->id)
                                        ->exists();

                                    if (
                                        !$exists && !empty($bifurcation->withdrawal_month_profit) &&
                                        (float) $bifurcation->withdrawal_month_profit > 0
                                    ) {
                                        print('partial bifur 1 ----------');
                                        $payout =  $this->createInvestorpayout(
                                            1,
                                            $currentMonthStart,
                                            $investment,
                                            $bifurcation->withdrawal_month_profit,
                                            $bifurcation->id,
                                            Carbon::parse($bifurcation->withdrawal_date),
                                            null
                                        );
                                    }
                                }
                            } else {
                                if ($nextProfitRelease->lt($currentMonthStart)) {
                                    $profitRecords = InvestmentProfitRecord::where('investment_id', $investment->id)
                                        ->whereRaw(
                                            "DATE_FORMAT(profit_release_month, '%Y-%m') <= ?",
                                            [$currentMonth->format('Y-m')]
                                        )
                                        ->where('has_profit_amount', 1)
                                        ->where('profit_amount', '>', 0)
                                        ->get();

                                    // ->toRawSql();

                                    if ($profitRecords->isNotEmpty()) {
                                        foreach ($profitRecords as $profitRecord) {
                                            $exists = InvestorPayout::where('payout_type', 1)
                                                ->where('investment_id', $investment->id)
                                                ->where('investment_profit_record_id', $profitRecord->id)
                                                ->exists();

                                            if (!$exists) {
                                                print('profit 1 -------------------');
                                                $payout =  $this->createInvestorpayout(
                                                    1,
                                                    $currentMonthStart,
                                                    $investment,
                                                    null,
                                                    null,
                                                    Carbon::parse($profitRecord->profit_release_month),
                                                    $profitRecord
                                                );

                                                if ($payout) {
                                                    $payoutMultiple[] = $payout;
                                                }
                                            }
                                        }
                                    }
                                } else {

                                    // $profitRecord = InvestmentProfitRecord::where('investment_id', $investment->id)
                                    //     ->whereMonth('profit_release_month', Carbon::parse($currentMonthStart)->month)
                                    //     ->whereYear('profit_release_month', Carbon::parse($currentMonthStart)->year)
                                    //     ->where('has_profit_amount', 1)
                                    //     ->first();
                                    // $profitRecordId = $profitRecord ? $profitRecord->id : null;
                                    // if ($profitRecord) {
                                    //     $payout = $this->createInvestorpayout(1, $currentMonthStart, $investment, null, null, $nextProfitRelease, $profitRecord);

                                    //     print('profit 2');
                                    // }

                                    $profitRecord = InvestmentProfitRecord::where('investment_id', $investment->id)
                                        ->whereMonth('profit_release_month', $currentMonthStart->month)
                                        ->whereYear('profit_release_month', $currentMonthStart->year)
                                        ->where('has_profit_amount', 1)
                                        ->where('profit_amount', '>', 0)
                                        ->first();

                                    $profitRecordId = $profitRecord ? $profitRecord->id : null;

                                    if ($profitRecord) {

                                        $exists = InvestorPayout::where('payout_type', 1)
                                            ->where('investment_id', $investment->id)
                                            ->where('investment_profit_record_id', $profitRecord->id)
                                            ->exists();

                                        if (!$exists) {
                                            print('profit 2 ----------------- ');
                                            $payout = $this->createInvestorpayout(
                                                1,
                                                $currentMonthStart,
                                                $investment,
                                                null,
                                                null,
                                                $nextProfitRelease,
                                                $profitRecord
                                            );
                                        }
                                    }
                                }
                                // }

                            }

                            // dd($payout);
                            if ($termDate && ($termDate->isSameMonth($currentMonth) || $termDate->lt($nextProfitRelease))) {
                                // $investment->next_profit_release_date = $investment->next_profit_release_date;
                                $investment->next_profit_release_date = null;

                                $investment->save();
                            }
                        }
                        // if ($payout) {

                        // if (!empty($payoutMultiple)) {
                        //     $outstandingProfit = collect($payoutMultiple)
                        //         ->sum(function ($payout) {
                        //             return $payout->amount_pending ?? $payout->pending_amount ?? 0;
                        //         });
                        // } else {
                        //     $outstandingProfit = $payout->amount_pending;
                        // }

                        $allProfitPayouts = InvestorPayout::where('investment_id', $investment->id)
                            ->where('payout_type', 1)
                            ->get();

                        $outstandingProfit = $allProfitPayouts->sum('amount_pending');

                        // $outstandingProfit += $payout->pending_amount;
                        $investment->update([
                            'outstanding_profit' => $outstandingProfit,
                            'is_profit_processed' => ($outstandingProfit > 0) ? 1 : 0,
                        ]);
                        // }
                        // dd($investment->investmentReferral->next_referral_commission_release_date);

                    }

                    // ----------------------------
                    // REFERRAL PAYOUT
                    // ----------------------------
                    if ($investment->investmentReferral && $investment->next_referral_commission_release_date && ($investment->investmentReferral->referral_commission_status !== 1)) {
                        // dd('text');
                        $nextReferralRelease = Carbon::parse($investment->next_referral_commission_release_date);

                        // Check if next referral commission release is **within current month**
                        // if ($nextReferralRelease->between($currentMonthStart, $currentMonthEnd)) {
                        if ($nextReferralRelease->lt($currentMonthStart) || $nextReferralRelease->isSameMonth($currentMonth)) {
                            if ($termDate && ($termDate->isSameMonth($currentMonth) || $termDate->lt($nextReferralRelease))) {
                                // $investment->next_referral_commission_release_date = $investment->next_referral_commission_release_date;
                                $investment->next_referral_commission_release_date = null;
                                $investment->save();
                            } else {

                                $exists = InvestorPayout::where('payout_type', 2)
                                    ->where('investment_id', $investment->id)
                                    ->where('payout_release_month', $currentMonthStart->format('Y-m'))
                                    ->exists();
                                if (!$exists) {
                                    print('referral payout 2 -------------');
                                    $this->createInvestorpayout(2, $currentMonthStart, $investment);
                                }
                            }
                        }
                    }

                    // ----------------------------
                    // TERMINATION PAYOUT
                    // ----------------------------
                    // if ($investment->terminate_status == 1 && $investment->termination_date) {
                    //     // dd("test");
                    //     $terminationDate = Carbon::parse($investment->termination_date);

                    //     // Check if termination date is **within current month**
                    //     // if ($terminationDate->between($currentMonthStart, $currentMonthEnd)) {
                    //     if ($terminationDate->lt($currentMonthStart) || $terminationDate->isSameMonth($currentMonth)) {
                    //         // dd("test");
                    //         $this->createInvestorpayout(3, $currentMonthStart, $investment);
                    //         if ($investment->termination_outstanding != 0) {
                    //             $this->createInvestorpayout(4, $currentMonthStart, $investment);
                    //         }
                    //     }
                    // }
                }
            });


        $this->info('Monthly profit payout records generated successfully.');
    }
    public function createInvestorpayout(
        $payout_type,
        $currentMonth,
        $investment,
        $amountOverride = null,
        $bifurcationId = null,
        $originalDate = null,
        $profitRecord = null
    ) {
        return DB::transaction(function () use (
            $investment,
            $currentMonth,
            $payout_type,
            $amountOverride,
            $bifurcationId,
            $originalDate,
            $profitRecord
        ) {

            $amount = 0;
            $payoutReferrenceId = null;
            $org = $originalDate ? $originalDate->copy() : null;

            switch ($payout_type) {

                case 1: // PROFIT
                    // var_dump([
                    //     'investment'    => $investment->id,
                    //     'payout_type'   => $payout_type,
                    //     'amountOverride' => $amountOverride,
                    //     'bifurcationId' => $bifurcationId,
                    //     'originalDate'  => $originalDate,
                    //     'profitRecord'  => $profitRecord,
                    // ]);
                    if ($amountOverride > 0) { //partial withdrwal
                        $amount = $amountOverride;
                        $payoutReferrenceId = $bifurcationId;
                    } else { //profit payout

                        // // if ($originalDate->startOfMonth() != $currentMonth) {
                        // if (!$originalDate->isSameMonth($currentMonth)) {
                        //     // $amount = $investment->profit_amount_per_interval;
                        //     $amount = $profitRecord->profit_amount;
                        // } else {
                        //     // $amount = ($investment->profit_amount_per_interval) + ($investment->outstanding_profit);
                        //     $amount = ($profitRecord->profit_amount) + ($investment->outstanding_profit);
                        // }
                        $amount = $profitRecord->profit_amount;
                    }
                    $investorId = $investment->investor_id;
                    break;
                case 2: // REFERRAL
                    $referral = $investment->investmentReferral;

                    $amount = 0;
                    $investorId = null;
                    $payoutReferrenceId = null;

                    if ($referral) {
                        $amount = $referral->referral_commission_amount;
                        $investorId = $referral->investor_referror_id;
                        $payoutReferrenceId = $referral->id;


                        // Adjust based on frequency
                        // switch ($referral->referral_commission_frequency_id) {

                        //     case 1: // Full payout at once
                        //         $amount = $amount / 1; // basically unchanged
                        //         break;
                        //     case 2: // Twice
                        //         $amount = $amount / 2;
                        //         break;
                        //     case 3: // Monthly
                        //         $amount = $amount / 12;
                        //         break;
                        // }
                        switch ($referral->payment_terms_id) {

                            case 1: // end of year
                                $amount = $amount / 1;
                                break;
                            case 2: // monthly
                                $amount = $amount / 12;
                                break;
                            case 3: // on contract date
                                $amount = $amount / 1;
                                break;
                            case 4: //every two months
                                $amount = $amount / 6;
                                break;
                            case 5: // twice in an year
                                $amount = $amount / 2;
                                break;
                        }
                    }
                    break;

                case 3: // TERMINATION
                    // $amount = ($investment->investment_amount) + ($investment->outstanding_profit);
                    $amount = $investment->investment_amount;
                    $investorId = $investment->investor_id;
                    break;
                // case 4: // PENDING PROFIT
                //     $amount = $investment->termination_outstanding;
                //     $investorId = $investment->investor_id;
                //     break;
                // case 5: // PENDING COMMISSION
                //     $referral = $investment->investmentReferral;
                //     if ($referral) {
                //         $amount = $investment->termination_referral_commission_outstanding;
                //         $investorId = $referral->investor_referror_id;
                //         $payoutReferrenceId = $referral->id;
                //     }
                //     break;
                case 6: // Partial Withdrawal
                    $amount = $amountOverride ?? 0;
                    $payoutReferrenceId = $bifurcationId;
                    $investorId = $investment->investor_id;
                    break;
            }

            return  InvestorPayout::firstOrCreate(
                [

                    'investment_id'        => $investment->id,
                    'investor_id'          => $investorId,
                    'payout_reference_id'  => $payoutReferrenceId ?? null,
                    'investment_profit_record_id' => $profitRecord->id ?? null,
                    'bifurcation_id'       => $bifurcationId,
                    'payout_type'          => $payout_type,
                    'payout_release_month' => $currentMonth->format('Y-m'),
                    'original_profit_date' => $org?->format('Y-m-d')
                ],
                [

                    'payout_amount'  => $amount,
                    'amount_pending' => $amount,
                    'is_processed'   => 0,
                ]
            );
            // dd($data);

            // return $payout;
        });
    }
}
