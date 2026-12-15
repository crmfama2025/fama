<?php

namespace App\Services;

use App\Models\AgreementPayment;
use App\Models\AgreementPaymentDetail;
use App\Models\ClearedReceivable;
use App\Models\ClearedReceivableAllocation;
use App\Models\ContractUnitDetail;
use App\Repositories\Agreement\AgreementDocRepository;
use App\Repositories\Agreement\AgreementPaymentRepository;
use App\Repositories\TenantChequeRepository;
use DateTime;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TenantChequeService
{
    public function __construct(
        protected TenantChequeRepository $tenantChequeRepository,
        protected AgreementDocRepository $agreementRepository,
        protected AgreementPaymentRepository $agreementPaymentRepository
    ) {}





    // public function getDataTable(array $filters = [])
    // {
    //     $query = $this->tenantChequeRepository->getQuery($filters);
    //     // dd($query);

    //     $columns = [
    //         ['data' => 'DT_RowIndex', 'name' => 'agreement_payment_details.id'],
    //         ['data' => 'project_number', 'name' => 'project_number'],
    //         ['data' => 'tenant_name', 'name' => 'tenant_name'],
    //         // ['data' => 'project_number', 'name' => 'project_number'],
    //         // ['data' => 'business_type', 'name' => 'business_type'],
    //         // ['data' => 'tenant_details', 'name' => 'tenant_details'],
    //         // ['data' => 'start_date', 'name' => 'start_date'],
    //         // ['data' => 'end_date', 'name' => 'end_date'],
    //         // ['data' => 'is_signed_agreement_uploaded', 'name' => 'is_signed_agreement_uploaded'],
    //         // ['data' => 'agreement_status', 'name' => 'agreement_status'],
    //         // ['data' => 'created_at', 'name' => 'created_at'],
    //         // ['data' => 'action', 'name' => 'action', 'orderable' => true, 'searchable' => true],
    //     ];
    //     // dd("test");

    //     return datatables()

    //         ->of($query)
    //         ->addIndexColumn()
    //         ->addColumn('checkbox', function ($row) {

    //             return '
    //     <div class="icheck-primary d-inline">
    //         <input type="checkbox"
    //                class="groupCheckbox"
    //                name="installment_id[]"
    //                id="ichek' . $row->apd_id . '"
    //                value="' . $row->apd_id . '">
    //         <label for="ichek' . $row->apd_id . '"></label>
    //     </div>';
    //         })
    //         ->addColumn('project_number', function ($row) {
    //             // dd($row);
    //             $number = 'P - ' . $row->project_number ?? '-';
    //             $type = $row->contract_type ?? '-';

    //             // return "<strong class=''>{$number}</strong><p class='mb-0'><span>{$type}</span></p>
    //             // </p>";
    //             $badgeClass = '';
    //             if ($row->contract_type_id == 1) {
    //                 $badgeClass = 'badge badge-df text-dark';
    //             } elseif ($row->contract_type_id == 2) {
    //                 $badgeClass = 'badge badge-ff text-dark';
    //             } else {
    //                 $badgeClass = 'badge badge-secondary';
    //             }

    //             return "<strong>{$number}</strong>
    //         <p class='mb-0'>
    //             <span class='{$badgeClass}'>{$type}</span>
    //         </p>";
    //         })
    //         ->addColumn('tenant_details', function ($row) {
    //             $name = $row->tenant_name ?? '-';
    //             $email = $row->tenant_email ?? '-';
    //             $phone = $row->tenant_mobile ?? '-';

    //             return "<strong class='text-capitalize'>{$name}</strong><p class='mb-0 text-primary'>{$email}</p><p class='text-muted small'>
    //                 <i class='fa fa-phone-alt text-danger'></i> <span class='font-weight-bold'>{$phone}</span>
    //             </p>";
    //         })
    //         ->addColumn('property_name', fn($row) => $row->property_name ?? '-')
    //         ->addColumn('unit_number', fn($row) => $row->unit_number ?? '-')
    //         ->addColumn('payment_date', fn($row) => $row->payment_date ?? '-')
    //         ->addColumn('cheque_number', fn($row) => $row->cheque_number ?? '-')
    //         ->addColumn('payment_mode_name', function ($row) {
    //             $text = $row->paymentMode ? $row->paymentMode->payment_mode_name : '';

    //             if (!empty($row->bank_id) && $row->bank) {
    //                 $text .= ' - ' . ucfirst($row->bank->bank_name);
    //             }

    //             if (!empty($row->cheque_number)) {
    //                 $text .= ' - ' . ucfirst($row->cheque_number);
    //             }

    //             return $text;
    //         })

    //         ->addColumn('payment_amount', fn($row) => $row->payment_amount ?? '-')
    //         ->addColumn('installment_name', function ($row) {
    //             $agreementUnitId = $row->agreement_unit_id;

    //             $installments = AgreementPaymentDetail::where('agreement_unit_id', $agreementUnitId)
    //                 ->orderBy('payment_date')
    //                 ->get();

    //             $current = 0;
    //             $total = $installments->count();

    //             foreach ($installments as $index => $installment) {
    //                 if ($installment->payment_date == $row->payment_date) {
    //                     $current = $index + 1;
    //                     break;
    //                 }
    //             }

    //             return "{$current}/{$total}";
    //         })
    //         ->addColumn('action', function ($row) {

    //             $action = '';



    //             $action .= '<a class="btn btn-success mr-1 btn-sm" title="Clear cheque" data-toggle="modal" data-target="#modal-success">Clear</a>';

    //             $action .= '<a class="btn btn-danger btn-sm" title="return" data-toggle="modal" data-target="#modal-return-cheque">Return</a>';





    //             return $action ?: '-';
    //         })


    //         ->rawColumns(['checkbox', 'tenant_details', 'action', 'project_number', 'business_type'])
    //         // ->rawColumns(['action'])
    //         ->with(['columns' => $columns])
    //         ->toJson();
    // }
    public function getDataTable(array $filters = [])
    {
        $query = $this->tenantChequeRepository->getQuery($filters);
        // dd($query);

        $columns = [
            ['data' => 'DT_RowIndex', 'name' => 'agreement_payment_details.id'],
            ['data' => 'project_number', 'name' => 'project_number'],
            ['data' => 'company_name', 'name' => 'company_name'],
            ['data' => 'tenant_name', 'name' => 'tenant_name'],
            ['data' => 'property_name', 'name' => 'property_name'],
            ['data' => 'unit_number', 'name' => 'unit_number'],
            ['data' => 'subunit_no', 'name' => 'subunit_no'],
            ['data' => 'tenant_details', 'name' => 'tenant_details'],
            ['data' => 'payment_date', 'name' => 'payment_date'],
            ['data' => 'payment_mode_name', 'name' => 'payment_mode_name'],
            ['data' => 'payment_amount', 'name' => 'payment_amount'],
            ['data' => 'installment_name', 'name' => 'installment_name'],
            ['data' => 'status', 'name' => 'status'],
            // ['data' => 'action', 'name' => 'action', 'orderable' => true, 'searchable' => true],
        ];
        // dd("test");

        return datatables()

            ->of($query)
            ->addIndexColumn()
            ->addColumn('checkbox', function ($row) {
                return '
                <div class="icheck-primary d-inline">
                    <input type="checkbox"
                        class="groupCheckbox"
                        name="installment_id[]"
                        id="ichek' . $row->id . '"
                        value="' . $row->id . '">
                    <label for="ichek' . $row->id . '"></label>
                </div>';
            })
            ->addColumn('project_number', function ($row) {
                // dd($row);
                $number = 'P - ' . $row->agreement?->contract?->project_number ?? '-';
                $type = $row->agreement?->contract?->contract_type->contract_type ?? '-';
                // $b_type_id = $row->agreement?->contract?->contract_unit->business_type;
                $b_type_id = $row->agreement->contract_business_type;
                // $b_type = $row->agreement?->contract?->contract_unit->business_type();
                $b_type = $row->agreement?->contract_business_type();

                // return "<strong class=''>{$number}</strong><p class='mb-0'><span>{$type}</span></p>
                // </p>";
                $badgeClass = '';
                if ($row->agreement?->contract?->contract_type_id == 1) {
                    $badgeClass = 'badge badge-df text-dark';
                } elseif ($row->agreement?->contract?->contract_type_id == 2) {
                    $badgeClass = 'badge badge-ff text-dark';
                } else {
                    $badgeClass = 'badge badge-secondary';
                }
                // Business type color
                $businessClass = ($b_type_id == 1) ? 'text-olive' : 'text-cyan';

                return "<strong>{$number}</strong>
                        <p class='mb-0'>
                            <span class='{$badgeClass}'>{$type}</span>
                        </p>
                    <strong class='{$businessClass}'>
                        {$b_type}
                    </strong>";
            })
            ->addColumn('company_name', fn($row) => $row->agreement?->contract?->company->company_name ?? '-')
            ->addColumn('tenant_name', function ($row) {

                $name = $row->agreement?->tenant->tenant_name ?? '-';
                $email = $row->agreement?->tenant->tenant_email ?? '-';
                $phone = $row->agreement?->tenant->tenant_mobile ?? '-';

                return "<strong class='text-capitalize'>{$name}</strong><p class='mb-0 text-primary'>{$email}</p><p class='text-muted small'>
                                <i class='fa fa-phone-alt text-danger'></i> <span class='font-weight-bold'>{$phone}</span>
                            </p>";
            })
            ->addColumn('property_name', fn($row) => $row->agreement?->contract?->property->property_name ?? '-')
            ->addColumn('unit_number', function ($row) {
                // Find the agreement unit that matches this payment detail
                $unit = $row->agreement?->agreement_units->firstWhere('id', $row->agreement_unit_id);

                return $unit && $unit->contractUnitDetail
                    ? $unit->contractUnitDetail->unit_number
                    : '-';
            })
            ->addColumn('subunit_no', function ($row) {
                // Find the agreement unit that matches this payment detail
                $unit = $row->agreement?->agreement_units->firstWhere('id', $row->agreement_unit_id);

                return $unit && $unit->contractSubunitDetail
                    ? $unit->contractSubunitDetail->subunit_no
                    : '-';
            })
            ->addColumn('payment_date', function ($row) {
                if (!$row->payment_date) {
                    return '-';
                }

                return Carbon::parse($row->payment_date)->format('d-m-Y');
            })

            // ->addColumn('cheque_number', fn($row) => $row->cheque_number ?? '-')
            ->addColumn('payment_mode_name', function ($row) {
                $text = $row->paymentMode ? $row->paymentMode->payment_mode_name : '';

                if (!empty($row->bank_id) && $row->bank) {
                    $text .= ' - ' . ucfirst($row->bank->bank_name);
                }

                if (!empty($row->cheque_number)) {
                    $text .= ' - ' . ucfirst($row->cheque_number);
                }

                return $text;
            })

            // ->addColumn('payment_amount', fn($row) => getReceivableAmount($row->id))
            ->addColumn('payment_amount', fn($row) => round((float) getReceivableAmount($row->id), 2))
            ->addColumn('installment_name', function ($row) {
                // dd($row->transaction_type);

                if (empty($row->agreement_unit_id)) {
                    return match ((int) $row->transaction_type) {
                        2 => '<span class="badge bg-danger">Termination Payback</span>',
                        1 => '<span class="badge bg-success">Termination Receive</span>',
                        default => '<span class="badge bg-secondary">-</span>',
                    };
                }
                $agreementUnitId = $row->agreement_unit_id;

                $installments = AgreementPaymentDetail::where('agreement_unit_id', $agreementUnitId)
                    ->orderBy('payment_date')
                    ->get();
                // dd($installments);

                $current = 0;
                $total = $installments->count();

                foreach ($installments as $index => $installment) {
                    if ($installment->payment_date == $row->payment_date) {
                        $current = $index + 1;
                        break;
                    }
                }

                return "{$current}/{$total}";
            })
            ->addColumn('status', function ($row) {
                // If any payment has bounced, show Bounced
                if ($row->has_bounced) {
                    return '<span class="badge bg-danger">Bounced</span>';
                }

                // Otherwise, check the is_payment_received status
                switch ($row->is_payment_received) {
                    case 0:
                        return '<span class="badge bg-warning">Pending</span>';
                    case 1:
                        return '<span class="badge bg-success">Paid</span>';
                    default:
                        return '<span class="badge bg-secondary">-</span>';
                }
            })

            ->addColumn('action', function ($row) {

                $action = '';
                if ($row->has_bounced) {
                    $reason = $row->bounced_reason ?? '-';
                    $date = $row->bounced_date ? \Carbon\Carbon::parse($row->bounced_date)->format('d-m-Y') : '-';

                    $action .= '<a class="btn btn-danger btn-sm bouncedInfoBtn m-1"
                                    data-reason="' . htmlspecialchars($reason, ENT_QUOTES) . '"
                                    data-date="' . $date . '"
                                    data-bs-toggle="modal"
                                    data-bs-target="#bouncedChequeModal">
                                    <i class="fas fa-exclamation-triangle"></i>
                                </a>';
                }



                $action .= '<a class="btn btn-success mr-1 btn-sm clearChequeBtn m-1" title="Clear cheque"
                            data-date="' . $row->payment_date . '" data-id="' . $row->id . '" data-form="single"
                            data-amount = "' . getReceivableAmount($row->id) . '" data-payment-mode ="' . $row->payment_mode_id . '"
                            data-bank-id="' . $row->bank_id . '" data-cheque-number="' . $row->cheque_number . '"

                            data-toggle="modal" data-target="#modal-single-clear">Clear</a>';


                // if (auth()->user()->hasAnyPermission(['finance.add_loss_or_discount'], $row->company_id)) {
                $action .= '<a class="btn btn-warning mr-1 btn-sm lossDiscountBtn m-1"
                                title="Loss / Discount"
                                data-id="' . $row->id . '"
                                data-date="' . $row->payment_date . '"
                                data-amount="' . getReceivableAmount($row->id) . '"
                                data-payment-mode="' . $row->payment_mode_id . '"
                                data-bank-id="' . $row->bank_id . '"
                                data-cheque-number="' . $row->cheque_number . '"
                                data-toggle="modal"
                                data-target="#modal-loss-discount">
                                <i class="fas fa-percentage"></i>
                            </a>';
                // }
                // if (auth()->user()->hasAnyPermission(['finance.add_excess'], $row->company_id)) {
                $action .= '<a class="btn btn-maroon mr-1 btn-sm excessAmountBtn m-1"
                                title="Add Excess Amount"
                                data-id="' . $row->id . '"
                                data-date="' . $row->payment_date . '"
                                data-amount="' . getReceivableAmount($row->id) . '"
                                data-payment-mode="' . $row->payment_mode_id . '"
                                data-bank-id="' . $row->bank_id . '"
                                data-cheque-number="' . $row->cheque_number . '"
                                data-toggle="modal"
                                data-target="#modal-excess-amount">
                                <i class="fas fa-plus-circle"></i>
                            </a>';
                // }




                return $action ?: '-';
            })


            ->rawColumns(['checkbox', 'tenant_name', 'action', 'project_number', 'business_type', 'status', 'installment_name'])
            // ->rawColumns(['action'])
            ->with(['columns' => $columns])
            ->toJson();
    }
    // public function clearReceivable(array $data)
    // {
    //     DB::transaction(function () use ($data) {

    //         $payment = $this->tenantChequeRepository->getPaymentDetailById($data['payment_detail_id']);
    //         if (!$payment) {
    //             throw new \Exception('Payment detail not found');
    //         }

    //         if (empty($data['paid_mode_id'])) {
    //             $data['paid_mode_id']       = $payment->paid_mode_id;
    //             $data['paid_bank_id']       = $payment->paid_bank_id;
    //             $data['paid_cheque_number'] = $payment->paid_cheque_number;
    //         }

    //         $this->validate($data);

    //         // dd();
    //         $clearingAmount = round(floatval($data['paid_amount']), 2);
    //         $existingAmount = round(floatval($payment->payment_amount), 2);

    //         if ($existingAmount > $clearingAmount) {
    //             $pendingAmount = $existingAmount - $clearingAmount;
    //             $data['pending_amount'] = $pendingAmount;
    //             $data['is_payment_received'] = 2;
    //         } elseif ($existingAmount == $clearingAmount) {
    //             $data['pending_amount'] = 0;
    //             $data['is_payment_received'] = 1;
    //         }
    //         if (!empty($data['paid_date'])) {
    //             $data['paid_date'] = Carbon::createFromFormat('d-m-Y', $data['paid_date'])->format('Y-m-d');
    //         }
    //         $detail_date = [
    //             'paid_date' => $data['paid_date'],
    //             'paid_amount' => $data['paid_amount'],
    //             'paid_mode_id' => $data['paid_mode_id'],
    //             'paid_bank_id' => $data['paid_bank_id'] ?? null,
    //             "paid_cheque_number" => $data['paid_cheque_number'] ?? null,
    //             // 'paid_by' => auth()->user()->id,
    //             'mode_change_reason' => $data['mode_change_reason'] ?? null,
    //             'is_payment_received' => $data['is_payment_received'],
    //             'pending_amount' => $data['pending_amount'],
    //             'payment_detail_id' => $data['payment_detail_id']

    //         ];

    //         $this->tenantChequeRepository->updatePaymentDetail($detail_date);

    //         $TotalStatus = checkAgreementPayment($payment->agreement_payment_id);


    //         $paymentData = [
    //             'agreement_payment_id'       => $payment->agreement_payment_id,
    //             'has_payment_received'       => 1,
    //             'has_payment_fully_received' => $TotalStatus,
    //         ];
    //         $this->tenantChequeRepository->updatePayment($paymentData);
    //     });
    // }
    public function validate($data)
    {
        // dd($data);
        $validator = Validator::make($data, [
            // 'payment_detail_id'  => ['required', 'exists:agreement_payment_details,id'],
            'paid_date'          => ['required'],
            // 'paid_amount'        => ['required', 'numeric', 'gt:0'],
            // 'paid_mode_id'       => ['required'],
            'paid_bank_id'       => ['required_if:paid_mode_id,2,3'],
            'paid_cheque_number' => ['required_if:paid_mode_id,3'],
            'mode_change_reason' => ['nullable', 'string', 'max:255'],
        ], [
            'paid_bank_id.required_if' =>
            'Bank is required for bank transfer or cheque payments.',
            'paid_cheque_number.required_if' =>
            'Cheque number is required when payment mode is cheque.',
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        return $validator->validated();
    }
    public function clearReceivable(array $data)
    {
        // dd($data);
        DB::transaction(function () use ($data) {

            // Expecting $data['payment_detail_ids'] as array of checked IDs
            $paymentIds = $data['payment_detail_ids'] ?? [];
            if (empty($paymentIds)) {
                throw new \Exception('No payment selected');
            }
            // dd($data);
            $clearedReceivableIds = [];
            $companyId = null;
            foreach ($paymentIds as $paymentId) {

                $payment = $this->tenantChequeRepository->getPaymentDetailById($paymentId);
                if (!$payment) {
                    continue;
                }
                // dd($payment->agreementPaymentDetail);
                // dd($payment);
                $companyId = $payment->agreement->company_id ?? null;

                // Use existing mode info if none provided
                $paidModeId = $data['paid_mode_id'] ?? $payment->payment_mode_id;
                $paidBankId = $data['paid_bank_id'] ?? $payment->bank_id;
                // $paidCheque = $data['paid_cheque_number'] ?? $payment->cheque_number;
                $paidCheque = $paidModeId == 3
                    ? ($data['paid_cheque_number'] ?? $payment->cheque_number)
                    : null;


                // $paidAmount = $data['paid_amount'] ?? $payment->payment_amount;
                $allocatedAmounts = $data['allocated_amounts'] ?? [];
                $totalPendingToClear = $payment->payment_amount - $payment->loss_discount_amount;
                $paidAmount = isset($allocatedAmounts[$paymentId])
                    ? (float) $allocatedAmounts[$paymentId]
                    : (float) ($data['paid_amount'] ?? $totalPendingToClear);


                $paidDate = $data['paid_date'];
                $paidCompanyId = $data['paid_company_id'];
                // dd($paidAmount);

                if (!empty($paidDate)) {
                    $paidDate = Carbon::createFromFormat('d-m-Y', $paidDate)->format('Y-m-d');
                }

                // Calculate pending amount & payment status
                // $existingAmount = $payment->payment_amount;
                $existingAmount = getReceivableAmount($paymentId);
                // dd($existingAmount, $paidAmount);
                // dd()
                // dd(
                //     sprintf('%.20f', $existingAmount),
                //     sprintf('%.20f', $paidAmount)
                // );


                // if ($existingAmount > $paidAmount) {
                //     dd("half");
                //     $pendingAmount = $existingAmount - $paidAmount;
                //     $isReceived = 2;
                // } else {
                //     // dd("full");
                //     $pendingAmount = 0;
                //     $isReceived = 1;
                // }
                // $diff = bcsub($existingAmount, $paidAmount, 2);

                // if (bccomp($diff, '0', 2) === 1) {
                //     dd("half");
                //     $pendingAmount = $diff;
                //     $isReceived = 2;
                // } else {
                //     dd('full');
                //     $pendingAmount = 0;
                //     $isReceived = 1;
                // }
                $diff = round($existingAmount - $paidAmount, 2);
                if ($diff > 0) {
                    $pendingAmount = $diff;
                    $isReceived = 2;
                } else {
                    $pendingAmount = 0;
                    $isReceived = 1;
                }
                // dd($pendingAmount);

                $detail_data = [
                    'is_payment_received' => $isReceived,
                    'payment_detail_id' => $paymentId,
                ];
                // dd($detail_data);
                // dd($data);
                $cleared_data = [
                    'paid_date' => $paidDate,
                    'paid_amount' => $paidAmount,
                    'paid_mode_id' => $paidModeId,
                    'paid_bank_id' => $paidBankId,
                    'paid_cheque_number' => $paidCheque,
                    'payment_remarks' => $data['payment_remarks'] ?? null,
                    'pending_amount' => $pendingAmount,
                    'agreement_payment_details_id' => $paymentId,
                    'paid_by' => auth()->user()->id,
                    'agreement_id' => $payment->agreement_id,
                    'paid_company_id' => $paidCompanyId ?? null,
                    'receipt_allocation_id' => $data['receipt_allocation_id'] ?? null,
                    'bank_reference' => $data['bank_reference'] ?? null,
                    'have_other_adjustmants' => $data['have_other_adjustmants'] ?? null,
                    'loss_or_discount' => 0,
                    'company_id' => $payment->agreement->company_id ?? null
                ];
                // dd($cleared_data);
                // dd($detail_date);
                $this->validate($cleared_data);


                $cleared =  $this->tenantChequeRepository->createClearedReceivables($cleared_data);
                $this->tenantChequeRepository->updatePaymentDetail($detail_data);
                $clearedReceivableIds[] = $cleared->id;


                $TotalStatus = checkAgreementPayment($payment->agreement_payment_id);

                $paymentData = [
                    'agreement_payment_id'       => $payment->agreement_payment_id,
                    'has_payment_received'       => 1,
                    'has_payment_fully_received' => $TotalStatus,
                ];
                $agreement_unit = $payment->agreementUnit;
                // dd($payment->transaction_type);
                if ($payment->transaction_type == 1) {
                    $unit_count = $payment->agreement->agreement_units->count();
                    $amount = $cleared_data['paid_amount'] / $unit_count;
                    // dd($amount);
                    foreach ($payment->agreement->agreement_units as $unit) {

                        updateContractUnitPayments($unit->contract_unit_details_id, $amount);
                    }
                } elseif ($payment->transaction_type == 2) {
                    $unit_count = $payment->agreement->agreement_units->count();
                    $amount = $cleared_data['paid_amount'] / $unit_count;
                    // dd($amount);
                    foreach ($payment->agreement->agreement_units as $unit) {

                        updateContractUnitReceivablePayback($unit->contract_unit_details_id, $amount);
                    }
                } else {
                    $contract_unit_details_id = $agreement_unit->contract_unit_details_id;
                    updateContractUnitPayments($contract_unit_details_id, $cleared_data['paid_amount']);
                }

                $this->tenantChequeRepository->updatePayment($paymentData);
            }
            // dd(!empty($data['allocated_amount']));
            if (!empty($data['allocated_amount'])) {
                $allocation = [
                    'cleared_receivable_ids' => json_encode($clearedReceivableIds),
                    'allocated_amount' => $data['allocated_amount'],
                    'cleared_date' => $paidDate,
                    'created_at' => now(),
                    'added_by' => auth()->user()->id,
                    'receipt_allocation_id' => $data['receipt_allocation_id'] ?? null,
                    'bank_reference' => $data['bank_reference'] ?? null,
                    'have_other_adjustmants' => $data['have_other_adjustmants'] ?? null,
                    'company_id' => $companyId
                ];
                $this->tenantChequeRepository->createallocation($allocation);
            }
        });
    }
    public function bouncedCheque(array $data)
    {
        // dd($data);
        DB::transaction(function () use ($data) {

            // Expecting $data['payment_detail_ids'] as array of checked IDs
            $paymentIds = $data['payment_detail_ids'] ?? [];
            if (empty($paymentIds)) {
                throw new \Exception('No payment selected');
            }
            // dd($data);

            foreach ($paymentIds as $paymentId) {

                $payment = $this->tenantChequeRepository->getPaymentDetailById($paymentId);
                if (!$payment) {
                    continue;
                }
                $bouncedDate = null;
                if (!empty($data['bounced_date'])) {
                    $bouncedDate = Carbon::createFromFormat('d-m-Y', $data['bounced_date'])->format('Y-m-d');
                }

                $bounce_date = [
                    'bounced_date' => $bouncedDate,
                    'bounced_reason' => $data['bounced_reason'],
                    'bounced_by' => auth()->user()->id,
                    'payment_detail_id' => $paymentId,
                    'has_bounced' => 1
                ];
                $this->bounce_data_validate($bounce_date);

                // dd($bounce_date);


                $this->tenantChequeRepository->bouncedReceivables($bounce_date);
            }
        });
    }
    public function bounce_data_validate($data)
    {
        $validator = Validator::make($data, [
            'bounced_date' => ['required'],
            'bounced_reason' => ['required'],
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        return $validator->validated();
    }
    public function getReportDataTable(array $filters = [])
    {
        // Use the getReportQuery to build the base query
        $query = $this->tenantChequeRepository->getReportQuery($filters);

        // Define columns for DataTables (optional, for front-end reference)
        $columns = [
            ['data' => 'DT_RowIndex', 'name' => 'cleared_receivables.id'],
            ['data' => 'project_number', 'name' => 'project_number'],
            ['data' => 'tenant_name', 'name' => 'tenant_name'],
            ['data' => 'property_name', 'name' => 'property_name'],
            ['data' => 'unit_number', 'name' => 'unit_number'],
            ['data' => 'payment_date', 'name' => 'payment_date'],
            ['data' => 'payment_mode_name', 'name' => 'payment_mode_name'],
            // ['data' => 'bank_name', 'name' => 'bank_name'],
            // ['data' => 'cheque_number', 'name' => 'cheque_number'],
            ['data' => 'company_name', 'name' => 'company_name'],
            ['data' => 'paid_amount', 'name' => 'paid_amount'],
            ['data' => 'pending_amount', 'name' => 'pending_amount'],
            ['data' => 'installment_name', 'name' => 'installment_name'],
            ['data' => 'is_payment_received', 'name' => 'is_payment_received'],
            ['data' => 'action', 'name' => 'action', 'orderable' => false, 'searchable' => false],
        ];

        return datatables()
            ->of($query)
            ->addIndexColumn()
            ->addColumn('project_number', function ($row) {
                $number = $row->agreementPaymentDetail->agreement->contract->project_number ?? '-';
                $type = $row->agreementPaymentDetail->agreement->contract->contract_type->contract_type ?? '-';
                $badgeClass = match ($row->agreementPaymentDetail->agreement->contract->contract_type_id ?? 0) {
                    1 => 'badge badge-df text-dark',
                    2 => 'badge badge-ff text-dark',
                    default => 'badge badge-secondary',
                };
                return "<strong>P - {$number}</strong><p class='mb-0'><span class='{$badgeClass}'>{$type}</span></p>";
            })
            ->addColumn('tenant_name', function ($row) {
                $tenant = $row->agreementPaymentDetail->agreement->tenant;
                $name = $tenant->tenant_name ?? '-';
                $email = $tenant->tenant_email ?? '-';
                $phone = $tenant->tenant_mobile ?? '-';
                return "<strong class='text-capitalize'>{$name}</strong>
                    <p class='mb-0 text-primary'>{$email}</p>
                    <p class='text-muted small'><i class='fa fa-phone-alt text-danger'></i> <span class='font-weight-bold'>{$phone}</span></p>";
            })
            ->addColumn('property_name', fn($row) => $row->agreementPaymentDetail->agreement->contract->property->property_name ?? '-')
            ->addColumn('unit_number', function ($row) {
                $unit = $row->agreementPaymentDetail->agreement->agreement_units->firstWhere('id', $row->agreementPaymentDetail->agreement_unit_id);
                // return $unit && $unit->contractUnitDetail ? $unit->contractUnitDetail->unit_number : '-';
                return $unit && $unit->contractUnitDetail
                    ? $unit->contractUnitDetail->unit_number
                    . ($unit->contractSubunitDetail
                        ? ' - ' . $unit->contractSubunitDetail->subunit_code
                        : '')
                    : '-';
            })
            ->addColumn('payment_date', fn($row) => $row->agreementPaymentDetail->payment_date ? Carbon::parse($row->agreementPaymentDetail->payment_date)->format('d-m-Y') : '-')
            ->addColumn('paid_date', fn($row) => $row->paid_date ? Carbon::parse($row->paid_date)->format('d-m-Y') : '-')

            ->addColumn('payment_mode_name', function ($row) {
                // $text = $row->agreementPaymentDetail->paymentMode->payment_mode_name ?? '';
                // if (!empty($row->agreementPaymentDetail->bank_id) && $row->agreementPaymentDetail->bank) {
                //     $text .= ' - ' . ucfirst($row->agreementPaymentDetail->bank->bank_name);
                // }
                // if (!empty($row->agreementPaymentDetail->cheque_number)) {
                //     $text .= ' - ' . ucfirst($row->agreementPaymentDetail->cheque_number);
                // }
                // return $text;
                if (in_array($row->paidMode?->id, [1, 4])) {
                    $mode = $row->paidMode?->payment_mode_name;
                } elseif ($row->paidMode?->id == 2) {
                    $mode = $row->paidMode?->payment_mode_name . ' - ' . $row->paidBank?->bank_name;
                } elseif ($row->paidMode?->id == 3) {
                    $mode = $row->paidMode?->payment_mode_name . ' - ' . $row->paidBank?->bank_name . ' - ' . $row->cheque_no;
                } else {
                    $mode = ' - ';
                }

                return $mode;
            })
            // ->addColumn(
            //     'company_name',
            //     fn($row) =>
            //     $row->paidCompany?->company_name
            //         ?? $row->agreementPaymentDetail?->agreement?->contract?->company?->company_name
            //         ?? '-'
            // )
            ->addColumn(
                'company_name',
                fn($row) =>
                $row->company?->company_name
                    ?? $row->paidCompany?->company_name
                    ?? $row->agreementPaymentDetail?->agreement?->contract?->company?->company_name
                    ?? '-'
            )
            ->addColumn('paid_amount', fn($row) => $row->paid_amount)
            ->addColumn('pending_amount', fn($row) => $row->pending_amount)
            ->addColumn('installment_name', function ($row) {
                if (empty($row->agreementPaymentDetail->agreement_unit_id)) {
                    return match ((int) $row->agreementPaymentDetail->transaction_type) {
                        2 => '<span class="badge bg-danger">Termination Payback</span>',
                        1 => '<span class="badge bg-success">Termination Receive</span>',
                        default => '<span class="badge bg-secondary">-</span>',
                    };
                }
                $agreementUnitId = $row->agreementPaymentDetail->agreement_unit_id;
                $installments = AgreementPaymentDetail::where('agreement_unit_id', $agreementUnitId)->orderBy('payment_date')->get();
                $current = $installments->search(fn($i) => $i->payment_date == $row->agreementPaymentDetail->payment_date) + 1;
                $total = $installments->count();
                return "{$current}/{$total}";
            })
            ->addColumn('is_payment_received', function ($row) {
                // $status = $row->agreementPaymentDetail->is_payment_received ?? null;
                // // dd($status);
                // switch ($status) {
                //     case 0:
                //         return '<span class="badge bg-warning">Pending</span>';
                //     case 2:
                //         return '<span class="badge bg-info">Partially Paid</span>';
                //     case 1:
                //         return '<span class="badge bg-success">Paid</span>';
                // }
                $status = $row->agreementPaymentDetail->is_payment_received ?? null;
                $lossOrDiscount = $row->loss_or_discount ?? 0;

                $badge = '';

                switch ($status) {
                    case 0:
                        $badge = '<span class="badge bg-warning">Pending</span>';
                        break;
                    case 2:
                        $badge = '<span class="badge bg-info">Partially Paid</span>';
                        break;
                    case 1:
                        $badge = '<span class="badge bg-success">Paid</span>';
                        break;
                }

                if ($lossOrDiscount == 1) {
                    $badge .= '<br> <span class="badge bg-danger">Loss</span>';
                } elseif ($lossOrDiscount == 2) {
                    $badge .= '<br> <span class="badge bg-primary">Discount</span>';
                }

                return $badge;
            })

            // ->addColumn('action', function ($row) {
            //     $action = '';
            //     $detail = $row->agreementPaymentDetail;
            //     if ($detail->is_payment_received == 3) {
            //         $reason = $detail->bounced_reason ?? '-';
            //         $date = $detail->bounced_date ? Carbon::parse($detail->bounced_date)->format('d-m-Y') : '-';
            //         $action .= '<a class="btn btn-danger btn-sm bouncedInfoBtn m-1" data-reason="' . htmlspecialchars($reason, ENT_QUOTES) . '" data-date="' . $date . '" data-bs-toggle="modal" data-bs-target="#bouncedChequeModal"><i class="fas fa-exclamation-triangle"></i></a>';
            //     }
            //     $action .= '<a class="btn btn-success btn-sm clearChequeBtn m-1" title="Clear cheque" data-date="' . $detail->payment_date . '" data-id="' . $detail->id . '" data-form="single" data-amount="' . getReceivableAmount($detail->id) . '" data-payment-mode ="' . $detail->payment_mode_id . '" data-bank-id="' . $detail->bank_id . '" data-cheque-number="' . $detail->cheque_number . '" data-toggle="modal" data-target="#modal-single-clear">Clear</a>';
            //     return $action ?: '-';
            // })
            ->rawColumns(['tenant_name',  'project_number', 'is_payment_received', 'installment_name', 'company_name'])
            ->with(['columns' => $columns])
            ->toJson();
    }
    public function getAllReceivables()
    {
        $allReceivables = AgreementPaymentDetail::with([
            'agreementPayment.installment',
            'agreementPayment.agreement.contract.property',
            'agreementPayment.agreement',
            'paymentMode',
            // 'clearedReceivables'
        ])
            ->withSum('clearedReceivables', 'paid_amount')
            ->where('is_payment_received', '!=', 1)
            ->where('terminate_status', 0)

            ->where(function ($q) {
                $q->where('has_bounced', 0)->orWhereNull('has_bounced');
            })
            ->whereDate('payment_date', '<=', Carbon::today()->addWeeks(2))
            ->orderBy('payment_date', 'asc')
            ->get()
            ->map(function ($detail) {
                // same calculation as getReceivableAmount() but no extra queries
                $totalPaid       = (float) ($detail->cleared_receivables_sum_paid_amount ?? 0);
                $originalAmount  = (float) $detail->payment_amount;
                $remainingAmount = max(0, $originalAmount - $totalPaid);

                return [
                    'id'        => $detail->id,
                    'tenant_id' => $detail->agreementPayment?->agreement?->tenant_id,
                    'date'      => $detail->payment_date
                        ? \Carbon\Carbon::parse($detail->payment_date)->format('d-m-Y')
                        : '-',
                    // 'amount'    => (float) $detail->payment_amount,
                    'amount'    => $remainingAmount,
                    'mode'      => $detail->paymentMode?->payment_mode_name ?? '-',
                    'label'     => $detail->agreementPayment?->installment?->installment_name
                        ?? 'Due: ' . \Carbon\Carbon::parse($detail->payment_date)->format('M Y'),
                    'property'  => $detail->agreementPayment?->agreement?->contract?->property?->property_name ?? '-',
                ];
            });
        // dd($allReceivables->count());
        return $allReceivables;
    }


    public function storeLossDiscount($data)
    {
        return DB::transaction(function () use ($data) {
            $payment = $this->tenantChequeRepository->getPaymentDetailById($data['id']);

            if (!$payment) {
                throw new \Exception('Payment detail not found.');
            }

            $balanceAmount = (float) $data['balance_amount'];
            $lossDiscountAmount = (float) $data['loss_discount_amount'];
            $lossDiscountDate = parseDate($data['loss_discount_date']);
            // dd($balanceAmount, $lossDiscountAmount, $lossDiscountDate);
            if ($payment->loss_discount_amount != null) {
                $ld_amount = $payment->loss_discount_amount + $lossDiscountAmount;
            } else {
                $ld_amount = $lossDiscountAmount;
            }

            $payment->update([
                'is_payment_received' => $balanceAmount == 0 ? 1 : 2,
                'loss_or_discount' => $data['loss_or_discount'],
                'loss_discount_amount' => $ld_amount,
                'loss_discount_date' => $lossDiscountDate,
                'loss_discount_remarks' => $data['loss_discount_remarks'] ?? null,
                'loss_or_discounted_by' => auth()->id(),
                'loss_discounted_at' => now()

            ]);

            $cleared_data = [
                'paid_date' => $lossDiscountDate,
                'paid_amount' => $lossDiscountAmount,
                'paid_mode_id' => 1,
                'payment_remarks' => $data['loss_discount_remarks'] ?? null,
                'pending_amount' => $balanceAmount,
                'agreement_payment_details_id' => $payment->id,
                'paid_by' => auth()->id(),
                'agreement_id' => $payment->agreement_id,
                'paid_company_id' => $payment->company_id,
                'loss_or_discount' => $data['loss_or_discount'],
            ];
            $cleared =  $this->tenantChequeRepository->createClearedReceivables($cleared_data);

            return true;
        });
    }

    public function saveExcessAmount($data)
    {
        return DB::transaction(function () use ($data) {
            $payment = $this->tenantChequeRepository->getPaymentDetailById($data['id']);

            if (!$payment) {
                throw new \Exception('Payment detail not found.');
            }

            $excessAmount = $data['excess_amount'] ?? 0;
            if ($payment->excess_amount != null) {
                $ex_amount = $payment->excess_amount + $excessAmount;
            } else {
                $ex_amount =  $excessAmount;
            }
            $py_amount = $payment->payment_amount + $excessAmount;

            $updateData = [
                'excess_amount' => $ex_amount,
                // 'payment_amount' => $data['actual_payment_amount'],
                'payment_amount' => $py_amount,
                'has_excess_amount' => $excessAmount > 0 ? 1 : 0,
                'excess_date' => parseDate($data['excess_date']) ?? null,
                'excess_reason' => $data['excess_reason'] ?? null,
                'excess_added_by' => auth()->id(),
                'excess_added_at' => $excessAmount > 0 ? now() : null,
            ];

            // dd($payment);
            if ($payment->has_excess_amount == 0) {
                // dd("test");
                $updateData['actual_payment_amount'] = $payment->payment_amount;
            }
            // dd($updateData);

            $payment->update($updateData);
            return true;
        });
    }
    public function getAllocationsTable(array $filters = [])
    {
        $query = $this->tenantChequeRepository->getAllocationsQuery($filters);

        return datatables()
            ->eloquent($query)
            ->addIndexColumn()
            ->addColumn('allocation_amount', function ($row) {
                return number_format((float) $row->allocated_amount, 2);
            })
            ->addColumn('allocation_date', function ($row) {
                return $row->cleared_date
                    ? Carbon::parse($row->cleared_date)->format('d-m-Y')
                    : '-';
            })
            ->addColumn('bank_reference', function ($row) {
                return $row->bank_reference
                    ? $row->bank_reference
                    : '-';
            })
            ->addColumn('allocated_by', function ($row) {
                if ($row->addedBy) {
                    $name = $row->addedBy->first_name . ' ' . $row->addedBy->last_name;
                    $image = $row->addedBy->profile_path
                        ? asset('storage/' . $row->addedBy->profile_path)
                        : ' - ';

                    return '
            <div style="display:flex; align-items:center; gap:8px;">
                <img src="' . $image . '"
                     style="width:30px; height:30px; border-radius:50%; object-fit:cover;">
                <span>' . $name . '</span>
            </div>
        ';
                }


                return '-';
            })
            ->addColumn('created_at', function ($row) {
                return $row->created_at
                    ? Carbon::parse($row->created_at)->format('d-m-Y h:i A')
                    : '-';
            })
            ->addColumn('company_name', function ($row) {
                return $row->company->company_name
                    ? $row->company->company_name
                    : '-';
            })
            ->addColumn('action', function ($row) {
                // return "-";
                if (auth()->user()->hasAnyPermission(['finance.delete-allocation'], $row->company_id)) {
                    return '<button class="btn btn-danger mb-1" onclick="deleteConf(' . $row->id . ')" type="submit">Delete</button>
                    ';
                } else {
                    return "-";
                }
            })

            ->addColumn('project_numbers', function ($row) {
                // return "-";
                return '<button type="button"
                            class="btn btn-sm btn-outline-primary view-units"
                            data-id="' . $row->id . '">
                            <i class="fas fa-building"></i> Projects & Units
                        </button>';
            })

            ->rawColumns(['action', 'allocated_by', 'created_at',  'project_numbers'])
            ->toJson();
    }

    public function getAllocationsExportData(array $filters = [])
    {
        $allocations = $this->tenantChequeRepository
            ->getAllocationsQuery($filters)
            ->get();

        // Normalise cleared_receivable_ids per allocation (handles double-encoded rows)
        $idsByAllocation = $allocations->mapWithKeys(function ($a) {
            $ids = $a->cleared_receivable_ids;
            if (is_string($ids)) {
                $ids = json_decode($ids, true);
            }
            return [$a->id => is_array($ids) ? $ids : []];
        });

        $allIds = $idsByAllocation->flatten()->unique()->values()->all();

        // One query for every receivable used by the exported allocations
        // $details = ClearedReceivable::query()
        //     ->whereIn('cleared_receivables.id', $allIds)
        //     ->join('agreement_payment_details', 'agreement_payment_details.id', '=', 'cleared_receivables.agreement_payment_details_id')
        //     ->join('agreements', 'agreements.id', '=', 'agreement_payment_details.agreement_id')
        //     ->join('contracts', 'contracts.id', '=', 'agreements.contract_id')
        //     ->leftJoin('agreement_units', 'agreement_units.agreement_id', '=', 'agreements.id')
        //     ->leftJoin('contract_unit_details', 'contract_unit_details.id', '=', 'agreement_units.contract_unit_details_id')
        //     ->leftJoin('contract_subunit_details', 'contract_subunit_details.id', '=', 'agreement_units.contract_subunit_details_id')
        //     ->select(
        //         'cleared_receivables.id as cleared_receivable_id',
        //         'contracts.project_number',
        //         'contract_unit_details.unit_number',
        //         'contract_subunit_details.subunit_no'
        //     )
        //     ->get()
        //     ->groupBy('cleared_receivable_id');
        $details = collect();

        foreach (array_chunk($allIds, 500) as $idChunk) {

            $chunkDetails = ClearedReceivable::query()
                ->whereIn('cleared_receivables.id', $idChunk)
                ->join(
                    'agreement_payment_details',
                    'agreement_payment_details.id',
                    '=',
                    'cleared_receivables.agreement_payment_details_id'
                )
                ->join(
                    'agreements',
                    'agreements.id',
                    '=',
                    'agreement_payment_details.agreement_id'
                )
                ->join(
                    'contracts',
                    'contracts.id',
                    '=',
                    'agreements.contract_id'
                )
                ->leftJoin(
                    'agreement_units',
                    'agreement_units.agreement_id',
                    '=',
                    'agreements.id'
                )
                ->leftJoin(
                    'contract_unit_details',
                    'contract_unit_details.id',
                    '=',
                    'agreement_units.contract_unit_details_id'
                )
                ->leftJoin(
                    'contract_subunit_details',
                    'contract_subunit_details.id',
                    '=',
                    'agreement_units.contract_subunit_details_id'
                )
                ->select(
                    'cleared_receivables.id as cleared_receivable_id',
                    'contracts.project_number',
                    'contract_unit_details.unit_number',
                    'contract_subunit_details.subunit_no'
                )
                ->get();

            $details = $details->concat($chunkDetails);
        }

        $details = $details->groupBy('cleared_receivable_id');

        return $allocations->values()->map(function ($row, $index) use ($idsByAllocation, $details) {
            $grouped = [];

            foreach ($idsByAllocation[$row->id] ?? [] as $receivableId) {
                foreach ($details->get($receivableId, collect()) as $d) {
                    $grouped[$d->project_number] ??= [];

                    if ($d->unit_number) {
                        $grouped[$d->project_number][] = $d->subunit_no
                            ? "{$d->unit_number}-{$d->subunit_no}"
                            : $d->unit_number;
                    }
                }
            }

            $projects = implode(', ', array_keys($grouped));

            $units = collect($grouped)
                ->map(fn($u, $project) => $project . ': ' . (implode(', ', array_unique($u)) ?: '-'))
                ->implode(' | ');

            return [
                $index + 1,
                $row->company->company_name ?? '-',
                (float) $row->allocated_amount,
                $row->cleared_date
                    ? Carbon::parse($row->cleared_date)->format('d-m-Y')
                    : '-',
                $row->bank_reference ?: '-',
                $row->addedBy
                    ? trim($row->addedBy->first_name . ' ' . $row->addedBy->last_name)
                    : '-',
                $projects ?: '-',
                $units ?: '-',
                $row->created_at
                    ? Carbon::parse($row->created_at)->format('d-m-Y h:i A')
                    : '-',
            ];
        });
    }

    public function allocationsExportHeadings(): array
    {
        return [
            '#',
            'Company Name',
            'Allocated Amount',
            'Allocation Date',
            'Bank Reference',
            'Allocated By',
            'Project Numbers',
            'Units (Project: Units)',
            'Created At',
        ];
    }
    public function deleteAllocation($allocationId)
    {
        return DB::transaction(function () use ($allocationId) {

            $allocation = ClearedReceivableAllocation::where('id', $allocationId)
                ->lockForUpdate()
                ->firstOrFail();
            // dd($allocation);

            $clearedReceivableIds = $allocation->cleared_receivable_ids;

            if (is_string($clearedReceivableIds)) {
                $clearedReceivableIds = json_decode($clearedReceivableIds, true) ?? [];
            }

            if (empty($clearedReceivableIds)) {
                $allocation->delete();
                return true;
            }
            // dd($clearedReceivableIds);

            $clearedReceivables = ClearedReceivable::whereIn('id', $clearedReceivableIds)
                ->lockForUpdate()
                ->get();

            $paymentDetailIds = [];

            foreach ($clearedReceivables as $cleared) {

                $payment = AgreementPaymentDetail::with([
                    'agreement.agreement_units',
                    'agreementUnit'
                ])->where('id', $cleared->agreement_payment_details_id)
                    ->lockForUpdate()
                    ->first();

                if (!$payment) {
                    continue;
                }

                $paidAmount = (float) $cleared->paid_amount;
                $paymentDetailIds[] = $payment->id;

                // Reverse contract unit payment totals
                // if ($payment->transaction_type == 1) { // Receivable

                //     // $unitCount = $payment->agreement->agreement_units->count();

                //     // if ($unitCount > 0) {
                //     //     $amount = $paidAmount / $unitCount;

                //         foreach ($payment->agreement->agreement_units as $unit) {
                //             $this->reverseContractUnitPayments(
                //                 $unit->contract_unit_details_id,
                //                 $paidAmount
                //             );
                //         // }
                //     }

                // } elseif ($payment->transaction_type == 2) { //Payback

                //     // $unitCount = $payment->agreement->agreement_units->count();

                //     // if ($unitCount > 0) {
                //     //     $amount = $paidAmount / $unitCount;

                //         foreach ($payment->agreement->agreement_units as $unit) {
                //            $this->reverseContractUnitReceivablePayback(
                //                 $unit->contract_unit_details_id,
                //                 $paidAmount
                //             );
                //         // }
                //     }

                // } else { // Run Away

                $contractUnitDetailsId = $payment->agreementUnit->contract_unit_details_id ?? null;

                if ($contractUnitDetailsId) {
                    $this->reverseContractUnitPayments(
                        $contractUnitDetailsId,
                        $paidAmount
                    );
                }
                // }
            }

            // Delete cleared receivable records
            // ClearedReceivable::whereIn('id', $clearedReceivableIds)->delete();
            foreach ($clearedReceivables as $cleared) {
                $cleared->delete();
            }

            // Recalculate payment detail statuses
            foreach (array_unique($paymentDetailIds) as $paymentDetailId) {

                $payment = AgreementPaymentDetail::find($paymentDetailId);

                if (!$payment) {
                    continue;
                }

                $receivedAmount = (float) ClearedReceivable::where(
                    'agreement_payment_details_id',
                    $paymentDetailId
                )->sum('paid_amount');

                $paymentAmount = (float) $payment->payment_amount;

                $pendingAmount = max(0, round($paymentAmount - $receivedAmount, 2));

                if ($receivedAmount <= 0) {
                    $isReceived = 0;
                } elseif ($pendingAmount > 0) {
                    $isReceived = 2;
                } else {
                    $isReceived = 1;
                }

                $payment->update([
                    'is_payment_received' => $isReceived,
                    // 'pending_amount' => $pendingAmount,
                ]);

                // Recalculate parent agreement payment status
                $totalStatus = checkAgreementPayment($payment->agreement_payment_id);

                AgreementPayment::where('id', $payment->agreement_payment_id)
                    ->update([
                        'has_payment_received' => $receivedAmount > 0 ? 1 : 0,
                        'has_payment_fully_received' => $totalStatus,
                    ]);
            }

            // Delete allocation
            $allocation->delete();

            return true;
        });
    }
    function reverseContractUnitPayments($contract_unit_details_id, $paid_amount)
    {
        $contract_unit_detail = ContractUnitDetail::find($contract_unit_details_id);

        if (!$contract_unit_detail) {
            return false;
        }

        $contract_unit = $contract_unit_detail->contractUnit;

        if ($contract_unit) {
            $contract_unit->total_payment_received -= $paid_amount;
            $contract_unit->total_payment_pending += $paid_amount;
            $contract_unit->save();
        }

        $contract_unit_detail->total_payment_received -= $paid_amount;
        $contract_unit_detail->total_payment_pending += $paid_amount;
        $contract_unit_detail->save();

        return $contract_unit_detail;
    }
    function reverseContractUnitReceivablePayback($contract_unit_details_id, $paid_amount)
    {
        $contract_unit_detail = ContractUnitDetail::find($contract_unit_details_id);

        if (!$contract_unit_detail) {
            return false;
        }

        $contract_unit = $contract_unit_detail->contractUnit;

        if ($contract_unit) {
            $contract_unit->total_payment_received += $paid_amount;
            $contract_unit->total_payment_pending -= $paid_amount;
            $contract_unit->save();
        }

        $contract_unit_detail->total_payment_received += $paid_amount;
        $contract_unit_detail->total_payment_pending -= $paid_amount;
        $contract_unit_detail->save();

        return $contract_unit_detail;
    }


    public function exportReceivables(array $filters = []): StreamedResponse
    {
        $filename = 'receivables-' . now()->format('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($filters) {

            set_time_limit(0);

            $output = fopen('php://output', 'wb');

            if ($output === false) {
                throw new RuntimeException('Unable to open CSV output stream.');
            }

            // UTF-8 BOM for Excel
            fwrite($output, "\xEF\xBB\xBF");

            // Headings
            fputcsv($output, [
                'Tenant Name',
                'Tenant Email',
                'Tenant Mobile',
                'Project Number',
                'Company Name',
                'Contract Type',
                'Business Type',
                'Property',
                'Area',
                'Locality',
                'Unit Number',
                'Payment Date',
                'Paid Date',
                'Payment Amount',
                'Paid Amount',
                'Pending Amount',
                'Actual Payment Amount',
                'Payment Mode',
                'Bank',
                'Cheque Number',
                'Status',
                'Receivable Cleared By',
                'Transaction Type',
                'Loss or Discount',
                'Has Excess Amount',
                'Excess Amount',
            ]);

            // Get query without executing it
            $query = $this->tenantChequeRepository->getReportQuery($filters);

            $count = 0;

            // Process records in batches of 1000
            $query->chunkById(1000, function ($rows) use ($output, &$count) {

                foreach ($rows as $row) {

                    $detail = $row->agreementPaymentDetail;
                    $agreement = $detail?->agreement;
                    $contract = $agreement?->contract;

                    // Company Name
                    $companyName = $row->company?->company_name
                        ?? $row->paidCompany?->company_name
                        ?? $agreement?->company?->company_name
                        ?? $contract?->company?->company_name
                        ?? '-';

                    // Cleared By
                    $paidBy = trim(
                        ($row->paidBy?->first_name ?? '') . ' ' .
                        ($row->paidBy?->last_name ?? '')
                    );

                    // Status
                    $status = match ((int) $detail?->is_payment_received) {
                        0 => 'Pending',
                        1 => 'Paid',
                        2 => 'Partially Paid',
                        default => '-',
                    };

                    // Transaction Type
                    $transactionType = match ((int) $row->transaction_type) {
                        1 => 'Termination Receivable',
                        2 => 'Termination Payback',
                        3 => 'Run Away',
                        default => 'Receivable',
                    };

                    $lossOrDiscount = match ((int) $row->loss_or_discount) {
                            1 => 'Loss',
                            2 => 'Discount',
                            default => '-',
                        };
                        $hasExcess = match ((int) $detail->has_excess_amount) {
                            0 => 'No',
                            1 => 'Yes',
                            default => '-',
                        };
                        $exessAmount = $detail->excess_amount ?? 0;
                        $pendingAmount =  $detail->payment_amount - $row->paid_amount ?? 0;
                        $actualPaymentAmount = $detail->actual_payment_amount ?? 0;
                    fputcsv($output, [
                        $agreement?->tenant?->tenant_name ?? '-',
                        $agreement?->tenant?->tenant_email ?? '-',
                        $agreement?->tenant?->tenant_mobile ?? '-',
                        $contract?->project_number ?? '-',
                        $companyName,
                        $contract?->contract_type?->contract_type ?? '-',
                        $contract?->contract_unit?->business_type() ?? '-',
                        $contract?->property?->property_name ?? '-',
                        $contract?->area?->area_name ?? '-',
                        $contract?->locality?->locality_name ?? '-',
                        $detail?->agreementUnit?->contractUnitDetail?->unit_number ?? '-',
                        $detail?->payment_date
                            ? Carbon::parse($detail->payment_date)->format('d-m-Y')
                            : '-',
                        $row->paid_date
                            ? Carbon::parse($row->paid_date)->format('d-m-Y')
                            : '-',
                        $detail?->payment_amount ?? 0,
                        $row->paid_amount ?? 0,
                        // $row->pending_amount ?? 0,
                        $pendingAmount,
                        $actualPaymentAmount,

                        $detail?->paymentMode?->payment_mode_name ?? '-',
                        $detail?->bank?->bank_name ?? '-',
                        $detail?->cheque_number ?? '-',
                        $status,
                        $paidBy ?: '-',
                        $transactionType,
                        $lossOrDiscount,
                        $hasExcess,
                        $exessAmount,
                    ]);

                    $count++;

                    // Flush every 500 records
                    if ($count % 500 === 0) {
                        fflush($output);
                        flush();
                    }
                }

            }, 'cleared_receivables.id', 'id');

            fclose($output);

        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache',
            'X-Accel-Buffering' => 'no',
        ]);
    }
    public function getLossDiscountDataTable(array $filters = [])
    {
        $query = $this->tenantChequeRepository->getLossDiscountQuery($filters);

        return datatables()
            ->eloquent($query)
            ->addIndexColumn()
            ->addColumn('project_number', fn($row) => 'P - ' . ($row->agreementPaymentDetail?->agreement?->contract?->project_number ?? '-'))
            ->addColumn('company_name', fn($row) => $row->agreementPaymentDetail?->agreement?->company?->company_name ?? '-')
            ->addColumn('tenant_name', fn($row) => $row->agreementPaymentDetail?->agreement?->tenant?->tenant_name ?? '-')
            ->addColumn('property_name', fn($row) => $row->agreementPaymentDetail?->agreement?->contract?->property?->property_name ?? '-')
            ->addColumn('unit_number', function ($row) {
                $unit = $row->agreementPaymentDetail?->agreementUnit;
                if (!$unit?->contractUnitDetail) {
                    return '-';
                }
                return $unit->contractUnitDetail->unit_number
                    . ($unit->contractSubunitDetail ? ' - ' . $unit->contractSubunitDetail->subunit_no : '');
            })
            ->addColumn('due_date', fn($row) => $row->agreementPaymentDetail?->payment_date
                ? Carbon::parse($row->agreementPaymentDetail->payment_date)->format('d-m-Y') : '-')
            ->addColumn('type', fn($row) => $row->loss_or_discount == 1
                ? '<span class="badge bg-danger">Loss</span>'
                : '<span class="badge bg-primary">Discount</span>')
            ->addColumn('amount', fn($row) => number_format((float) $row->paid_amount, 2))
            ->addColumn('date', fn($row) => $row->paid_date ? Carbon::parse($row->paid_date)->format('d-m-Y') : '-')
            ->addColumn('remarks', fn($row) => $row->payment_remarks ?: '-')
            ->addColumn('added_by', fn($row) => $row->paidBy
                ? trim($row->paidBy->first_name . ' ' . $row->paidBy->last_name) : '-')
            ->addColumn('action', function ($row) {
                $companyId = $row->agreementPaymentDetail?->agreement?->company_id;

                // if (auth()->user()->hasAnyPermission(['finance.revert_loss_discount'], $companyId)) {
                return '<button type="button" class="btn btn-warning btn-sm revertLossDiscountBtn"
                            data-id="' . $row->agreement_payment_details_id . '"
                            data-cleared-id="' . $row->id . '">
                            <i class="fas fa-undo"></i> Revert
                        </button>';
                // }
                return '-';
            })
            ->rawColumns(['type', 'action'])
            ->toJson();
    }
    public function revertLossDiscount(int $paymentDetailId, ?int $clearedId = null)
    {
        return DB::transaction(function () use ($paymentDetailId, $clearedId) {

            $payment = AgreementPaymentDetail::where('id', $paymentDetailId)
                ->lockForUpdate()
                ->firstOrFail();

            // Find the loss/discount record to revert (specific one, or the latest)
            $record = ClearedReceivable::where('agreement_payment_details_id', $paymentDetailId)
                ->whereIn('loss_or_discount', [1, 2])
                ->when($clearedId, fn($q) => $q->where('id', $clearedId))
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if (!$record) {
                throw new \Exception('No loss/discount record found to revert.');
            }

            // Soft delete (your model's deleting hook stores deleted_by)
            $record->delete();

            // Remaining loss/discount records after the revert
            $remainingLD = ClearedReceivable::where('agreement_payment_details_id', $paymentDetailId)
                ->whereIn('loss_or_discount', [1, 2])
                ->orderByDesc('id')
                ->get();

            // Everything still received/adjusted against this installment
            $received = (float) ClearedReceivable::where('agreement_payment_details_id', $paymentDetailId)
                ->sum('paid_amount');

            $pending = max(0, round((float) $payment->payment_amount - $received, 2));

            if ($received <= 0) {
                $status = 0;           // Pending
            } elseif ($pending > 0) {
                $status = 2;           // Partially paid
            } else {
                $status = 1;           // Paid
            }

            $last = $remainingLD->first();


            $payment->update([
                'is_payment_received'   => $status,
                'loss_discount_amount'  => $remainingLD->sum('paid_amount') ?: 0,
                'loss_or_discount'      => $last?->loss_or_discount ?? 0,
                'loss_discount_date'    => $last?->paid_date,
                'loss_discount_remarks' => $last?->payment_remarks,
                'loss_or_discounted_by' => $last?->paid_by,
            ]);

            // Update parent agreement payment status
            $totalStatus = checkAgreementPayment($payment->agreement_payment_id);

            AgreementPayment::where('id', $payment->agreement_payment_id)->update([
                'has_payment_received'       => $received > 0 ? 1 : 0,
                'has_payment_fully_received' => $totalStatus,
            ]);

            return true;
        });
    }
}
