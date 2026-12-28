<?php

namespace App\Services\Investment;

use App\Models\InvestmentProfitRecord;
use App\Models\InvestorPayout;
use App\Models\InvestorPayoutAllocation;
use App\Models\PartialWithdrawalBifurcation;
use App\Models\WhatsappMessage;
use App\Repositories\Investment\InvestmentRepository;
use App\Repositories\Investment\InvestorPaymentDistributionRepository;
use App\Repositories\Investment\InvestorRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class InvestorPaymentDistributionService
{
    public function __construct(
        protected InvestorPaymentDistributionRepository $investorDistRepo,
        protected InvestmentRepository $investmentRepository,
        protected InvestorRepository $investorRepo,
        protected WhatsAppMsgService $whatsApp
    ) {}


    public function getAll()
    {
        return $this->investorDistRepo->all();
    }

    public function getById($id)
    {
        return $this->investorDistRepo->find($id);
    }

    // public function getByName($name)
    // {
    //     return $this->investorDistRepo->getByName($name);
    // }

    public function create(array $data, $user_id = null)
    {
        $this->validate($data);

        $record = $this->investorDistRepo->create($data);
        return $record;
    }

    // public function update($id, array $data)
    // {
    //     $this->validate($data, $id);
    //     $data['updated_by'] = auth()->user()->id;
    //     return $this->investorDistRepo->update($id, $data);
    // }


    // public function getPendingList(array $filters = [])
    // {
    //     $query = $this->investorDistRepo->getPendings($filters);
    //     // $month = $filters['filter']['month'] ?? null;

    //     // if (!empty($month) && is_numeric($month) && $month >= 1 && $month <= 12) {
    //     //     $query->whereMonth(
    //     //         'investor_payouts.original_profit_date',
    //     //         (int) $month
    //     //     );
    //     // }

    //     $companyId = $filters['filter']['company_id'] ?? null;

    //     if (!empty($companyId)) {
    //         $query->whereHas('investment', function ($q) use ($companyId) {
    //             $q->where('company_id', $companyId);
    //         });
    //     }
    //     $columns = [
    //         ['data' => 'checkbox', 'name' => 'checkbox'],
    //         ['data' => 'investor_name', 'name' => 'investor.investor_name'],
    //         ['data' => 'company_name', 'name' => 'investment.company.company_name'],
    //         ['data' => 'investment_code', 'name' => 'investment.investment_code'],
    //         ['data' => 'payout_date', 'name' => 'payout_date'],
    //         ['data' => 'payout_type', 'name' => 'payout_type'],
    //         ['data' => 'payout_amount', 'name' => 'amount_pending'],
    //         ['data' => 'payment_mode', 'name' => 'payment_mode'],
    //         ['data' => 'action', 'name' => 'action', 'orderable' => false, 'searchable' => false],
    //     ];

    //     return datatables()
    //         ->of($query)
    //         ->addColumn('checkbox', function ($row) {
    //             return '<div class="icheck-primary d-inline">
    //                         <input type="checkbox" id="ichek' . $row->id . '" class="groupCheckbox"
    //                             name="investor_payout_id[' . $row->id . ']" value="' . $row->id . '">
    //                         <label for="ichek' . $row->id . '">
    //                         </label>
    //                     </div>';
    //         })

    //         ->addColumn('investor_name', function ($row) {
    //             $investor = $row->investor;

    //             if (!$investor) return '-';

    //             return "
    //                         <a href='" . route('investor.show', $investor->id) . "' target='_blank'>
    //                     <strong class='text-capitalize'>{$investor->investor_name}</strong>
    //                     <p class='mb-0 text-primary'>{$investor->investor_email}</p>
    //                     <p class='text-muted small'>
    //                         <i class='fa fa-phone-alt text-danger'></i>
    //                         <span class='font-weight-bold'>{$investor->investor_mobile}</span>
    //                     </p>
    //                     </a>
    //                  ";
    //         })
    //         ->addColumn('company_name', fn($row) => ($row->investment->company->company_name) ? "<a href='" . route('company.show', $row->investment->company->id) . "' target='_blank'>" . $row->investment->company->company_name . "</a>" : '-')

    //         ->addColumn('investment_code', fn($row) => ($row->investment->investment_code) ? "<a href='" . route('investment.show', $row->investment->id) . "' target='_blank'>" . $row->investment->investment_code . "</a>" : '-')
    //         ->addColumn('payout_date', function ($row) {
    //             return getPayoutDate($row);
    //         })

    //         ->addColumn('payout_type', function ($row) {
    //             return match ($row->payout_type) {
    //                 1 => '<span class="badge badge-success">Profit</span>',
    //                 2 => '<span class="badge badge-info">Commission</span>',
    //                 // 3 => '<span class="badge badge-warning">Principal</span>',
    //                 // 4 => '<span class="badge badge-secondary">Pending Profit</span>',
    //                 // 6 => '<span class="badge bg-orange">Withdrawal/Settlement</span>',
    //                 6 => ($row->investment && $row->investment->terminate_status == 1)
    //                     ? '<span class="badge bg-danger">Settlement</span>'
    //                     : '<span class="badge bg-orange">Withdrawal</span>',
    //                 default => '-',
    //             };
    //         })

    //         ->addColumn('payout_amount', function ($row) {
    //             return number_format($row->amount_pending, 2);
    //         })

    //         ->addColumn('payment_mode', function ($row) {
    //             $investor = $row->investor;

    //             if (!$investor || !$investor->paymentMode) return '-';

    //             if (in_array($investor->paymentMode->id, [1, 4])) {
    //                 return $investor->paymentMode->payment_mode_name;
    //             }

    //             if ($investor->paymentMode->id == 2) {
    //                 $bankName = $investor->primaryBank->investor_bank_name ?? '-';
    //                 return $investor->paymentMode->payment_mode_name . ' - ' . $bankName;
    //             }

    //             return '-';
    //         })

    //         ->addColumn('action', function ($row) {
    //             $action = " - ";
    //             $action .= '<div class="d-flex align-items-center">';
    //             $action .= '<a class="btn btn-success btn-sm bulktriggerbtn mr-1" title="Pay now"
    //                 data-toggle="modal" data-target="#modal-payout"
    //                 data-clear-type="single" data-reinvest="0" data-det-id="' . $row->id . '"
    //                 data-amount="' . $row->amount_pending . '">
    //                 <i class="fas fa-dollar-sign"></i></a>';
    //             if ($row->payout_type == 1) {
    //                 $action .= '<a class="btn btn-secondary btn-sm bulktriggerbtn" title="Re-Invest"
    //                 data-toggle="modal" data-target="#modal-payout"
    //                 data-clear-type="single" data-det-id="' . $row->id . '" data-reinvest="1" data-investmentid="' . $row->investment_id . '"
    //                 data-amount="' . $row->amount_pending . '">
    //                 <i class="fas fa-redo"></i></a>';
    //             }

    //             $action .= '</div>';
    //             return $action;
    //         })


    //         ->rawColumns(['investor_name', 'payout_type', 'action', 'checkbox', 'investment_code', 'company_name'])
    //         ->with(['columns' => $columns])
    //         ->toJson();
    // }

    public function getPendingList(array $filters = [])
    {
        $query = $this->investorDistRepo->getPendings($filters);

        $columns = [
            [
                'data' => 'checkbox',
                'name' => 'checkbox',
                'orderable' => false,
                'searchable' => false,
            ],
            [
                'data' => 'investor_name',
                'name' => 'investor.investor_name',
            ],
            [
                'data' => 'company_name',
                'name' => 'investment.company.company_name',
            ],
            [
                'data' => 'investment_code',
                'name' => 'investment.investment_code',
            ],
            [
                'data' => 'payout_date',
                'name' => 'payout_date',
                'orderable' => false,
                'searchable' => false,
            ],
            [
                'data' => 'payout_type',
                'name' => 'payout_type',
            ],
            [
                'data' => 'payout_amount',
                'name' => 'payout_amount',
            ],
            [
                'data' => 'payment_mode',
                'name' => 'payment_mode',
                'orderable' => false,
                'searchable' => false,
            ],
            [
                'data' => 'action',
                'name' => 'action',
                'orderable' => false,
                'searchable' => false,
            ],
        ];

        return datatables()
            ->eloquent($query)

            ->addColumn('checkbox', function ($row) {
                return '<div class="icheck-primary d-inline">
                    <input type="checkbox"
                        id="ichek' . $row->id . '"
                        class="groupCheckbox"
                        name="investor_payout_id[' . $row->id . ']"
                        value="' . $row->id . '"
                        data-amount="' . $row->amount_pending . '"
                        data-investor-id="' . $row->investor_id . '"
                        data-investment-id="' . $row->investment_id . '"
                        data-payout-type="' . $row->payout_type . '"
                        data-company-id="' . ($row->investment->company_id ?? '') . '">
                    <label for="ichek' . $row->id . '"></label>
                </div>';
            })

            ->addColumn('investor_name', function ($row) {
                $investor = $row->investor;

                if (!$investor) {
                    return '-';
                }

                return "<a href='" . route('investor.show', $investor->id) . "'
                            target='_blank'>
                    <strong class='text-capitalize'>
                        " . e($investor->investor_name) . "
                    </strong>
                    <p class='mb-0 text-primary'>
                        " . e($investor->investor_email ?? '-') . "
                    </p>
                    <p class='text-muted small'>
                        <i class='fa fa-phone-alt text-danger'></i>
                        <span class='font-weight-bold'>
                            " . e($investor->investor_mobile ?? '-') . "
                        </span>
                    </p>
                </a>";
            })

            ->addColumn('company_name', function ($row) {
                $company = $row->investment->company ?? null;

                if (!$company) {
                    return '-';
                }

                return "<a href='" . route('company.show', $company->id) . "'
                            target='_blank'>" .
                    e($company->company_name) .
                    "</a>";
            })

            ->addColumn('investment_code', function ($row) {
                $investment = $row->investment;

                if (!$investment) {
                    return '-';
                }

                return "<a href='" . route('investment.show', $investment->id) . "'
                            target='_blank'>" .
                    e($investment->investment_code) .
                    "</a>";
            })

            ->addColumn('payout_date', function ($row) {
                return getPayoutDate($row);
            })

            ->addColumn('payout_type', function ($row) {
                return match ((int) $row->payout_type) {
                    1 => '<span class="badge badge-success">Profit</span>',
                    2 => '<span class="badge badge-info">Commission</span>',
                    6 => ($row->investment &&
                        (int) $row->investment->terminate_status === 1)
                        ? '<span class="badge bg-danger">Settlement</span>'
                        : '<span class="badge bg-orange">Withdrawal</span>',
                    default => '-',
                };
            })

            ->addColumn('payout_amount', function ($row) {
                return number_format((float) $row->amount_pending, 2);
            })

            ->addColumn('payment_mode', function ($row) {
                $investor = $row->investor;

                if (!$investor || !$investor->paymentMode) {
                    return '-';
                }

                $mode = $investor->paymentMode;

                if (in_array((int) $mode->id, [1, 4], true)) {
                    return e($mode->payment_mode_name);
                }

                if ((int) $mode->id === 2) {
                    $bankName = $investor->primaryBank
                        ?->bankMaster
                        ?->investor_bank_name ?? '-';

                    return e($mode->payment_mode_name) .
                        ' - ' . e($bankName);
                }

                return '-';
            })

            ->filterColumn('investor_name', function ($query, $keyword) {
                $query->whereHas('investor', function ($q) use ($keyword) {
                    $q->where('investor_name', 'like', "%{$keyword}%")
                        ->orWhere('investor_email', 'like', "%{$keyword}%")
                        ->orWhere('investor_mobile', 'like', "%{$keyword}%");
                });
            })

            ->filterColumn('company_name', function ($query, $keyword) {
                $query->whereHas('investment.company', function ($q) use ($keyword) {
                    $q->where('company_name', 'like', "%{$keyword}%");
                });
            })

            ->filterColumn('investment_code', function ($query, $keyword) {
                $query->whereHas('investment', function ($q) use ($keyword) {
                    $q->where('investment_code', 'like', "%{$keyword}%");
                });
            })

            ->filterColumn('payout_type', function ($query, $keyword) {
                $keyword = strtolower(trim($keyword));

                $types = [];

                if (
                    str_contains('profit', $keyword) ||
                    str_contains($keyword, 'profit')
                ) {
                    $types[] = 1;
                }

                if (
                    str_contains('commission', $keyword) ||
                    str_contains($keyword, 'commission')
                ) {
                    $types[] = 2;
                }

                if (
                    str_contains('withdrawal', $keyword) ||
                    str_contains($keyword, 'withdrawal') ||
                    str_contains('settlement', $keyword) ||
                    str_contains($keyword, 'settlement')
                ) {
                    $types[] = 6;
                }

                if (is_numeric($keyword)) {
                    $types[] = (int) $keyword;
                }

                if (!empty($types)) {
                    $query->whereIn(
                        'investor_payouts.payout_type',
                        array_unique($types)
                    );
                } else {
                    $query->whereRaw('1 = 0');
                }
            })

            ->filterColumn('payout_amount', function ($query, $keyword) {
                $keyword = trim(str_replace(',', '', $keyword));

                if (is_numeric($keyword)) {
                    $query->where(
                        'investor_payouts.amount_pending',
                        '=',
                        (float) $keyword
                    );
                } else {
                    $query->whereRaw('1 = 0');
                }
            })

            ->orderColumn('payout_amount', function ($query, $order) {
                $query->orderBy(
                    'investor_payouts.amount_pending',
                    $order
                );
            })

            ->orderColumn('investor_name', function ($query, $order) {
                $query->orderBy(
                    \App\Models\Investor::select('investor_name')
                        ->whereColumn('investors.id', 'investor_payouts.investor_id'),
                    $order
                );
            })

            ->orderColumn('investment_code', function ($query, $order) {
                $query->orderBy(
                    \App\Models\Investment::select('investment_code')
                        ->whereColumn('investments.id', 'investor_payouts.investment_id'),
                    $order
                );
            })

            ->orderColumn('company_name', function ($query, $order) {
                $query->orderBy(
                    \App\Models\Company::select('company_name')
                        ->join('investments', 'investments.company_id', '=', 'companies.id')
                        ->whereColumn('investments.id', 'investor_payouts.investment_id'),
                    $order
                );
            })

            ->orderColumn('payout_date', function ($query, $order) {
                $query->reorder()
                    ->orderByRaw('investor_payouts.original_profit_date IS NULL')
                    ->orderBy('investor_payouts.original_profit_date', $order)
                    ->orderBy('investor_payouts.id', 'asc');
            })

            ->orderColumn('payout_type', function ($query, $order) {
                $query->orderBy('investor_payouts.payout_type', $order);
            })

            // ->addColumn('action', function ($row) {
            //     $action = '<div class="d-flex align-items-center">';

            //     $action .= '<a class="btn btn-success btn-sm bulktriggerbtn mr-1"
            //         title="Pay now"
            //         data-toggle="modal"
            //         data-target="#modal-payout"
            //         data-clear-type="single"
            //         data-reinvest="0"
            //         data-det-id="' . $row->id . '"
            //         data-amount="' . $row->amount_pending . '"
            //         data-mode-id="' . ($row->payment_mode_id ?? '') . '"
            //         data-company-id="' . ($row->investment->company_id ?? '') . '"
            //         data-bank-id="' . ($row->bank_id ?? '') . '"
            //         data-cheque-no="' . e($row->cheque_no ?? '') . '">
            //         <i class="fas fa-dollar-sign"></i>
            //     </a>';

            //     if ((int) $row->payout_type === 1) {
            //         $action .= '<a class="btn btn-secondary btn-sm bulktriggerbtn"
            //             title="Re-Invest"
            //             data-toggle="modal"
            //             data-target="#modal-payout"
            //             data-clear-type="single"
            //             data-det-id="' . $row->id . '"
            //             data-reinvest="1"
            //             data-investmentid="' . $row->investment_id . '"
            //             data-amount="' . $row->amount_pending . '">
            //             <i class="fas fa-redo"></i>
            //         </a>';
            //     }

            //     return $action . '</div>';
            // })
            ->addColumn('action', function ($row) {
                $action = '<div class="d-flex align-items-center">';

                $action .= '<a class="btn btn-success btn-sm mr-1"
                    title="Pay now"
                    data-toggle="modal"
                    data-target="#modal-payout"
                    data-clear-type="single"
                    data-reinvest="0"
                    data-det-id="' . $row->id . '"
                    data-amount="' . $row->amount_pending . '"
                    data-mode-id="' . ($row->investor->payment_mode_id ?? '') . '"
                    data-company-id="' . ($row->investment->company_id ?? '') . '">
                    <i class="fas fa-dollar-sign"></i>
                </a>';

                if (in_array((int) $row->payout_type, [1, 6], true)) {
                    $action .= '<a class="btn btn-secondary btn-sm"
                        title="Re-Invest"
                        data-toggle="modal"
                        data-target="#modal-payout"
                        data-clear-type="single"
                        data-det-id="' . $row->id . '"
                        data-reinvest="1"
                        data-investmentid="' . $row->investment_id . '"
                        data-investor-id="' . $row->investor_id . '"
                        data-amount="' . $row->amount_pending . '">
                        <i class="fas fa-redo"></i>
                    </a>';
                }

                return $action . '</div>';
            })

            ->rawColumns([
                'checkbox',
                'investor_name',
                'company_name',
                'investment_code',
                'payout_type',
                'action',
            ])

            ->with(['columns' => $columns])
            ->toJson();
    }
    public function getPendingSelection(array $filters = []): array
    {
        $rows = $this->investorDistRepo->getPendings($filters)
            ->setEagerLoads([])
            ->with('investment:id,company_id')
            ->get([
                'investor_payouts.id',
                'investor_payouts.investment_id',
                'investor_payouts.amount_pending',
                'investor_payouts.investor_id',
                'investor_payouts.payout_type',

            ]);

        $items = $rows->map(fn($r) => [
            'id'          => $r->id,
            'amount'      => (float) $r->amount_pending,
            'company_id'  => $r->investment->company_id ?? null,
            'investor_id' => $r->investor_id,
            'investment_id' => $r->investment_id,
            'payout_type' => (int) $r->payout_type,
        ])->values();

        return [
            'count'       => $items->count(),
            'total'       => round($items->sum('amount'), 2),
            'company_ids' => $items->pluck('company_id')->unique()->values(),
            'items'       => $items,
        ];
    }



    // public function savePayout(array $data)
    // {
    //     $this->validate($data);

    //     if ($data['method'] == 'bulk') {
    //         $payoutIds = explode(',', $data['payout_ids']);
    //     } else {
    //         $payoutIds = $data['payout_ids'];
    //     }

    //     $payoutIds = is_array($payoutIds) ? $payoutIds : [$payoutIds];

    //     $distributions = [];
    //     foreach ($payoutIds as $payoutId) {
    //         $payoutDetails = InvestorPayout::find($payoutId);

    //         $pendingAmt = 0;
    //         if ($data['method'] == 'single') {
    //             $pendingAmt = toNumeric($payoutDetails->amount_pending) - toNumeric($data['paid_amount']);
    //         }

    //         $distributions[] = array(
    //             'payout_id' => $payoutDetails->id,
    //             'investor_id' => $payoutDetails->investor_id,
    //             'amount_paid' => $data['paid_amount'] ?? toNumeric($payoutDetails->amount_pending),
    //             'investment_id' => $payoutDetails->investment_id,
    //             'paid_company_id' => $data['paid_company_id'] ?? null,
    //             // 'is_processed' => $pendingAmt == 0 ? 1 : 0,
    //             'paid_date' => $data['paid_date'],
    //             'paid_mode_id' => $data['paid_mode'] ?? 0,
    //             'paid_bank' => $data['paid_bank'] ?? null,
    //             'paid_cheque_number' => $data['paid_cheque_number'] ?? null,
    //             'payment_remarks' => $data['payment_remarks'] ?? null,
    //             'paid_by' => auth()->user()->id,
    //         );
    //     }

    //     $distr_data = DB::transaction(function () use ($distributions) {
    //         // DB::enableQueryLog();
    //         // $paidIds = $this->investorDistRepo->updateMany($paymentdet);

    //         $distributionDatas = $this->investorDistRepo->createMany($distributions);
    //         // dd($distributionDatas);
    //         foreach ($distributionDatas as $distributionData) {

    //             // $payoutData = InvestorPayout::find($distributionData->payout_id);

    //             $payoutData = InvestorPayout::query()
    //                 ->lockForUpdate()
    //                 ->findOrFail($distributionData->payout_id);

    //             // $payoutDataArr = $payoutData;
    //             // $balance = $payoutDataArr->amount_pending - $distributionData->amount_paid;
    //             // // payout update
    //             // $payoutDataArr->amount_paid = $payoutDataArr->amount_paid + $distributionData->amount_paid;
    //             // $payoutDataArr->amount_pending = $balance;
    //             // $payoutDataArr->is_processed = $balance == 0 ? 1 : 0;
    //             // $payoutDataArr->update();

    //             $payoutData = InvestorPayout::query()
    //                 ->lockForUpdate()
    //                 ->findOrFail($distributionData->payout_id);

    //             $distributionAmount = round(toNumeric($distributionData->amount_paid), 2);
    //             $currentPendingAmount = round(toNumeric($payoutData->amount_pending), 2);
    //             $currentPaidAmount = round(toNumeric($payoutData->amount_paid), 2);

    //             /*
    //             * Prevent zero, negative, or excessive payments.
    //             */
    //             if ($distributionAmount <= 0) {
    //                 throw ValidationException::withMessages([
    //                     'paid_amount' =>
    //                     'The paid amount must be greater than zero.',
    //                 ]);
    //             }

    //             if ($distributionAmount > $currentPendingAmount) {
    //                 throw ValidationException::withMessages([
    //                     'paid_amount' => sprintf(
    //                         'Payment amount %.2f exceeds the pending amount %.2f for payout %d.',
    //                         $distributionAmount,
    //                         $currentPendingAmount,
    //                         $payoutData->id
    //                     ),
    //                 ]);
    //             }

    //             $balance = round(
    //                 $currentPendingAmount - $distributionAmount,
    //                 2
    //             );

    //             $newPaidAmount = round(
    //                 $currentPaidAmount + $distributionAmount,
    //                 2
    //             );

    //             /*
    //             * Avoid a negative-zero floating-point value.
    //             */
    //             if (abs($balance) < 0.01) {
    //                 $balance = 0.00;
    //             }

    //             $payoutData->update([
    //                 'amount_paid' => $newPaidAmount,
    //                 'amount_pending' => $balance,
    //                 'is_processed' => $balance === 0.00 ? 1 : 0,
    //             ]);

    //             /*
    //             * If this is a profit payout, update the linked profit record.
    //             */
    //             $this->updateProfitRecordOnPayout(
    //                 $payoutData,
    //                 $distributionAmount
    //             );


    //             // dd($payoutData);

    //             // Withdrawal/Settlement
    //             if ($payoutData->payout_type == 6 && $payoutData->bifurcation_id != null) {

    //                 $bifurcation = PartialWithdrawalBifurcation::find($payoutData->bifurcation_id);
    //                 $investment = $this->investmentRepository->find($bifurcation->investment_id);

    //                 // bifucation table updation on withdrawal payout
    //                 updateBifuractionOnWithdrawal($bifurcation, $balance, $distributionData->amount_paid);

    //                 if ($investment->terminate_status == 1 && $balance == 0) {
    //                     terminateStatusChange($investment->id);
    //                 }
    //                 updateInvestorLedgerOnPayout($bifurcation->ledger_id, $payoutData->payout_type);
    //             }

    //             // withdrawal month profit payout
    //             if ($payoutData->payout_type == 1 && $payoutData->bifurcation_id != null) {
    //                 $bifurcation = PartialWithdrawalBifurcation::find($payoutData->bifurcation_id);

    //                 // bifucation table updation on profit payout
    //                 updateBifuractionOnProfitPayout($bifurcation, $balance, $distributionData->amount_paid);

    //                 updateInvestorLedgerOnPayout($bifurcation->ledger_id, $payoutData->payout_type);
    //             }

    //             // investment update
    //             $investment = updateInvestmentOnDistribution($payoutData, $distributionData);

    //             // referral update
    //             if ($payoutData->payout_type == 2) {
    //                 refCommUpdateOnDistribution($payoutData, $distributionData);
    //             }


    //             // investor update
    //             investorUpdateOnDistribution($payoutData, $distributionData);
    //         }


    //         return $distributionDatas;
    //     });
    //     // dd($distr_data);

    //     // if ($data['reinvest'] != 1) {
    //     //     foreach ($distr_data as $distributionData) {
    //     //         $payout_type = $distributionData->investorPayout?->payout_type;
    //     //         if ($payout_type == 1) {
    //     //             $this->sendDistributionMessages($distributionData);
    //     //         }
    //     //     }
    //     // }

    //     return $distr_data;
    // }
    public function savePayout(array $data)
    {
        $this->validate($data);

        $isBulk = ($data['method'] ?? 'single') === 'bulk';

        $payoutIds = $isBulk
            ? explode(',', (string) $data['payout_ids'])
            : $data['payout_ids'];

        $payoutIds = is_array($payoutIds) ? $payoutIds : [$payoutIds];
        $payoutIds = array_values(array_unique(array_filter($payoutIds, fn($id) => $id !== null && $id !== '')));

        if (empty($payoutIds)) {
            throw new \Exception('Please select at least one payout.');
        }

        $payouts = InvestorPayout::with('investment:id,company_id')
            ->whereIn('id', $payoutIds)
            ->get()
            ->keyBy('id');

        if ($payouts->count() !== count($payoutIds)) {
            throw new \Exception('One or more selected payouts could not be found.');
        }

        if ($isBulk) {
            $companyCount = $payouts
                ->pluck('investment.company_id')
                ->unique()
                ->count();

            if ($companyCount > 1) {
                throw new \Exception('You cannot pay out records of different companies together.');
            }
        }
        $isReinvest = $isBulk && (int) ($data['reinvest'] ?? 0) === 1;

        if ($isBulk && !$isReinvest) {
            $companyCount = $payouts
                ->pluck('investment.company_id')
                ->unique()
                ->count();

            if ($companyCount > 1) {
                throw new \Exception('You cannot pay out records of different companies together.');
            }
        }

        if ($isReinvest) {
            if ($payouts->pluck('investor_id')->unique()->count() > 1) {
                throw new \Exception('Reinvest All is only allowed for payouts of the same investor.');
            }
            if ($payouts->contains(fn($p) => !in_array((int) $p->payout_type, [1, 6], true))) {
                throw new \Exception('Only profit payouts can be reinvested.');
            }
        }

        $distributions = [];
        foreach ($payoutIds as $payoutId) {
            $payoutDetails = $payouts[$payoutId];

            if ((int) $payoutDetails->is_processed === 1 || toNumeric($payoutDetails->amount_pending) <= 0) {
                throw new \Exception('Payout #' . $payoutDetails->id . ' is already paid.');
            }

            $distributions[] = [
                'payout_id'          => $payoutDetails->id,
                'investor_id'        => $payoutDetails->investor_id,
                // single: the amount typed in the modal (can be partial)
                // bulk:   each payout's own pending amount (never the combined total)
                'amount_paid'        => $isBulk
                    ? toNumeric($payoutDetails->amount_pending)
                    : $data['paid_amount'],
                'investment_id'      => $payoutDetails->investment_id,
                'paid_company_id'    => $data['paid_company_id'] ?? null,
                'paid_date'          => $data['paid_date'],
                'paid_mode_id'       => $data['paid_mode'] ?? 0,
                'paid_bank'          => $data['paid_bank'] ?? null,
                'paid_cheque_number' => $data['paid_cheque_number'] ?? null,
                'payment_remarks'    => $data['payment_remarks'] ?? null,
                'paid_by'            => auth()->user()->id,
            ];
        }

        $method = $isReinvest ? 'reinvest' : ($isBulk ? 'bulk' : 'single');

        $result = $this->processDistributions($distributions, $payouts, $method, $data);

        // $distr_data = DB::transaction(function () use ($distributions) {

        //     $distributionDatas = $this->investorDistRepo->createMany($distributions);

        //     foreach ($distributionDatas as $distributionData) {

        //         // Lock the payout row so concurrent payments can't overpay it
        //         $payoutData = InvestorPayout::query()
        //             ->lockForUpdate()
        //             ->findOrFail($distributionData->payout_id);

        //         $distributionAmount   = round(toNumeric($distributionData->amount_paid), 2);
        //         $currentPendingAmount = round(toNumeric($payoutData->amount_pending), 2);
        //         $currentPaidAmount    = round(toNumeric($payoutData->amount_paid), 2);

        //         // Prevent zero, negative, or excessive payments
        //         if ($distributionAmount <= 0) {
        //             throw ValidationException::withMessages([
        //                 'paid_amount' => 'The paid amount must be greater than zero.',
        //             ]);
        //         }

        //         if ($distributionAmount > $currentPendingAmount) {
        //             throw ValidationException::withMessages([
        //                 'paid_amount' => sprintf(
        //                     'Payment amount %.2f exceeds the pending amount %.2f for payout %d.',
        //                     $distributionAmount,
        //                     $currentPendingAmount,
        //                     $payoutData->id
        //                 ),
        //             ]);
        //         }

        //         $balance = round($currentPendingAmount - $distributionAmount, 2);
        //         $newPaidAmount = round($currentPaidAmount + $distributionAmount, 2);

        //         // Avoid a negative-zero floating-point value
        //         if (abs($balance) < 0.01) {
        //             $balance = 0.00;
        //         }

        //         $payoutData->update([
        //             'amount_paid'    => $newPaidAmount,
        //             'amount_pending' => $balance,
        //             'is_processed'   => $balance === 0.00 ? 1 : 0,
        //         ]);

        //         // If this is a profit payout, update the linked profit record
        //         $this->updateProfitRecordOnPayout($payoutData, $distributionAmount);

        //         // Withdrawal / Settlement
        //         if ($payoutData->payout_type == 6 && $payoutData->bifurcation_id != null) {

        //             $bifurcation = PartialWithdrawalBifurcation::find($payoutData->bifurcation_id);
        //             $investment  = $this->investmentRepository->find($bifurcation->investment_id);

        //             // bifurcation table update on withdrawal payout
        //             updateBifuractionOnWithdrawal($bifurcation, $balance, $distributionData->amount_paid);

        //             if ($investment->terminate_status == 1 && $balance == 0) {
        //                 terminateStatusChange($investment->id);
        //             }

        //             updateInvestorLedgerOnPayout($bifurcation->ledger_id, $payoutData->payout_type);
        //         }

        //         // Withdrawal-month profit payout
        //         if ($payoutData->payout_type == 1 && $payoutData->bifurcation_id != null) {
        //             $bifurcation = PartialWithdrawalBifurcation::find($payoutData->bifurcation_id);

        //             // bifurcation table update on profit payout
        //             updateBifuractionOnProfitPayout($bifurcation, $balance, $distributionData->amount_paid);

        //             updateInvestorLedgerOnPayout($bifurcation->ledger_id, $payoutData->payout_type);
        //         }

        //         // Investment update
        //         $investment = updateInvestmentOnDistribution($payoutData, $distributionData);

        //         // Referral commission update
        //         if ($payoutData->payout_type == 2) {
        //             refCommUpdateOnDistribution($payoutData, $distributionData);
        //         }

        //         // Investor update
        //         investorUpdateOnDistribution($payoutData, $distributionData);
        //     }

        //     return $distributionDatas;
        // });

        return $result['distributions'];
    }

    private function processDistributions(array $distributions, $payouts, string $method, array $data): array
    {
        return DB::transaction(function () use ($distributions, $payouts, $method, $data) {

            $distributionDatas = $this->investorDistRepo->createMany($distributions);
            $rows = [];

            foreach ($distributionDatas as $distributionData) {

                // Lock the payout row so concurrent payments can't overpay it
                $payoutData = InvestorPayout::query()
                    ->lockForUpdate()
                    ->findOrFail($distributionData->payout_id);

                $distributionAmount   = round(toNumeric($distributionData->amount_paid), 2);
                $currentPendingAmount = round(toNumeric($payoutData->amount_pending), 2);
                $currentPaidAmount    = round(toNumeric($payoutData->amount_paid), 2);

                // Prevent zero, negative, or excessive payments
                if ($distributionAmount <= 0) {
                    throw ValidationException::withMessages([
                        'paid_amount' => 'The paid amount must be greater than zero.',
                    ]);
                }

                if ($distributionAmount > $currentPendingAmount) {
                    throw ValidationException::withMessages([
                        'paid_amount' => sprintf(
                            'Payment amount %.2f exceeds the pending amount %.2f for payout %d.',
                            $distributionAmount,
                            $currentPendingAmount,
                            $payoutData->id
                        ),
                    ]);
                }

                $balance = round($currentPendingAmount - $distributionAmount, 2);
                $newPaidAmount = round($currentPaidAmount + $distributionAmount, 2);

                // Avoid a negative-zero floating-point value
                if (abs($balance) < 0.01) {
                    $balance = 0.00;
                }

                $payoutData->update([
                    'amount_paid'    => $newPaidAmount,
                    'amount_pending' => $balance,
                    'is_processed'   => $balance === 0.00 ? 1 : 0,
                ]);

                // If this is a profit payout, update the linked profit record
                $this->updateProfitRecordOnPayout($payoutData, $distributionAmount);

                // Withdrawal / Settlement
                if ($payoutData->payout_type == 6 && $payoutData->bifurcation_id != null) {

                    $bifurcation = PartialWithdrawalBifurcation::find($payoutData->bifurcation_id);
                    $investment  = $this->investmentRepository->find($bifurcation->investment_id);

                    // bifurcation table update on withdrawal payout
                    updateBifuractionOnWithdrawal($bifurcation, $balance, $distributionData->amount_paid);

                    if ($balance == 0 && ($investment->terminate_status == 1 || $investment->investment_amount == 0)) {
                        terminateStatusChange($investment->id);
                    }

                    updateInvestorLedgerOnPayout($bifurcation->ledger_id, $payoutData->payout_type);
                }

                // Withdrawal-month profit payout
                if ($payoutData->payout_type == 1 && $payoutData->bifurcation_id != null) {
                    $bifurcation = PartialWithdrawalBifurcation::find($payoutData->bifurcation_id);

                    // bifurcation table update on profit payout
                    updateBifuractionOnProfitPayout($bifurcation, $balance, $distributionData->amount_paid);

                    updateInvestorLedgerOnPayout($bifurcation->ledger_id, $payoutData->payout_type);
                }

                // Investment update
                $investment = updateInvestmentOnDistribution($payoutData, $distributionData);

                // Referral commission update
                if ($payoutData->payout_type == 2) {
                    refCommUpdateOnDistribution($payoutData, $distributionData);
                }

                // Investor update
                investorUpdateOnDistribution($payoutData, $distributionData);

                // ===== then, at the end of the loop body: =====
                $rows[] = [
                    'payout_id'       => $payoutData->id,
                    'distribution_id' => $distributionData->id,
                    'investor_id'     => $payoutData->investor_id,
                    'investment_id'   => $payoutData->investment_id,
                    'payout_type'     => (int) $payoutData->payout_type,
                    'amount'          => number_format($distributionAmount, 2, '.', ''),
                    'balance_after'   => number_format($balance, 2, '.', ''),
                    'fully_paid'      => $balance === 0.00,
                ];
            }

            $investorIds = collect($rows)->pluck('investor_id')->unique();
            $companyId   = $payouts->first()->investment->company_id ?? null;
            $total       = collect($rows)->sum(fn($r) => (float) $r['amount']);

            $allocation = InvestorPayoutAllocation::create([
                'method'           => $method,
                'company_id'       => $companyId,
                'paid_company_id'  => $data['paid_company_id'] ?? null,
                'investor_id'      => $investorIds->count() === 1 ? $investorIds->first() : null,
                'allocated_amount' => number_format($total, 2, '.', ''),
                'payout_ids'       => array_column($rows, 'payout_id'),
                'distribution_ids' => array_column($rows, 'distribution_id'),
                'allocations'      => $rows,
                'month'            => $data['month'] ?? null,
                'year'             => $data['year'] ?? null,
                'cleared_date'     => Carbon::createFromFormat('d-m-Y', $data['paid_date'])->toDateString(),
                'payment_mode_id'  => $data['paid_mode'] ?? null,
                'bank_id'          => $data['paid_bank'] ?? null,
                'cheque_no'        => $data['paid_cheque_number'] ?? null,
                'remarks'          => $data['payment_remarks'] ?? null,
                'added_by'         => auth()->id(),
            ]);

            return ['distributions' => $distributionDatas, 'allocation' => $allocation];
        });
    }

    private function updateProfitRecordOnPayout(InvestorPayout $payout, float $distributionAmount): void
    {

        if ((int) $payout->payout_type !== 1) {
            return;
        }

        if ($distributionAmount <= 0) {
            throw ValidationException::withMessages([
                'paid_amount' =>
                'The paid amount must be greater than zero.',
            ]);
        }

        if ($payout->bifurcation_id) {
            $bifurcation = PartialWithdrawalBifurcation::query()
                ->lockForUpdate()
                ->find($payout->bifurcation_id);

            if (!$bifurcation) {
                throw new \RuntimeException(
                    "Bifurcation not found for payout {$payout->id}."
                );
            }

            $profitAmount = round(
                (float) $bifurcation->withdrawal_month_profit,
                2
            );

            // Calculate previously released profit
            $previouslyReleased = InvestorPayout::query()
                ->where('bifurcation_id', $bifurcation->id)
                ->where('payout_type', 1)
                ->where('id', '!=', $payout->id)
                ->sum('amount_paid');

            $previouslyReleased = round((float) $previouslyReleased, 2);

            $newReleasedTotal = round(
                $previouslyReleased + $distributionAmount,
                2
            );

            if ($newReleasedTotal > $profitAmount) {
                throw ValidationException::withMessages([
                    'paid_amount' => sprintf(
                        'Payment exceeds bifurcation profit. Profit: %.2f, already released: %.2f, attempted: %.2f.',
                        $profitAmount,
                        $previouslyReleased,
                        $distributionAmount
                    ),
                ]);
            }

            // Update profit payment status
            $bifurcation->update([
                'profit_payout_status' =>
                $newReleasedTotal >= $profitAmount ? 2 : 1,
            ]);

            return;
        } elseif ($payout->investment_profit_record_id) {
            $profitRecord = InvestmentProfitRecord::query()
                ->where('investment_id', $payout->investment_id)
                ->lockForUpdate()
                ->find($payout->investment_profit_record_id);
            // } else {
            //     /*
            //     * Temporary fallback for old payout rows that do not yet
            //     * contain investment_profit_record_id.
            //     */
            //     if (!$payout->payout_release_month) {
            //         throw new \RuntimeException(
            //             "Profit payout {$payout->id} is not linked to a profit record."
            //         );
            //     }

            //     $profitDate = Carbon::parse(
            //         $payout->payout_release_month
            //     )->toDateString();

            //     $profitRecord = InvestmentProfitRecord::query()
            //         ->where('investment_id', $payout->investment_id)
            //         ->whereDate(
            //             'profit_release_month',
            //             $profitDate
            //         )
            //         ->lockForUpdate()
            //         ->first();
            // }
        } else {
            $sourceDate = $payout->original_profit_date ?: $payout->payout_release_month;

            if (!$sourceDate) {
                throw new \RuntimeException(
                    "Profit payout {$payout->id} is not linked to a profit record."
                );
            }

            $profitDate = Carbon::parse($sourceDate);

            $profitRecord = InvestmentProfitRecord::query()
                ->where('investment_id', $payout->investment_id)
                ->where('investor_id', $payout->investor_id)
                ->whereYear('profit_release_month', $profitDate->year)
                ->whereMonth('profit_release_month', $profitDate->month)
                ->where('profit_amount', '>', 0)
                ->orderByDesc('has_profit_amount')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();
        }

        if (!$profitRecord) {
            throw new \RuntimeException(
                "Profit record not found for payout {$payout->id}."
            );
        }

        $previouslyReleased = round((float) ($profitRecord->released_total_amount ?? 0), 2);
        $newReleasedTotal = round($previouslyReleased + $distributionAmount, 2);
        $profitAmount = round((float) $profitRecord->profit_amount, 2);
        // var_dump([
        //     'previouslyReleased' => $previouslyReleased,
        //     'newReleasedTotal' => $newReleasedTotal,
        //     'profitAmount' => $profitAmount,
        // ]);
        if ($newReleasedTotal > $profitAmount) {
            throw ValidationException::withMessages([
                'paid_amount' => sprintf(
                    'The payment exceeds the profit-record balance. Profit amount: %.2f, already released: %.2f, attempted payment: %.2f.',
                    $profitAmount,
                    $previouslyReleased,
                    $distributionAmount
                ),
            ]);
        }

        $profitRecord->update([
            'released_total_amount' => $newReleasedTotal,

            /*
            * Add your actual status field here if one exists.
            * */
            'release_status' => $newReleasedTotal >= $profitAmount ? 'released' : 'partially_released',
            'last_released_at' => now(),
            'last_released_by' => auth()->user()->id ?? null,

        ]);
    }

    // private function updateProfitRecordOnPayout(
    //     InvestorPayout $payout,
    //     float $distributionAmount
    //     ): void {

    //     if ((int) $payout->payout_type !== 1) {
    //         return;
    //     }

    //     $distributionAmount = round($distributionAmount, 2);

    //     if ($distributionAmount <= 0) {
    //         throw ValidationException::withMessages([
    //             'paid_amount' => 'The paid amount must be greater than zero.',
    //         ]);
    //     }


    //     if ($payout->investment_profit_record_id) {

    //         $anchorRecord = InvestmentProfitRecord::query()
    //             ->where('investment_id', $payout->investment_id)
    //             ->where('investor_id', $payout->investor_id)
    //             ->lockForUpdate()
    //             ->find($payout->investment_profit_record_id);
    //     } else {

    //         if (!$payout->payout_release_month) {
    //             throw new \RuntimeException(
    //                 "Profit payout {$payout->id} is not linked to a profit record."
    //             );
    //         }

    //         $profitDate = Carbon::parse(
    //             $payout->payout_release_month
    //         );

    //         $anchorRecord = InvestmentProfitRecord::query()
    //             ->where('investment_id', $payout->investment_id)
    //             ->where('investor_id', $payout->investor_id)
    //             ->whereYear('profit_release_month', $profitDate->year)
    //             ->whereMonth('profit_release_month', $profitDate->month)
    //             ->orderByDesc('id')
    //             ->lockForUpdate()
    //             ->first();
    //     }

    //     if (!$anchorRecord) {
    //         throw new \RuntimeException(
    //             "Profit record not found for payout {$payout->id}."
    //         );
    //     }


    //     $anchorDate = Carbon::parse(
    //         $anchorRecord->profit_release_month
    //     )->toDateString();

    //     $profitRecords = InvestmentProfitRecord::query()
    //         ->where('investment_id', $payout->investment_id)
    //         ->where('investor_id', $payout->investor_id)
    //         ->where('has_profit_amount', 1)
    //         ->whereDate('profit_release_month', '<=', $anchorDate)
    //         ->whereRaw(
    //             'COALESCE(profit_amount, 0) > COALESCE(released_total_amount, 0)'
    //         )
    //         ->orderBy('profit_release_month')
    //         ->orderBy('id')
    //         ->lockForUpdate()
    //         ->get();

    //     if ($profitRecords->isEmpty()) {
    //         throw ValidationException::withMessages([
    //             'paid_amount' => 'No pending profit records are available for this payout.',
    //         ]);
    //     }

    //     $totalAvailableProfit = 0;

    //     foreach ($profitRecords as $record) {

    //         $profitAmount = round((float) $record->profit_amount, 2);

    //         $releasedAmount = round(
    //             (float) ($record->released_total_amount ?? 0),
    //             2
    //         );

    //         $totalAvailableProfit += max(
    //             0,
    //             round($profitAmount - $releasedAmount, 2)
    //         );
    //     }

    //     $totalAvailableProfit = round($totalAvailableProfit, 2);

    //     if ($distributionAmount > $totalAvailableProfit) {
    //         throw ValidationException::withMessages([
    //             'paid_amount' => sprintf(
    //                 'Insufficient profit balance. Available profit: %.2f, attempted payment: %.2f.',
    //                 $totalAvailableProfit,
    //                 $distributionAmount
    //             ),
    //         ]);
    //     }


    //     $remainingAmount = $distributionAmount;

    //     foreach ($profitRecords as $profitRecord) {

    //         if ($remainingAmount <= 0) {
    //             break;
    //         }

    //         $profitAmount = round(
    //             (float) $profitRecord->profit_amount,
    //             2
    //         );

    //         $previouslyReleased = round(
    //             (float) ($profitRecord->released_total_amount ?? 0),
    //             2
    //         );

    //         $availableAmount = round(
    //             $profitAmount - $previouslyReleased,
    //             2
    //         );

    //         if ($availableAmount <= 0) {
    //             continue;
    //         }

    //         $amountToRelease = min(
    //             $remainingAmount,
    //             $availableAmount
    //         );

    //         $newReleasedTotal = round(
    //             $previouslyReleased + $amountToRelease,
    //             2
    //         );

    //         $newRemainingAmount = round(
    //             $remainingAmount - $amountToRelease,
    //             2
    //         );

    //         $profitRecord->update([
    //             'released_total_amount' => $newReleasedTotal,

    //             'release_status' => $newReleasedTotal >= $profitAmount
    //                 ? 'released'
    //                 : 'partially_released',

    //             'last_released_at' => now(),

    //             'last_released_by' => auth()->id(),
    //         ]);

    //         $remainingAmount = $newRemainingAmount;
    //     }


    //     if ($remainingAmount > 0.009) {
    //         throw new \RuntimeException(
    //             'Unable to allocate the complete profit payout.'
    //         );
    //     }
    // }


    private function validate(array $data, $id = null)
    {
        $validator = Validator::make($data, [

            'paid_date' => 'required',
            'paid_mode' => 'required',
        ], [

            'referral_commission_perc.required' => 'Date is required.',
            'paid_mode.required' => 'Payment mode is required.',

        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }
    }

    public function getDistributedList(array $filters = [])
    {
        $query = $this->investorDistRepo->getDistributedList($filters);

        $columns = [
            ['data' => 'investor_name', 'name' => 'investor_name'],
            ['data' => 'company_name', 'name' => 'company_name'],
            ['data' => 'paid_date', 'name' => 'paid_date'],
            ['data' => 'payout_type', 'name' => 'payout_type'],
            ['data' => 'amount_paid', 'name' => 'amount_paid'],
            ['data' => 'payment_mode', 'name' => 'payment_mode'],
            ['data' => 'action', 'name' => 'action', 'orderable' => false, 'searchable' => false],
        ];

        return datatables()
            ->of($query)
            ->addIndexColumn()
            ->addColumn('investor_name', function ($row) {
                $investor = $row->investor;

                if (!$investor) return '-';

                return "
            <strong class='text-capitalize'>{$investor->investor_name}</strong>
            <p class='mb-0 text-primary'>{$investor->investor_email}</p>
            <p class='text-muted small'>
                <i class='fa fa-phone-alt text-danger'></i>
                <span class='font-weight-bold'>{$investor->investor_mobile}</span>
            </p>
        ";
            })

            ->addColumn('company_name', fn($row) => $row->investment?->company?->company_name ?? '-')
            ->addColumn('investment_code', function ($row) {
                $investment = $row->investment;

                if (!$investment) {
                    return '-';
                }

                return "<a href='" . route('investment.show', $investment->id) . "' target='_blank'>"
                    . e($investment->investment_code) . "</a>";
            })
            ->addColumn('paid_date', fn($row) => $row->paid_date ?? '-')
            ->addColumn('payout_type', function ($row) {
                return match ($row->investorPayout->payout_type) {
                    1 => '<span class="badge badge-success">Profit</span>',
                    2 => '<span class="badge badge-info">Commission</span>',
                    3 => '<span class="badge badge-warning">Principal</span>',
                    default => '-',
                };
            })

            ->addColumn('amount_paid', function ($row) {
                return number_format($row->amount_paid, 2);
            })

            ->addColumn('payment_mode', function ($row) {

                if (in_array($row->paymentMode?->id, [1, 4])) {
                    $mode = $row->paymentMode?->payment_mode_name;
                } elseif ($row->paymentMode?->id == 2) {
                    $mode = $row->paymentMode?->payment_mode_name . ' - ' . $row->paidBank?->bank_name;
                } elseif ($row->paymentMode?->id == 3) {
                    $mode = $row->paymentMode?->payment_mode_name . ' - ' . $row->paidBank?->bank_name . ' - ' . $row->cheque_no;
                } else {
                    $mode = ' - ';
                }

                return $mode;
            })
            ->filterColumn('investor_name', function ($query, $keyword) {
                $query->whereHas('investor', function ($q) use ($keyword) {
                    $q->where('investor_name', 'like', "%{$keyword}%");
                });
            })

            // ->filterColumn('investor_name', function ($query, $keyword) {
            //     $query->whereHas('investor', function ($q) use ($keyword) {
            //         $q->where('investor_name', 'like', "%{$keyword}%");
            //     });
            // })

            // ->filterColumn('company_name', function ($query, $keyword) {
            //     $query->whereHas('investment.company', function ($q) use ($keyword) {
            //         $q->where('company_name', 'like', "%{$keyword}%");
            //     });
            // })


            ->filterColumn('company_name', function ($query, $keyword) {
                $query->whereHas('investment.company', function ($q) use ($keyword) {
                    $q->where('company_name', 'like', "%{$keyword}%");
                });
            })
            ->filterColumn('investment_code', function ($query, $keyword) {
                $query->whereHas('investment', function ($q) use ($keyword) {
                    $q->where('investment_code', 'like', "%{$keyword}%");
                });
            })
            ->rawColumns(['investor_name', 'payout_type', 'investment_code'])
            ->with(['columns' => $columns])
            ->toJson();
    }
    public function sendDistributionMessages($distributionData)
    {
        $investor = $distributionData->investor;
        $phone = preg_replace('/[^0-9]/', '', $investor->investor_mobile ?? '');
        $date = Carbon::createFromFormat('Y-m', $distributionData->payout->payout_release_month ?? now()->format('Y-m'));
        $monthsArabic = [
            'January'   => 'يناير',
            'February'  => 'فبراير',
            'March'     => 'مارس',
            'April'     => 'أبريل',
            'May'       => 'مايو',
            'June'      => 'يونيو',
            'July'      => 'يوليو',
            'August'    => 'أغسطس',
            'September' => 'سبتمبر',
            'October'   => 'أكتوبر',
            'November'  => 'نوفمبر',
            'December'  => 'ديسمبر',
        ];

        $variables = [
            'investor_name' => $investor->investor_name ?? 'Investor',
            'profit' => $distributionData->amount_paid,
            'month' => $date->format('F'),
            'year' => $date->year,
            'investor_name_ar' => transliterateToArabic($investor->investor_name ?? 'Investor'),
            'month_ar'         => $monthsArabic[$date->format('F')] ?? $date->format('F'),
            // 'month_ar' => transliterateToArabic($date->format('F'))
        ];

        $templates = [
            'en' => '291926',
            'ar' => '291930',
        ];

        foreach ($templates as $lang => $templateId) {
            $payload = [
                'apiToken' => env('WHATCHIMP_API_KEY'),
                'phone_number_id' => env('WHATSAPP_NUMBER_ID'),
                'template_id' => $templateId,
                'phone_number' => $phone,
                'templateVariable-invesor-1' => $lang === 'ar' ? $variables['investor_name_ar'] : $variables['investor_name'],
                'templateVariable-profit-2' => $variables['profit'],
                'templateVariable-month-3' => $lang === 'ar' ? $variables['month_ar'] : $variables['month'],
                'templateVariable-year-4' => $variables['year']
            ];

            $response = $this->whatsApp->sendTemplateById($payload);

            $status = isset($response['status']) && $response['status'] == '1' ? 1 : 0;

            WhatsappMessage::create([
                'investor_id' => $investor->id,
                'phone' => $phone,
                'template_id' => $templateId,
                'variables' => json_encode($variables),
                'payload' => json_encode($payload),
                'response' => json_encode($response),
                'status' => $status,
            ]);

            \Log::info("WhatsApp {$lang} response", ['response' => $response]);
        }
    }

    public function allocateFifo(int $investorId, int $companyId, string|float $amount, bool $lock = false, ?int $month = null, ?int $year = null): array
    {
        $remaining   = number_format((float) $amount, 2, '.', '');
        $allocations = [];

        $pendings = $this->investorDistRepo->getFifoPendings($investorId, $companyId, $lock, $month, $year);

        foreach ($pendings as $payout) {
            if (bccomp($remaining, '0', 2) <= 0) {
                break;
            }

            $due   = bcsub((string) $payout->payout_amount, (string) $payout->amount_paid, 2);
            $apply = bccomp($remaining, $due, 2) >= 0 ? $due : $remaining;

            $allocations[] = [
                'id'              => $payout->id,
                'investment_id'   => $payout->investment_id,
                'investment_code' => $payout->investment->investment_code ?? null,
                'payout_type'     => (int) $payout->payout_type,
                'payout_date'     => $payout->original_profit_date,
                'due'             => $due,
                'apply'           => $apply,
                'balance_after'   => bcsub($due, $apply, 2),
                'fully_paid'      => bccomp($due, $apply, 2) === 0,
                'payout_type'      => (int) $payout->payout_type,
                'terminate_status' => (int) ($payout->investment->terminate_status ?? 0),
            ];

            $remaining = bcsub($remaining, $apply, 2);
        }

        $investor = $pendings->first()?->investor;

        // reuse the same collection, no second query needed
        $totalPending = $pendings->reduce(
            fn($c, $p) => bcadd($c, bcsub((string) $p->payout_amount, (string) $p->amount_paid, 2), 2),
            '0.00'
        );

        $requested = number_format((float) $amount, 2, '.', '');

        return [
            'investor' => $investor ? [
                'id'   => $investor->id,
                'code' => $investor->investor_code,
                'name' => $investor->investor_name,
            ] : null,
            'requested'     => $requested,
            'allocated'     => bcsub($requested, $remaining, 2),
            'unallocated'   => $remaining,
            'total_pending' => $totalPending,
            'remaining_after' => bcsub($totalPending, bcsub($requested, $remaining, 2), 2),
            'period'        => ['month' => $month, 'year' => $year],
            'allocations'   => $allocations,
        ];
    }

    public function saveFifoPayout(array $data): array
    {
        $this->validate($data);

        return DB::transaction(function () use ($data) {
            // recompute under lock, never trust the preview
            $fifo = $this->allocateFifo(
                (int) $data['investor_id'],
                (int) $data['company_id'],
                $data['amount'],
                true,
                !empty($data['month']) ? (int) $data['month'] : null,
                !empty($data['year']) ? (int) $data['year'] : null,
            );

            if (bccomp($fifo['unallocated'], '0', 2) > 0) {
                throw new \Exception('Amount exceeds the total outstanding for this investor.');
            }
            if (empty($fifo['allocations'])) {
                throw new \Exception('No pending payouts found.');
            }

            $payouts = InvestorPayout::with('investment:id,company_id')
                ->whereIn('id', array_column($fifo['allocations'], 'id'))
                ->get()->keyBy('id');

            $distributions = [];
            foreach ($fifo['allocations'] as $row) {
                $p = $payouts[$row['id']];
                $distributions[] = [
                    'payout_id'          => $p->id,
                    'investor_id'        => $p->investor_id,
                    'amount_paid'        => $row['apply'],          // can be a partial amount
                    'investment_id'      => $p->investment_id,
                    'paid_company_id'    => $data['paid_company_id'] ?? null,
                    'paid_date'          => $data['paid_date'],
                    'paid_mode_id'       => $data['paid_mode'] ?? 0,
                    'paid_bank'          => $data['paid_bank'] ?? null,
                    'paid_cheque_number' => $data['paid_cheque_number'] ?? null,
                    'payment_remarks'    => $data['payment_remarks'] ?? null,
                    'paid_by'            => auth()->id(),
                ];
            }

            return $this->processDistributions($distributions, $payouts, 'fifo', $data);
        });
    }
}
