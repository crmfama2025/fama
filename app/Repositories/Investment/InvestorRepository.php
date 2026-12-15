<?php

namespace App\Repositories\Investment;

use App\Models\Investor;
use App\Models\InvestorGuardianDetail;
use App\Models\InvestorLedger;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class InvestorRepository
{
    public function all()
    {
        return Investor::all();
    }
    public function allActive()
    {
        return Investor::where('status', 1)->get();
    }

    public function getAllActiveHaveInvestments()
    {
        return Investor::whereHas('investments')->where('status', 1)->get();
    }

    public function find($id)
    {
        return Investor::findOrFail($id);
    }

    public function getByName($investorData)
    {
        return Investor::where($investorData)->first();
    }

    public function create($data)
    {
        return Investor::create($data);
    }

    public function update(int $id, array $data)
    {
        $investor = Investor::findOrFail($id);
        $investor->update($data);

        return $investor;
    }

    public function delete($id)
    {
        $investor = $this->find($id);
        $investor->deleted_by = auth()->user()->id;
        return $investor->delete();
    }

    public function uniqInvestorName($investor_name, $company_id)
    {
        return Investor::where('area_name', $investor_name)
            ->where('company_id', $company_id)
            ->first();
    }

    public function getByCompany($company_id)
    {
        return Investor::where('company_id', $company_id)->get();
    }

    // public function getQuery(array $filters = []): Builder
    // {
    //     $query = Investor::query()
    //         ->with([
    //             'nationality',
    //             'paymentMode',
    //             'countryOfResidence',
    //             'payoutBatch',
    //             'referral',
    //             'investorBanks',
    //             'addedBy'
    //         ]);

    //     if (!empty($filters['search'])) {
    //         $search = trim($filters['search']);
    //         $searchLike = str_replace('-', '%', $search);

    //         $query->where(function ($q) use ($search, $searchLike) {

    //             $q->where('investor_name', 'like', "%{$search}%")
    //                 ->orWhereRaw("CAST(investor_mobile AS CHAR) LIKE ?", ["%{$searchLike}%"])
    //                 ->orWhere('investor_email', 'like', "%{$search}%")
    //                 ->orWhereRaw("CAST(id_number AS CHAR) LIKE ?", ["%{$searchLike}%"])
    //                 ->orWhereRaw("CAST(passport_number AS CHAR) LIKE ?", ["%{$searchLike}%"])
    //                 ->orWhereRaw('DATE_FORMAT(profit_release_date, "%Y-%m-%d") LIKE ?', ["%{$searchLike}%"])

    //                 ->orWhereHas('nationality', function ($q) use ($search) {
    //                     $q->where('nationality_name', 'like', "%{$search}%");
    //                 })

    //                 ->orWhereHas('addedBy', function ($q) use ($search) {
    //                     $q->where('first_name', 'like', '%' . $search . '%')
    //                         ->orWhere('last_name', 'like', '%' . $search . '%');
    //                 })

    //                 ->orWhereHas('payoutBatch', function ($q) use ($search) {
    //                     $q->where('batch_name', 'like', "%{$search}%");
    //                 })

    //                 ->orWhereHas('paymentMode', function ($q) use ($search) {
    //                     $q->where('payment_mode_name', 'like', "%{$search}%");
    //                 })

    //                 ->orWhereHas('investorBanks', function ($q) use ($search) {
    //                     $q->where(function ($q) use ($search) {
    //                         $q->where('investor_beneficiary', 'like', "%{$search}%")
    //                             ->orWhere('investor_bank_name', 'like', "%{$search}%")
    //                             ->orWhere('investor_iban', 'like', "%{$search}%");
    //                     });
    //                 })

    //                 ->orWhereHas('referral', function ($q) use ($search) {
    //                     $q->where('investor_name', 'like', "%{$search}%");
    //                 });
    //         });
    //     }

    //     return $query; // ✅ ALWAYS return Builder
    // }

    public function getQuery(array $filters = []): Builder
    {
        $query = Investor::query()
            ->select('investors.*')
            ->with([
                'nationality',
                'paymentMode',
                'countryOfResidence',
                'payoutBatch',
                'referral',
                'investorBanks.bankMaster',
                'primaryBank.bankMaster',
                'addedBy',
            ]);

        $search = trim((string) ($filters['search'] ?? ''));

        if ($search === '') {
            return $query;
        }

        $searchLike = str_replace('-', '%', $search);

        return $query->where(function ($q) use ($search, $searchLike) {
            $q->where('investors.investor_name', 'like', "%{$search}%")
                ->orWhere('investors.investor_code', 'like', "%{$search}%")
                ->orWhereRaw(
                    'CAST(investors.investor_mobile AS CHAR) LIKE ?',
                    ["%{$searchLike}%"]
                )
                ->orWhere('investors.investor_email', 'like', "%{$search}%")
                ->orWhere('investors.investor_address', 'like', "%{$search}%")
                ->orWhereRaw(
                    'CAST(investors.id_number AS CHAR) LIKE ?',
                    ["%{$searchLike}%"]
                )
                ->orWhereRaw(
                    'CAST(investors.passport_number AS CHAR) LIKE ?',
                    ["%{$searchLike}%"]
                )
                ->orWhereRaw(
                    'DATE_FORMAT(investors.profit_release_date, "%Y-%m-%d") LIKE ?',
                    ["%{$searchLike}%"]
                )
                ->orWhereHas('nationality', function ($related) use ($search) {
                    $related->where(
                        'nationality_name',
                        'like',
                        "%{$search}%"
                    );
                })
                ->orWhereHas('countryOfResidence', function ($related) use ($search) {
                    $related->where(
                        'nationality_name',
                        'like',
                        "%{$search}%"
                    );
                })
                ->orWhereHas('addedBy', function ($related) use ($search) {
                    $related->where(function ($nameQuery) use ($search) {
                        $nameQuery->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%");
                    });
                })
                ->orWhereHas('payoutBatch', function ($related) use ($search) {
                    $related->where(
                        'batch_name',
                        'like',
                        "%{$search}%"
                    );
                })
                ->orWhereHas('paymentMode', function ($related) use ($search) {
                    $related->where(
                        'payment_mode_name',
                        'like',
                        "%{$search}%"
                    );
                })
                ->orWhereHas('investorBanks', function ($related) use ($search) {
                    $related->where(function ($bankQuery) use ($search) {

                        $bankQuery->where(
                            'investor_beneficiary',
                            'like',
                            "%{$search}%"
                        )
                            ->orWhere(
                                'investor_iban',
                                'like',
                                "%{$search}%"
                            )
                            ->orWhereHas('bankMaster', function ($master) use ($search) {
                                $master->where(
                                    'investor_bank_name',
                                    'like',
                                    "%{$search}%"
                                );
                            });
                    });
                })
                ->orWhereHas('referral', function ($related) use ($search) {
                    $related->where(
                        'investor_name',
                        'like',
                        "%{$search}%"
                    );
                });
        });
    }



    public function insertBulk(array $rows)
    {
        return Investor::insert($rows);
    }

    public function getInvestorsWithDetails()
    {
        $investors = Investor::with([
            'payoutBatch',
            'investorBanks.bankMaster',
            'primaryBank.bankMaster',
            'referral',
        ])->get();

        return $investors;
    }
    public function updateOnInvestmentDelete($id, $investment)
    {
        DB::transaction(function () use ($id, $investment) {

            $investor = Investor::find($id);

            // Decrement total investments
            if ($investor->total_no_of_investments > 0) {
                $investor->total_no_of_investments -= 1;
            }

            // Decrement invested amount
            if ($investor->total_invested_amount > 0) {
                $investor->total_invested_amount -= $investment->investment_amount;
            }
            if ($investor->total_no_of_investments === 0) {
                $investor->status = 0;
            }

            $investor->save();

            // Handle referral
            if ($investment->investmentReferral) {
                $investor_referrer_id = $investment->investmentReferral->investor_referror_id;
                $commission_amount    = $investment->investmentReferral->referral_commission_amount;

                $referrer = Investor::find($investor_referrer_id);

                if ($referrer && $referrer->total_referal_commission > 0) {
                    $referrer->total_referal_commission -= $commission_amount;
                    $referrer->save();
                }
            }
        });
    }
    // public function getInvestedCompanies($investor_id)
    // {
    //     return Investor::with('investments.company', 'investorLedgers')
    //         ->find($investor_id)
    //         ->investments
    //         ->pluck('company')
    //         ->unique('id')
    //         ->values();
    // }
    // public function getInvestedCompanies($investor_id)
    // {
    //     $investor = Investor::with('investments.company', 'investorLedgers')
    //         ->find($investor_id);

    //     $companies = $investor->investments
    //         ->pluck('company')
    //         ->unique('id')
    //         ->values();

    //     // Group the already-loaded ledger rows by company_id (no extra query)
    //     $ledgerByCompany = $investor->investorLedgers
    //         ->where('status', 1) // adjust to your active/approved status value
    //         ->groupBy('company_id');

    //     return $companies->map(function ($company) use ($ledgerByCompany) {
    //         $entries = $ledgerByCompany->get($company->id, collect());

    //         $credit = $entries->where('is_credit', 1)->sum('transaction_amount');
    //         $debit  = $entries->where('is_credit', 0)->sum('transaction_amount');

    //         $company->total_invested  = $credit;
    //         $company->total_withdrawn = $debit;
    //         $company->balance         = $credit - $debit;

    //         return $company;
    //     });
    // }
    public function getInvestedCompanies($investor_id)
    {
        // 1. Get investor with all required relationships
        $investor = Investor::with([
            'investments.company',
            'investorLedgers.transactionType',
            'investorLedgers.investment'
        ])->find($investor_id);
        // dd($investor);

        if (!$investor) {
            return collect(); // safety check
        }

        // 2. Get unique companies from investments
        $companies = $investor->investments
            ->filter(function ($investment) {
                return (int) $investment->investment_term_type === 1;
            })
            ->sortBy('investment_date')
            ->pluck('company')     // extract company
            ->filter()             // remove nulls (important)
            ->unique('id')         // remove duplicates
            ->values();

        // 3. Filter & group ledger entries by company
        $ledgerByCompany = $investor->investorLedgers
            ->where('status', 1) // only active records
            // ->sortBy('transaction_date')
            ->filter(function ($ledger) {

                // For transaction type 1,
                // investment must have term type 1
                if ((int) $ledger->investor_transaction_type_id === 1) {
                    return $ledger->investment
                        && (int) $ledger->investment->investment_term_type === 1;
                }

                // Other transaction types are included normally
                return true;
            })
            ->sortBy('id')
            ->groupBy('company_id');
        // dump($ledgerByCompany);

        // 4. Attach financial data to each company
        foreach ($companies as $company) {
            // dd($company->ledger);

            // Get ledger entries for this company
            $entries = $ledgerByCompany->get($company->id, collect());
            // dd($entries);

            // 4.1 Calculate totals
            $totalCredit = $entries->where('is_credit', 1)->sum('transaction_amount');
            $totalDebit  = $entries->where('is_credit', 0)->sum('transaction_amount');

            $company->total_invested  = $totalCredit;
            $company->total_withdrawn = $totalDebit;
            $company->balance         = $totalCredit - $totalDebit;

            // 4.2 Build ledger with running balance
            $runningBalance = 0;
            // @dump($company->ledger);

            $company->ledger = $entries->map(function ($entry) use (&$runningBalance) {

                $amount = (float) $entry->transaction_amount;

                // Determine debit/credit
                if ($entry->is_credit) {
                    $credit = $amount;
                    $debit  = 0;
                } else {
                    $credit = 0;
                    $debit  = $amount;
                }

                // Update running balance
                $runningBalance += ($credit - $debit);

                return [
                    'date'        => $entry->transaction_date,
                    'type'        => $entry->transactionType->transaction_type ?? '-',
                    // 'description' => $this->buildDescription($entry),
                    'debit'       => $debit,
                    'credit'      => $credit,
                    'balance'     => $runningBalance,
                ];
            })->values();
        }
        // dd($companies);
        return $companies;
    }
    private function buildDescription($entry)
    {
        $type = $entry->transactionType->name ?? '';

        if ($entry->investment) {
            $ref = $entry->investment->reference ?? 'INV-' . $entry->investment->id;
            return $type . ' - ' . $ref;
        }

        return $type ?: '-';
    }


    public function getLedgerQuery(array $filters = []): Builder
    {
        $query = InvestorLedger::query()
            ->with(['transactionType', 'investment'])
            ->where('status', 1)->whereHas('investment', function ($q) {
                $q->where('investment_term_type', 1);  // take only for long term investments
            });

        // Filter by investor
        if (!empty($filters['investor_id'])) {
            $query->where('investor_id', $filters['investor_id']);
        }

        // Filter by company
        if (!empty($filters['company_id'])) {
            $query->where('company_id', $filters['company_id']);
        }

        // Search (optional)
        if (!empty($filters['search'])) {
            $search = trim($filters['search']);

            $query->where(function ($q) use ($search) {
                $q->where('transaction_amount', 'like', "%{$search}%")
                    ->orWhereHas('transactionType', function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%");
                    });
            });
        }

        return $query->orderBy('transaction_date', 'asc');
    }

    public function getPartialWithdrawalsQuery(array $filters = []): Builder
    {
        // dd($filters);
        $query = InvestorLedger::query()
            ->with(['transactionType', 'investor', 'company', 'addedBy'])
            ->where('status', 1)
            ->whereIn('investor_transaction_type_id', [3, 4]);

        if (!empty($filters['search'])) {

            $search = trim($filters['search'] ?? '');
            // $searchLike = str_replace('-', '%', $search);
            // dd($search, $searchLike);

            $query->where(function ($q) use ($search) {

                $q->where('transaction_amount', 'like', "%{$search}%")

                    ->orWhereHas('transactionType', function ($q) use ($search) {
                        $q->where('transaction_type', 'like', "%{$search}%");
                    })

                    ->orWhereHas('company', function ($q) use ($search) {
                        $q->where('company_name', 'like', "%{$search}%");
                    })

                    ->orWhereHas('addedBy', function ($q) use ($search) {
                        $q->where('first_name', 'like', '%' . $search . '%')
                            ->orWhere('last_name', 'like', '%' . $search . '%');
                    })

                    ->orWhereHas('investor', function ($q) use ($search) {
                        $q->where('investor_name', 'like', "%{$search}%");
                    });
            });
        }
        if (isset($filters['status'])) {
            if ($filters['status'] !== 'all') {
                $query->where('investor_ledgers.withdrawal_status', $filters['status']);
            } else if ($filters['status'] === 'all') {
                $query->whereIn('investor_ledgers.withdrawal_status', [0, 1, 2, 3]);
            }
        }

        return $query;
    }
    public function getGuardianByInvestorId($investorId)
    {
        return InvestorGuardianDetail::where('investor_id', $investorId)->first();
    }
}
