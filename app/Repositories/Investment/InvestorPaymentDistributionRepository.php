<?php

namespace App\Repositories\Investment;

use App\Models\Investment;
use App\Models\InvestorPaymentDistribution;
use App\Models\InvestorPayout;
use Carbon\Carbon;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class InvestorPaymentDistributionRepository
{
    public function all()
    {
        return InvestorPaymentDistribution::all();
    }

    public function find($id)
    {
        return InvestorPaymentDistribution::findOrFail($id);
    }


    public function create($data)
    {
        return InvestorPaymentDistribution::create($data);
    }
    public function update(int $id, array $data)
    {
        $investmentDocument = InvestorPaymentDistribution::findOrFail($id);
        return $investmentDocument->update($data);
    }

    public function createMany(array $dataArray)
    {
        $detId = [];
        foreach ($dataArray as $data) {
            $detId[] = InvestorPaymentDistribution::create($data);
        }
        return  $detId;
    }

    public function updateMany(array $data)
    {
        $detId = [];
        foreach ($data as $key => $value) {
            $paymentdet = $this->find($key);
            $paymentdet->update($value);

            $detId[] = $key;
        }
        return  $detId;
    }

    // public function getPendings(array $filters = []): Builder
    // {
    //     $nextWeek = Carbon::today()
    //         ->addDays(7)
    //         ->endOfDay();

    //     $permittedCompanyIds = getUserPermittedCompanyIds(
    //         auth()->id(),
    //         'finance.payout'
    //     );

    //     $filter = $filters['filter'] ?? [];

    //     $query = InvestorPayout::query()
    //         ->with([
    //             'investor:id,investor_code,investor_name,investor_mobile,payment_mode_id',

    //             'investment:id,investment_code,next_profit_release_date,next_referral_commission_release_date,terminate_status,termination_date,company_id,payout_batch_id',
    //         ])
    //         ->whereColumn(
    //             'investor_payouts.payout_amount',
    //             '>',
    //             'investor_payouts.amount_paid'
    //         )
    //         ->where('investor_payouts.is_processed', 0)


    //         ->whereHas('investment', function ($query) use (
    //             $permittedCompanyIds
    //         ) {
    //             $query->whereIn(
    //                 'company_id',
    //                 $permittedCompanyIds
    //             );
    //         });

    //     if (empty($filter)) {
    //         $query->where(function ($query) use ($nextWeek) {
    //             /*
    //          * Each payout is checked against its own release date.
    //          * This keeps older unpaid payouts visible even when the
    //          * investment's next release date has advanced.
    //          */
    //             $query
    //                 ->whereNotNull(
    //                     'investor_payouts.payout_release_month'
    //                 )
    //                 ->whereDate(
    //                     'investor_payouts.payout_release_month',
    //                     '<=',
    //                     $nextWeek->toDateString()
    //                 );
    //         });
    //     }

    //     if (!empty($filter['month'])) {
    //         $query->whereMonth(
    //             'investor_payouts.original_profit_date',
    //             (int) $filter['month']
    //         );
    //     }

    //     if (!empty($filter['batch_id'])) {
    //         $query->whereHas(
    //             'investment',
    //             function ($query) use ($filter) {
    //                 $query->where(
    //                     'payout_batch_id',
    //                     $filter['batch_id']
    //                 );
    //             }
    //         );
    //     }

    //     if (!empty($filter['investor_id'])) {
    //         $query->where(
    //             'investor_payouts.investor_id',
    //             $filter['investor_id']
    //         );
    //     }

    //     if (!empty($filter['investment_id'])) {
    //         $query->where(
    //             'investor_payouts.investment_id',
    //             $filter['investment_id']
    //         );
    //     }

    //     return $query->orderBy(
    //         'investor_payouts.payout_release_month'
    //     );
    // }

    public function getPendings(array $filters = []): \Illuminate\Database\Eloquent\Builder
    {
        $permittedCompanyIds = getUserPermittedCompanyIds(
            auth()->id(),
            'finance.payout'
        );

        $filter = $filters['filter'] ?? [];

        $query = InvestorPayout::query()
            ->with([
                'investor:id,investor_code,investor_name,investor_email,investor_mobile,payment_mode_id',

                'investor.paymentMode',

                'investor.primaryBank.bankMaster',

                'investment:id,investment_code,company_id,payout_batch_id,terminate_status,next_profit_release_date,next_referral_commission_release_date,termination_date',

                'investment.company:id,company_name',
            ])

            ->whereColumn(
                'investor_payouts.payout_amount',
                '>',
                'investor_payouts.amount_paid'
            )

            ->where('investor_payouts.is_processed', 0)

            ->whereHas('investment', function ($query) use ($permittedCompanyIds) {
                $query->whereIn('company_id', $permittedCompanyIds);
            });

        if (!empty($filter['month'])) {
            $month = (int) $filter['month'];

            if ($month >= 1 && $month <= 12) {
                $query->whereMonth(
                    'investor_payouts.original_profit_date',
                    $month
                );
            }
        }

        if (!empty($filter['year'])) {
            $year = (int) $filter['year'];

            if ($year >= 2022 && $year <= date('Y') + 2) {
                $query->whereYear(
                    'investor_payouts.original_profit_date',
                    $year
                );
            }
        }

        if (!empty($filter['batch_id'])) {
            $query->whereHas('investment', function ($q) use ($filter) {
                $q->where('payout_batch_id', $filter['batch_id']);
            });
        }

        if (!empty($filter['investor_id'])) {
            $query->where(
                'investor_payouts.investor_id',
                $filter['investor_id']
            );
        }

        if (!empty($filter['investment_id'])) {
            $query->where(
                'investor_payouts.investment_id',
                $filter['investment_id']
            );
        }

        if (!empty($filter['company_id'])) {
            $query->whereHas('investment', function ($q) use ($filter) {
                $q->where('company_id', $filter['company_id']);
            });
        }


        return $query;
    }



    public function getDistributedList(array $filters = []): Builder
    {

        $fromDate = now()->startOfMonth()->toDateString();
        $todate = now()->toDateString();

        $permittedCompanyIds = getUserPermittedCompanyIds(auth()->user()->id, 'finance.payout');

        $query = InvestorPaymentDistribution::query()
            ->with([
                'investorPayout',
                'Investor',
                'investorPayout.investment',
                'investorPayout.investmentReferral',
                'investment:id,investment_code,company_id',   // NEW
                'investment.company:id,company_name',
                'paymentMode',
                'paidBank'
            ]);

        $query->whereHas('investment', function ($q) use ($permittedCompanyIds) {
            $q->whereIn('company_id', $permittedCompanyIds);
        });


        if (!empty($filters['filter'])) {
            $filter = $filters['filter'];


            if (!empty($filter['date_From'])) {
                $fromDate = $filter['date_From'];
            }

            if (!empty($filter['date_To'])) {
                $todate = $filter['date_To'];
            }
            if (!empty($filter['investment_id'])) {
                $query->whereHas('investorPayout.investment', function ($q) use ($filter) {
                    $q->where('id', $filter['investment_id']);
                });
            }
        }



        if (!empty($filter['investment_id'])) {
            $query->whereHas('investorPayout.investment', function ($q) use ($filter) {
                $q->where('id', $filter['investment_id']);
            });
        }

        // NEW: investor filter
        if (!empty($filter['investor_id'])) {
            $query->where('investor_payment_distributions.investor_id', $filter['investor_id']);
        }

        // NEW: company filter
        if (!empty($filter['company_id'])) {
            $query->whereHas('investment', function ($q) use ($filter) {
                $q->where('company_id', $filter['company_id']);
            });
        }

        $query->whereBetween('investor_payment_distributions.paid_date', [
            $fromDate,
            $todate
        ]);


        return $query;
    }

    public function getFifoPendings(
        int $investorId,
        int $companyId,
        bool $lock = false,
        ?int $month = null,
        ?int $year = null
    ) {
        $query = InvestorPayout::query()
            ->with([
                'investor:id,investor_code,investor_name',
                'investment:id,investment_code,company_id,terminate_status',
            ])
            ->where('investor_payouts.investor_id', $investorId)
            ->where('investor_payouts.is_processed', 0)
            ->whereColumn('investor_payouts.payout_amount', '>', 'investor_payouts.amount_paid')
            ->whereHas('investment', fn($q) => $q->where('company_id', $companyId));

        if ($year && $month) {
            $start = Carbon::create($year, $month, 1)->startOfMonth();
            $query->where('investor_payouts.original_profit_date', '>=', $start->toDateString())
                ->where('investor_payouts.original_profit_date', '<', $start->copy()->addMonth()->toDateString());
        } elseif ($year) {
            $query->where('investor_payouts.original_profit_date', '>=', "{$year}-01-01")
                ->where('investor_payouts.original_profit_date', '<', ($year + 1) . '-01-01');
        } elseif ($month) {
            // month without year: spans all years, cannot use the range index
            $query->whereMonth('investor_payouts.original_profit_date', $month);
        }

        $query->orderByRaw('investor_payouts.original_profit_date IS NULL')
            ->orderBy('investor_payouts.original_profit_date', 'asc')
            ->orderBy('investor_payouts.id', 'asc');

        if ($lock) {
            $query->lockForUpdate(); // only inside DB::transaction
        }

        return $query->get();
    }
}
