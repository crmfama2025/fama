<?php

namespace App\Services\Investment;

use App\Models\Company;
use App\Models\Investment;
use App\Models\InvestmentAdditionalDocuments;
use App\Models\InvestmentContractDocuments;
use App\Models\InvestmentDocument;
use App\Models\InvestmentReferral;
use App\Models\InvestmentRenewalEditLog;
use App\Models\Investor;
use App\Models\InvestorAgreementType;
use App\Models\PaymentTerms;
use App\Models\InvestorPayout;
use App\Models\PayoutBatch;
use App\Models\ProfitInterval;
use App\Models\ReferralCommissionFrequency;
use App\Repositories\Investment\InvestmentDocumentRepository;
use App\Repositories\Investment\InvestmentRepository;
use App\Repositories\Investment\InvestorAgreementRepository;
use App\Repositories\Investment\InvestorLedgerRepository;
use App\Repositories\Investment\InvestorRepository;
use App\Services\BrevoService;
use App\Services\PdfCompressionService;
use GuzzleHttp\Psr7\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use Yajra\DataTables\Facades\DataTables;
use App\Models\WhatsappMessage;

class InvestmentService
{
    public function __construct(
        protected InvestmentRepository $investmentRepository,
        protected InvestorRepository $investorRepository,
        protected InvestmentDocumentRepository $investmentDocumentRepository,
        protected InvestmentDocumentService $investmentDocumentService,
        protected InvestmentReferralService $investmentReferralService,
        protected InvestmentReceivedPaymentService $investmentReceivedPaymentService,
        protected BrevoService $brevoService,
        protected InvestorAgreementService $investorAgreementService,
        protected InvestmentContractDocumentService $investmentContractDocumentService,
        protected InvestorLedgerService $investorLedgerService,
        protected InvestorAgreementRepository $investorAgreementRepository,
        protected InvestorLedgerRepository $investorLedgerRepo,
        protected WhatsAppMsgService $whatsApp,
    ) {}


    public function getAll()
    {
        return $this->investmentRepository->all();
    }

    public function getById($id)
    {
        return $this->investmentRepository->find($id);
    }

    public function getByName($name)
    {
        return $this->investmentRepository->getByName($name);
    }


    public function createOrRestore(array $data, $user_id = null)
    {
        $allocations = $this->validateCompanyAllocations($data);

        // dd($data);
        return DB::transaction(function () use ($data, $user_id, $allocations) {


            $userId = $user_id ?: auth()->user()->id;
            $investment_code = $this->setInvestmentCode();

            $has_fully_received = investmentStatus(
                $data['investment_amount'],
                $data['received_amount']
            );
            // $next_profit_release_date = calculateNextProfitReleaseDate($data['grace_period'], $data['profit_interval_id'], $data['investment_date']);

            // dd("test");

            $investmentType = InvestmentTypestatus($data['investor_id']);
            $balance_amount = $data['investment_amount'] - $data['received_amount'];
            $termtype = getTermType($data['investment_tenure']);

            // dd("test");
            // ---------------- Investment ----------------

            $investmentData = [
                'investment_code' => $investment_code,
                'investor_id' => $data['investor_id'],
                'investment_amount' => $data['investment_amount'],
                'investment_amount_arabic' => $data['investment_amount_arabic'],
                'received_amount' => $data['received_amount'],
                'total_received_amount' => $data['received_amount'],
                'balance_amount' => $balance_amount,
                'investment_date' => parseDate($data['investment_date']),
                'investment_tenure' => $data['investment_tenure'],
                'grace_period' => $data['grace_period'],
                'maturity_date' => parseDate($data['maturity_date']),
                'profit_perc' => $data['profit_perc'],
                'profit_amount' => $data['profit_amount'],
                'profit_interval_id' => $data['profit_interval_id'],
                'profit_amount_per_interval' => $data['profit_amount_per_interval'],
                // 'profit_release_date' => parseDate($data['profit_release_date']),
                'profit_release_date' => $data['profit_release_date'],
                'payout_batch_id' => $data['payout_batch_id'],
                'investor_bank_id' => $data['investor_bank_id'],
                'nominee_name' => $data['nominee_name'],
                'nominee_email' => $data['nominee_email'],
                'nominee_phone' => $data['nominee_phone'],
                'company_id' => $data['company_id'],
                'company_bank_id' => $data['company_bank_id'],
                'company_bank_iban' => $data['company_bank_iban'],
                'company_bank_account_number' => $data['company_bank_account_number'],
                'added_by' => $userId,
                'has_fully_received' => $has_fully_received,
                'reinvestment_or_not' => $data['reinvestment_or_not'],
                'parent_investment_id' => null,
                // 'parent_investment_id' => $data['parent_investment_id'],
                'investment_type' => $investmentType,
                'next_profit_release_date' => parseDate($data['next_profit_release_date']),
                // 'next_referral_commission_release_date' => $next_profit_release_date,
                'initial_profit_release_month' => Carbon::parse($data['next_profit_release_date'])->format('M Y'),
                // 'invested_company_id' => $data['invested_company_id'],
                'total_invested_amount' => $data['investment_amount'],
                'investment_term_type' => $termtype,
                'annexure_comment'  => $data['annexure_comment'],
                'annexure_comment_ar'  => $data['annexure_comment_ar'],
                'common_comment'  => $data['remarks'],
                'is_investor_notified' => $data['notify_investor']
            ];
            $this->validate($investmentData);
            // dd($investmentData);



            $investment = $this->investmentRepository->create($investmentData);

            // allocations of money to companies
            $this->syncCompanyAllocations($investment, $allocations);

            // if ($data['parent_investment_id']) {
            //     $parent = $this->investmentRepository->find($data['parent_investment_id']);
            //     $parentInv = [
            //         'has_reinvestment' => 1,
            //         'reinvested_count' => $parent->reinvested_count + 1,
            //     ];
            //     $this->investmentRepository->update($data['parent_investment_id'], $parentInv);
            // }
            // dd("test");

            // ----------------- investment profits for -------------
            $this->investmentRepository->generateInvestorProfitRecords($data['profit_records'], $investment);
            // dd($profitRecord);

            // ---------------- Investment Received Payment ----------------

            $investment_received_payments = [
                'investment_id' => $investment->id,
                'investor_id' => $investment->investor_id,
                'received_amount' => $investment->received_amount,
                'received_date' => $investment->investment_date,
                'status' => 1,
                'added_by' => $userId,
                'is_initial_payment' => 1
            ];

            $this->investmentReceivedPaymentService->create($investment_received_payments);

            // ---------------- Update Investor Totals ----------------
            updateInvestor($data['investor_id'], $investment->id);
            // dd("test");
            // dd($data);
            $investor = Investor::find($data['investor_id']);
            // dd($investor);
            $companyId = $investment->company_id;
            $docInsertData = [
                'investment_id' => $investment->id,
                'investor_id' => $investment->investor_id,
                'term' => $investment->investment_term_type
            ];

            // dd($docInsertData);
            // Investment contract document creation
            $inv_document = $this->investmentContractDocumentService->createInvestorDocument($investor->id, $companyId, $docInsertData);
            // dd($inv_document);


            $docInsertData['investment_contract_document_id'] = $inv_document->id;
            // Investment contract document creation
            $this->investorLedgerService->createInvestmentLedger($investor->id, $companyId, $investor, $docInsertData, $investment);

            // count investments for this investor in this company
            $companyInvestmentCount = Investment::where('investor_id', $investor->id)
                ->where('company_id', $companyId)
                ->count();
            if (
                $investor->total_no_of_investments == 1 ||
                $companyInvestmentCount == 1
            ) {
            } else {
            }

            // // ---------------- Investment Documents ----------------
            // if (!empty($data['contract_file'])) {
            //     $file = $data['contract_file'];

            //     $validator = Validator::make(['file' => $file], [
            //         'file' => 'required|file|mimes:pdf|max:10240',
            //     ], [
            //         'file.required' => 'Contract file is required.',
            //         'file.file' => 'The uploaded file must be a valid file.',
            //         'file.mimes' => 'The contract file must be a PDF.',
            //         'file.max' => 'The contract file size cannot exceed 10 MB.',
            //     ]);

            //     if ($validator->fails()) {
            //         throw new ValidationException($validator);
            //     }

            //     $fileName = uniqid() . '_' . $file->getClientOriginalName();

            //     // $path = $file->storeAs(
            //     //     'investments/' . $investor->investor_code . '/investments/' . $investment_code,
            //     //     $fileName,
            //     //     'public'
            //     // );

            //     // file upload with pdf comporession
            //     $pdfService = new PdfCompressionService();

            //     if ($file->getClientOriginalExtension() === 'pdf') {
            //         $path = $pdfService->compress(
            //             $file,
            //             'investments/' . $investor->investor_code . '/investments/' . $investment_code,
            //             $fileName
            //         );
            //     } else {
            //         $path = $file->storeAs(
            //             'investments/' . $investor->investor_code . '/investments/' . $investment_code,
            //             $fileName,
            //             'public'
            //         );
            //     }

            //     $investorDocData = [
            //         'investment_id' => $investment->id,
            //         'investor_id' => $data['investor_id'],
            //         'investment_contract_file_name' => $fileName,
            //         'investment_contract_file_path' => $path,
            //         'added_by' => $userId,
            //     ];

            //     $this->investmentDocumentService->create($investorDocData);
            // }



            // ---------------- Investment Referrals ----------------
            if (!empty($data['referral_commission_perc']) && $data['referral_commission_perc'] > 0) {
                // dd("test");
                $investorReferraldata = [
                    'investment_id' => $investment->id,
                    'investor_id' => $data['investor_id'],
                    'investor_referror_id' => $data['referral_id'],
                    'referral_commission_perc' => $data['referral_commission_perc'],
                    'referral_commission_amount' => $data['referral_commission_amount'],
                    // 'referral_commission_pending_amount' => $data['referral_commission_amount'],
                    'referral_commission_frequency_id' => $data['referral_commission_frequency_id'],
                    'referral_commission_status' => 0,
                    'total_commission_pending' => $data['referral_commission_amount'],
                    'added_by' => $userId,
                    'payment_terms_id' => $data['payment_terms_id']
                ];
                // dd($investorReferraldata);
                $this->investmentReferralService->create($investorReferraldata);
                $this->investmentRepository->update($investment->id, [
                    'next_referral_commission_release_date' => Carbon::createFromFormat('d-m-Y', $data['next_referral_commission_release_date'])
                        ->format('Y-m-d'),
                ]);

                UpdateReferralCommission($data['referral_id']);
            }
            $viewUrl = route('investment.show', [
                'investment' => $investment->id
            ]);

            $result = $this->brevoService->sendEmail(
                [
                    ['email' => 'geethufama@gmail.com', 'name' => 'Test User']
                ],
                'New Investment Added – Ref #' . $investment->id,
                'admin.emails.add-investment-email',
                [
                    'name'           => $investor->investor_name,
                    'amount' => $investment->investment_amount,
                    'url'    => $viewUrl
                ]
            );

            // investment whatsapp message notification
             $templates = [
                'en' => 'investment_add_msg_en',
                'ar' => 'investment_add_msg_ar',
            ];
            // dd($data['notify_investor']);
            if( isset($data['notify_investor']) && $data['notify_investor'] == 1) {
                 foreach ($templates as $lang => $tName) {
                $this->sendWhatsAppNotification(
                    $investor->investor_mobile,
                   $investor,
                    $tName,
                    $lang
                );
             }
            }



            return $investment;
        });
    }

    public function update($id, array $data)
    {

        $mode = $data['mode'] ?? 'edit';

        if (!in_array($mode, ['edit', 'renew'], true)) {
            throw ValidationException::withMessages([
                'mode' => 'Invalid update mode.',
            ]);
        }

        $allocations = '';
        if ($mode === 'edit') {
            $allocations = $this->validateCompanyAllocations($data);
        }
        // dd($data);
        return DB::transaction(function () use ($id, $data, $allocations, $mode) {

            $investment = $this->investmentRepository->find($id);


            if ($mode === 'renew') {
                return $this->renewExistingInvestment($investment, $data);
            }

            // Hard guard — matches UI's edit-button visibility logic
            if ($investment->is_profit_processed || $investment->has_partial_withdrawal) {
                throw ValidationException::withMessages([
                    'investment' => 'This investment cannot be edited — profit has already been processed or a partial withdrawal exists.',
                ]);
            }

            $userId = auth()->user()->id;

            $has_fully_received = investmentStatus(
                $data['investment_amount'],
                $data['received_amount']
            );

            // $investmentType = InvestmentTypestatus($data['investor_id']);
            // $next_profit_release_date = calculateNextProfitReleaseDate($data['grace_period'], $data['profit_interval_id'], $data['investment_date']);

            $termtype = getTermType($data['investment_tenure']);

            $investmentData = [
                'investor_id' => $data['investor_id'],
                'investment_amount' => $data['investment_amount'],
                'investment_amount_arabic' => $data['investment_amount_arabic'],
                'received_amount' => $data['received_amount'],
                // 'balance_amount' => $balance_amount,
                'investment_date' => parseDate($data['investment_date']),
                'investment_tenure' => $data['investment_tenure'],
                'grace_period' => $data['grace_period'],
                'maturity_date' => parseDate($data['maturity_date']),
                'profit_perc' => $data['profit_perc'],
                'profit_amount' => $data['profit_amount'],
                'profit_interval_id' => $data['profit_interval_id'],
                'profit_amount_per_interval' => $data['profit_amount_per_interval'],
                // 'profit_release_date' => parseDate($data['profit_release_date']),
                'profit_release_date' => $data['profit_release_date'],
                'payout_batch_id' => $data['payout_batch_id'],
                'investor_bank_id' => $data['investor_bank_id'],
                'nominee_name' => $data['nominee_name'],
                'nominee_email' => $data['nominee_email'],
                'nominee_phone' => $data['nominee_phone'],
                'company_id' => $data['company_id'],
                'company_bank_id' => $data['company_bank_id'],
                'company_bank_iban' => $data['company_bank_iban'],
                'company_bank_account_number' => $data['company_bank_account_number'],
                'updated_by' => $userId,
                'has_fully_received' => $has_fully_received,
                'reinvestment_or_not' => $data['reinvestment_or_not'],
                // 'investment_type' => $investmentType,
                'next_profit_release_date' => parseDate($data['next_profit_release_date']),
                // 'next_referral_commission_release_date' => $data['next_profit_release_date'],
                'initial_profit_release_month' => Carbon::parse($data['next_profit_release_date'])->format('M Y'),
                // 'invested_company_id' => $data['invested_company_id'],
                'total_invested_amount' => $data['investment_amount'],
                'investment_term_type' => $termtype,
                'annexure_comment'  => $data['annexure_comment'],
                'annexure_comment_ar'  => $data['annexure_comment_ar'],
                'common_comment'  => $data['remarks'],
            ];
            // dd($investmentData);

            $this->validate($investmentData);

            $logFields = $this->editLogFields();
            $before = $this->snapshotInvestment($investment, $logFields);

            $investment = $this->investmentRepository->update($id, $investmentData);

            $this->syncCompanyAllocations($investment, $allocations);

            // ----------------- sync investment profit schedule -------------
            // $scheduleAffectingFields = [
            //     'investment_tenure',
            //     'profit_amount_per_interval',
            //     'initial_profit_release_month',
            //     'profit_interval_id',
            //     'grace_period',
            //     'investment_date',
            //     'payout_batch_id',
            // ];
            // dd($scheduleAffectingFields);
            // dd($data['profit_records']);

            // ----------------- investment profits for -------------
            // if ($investment->wasChanged($scheduleAffectingFields)) {
            //     // dd($data['profit_records']);
            //     $this->investmentRepository->generateInvestorProfitRecords($data['profit_records'], $investment);
            // }

            // Profit record update
            $scheduleChanges = $this->investmentRepository->updateInvestorProfitRecords(
                $data['profit_records'] ?? [],
                $investment
            );


            // Update Investment Documents
            // if (!empty($data['contract_file'])) {
            //     $file = $data['contract_file'];

            //     $validator = Validator::make(['file' => $file], [
            //         'file' => 'required|file|mimes:pdf|max:10240',
            //     ]);

            //     if ($validator->fails()) {
            //         throw new ValidationException($validator);
            //     }

            //     $fileName = uniqid() . '_' . $file->getClientOriginalName();
            //     $path = $file->storeAs(
            //         'investments/' . $investment->investor->investor_code . '/investments/' . $investment->investment_code,
            //         $fileName,
            //         'public'
            //     );

            //     $investorDocData = [
            //         'investment_id' => $investment->id,
            //         'investor_id' => $investment->investor_id,
            //         'investment_contract_file_name' => $fileName,
            //         'investment_contract_file_path' => $path,
            //         // 'updated_by' => $userId,
            //     ];
            //     // dd($data['document_id']);
            //     if (isset($data['document_id']) && $data['document_id']) {
            //         $this->investmentDocumentService->update($data['document_id'], $investorDocData);
            //     } else {
            //         $this->investmentDocumentService->create($investorDocData);
            //     }
            // }

            // Update Referral
            if (!empty($data['referral_commission_perc']) && $data['referral_commission_perc'] > 0) {
                $existingReferral = $this->investmentReferralService->getById($data['investment_referral_id']);
                // dd($existingReferral);
                // dd($data['investment_referral_id']);
                $investorReferralData = [
                    // 'investment_id' => $investment->id,
                    'investor_id' => $data['investor_id'],
                    'investor_referror_id' => $data['referral_id'],
                    'referral_commission_perc' => $data['referral_commission_perc'],
                    'referral_commission_amount' => $data['referral_commission_amount'],
                    // 'referral_commission_pending_amount' => $data['referral_commission_amount'],
                    'referral_commission_frequency_id' => $data['referral_commission_frequency_id'],
                    'referral_commission_status' => 0,
                    'updated_by' => $userId,
                    'total_commission_pending' => $data['referral_commission_amount'],
                    'payment_terms_id' => $data['payment_terms_id']
                ];
                // dd($investorReferralData);


                if ($existingReferral) {
                    // $existingReferral->update($investorReferralData);
                    $this->investmentReferralService->update($data['investment_referral_id'], $investorReferralData);
                }
                $this->investmentRepository->update($investment->id, [
                    // 'next_referral_commission_release_date' => $investment['next_profit_release_date'],
                    'next_referral_commission_release_date' => Carbon::createFromFormat('d-m-Y', $data['next_referral_commission_release_date'])
                        ->format('Y-m-d'),
                ]);
                updateReferralCommission($data['referral_id']);
            }

            $receivedPaymentData = [
                'received_amount' => $investment->received_amount,
                'received_date' => $investment->investment_date,
                'updated_by' => $userId,
            ];
            $this->investmentReceivedPaymentService->updateInitial($investment->id, $receivedPaymentData);

            updateInvestor($data['investor_id'], $investment->id);

            $investor = Investor::find($data['investor_id']);
            $companyId = $investment->company_id;
            $docInsertData = [
                'investment_id' => $investment->id,
                'investor_id' => $investment->investor_id,
                'term' => $investment->investment_term_type
            ];

            // Investment contract document updation
            $update_doc = $this->investmentContractDocumentService->updateInvestorDocument($investor->id, $companyId, $docInsertData);
            // dd($update_doc);

            $docInsertData['investment_contract_document_id'] = $update_doc->id;
            // Investment contract document updation
            $this->investorLedgerService->updateInvestmentLedger($investor->id, $companyId, $docInsertData, $investment);
            updateInvestmentBalance($investment->id);


            $investment->refresh();

            $after   = $this->snapshotInvestment($investment, $logFields);
            $changes = $this->diffSnapshots($before, $after);

            if (!empty($changes) || !empty($scheduleChanges)) {
                InvestmentRenewalEditLog::create([
                    'investment_id'    => $investment->id,
                    'created_by'       => $userId,
                    'reason'           => 'edit',
                    'before_values'    => $before,
                    'after_values'     => $after,
                    'changes'          => $changes,
                    'schedule_changes' => $scheduleChanges ?? [],
                ]);
            }

            return $investment;
        });
    }

    private function editLogFields(): array
    {
        return [
            'investor_id',
            'investment_amount',
            'investment_amount_arabic',
            'received_amount',
            'investment_date',
            'investment_tenure',
            'grace_period',
            'maturity_date',
            'profit_perc',
            'profit_amount',
            'profit_interval_id',
            'profit_amount_per_interval',
            'profit_release_date',
            'payout_batch_id',
            'investor_bank_id',
            'nominee_name',
            'nominee_email',
            'nominee_phone',
            'company_id',
            'company_bank_id',
            'company_bank_iban',
            'company_bank_account_number',
            'reinvestment_or_not',
            'next_profit_release_date',
            'next_referral_commission_release_date',
            'investment_term_type',
        ];
    }

    private function snapshotInvestment(Investment $investment, array $fields): array
    {
        $snapshot = [];

        foreach ($fields as $field) {
            $value = $investment->getAttribute($field);

            $snapshot[$field] = $value instanceof \DateTimeInterface
                ? $value->format('Y-m-d')
                : $value;
        }

        return $snapshot;
    }

    private function diffSnapshots(array $before, array $after): array
    {
        $changes = [];

        foreach ($after as $field => $new) {
            $old = $before[$field] ?? null;

            if ($this->valuesDiffer($old, $new)) {
                $changes[$field] = ['old' => $old, 'new' => $new];
            }
        }

        return $changes;
    }

    private function valuesDiffer($old, $new): bool
    {
        // avoids false positives like "1000.00" vs 1000
        if (is_numeric($old) && is_numeric($new)) {
            return abs((float) $old - (float) $new) > 0.000001;
        }

        return (string) $old !== (string) $new;
    }


    private function renewExistingInvestment(Investment $investment, array $data)
    {

        $fields = [
            'profit_perc',
            'profit_amount',
            'profit_amount_per_interval',
            'profit_interval_id',
            'profit_release_date',
            'payout_batch_id',
            'investor_bank_id',
            'maturity_date'
        ];

        $oldMaturityDate = $investment->maturity_date;
        $oldRenewalCount = $investment->renewal_count;

        // Implement using your actual tables and renewal rules.
        $this->validateRenewalReferences($data, $investment->id);

        $before = $investment->only($fields);

        foreach ($fields as $field) {
            $investment->setAttribute($field, $data[$field]);
        }

        $changedFields = array_intersect(
            array_keys($investment->getDirty()),
            $fields
        );

        $investment->maturity_date = parseDate($data['maturity_date']);
        $investment->last_renewed_maturity_date = $oldMaturityDate;
        $investment->renewed_at = now();
        $investment->renewal_count = $oldRenewalCount + 1;
        $investment->updated_by = auth()->id();
        $investment->save();

        $scheduleChanges = $this->investmentRepository->renewInvestorProfitRecords($data['profit_records'], $investment);
        // dd($scheduleChanges);
        $investment->refresh();

        $after = $investment->only($fields);
        $changes = [];

        foreach ($changedFields as $field) {
            $changes[$field] = [
                'old' => $before[$field],
                'new' => $after[$field],
            ];
        }

        InvestmentRenewalEditLog::create([
            'investment_id' => $investment->id,
            'created_by' => auth()->id(),
            'reason' => 'renewal',
            'before_values' => $before,
            'after_values' => $after,
            'changes' => $changes,
            'schedule_changes' => $scheduleChanges,
        ]);

        return $investment;
    }


    public function delete($id)
    {
        $investment = $this->investmentRepository->find($id);
        $this->investorRepository->updateOnInvestmentDelete($investment->investor_id, $investment);
        return $this->investmentRepository->delete($id);
    }

    public function setInvestmentCode($addval = 1)
    {
        $codeService = new \App\Services\CodeGeneratorService();
        return $codeService->generateNextCode('investments', 'investment_code', 'INVM', 5, $addval);
    }

    private function validate(array $data, $id = null)
    {

        $validator = Validator::make($data, [
            'investor_id' => 'required',
            'investment_amount' => 'required|numeric|min:1',
            'received_amount' => 'nullable|numeric|min:0|lte:investment_amount',
            'investment_date' => 'required|date',
            'investment_tenure' => 'required|integer|min:1',
            'grace_period' => 'nullable|integer|min:0',
            'maturity_date' => 'required|date|after_or_equal:investment_date',
            'profit_perc' => 'required|numeric|min:0|max:100',
            'profit_amount' => 'required|numeric|min:0',
            'profit_interval_id' => 'required|exists:profit_intervals,id',
            'profit_amount_per_interval' => 'required|numeric|min:0',
            // 'profit_release_date' => 'nullable|date|after_or_equal:investment_date',
            'profit_release_date' => 'nullable|integer|min:1',
            'payout_batch_id' => 'nullable|exists:payout_batches,id',
            'investor_bank_id' => 'required|exists:investor_banks,id',
            'nominee_name' => 'nullable|string|max:255',
            'nominee_phone' => 'nullable|string|max:20',
            'nominee_email' => 'nullable|email|max:254',
            'company_id' => 'required',
            'company_bank_id' => 'required',
        ], [
            'investor_id.required' => 'Investor is required.',
            'investment_amount.required' => 'Investment amount is required.',
            'investment_amount.numeric' => 'Investment amount must be a number.',
            'investment_amount.min' => 'Investment amount must be at least 1.',
            'received_amount.numeric' => 'Received amount must be a number.',
            'received_amount.min' => 'Received amount cannot be negative.',
            'received_amount.lte' => 'Received amount cannot exceed the investment amount.',
            'investment_date.required' => 'Investment date is required.',
            'investment_date.date' => 'Investment date must be a valid date.',
            'investment_tenure.required' => 'Investment tenure is required.',
            'investment_tenure.integer' => 'Investment tenure must be an integer.',
            'investment_tenure.min' => 'Investment tenure must be at least 1.',
            'grace_period.integer' => 'Grace period must be an integer.',
            'grace_period.min' => 'Grace period cannot be negative.',
            'maturity_date.required' => 'Maturity date is required.',
            'maturity_date.date' => 'Maturity date must be a valid date.',
            'maturity_date.after_or_equal' => 'Maturity date must be after or equal to the investment date.',
            'profit_perc.required' => 'Profit percentage is required.',
            'profit_perc.numeric' => 'Profit percentage must be a number.',
            'profit_perc.min' => 'Profit percentage cannot be negative.',
            'profit_perc.max' => 'Profit percentage cannot exceed 100.',
            'profit_amount.required' => 'Profit amount is required.',
            'profit_amount.numeric' => 'Profit amount must be a number.',
            'profit_amount.min' => 'Profit amount cannot be negative.',
            'profit_interval_id.required' => 'Profit interval is required.',
            'profit_interval_id.exists' => 'Selected profit interval is invalid.',
            'profit_amount_per_interval.required' => 'Profit amount per interval is required.',
            'profit_amount_per_interval.numeric' => 'Profit amount per interval must be a number.',
            'profit_amount_per_interval.min' => 'Profit amount per interval cannot be negative.',
            // 'profit_release_date.date' => 'Profit release date must be a valid date.',
            // 'profit_release_date.after_or_equal' => 'Profit release date must be after or equal to the investment date.',
            'profit_release_date.integer' => 'Profit release date must be between 1 and 31.',
            'payout_batch_id.exists' => 'Selected payout batch is invalid.',
            'investor_bank_id.required' => 'Investor bank is required.',
            'investor_bank_id.exists' => 'Selected investor bank is invalid.',
            'nominee_name.string' => 'Nominee name must be a string.',
            'nominee_name.max' => 'Nominee name cannot exceed 255 characters.',
            'nominee_phone.string' => 'Nominee phone must be a string.',
            'nominee_phone.max' => 'Nominee phone cannot exceed 20 characters.',
            'nominee_email.email' => 'Nominee email must be a valid email address.',
            // 'nominee_email.max' => 'Nominee email cannot exceed 254 characters.',
            'company_id.required' => 'Company is required.',
            'company_bank_id.required' => 'Company bank is required.',
        ]);


        if ($validator->fails()) {
            throw new ValidationException($validator);
        }
    }

    private function validateRenewalReferences(array $data, $id = null)
    {

        $validator = Validator::make($data, [
            'investor_id' => 'required',
            'profit_perc' => 'required|numeric|min:0|max:100',
            'profit_amount' => 'required|numeric|min:0',
            'profit_interval_id' => 'required|exists:profit_intervals,id',
            'profit_amount_per_interval' => 'required|numeric|min:0',
            'payout_batch_id' => 'nullable|exists:payout_batches,id',
            'investor_bank_id' => 'required|exists:investor_banks,id',
        ], [
            'investor_id.required' => 'Investor is required.',
            'profit_perc.required' => 'Profit percentage is required.',
            'profit_perc.numeric' => 'Profit percentage must be a number.',
            'profit_perc.min' => 'Profit percentage cannot be negative.',
            'profit_perc.max' => 'Profit percentage cannot exceed 100.',
            'profit_amount.required' => 'Profit amount is required.',
            'profit_amount.numeric' => 'Profit amount must be a number.',
            'profit_amount.min' => 'Profit amount cannot be negative.',
            'profit_interval_id.required' => 'Profit interval is required.',
            'profit_interval_id.exists' => 'Selected profit interval is invalid.',
            'profit_amount_per_interval.required' => 'Profit amount per interval is required.',
            'profit_amount_per_interval.numeric' => 'Profit amount per interval must be a number.',
            'profit_amount_per_interval.min' => 'Profit amount per interval cannot be negative.',
            'payout_batch_id.exists' => 'Selected payout batch is invalid.',
            'investor_bank_id.required' => 'Investor bank is required.',
            'investor_bank_id.exists' => 'Selected investor bank is invalid.',
        ]);


        if ($validator->fails()) {
            throw new ValidationException($validator);
        }
    }


    public function getDataTable(array $filters = [])
    {
        $query = $this->investmentRepository->getQuery($filters);

        $columns = [
            ['data' => 'DT_RowIndex', 'name' => 'id'],
            ['data' => 'company_name', 'name' => 'company.company_name'],
            ['data' => 'invested_company_name', 'name' => 'invested_company_name'],
            ['data' => 'investor_name', 'name' => 'investor.investor_name'],
            ['data' => 'investment_amount', 'name' => 'investment_amount'],
            ['data' => 'total_received_amount', 'name' => 'total_received_amount'],
            ['data' => 'investment_date', 'name' => 'investment_date'],
            ['data' => 'profit_interval', 'name' => 'profit_interval_name'],
            ['data' => 'profit_perc', 'name' => 'profit_perc'],
            ['data' => 'maturity_date', 'name' => 'maturity_date'],
            ['data' => 'profit_release_date', 'name' => 'profit_release_date'],
            ['data' => 'grace_period', 'name' => 'grace_period'],
            ['data' => 'payout_batch', 'name' => 'payoutBatch.batch_name'],
            ['data' => 'investment_term_type', 'name' => 'investment_term_type'],
            ['data' => 'nominee_name', 'name' => 'nominee_name'],
            ['data' => 'total_profit_released', 'name' => 'total_profit_released'],
            ['data' => 'current_month_released', 'name' => 'current_month_released'],
            ['data' => 'outstanding_profit', 'name' => 'outstanding_profit'],
            ['data' => 'action', 'name' => 'action', 'orderable' => false, 'searchable' => false],
        ];

        return datatables()
            ->of($query)
            ->addIndexColumn()
            ->addColumn('company_name', fn($row) => $row->company->company_name ?? '-')
            // ->addColumn(
            //     'invested_company_name',
            //     fn($row) =>
            //     $row->investedCompany->company_name ?? '-'
            // )
            ->addColumn('invested_company_name', function ($row) {
                if ($row->companyAllocations->isNotEmpty()) {
                    return $row->companyAllocations
                        ->map(function ($allocation) {
                            return ($allocation->company?->company_name ?? '-')
                                . ' - '
                                . number_format($allocation->allocated_amount, 2);
                        })
                        ->implode(', <br>');
                }

                if ($row->invested_company_id) {
                    return ($row->investedCompany?->company_name ?? '-')
                        . ' - '
                        . number_format($row->investment_amount, 2);
                }

                return '-';
            })
            ->addColumn('investor_name', fn($row) => $row->investor->investor_name . " - " . $row->investor->investor_code ?? '-')

            ->addColumn('investment_amount', fn($row) => number_format($row->investment_amount, 2))
            ->addColumn('received_amount', fn($row) => number_format($row->total_received_amount, 2))
            ->addColumn('investment_date', fn($row) => getFormattedDate($row->investment_date))
            ->addColumn('profit_interval', fn($row) => $row->profitInterval->profit_interval_name ?? '-')
            ->addColumn('profit_perc', fn($row) => $row->profit_perc . '%')
            ->addColumn('profit_amount', fn($row) => $row->profit_amount)
            ->addColumn('maturity_date', fn($row) => getFormattedDate($row->maturity_date))
            ->addColumn('profit_release_date', fn($row) => $row->profit_release_date)
            ->addColumn('investment_term_type', fn($row) => $row->investment_term_type == 1 ? 'Long Term' : 'Short Term')
            ->addColumn('grace_period', fn($row) => $row->grace_period ?? '-')
            ->addColumn('batch_name', fn($row) => 'Batch ' . $row->payout_batch_id . ' (' . $row->payoutBatch->batch_name . ')' ?? '-')
            ->addColumn('nominee_details', function ($row) {
                $name  = $row->nominee_name ?? '-';
                $email = $row->nominee_email ?? '-';
                $phone = $row->nominee_phone ?? '-';

                return "
                    <strong class='text-capitalize'>{$name}</strong>
                    <p class='mb-0 text-primary'>{$email}</p>
                    <p class='text-muted small mb-0'>
                        <i class='fa fa-phone-alt text-danger'></i>
                        <span class='font-weight-bold'>{$phone}</span>
                    </p>
                ";
            })
            ->addColumn('referral_commission_amount', fn($row) => $row->investmentReferral->referral_commission_amount ?? '-')
            ->addColumn('referral_commission_perc', fn($row) => $row->investmentReferral->referral_commission_perc ?? '-')
            ->addColumn('added_by', function ($row) {
                if ($row->addedBy) {
                    $name = $row->addedBy->first_name . ' ' . $row->addedBy->last_name;
                    $image = $row->addedBy->profile_path
                        ? asset('storage/' . $row->addedBy->profile_path)
                        : asset('images/default-avatar.png');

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

            ->filterColumn('added_by', function ($query, $keyword) {
                $like = '%' . trim($keyword) . '%';

                $query->whereHas('addedBy', function ($userQuery) use ($like) {
                    $userQuery->where(function ($q) use ($like) {
                        $q->where('first_name', 'like', $like)
                            ->orWhere('last_name', 'like', $like)
                            ->orWhereRaw(
                                "CONCAT_WS(' ', first_name, last_name) LIKE ?",
                                [$like]
                            );
                    });
                });
            })

            ->filterColumn('invested_company_name', function ($query, $keyword) {
                $query->where(function ($q) use ($keyword) {
                    $q->whereHas(
                        'companyAllocations.company',
                        function ($companyQuery) use ($keyword) {
                            $companyQuery->where(
                                'company_name',
                                'like',
                                '%' . $keyword . '%'
                            );
                        }
                    )->orWhereHas(
                        'investedCompany',
                        function ($companyQuery) use ($keyword) {
                            $companyQuery->where(
                                'company_name',
                                'like',
                                '%' . $keyword . '%'
                            );
                        }
                    );
                });
            })

            ->orderColumn('added_by', function ($query, $order) {
                $query->orderBy(
                    \App\Models\User::selectRaw(
                        "CONCAT(users.first_name, ' ', users.last_name)"
                    )->whereColumn(
                        'users.id',
                        'investments.added_by'
                    ),
                    $order
                );
            })


            ->orderColumn('invested_company_name', function ($query, $order) {
                $direction = strtolower($order) === 'desc' ? 'desc' : 'asc';

                $query->orderByRaw(
                    "COALESCE(
                        (
                            SELECT MIN(companies.company_name)
                            FROM investment_company_allocations AS ica
                            INNER JOIN companies
                                ON companies.id = ica.company_id
                            WHERE ica.investment_id = investments.id
                            AND ica.deleted_at IS NULL
                        ),
                        (
                            SELECT companies.company_name
                            FROM companies
                            WHERE companies.id = investments.invested_company_id
                            LIMIT 1
                        ),
                        ''
                    ) {$direction}"
                );
            })

            ->orderColumn('investment_amount', function ($query, $order) {
                $query->orderBy('investments.investment_amount', $order);
            })

            ->orderColumn('total_received_amount', function ($query, $order) {
                $query->orderBy('investments.total_received_amount', $order);
            })

            ->orderColumn('profit_perc', function ($query, $order) {
                $query->orderBy('investments.profit_perc', $order);
            })

            ->orderColumn('investment_date', function ($query, $order) {
                $query->orderBy('investments.investment_date', $order);
            })

            ->orderColumn('maturity_date', function ($query, $order) {
                $query->orderBy('investments.maturity_date', $order);
            })

            ->orderColumn('profit_release_date', function ($query, $order) {
                $query->orderBy('investments.profit_release_date', $order);
            })

            ->orderColumn('grace_period', function ($query, $order) {
                $query->orderBy('investments.grace_period', $order);
            })
            // ->addColumn('action', function ($row) use ($filters) {
            //     $action = '';

            //     if (!empty($filters['investor_id'])) {
            //         if (auth()->user()->hasAnyPermission(['investment.view'], $row->company_id)) {
            //             $action .= '<a href="' . route('investment.show', $row->id) . '"
            //                 class="btn btn-sm btn-primary m-1"
            //                 title="View Investment" target="_blank">
            //                 <i class="fas fa-eye"></i>
            //             </a>';
            //         }
            //     } else {
            //         if (auth()->user()->hasAnyPermission(['investment.edit'], $row->company_id) && $row->is_profit_processed == 0 && $row->has_partial_withdrawal == 0) {
            //             $action .= '<a href="' . route('investment.edit', $row->id) . '"
            //                 class="btn btn-sm btn-info m-1 editInvestment"
            //                 title="Edit Investment">
            //                 <i class="fas fa-edit"></i>
            //             </a>';
            //         }
            //         if (auth()->user()->hasAnyPermission(['investment.view'], $row->company_id)) {
            //             $action .= '<a href="' . route('investment.show', $row->id) . '"
            //                 class="btn btn-sm btn-primary m-1"
            //                 title="View Investment">
            //                 <i class="fas fa-eye"></i>
            //             </a>';
            //         }

            //         if (auth()->user()->hasAnyPermission(['investment.delete'], $row->company_id) && $row->is_profit_processed == 0 && $row->terminate_status == 0 && $row->has_partial_withdrawal == 0) {
            //             $action .= '<button
            //                 class="btn btn-sm btn-danger m-1"
            //                 title="Delete Investment"
            //                 onclick="confirmDelete(' . $row->id . ')">
            //                 <i class="fas fa-trash-alt"></i>
            //             </button>';
            //         }
            //         if (!paymentFullyReceived($row->id) && $row->total_withdrawn_amount == 0 && auth()->user()->hasAnyPermission(['investment.submit_pending'], $row->company_id)) {
            //             $action .= '
            //                 <button class="btn btn-sm btn-success m-1 openPendingModal"
            //                     data-id="' . $row->id . '" data-balance="' . $row->balance_amount . '"
            //                     title="Submit Pending Investment">
            //                     <i class="fas fa-money-check-alt"></i>
            //                 </button>
            //             ';
            //         }
            //         // if (($row->terminate_status == 1) && auth()->user()->hasAnyPermission(['investment.terminate'], $row->company_id)) {
            //         //     $action .= '
            //         //             <button class="btn btn-sm bg-gradient-navy m-1 openTerminationModal"
            //         //             data-status = "' . $row->terminate_status . '"
            //         //                 data-id="' . $row->id . '"
            //         //                 data-requested-date="' . ($row->termination_requested_date ? \Carbon\Carbon::parse($row->termination_requested_date)->format('d-m-Y') : '') . '"
            //         //                 data-duration="' . ($row->termination_duration ?? '') . '"
            //         //                 data-termination-date="' . ($row->termination_date ? \Carbon\Carbon::parse($row->termination_date)->format('d-m-Y') : '') . '"
            //         //                data-file-path="' . ($row->termination_document ? Storage::url($row->termination_document) : '') . '"
            //         //                data-principal="' . ($row->investment_amount) . '"
            //         //               data-outstanding="' . ($row->termination_outstanding) . '"
            //         //                data-commission-outstanding="' . ($row->termination_referral_commission_outstanding) . '"
            //         //                data-outstanding-profit = "' . ($row->outstanding_profit) . '"
            //         //                 title="Edit termination Details">
            //         //                 <i class="fas fa-file-signature"></i>
            //         //             </button>
            //         //         ';
            //         // } elseif (auth()->user()->hasAnyPermission(['investment.terminate'], $row->company_id) && ($row->terminate_status == 0) && ($row->is_profit_processed == 1)) {
            //         //     $action .= '
            //         //         <button class="btn btn-sm btn-danger m-1 openTerminationModal"
            //         //             data-id="' . $row->id . '"
            //         //             data-balance="' . $row->balance_amount . '"
            //         //             data-principal="' . ($row->investment_amount) . '"
            //         //             data-outstanding="' . ($row->termination_outstanding) . '"
            //         //             data-commission-outstanding="' . ($row->termination_referral_commission_outstanding) . '"
            //         //             data-outstanding-profit = "' . ($row->outstanding_profit) . '"
            //         //             data-status = "' . $row->terminate_status . '"
            //         //             title="Terminate Investment">
            //         //             <i class="fas fa-ban"></i>
            //         //         </button>
            //         //     ';
            //         // }

            //         if (($row->terminate_status == 0) && auth()->user()->hasAnyPermission(['investment.terminate'], $row->company_id) && $row->investment_term_type == 2) {
            //             $action .= '
            //                     <button class="btn btn-sm bg-gradient-navy m-1 shortTermTerminationModal"
            //                     data-status = "' . $row->terminate_status . '"
            //                         data-id="' . $row->id . '"
            //                        data-principal="' . ($row->investment_amount) . '"
            //                       data-outstanding="' . ($row->termination_outstanding) . '"
            //                        data-commission-outstanding="' . ($row->termination_referral_commission_outstanding) . '"
            //                        data-outstanding-profit = "' . ($row->outstanding_profit) . '"
            //                         title="Edit termination Details">
            //                         <i class="fas fa-file-signature"></i>
            //                     </button>
            //                 ';
            //         }



            //         if (auth()->user()->hasAnyPermission(['investment.add'], $row->company_id)) {
            //             $action .= '<a href="' . route('investment.contracts.list', $row->id) . '"
            //                 class="btn btn-sm btn-warning m-1"
            //                 title="Documents">
            //                 <i class="fas fa-file-upload"></i>
            //             </a>';
            //         }

            //         $twoWeeksLater = Carbon::today()->addWeeks(2)->format('Y-m-d');
            //         $renewal = 0;
            //         if ($row->maturity_date <= $twoWeeksLater && $row->terminate_status == 0 && $row->investment_term_type == 1) {
            //             $renewal = 1;
            //         }

            //         if ($renewal == 1 && auth()->user()->hasAnyPermission(['investment.renew'], $row->company_id)) {
            //             $action .= '<a class="btn btn-secondary btn-sm" href="' . route('investments.renew', ['id' => $row->id]) . '" title="Renew Investment">
            //                 <i class="fas fa-sync-alt"></i>
            //             </a> ';
            //         }
            //         // $action .= '<a href="' . route('investment.ledger.list', $row->id) . '"
            //         //         class="btn btn-sm btn-info m-1"
            //         //         title="ledger">
            //         //         <i class="fas fa-book"></i>
            //         //     </a>';
            //     }

            //     return $action;
            // })
            ->addColumn('action', function ($row) {
                $user   = auth()->user();
                $action = '';
                $companyId = $row->company_id;

                if (
                    $user->hasAnyPermission(['investment.edit'], $companyId)
                    && $row->is_profit_processed == 0
                    && $row->has_partial_withdrawal == 0
                ) {
                    $action .= '<a href="' . route('investment.edit', $row->id) . '"
                    class="btn btn-sm btn-info m-1 editInvestment" title="Edit Investment">
                    <i class="fas fa-edit"></i></a>';
                }

                if ($user->hasAnyPermission(['investment.view'], $companyId)) {
                    $action .= '<a href="' . route('investment.show', $row->id) . '"
                    class="btn btn-sm btn-primary m-1" title="View Investment">
                    <i class="fas fa-eye"></i></a>';
                }

                if (
                    $user->hasAnyPermission(['investment.delete'], $companyId)
                    && $row->is_profit_processed == 0
                    && $row->terminate_status == 0
                    && $row->has_partial_withdrawal == 0
                ) {
                    $action .= '<button class="btn btn-sm btn-danger m-1" title="Delete Investment"
                    onclick="confirmDelete(' . $row->id . ')">
                    <i class="fas fa-trash-alt"></i></button>';
                }

                if (
                    !paymentFullyReceived($row->id)
                    && $row->total_withdrawn_amount == 0
                    && $user->hasAnyPermission(['investment.submit_pending'], $companyId)
                ) {
                    $action .= '<button class="btn btn-sm btn-success m-1 openPendingModal"
                    data-id="' . $row->id . '" data-balance="' . $row->balance_amount . '"
                    title="Submit Pending Investment">
                    <i class="fas fa-money-check-alt"></i></button>';
                }

                if (
                    $row->terminate_status == 0
                    && $row->investment_term_type == 2
                    && $user->hasAnyPermission(['investment.terminate'], $companyId)
                ) {
                    $action .= '<button class="btn btn-sm bg-gradient-navy m-1 shortTermTerminationModal"
                    data-status="' . $row->terminate_status . '"
                    data-id="' . $row->id . '"
                    data-principal="' . $row->investment_amount . '"
                    data-outstanding="' . $row->termination_outstanding . '"
                    data-commission-outstanding="' . $row->termination_referral_commission_outstanding . '"
                    data-outstanding-profit="' . $row->outstanding_profit . '"
                    title="Terminate Investment">
                    <i class="fas fa-file-signature"></i></button>';
                }

                if ($user->hasAnyPermission(['investment.add'], $companyId)) {
                    $action .= '<a href="' . route('investment.contracts.list', $row->id) . '"
                    class="btn btn-sm btn-warning m-1" title="Documents">
                    <i class="fas fa-file-upload"></i></a>';
                }

                $twoWeeksLater = Carbon::today()->addWeeks(2)->format('Y-m-d');
                if (
                    $row->maturity_date <= $twoWeeksLater
                    && $row->terminate_status == 0
                    && $row->investment_term_type == 1
                    && $user->hasAnyPermission(['investment.renew'], $companyId)
                ) {
                    $action .= '<a class="btn btn-secondary btn-sm m-1"
                    href="' . route('investments.renew', ['id' => $row->id]) . '" title="Renew Investment">
                    <i class="fas fa-sync-alt"></i></a>';
                }

                if (
                    $row->is_investor_notified == 0
                    && $user->hasAnyPermission(['investment.notify_investor'], $companyId)
                ) {
                $action .= '<button type="button" class="btn btn-success btn-sm m-1 notify-investor"
                    data-id="' . $row->id . '" title="Notify Investor">
                    <i class="fas fa-bell"></i>
                </button>';
                }

                return $action;
            })
            ->rawColumns(['action', 'nominee_details', 'invested_company_name', 'added_by'])
            ->toJson();
    }
    public function getFormData()
    {
        $investors = $this->investorRepository->getInvestorsWithDetails();
        // dd($investors);
        $payoutBatches = PayoutBatch::where('status', 1)->get();

        $permittedCompanyIds = getUserPermittedCompanyIds(auth()->user()->id, 'investment');
        $companyBanks = Company::with('banks')->whereIn('id', $permittedCompanyIds)->get();
        $investedCompanyBanks = Company::with('banks')->get();

        $profitInterval = ProfitInterval::where('status', 1)->get();
        $referralFrequency = ReferralCommissionFrequency::where('status', 1)->get();
        $paymentTerms = PaymentTerms::where('status', 1)->get();
        // dd($profitInterval);
        // dd($companyBanks);
        return [
            'investors' => $investors,
            'payoutBatches' => $payoutBatches,
            'companyBanks' => $companyBanks,
            'investedCompanyBanks' => $investedCompanyBanks,
            'profitInterval' => $profitInterval,
            'frequency' => $referralFrequency,
            'paymentTerms' => $paymentTerms
        ];
    }
    public function submitPending($data)
    {
        DB::transaction(function () use ($data) {
            $investment = $this->investmentRepository->find($data['investment_id']);
            if (!$investment) {
                throw new \Exception("Investment not found");
            }


            $totalReceived = $this->investmentRepository->getTotalReceivedAmount($investment);
            $balanceAmount = $investment->investment_amount - $totalReceived;

            $userId = auth()->id();
            $balance_amount = $balanceAmount - $data['received_amount'];
            $receivedDate = parseDate($data['received_date']);
            $insertData = [
                'investment_id'  => $investment->id,
                'investor_id'    => $investment->investor_id,
                'received_amount' => $data['received_amount'],
                'received_date'  => $receivedDate,
                'status'         => 1,
                'added_by'       => $userId,
                'is_initial_payment' => 0
            ];
            $this->investmentReceivedPaymentService->create($insertData);

            $newTotalReceived = $totalReceived + $data['received_amount'];
            $has_fully_received = investmentStatus(
                $investment->investment_amount,
                $newTotalReceived
            );
            $this->investmentRepository->updateById($investment->id, [
                'investment_date'       => $receivedDate,
                'total_received_amount' => $newTotalReceived,
                'has_fully_received' => $has_fully_received,
                'balance_amount' => $balance_amount,

            ]);
        });
    }

    public function getFormDataEdit()
    {
        $investors = $this->investorRepository->getInvestorsWithDetails();
        // dd($investors);
        $payoutBatches = PayoutBatch::where('status', 1)->get();
        $companyBanks = Company::with('banks')->get();
        $profitInterval = ProfitInterval::where('status', 1)->get();
        $referralFrequency = ReferralCommissionFrequency::where('status', 1)->get();
        // dd($profitInterval);
        // dd($companyBanks);
        return [
            'investors' => $investors,
            'payoutBatches' => $payoutBatches,
            'companyBanks' => $companyBanks,
            'profitInterval' => $profitInterval,
            'frequency' => $referralFrequency
        ];
    }
    public function getDetails($id)
    {
        return $this->investmentRepository->getDetails($id);
    }

    public function updatePending($data)
    {
        // dd($data);
        return DB::transaction(function () use ($data) {
            $investment = $this->investmentRepository->find($data['investment_id']);
            $payment = $this->investmentReceivedPaymentService->getById($data['payment_id']);
            // dd($payment);
            if (!$investment) {
                throw new \Exception("Investment not found");
            }
            $totalReceived = $investment->total_received_amount;
            $balanceAmount = $investment->balance_amount;


            if ($payment->received_amount > $data['received_amount']) {
                $balance_amount = $balanceAmount + ($payment->received_amount - $data['received_amount']);
                $newTotalReceived = $totalReceived - ($payment->received_amount - $data['received_amount']);
            } else if ($payment->received_amount < $data['received_amount']) {
                $balance_amount = $balanceAmount - ($data['received_amount'] - $payment->received_amount);
                $newTotalReceived = $totalReceived + ($data['received_amount'] - $payment->received_amount);
            } else {
                $balance_amount = $balanceAmount;
                $newTotalReceived = $totalReceived;
            }
            // dd($balanceAmount, $balance_amount);



            $userId = auth()->id();
            // $balance_amount = $balanceAmount - $data['received_amount'];

            $updatedData = [
                'received_amount' => $data['received_amount'],
                'received_date'  => parseDate($data['received_date']),
                'updated_by'       => $userId,
            ];
            $this->investmentReceivedPaymentService->update($data['payment_id'], $updatedData);

            $has_fully_received = investmentStatus(
                $investment->investment_amount,
                $newTotalReceived
            );
            $this->investmentRepository->updateById($investment
                ->id, [
                'total_received_amount' => $newTotalReceived,
                'has_fully_received' => $has_fully_received,
                'balance_amount' => $balance_amount,

            ]);
            return $payment;
        });
    }
    public function terminateRequest($data)
    {
        // dd($data);
        // Validate the request
        $this->validateTermination($data);
        // dd($data);

        $investment = DB::transaction(function () use ($data) {
            $investment = $this->investmentRepository->getWithDetails($data['investment_id']);
            // dd($investment);

            // Find the investment

            // Prepare termination data
            $terminationData = [
                'terminate_status' => 1,
                'termination_requested_date' => Carbon::createFromFormat('d-m-Y', $data['termination_requested_date']),
                'termination_date' => Carbon::createFromFormat('d-m-Y', $data['termination_date']),
                'termination_duration' => $data['duration'],
                'termination_requested_by' => auth()->id(),
            ];
            if ($data['termination_outstanding']) {
                $terminationData['termination_outstanding'] = $data['termination_outstanding'];
            }
            if ($data['termination_referral_commission_outstanding']) {
                $terminationData['termination_referral_commission_outstanding'] = $data['termination_referral_commission_outstanding'];
            }
            // dd($terminationData);


            // Handle file upload if exists
            if (isset($data['termination_file'])) {
                $fileName = uniqid() . '_' . $investment->investment_code . $data['termination_file']->getClientOriginalName();
                $path = $data['termination_file']->storeAs(
                    'investments/' . $investment->investor->investor_code . '/terminations/' . $investment->investment_code,
                    $fileName,
                    'public'
                );
                $terminationData['termination_document'] = $path;
            }

            // Update investment
            return  $this->investmentRepository->update($data['investment_id'], $terminationData);
        });

        $investor = $investment->investor;
        $doc = $investment->termination_document;
        $url = config('app.url');
        $document_path = $url . '/storage/' . $doc;
        // dd($document_path);

        $result = $this->brevoService->sendEmail(
            [
                ['email' => 'geethufama@gmail.com', 'name' => 'Test User']
            ],
            'Investment Termination Request Created',
            'admin.emails.terminate-investment-email',
            [
                'name'           => $investor->investor_name,
                'amount' => $investment->investment_amount,
                'requested_date' => $investment->termination_requested_date,
                'termination_date' => $investment->termination_date,
                'duration' => $investment->termination_duration,
                'document_path' => $document_path
            ]
        );

        return $investment;
    }

    public function validateTermination($data)
    {
        $validator = Validator::make($data, [
            'termination_requested_date' => 'required|date',
            'duration' => 'required|integer|min:1',
            'termination_date' => 'required|date|after:termination_requested_date',
            'termination_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png',
            'termination_outstanding' => 'nullable|numeric',
            'termination_referral_commission_outstanding' => 'nullable|numeric'

        ], [
            'termination_requested_date.required' => 'Requested date is required.',
            'termination_requested_date.date' => 'Requested date must be a valid date.',
            'duration.required' => 'Duration is required.',
            'duration.integer' => 'Duration must be a number.',
            'duration.min' => 'Duration must be at least 1 day.',
            'termination_date.required' => 'Termination date is required.',
            'termination_date.date' => 'Termination date must be a valid date.',
            'termination_date.after' => 'Termination date must be after the requested date.',
            // 'termination_file.required' => 'Termination document is required.',
            'termination_file.file' => 'The uploaded file must be a valid file.',
            'termination_file.mimes' => 'Allowed file types: PDF, JPG, JPEG, PNG.',
            // 'termination_file.max' => 'File size must not exceed 2MB.',
        ]);



        if ($validator->fails()) {
            throw new ValidationException($validator);
        }
    }
    public function getReferrals(array $filters = [])
    {
        $query = $this->investmentRepository->getReferralQuery($filters);

        $columns = [
            ['data' => 'DT_RowIndex', 'name' => 'id'],
            ['data' => 'investment_date', 'name' => 'investment.investment_date'],
            ['data' => 'investor_name', 'name' => 'referrer.investor_name'],
            ['data' => 'company_name', 'name' => 'investment.company.company_name'],
            ['data' => 'referral_commission_perc', 'name' => 'referral_commission_perc'],
            ['data' => 'referral_commission_amount', 'name' => 'referral_commission_amount'],
            ['data' => 'referral_commission_frequency', 'name' => 'commissionFrequency.commission_frequency_name'],
            ['data' => 'term_name', 'name' => 'paymentTerm.term_name'],
            ['data' => 'action', 'name' => 'action', 'orderable' => false, 'searchable' => false],
        ];

        return datatables()
            ->of($query)
            ->addIndexColumn()
            ->addColumn('investment_date', fn($row) => getFormattedDate($row->investment->investment_date))

            // investor name
            // ->addColumn('investor_name', function ($row) {
            //     return ($row->referrer->investor_name ?? '-') .
            //         ' - ' .
            //         ($row->referrer->investor_code ?? '');
            // })

            // referral commission percentage
            ->addColumn('referral_commission_perc', function ($row) {
                return $row->referral_commission_perc
                    ? $row->referral_commission_perc . '%'
                    : '-';
            })

            // referral commission amount
            ->addColumn('referral_commission_amount', function ($row) {
                return $row->referral_commission_amount
                    ? number_format($row->referral_commission_amount, 2)
                    : '-';
            })

            // referral commission frequency
            ->addColumn('referral_commission_frequency', function ($row) {
                return $row->commissionFrequency->commission_frequency_name ?? '-';
            })
            ->addColumn('term_name', function ($row) {
                return $row->PaymentTerm->term_name ?? '-';
            })
            ->addColumn('referral_status', function ($row) {
                if (strtolower($row->referral_commission_frequency_id ?? '') === 1) {
                    $status = ($row->referral_commission_status == 1) ? 'Expired' : 'Active';
                } else {
                    $status = 'Active';
                }

                $class = ($status == 'Active') ? 'badge-success' : 'badge-danger';

                return "<span class='badge {$class}'>" . $status . "</span>";
            })
            ->addColumn('investor_name', function ($row) {
                if (!$row->referrer) {
                    return '-';
                }

                $url = route('investor.show', $row->referrer->id);

                return '<a href="' . $url . '" class="text-primary fw-semibold text-decoration-none">'
                    . e($row->referrer->investor_name) . ' - ' . e($row->referrer->investor_code) .
                    '</a>';
            })
            ->addColumn('company_name', function ($row) {

                $url = route('company.show', $row->investment?->company_id);

                return '<a href="' . $url . '" class="text-primary fw-semibold text-decoration-none">'
                    . e($row->investment?->company->company_name) .
                    '</a>';
            })
            ->addColumn('referred_investor_name', function ($row) {
                if (!$row->investor) {
                    return '-';
                }

                $url = route('investor.show', $row->investor->id);

                return '<a href="' . $url . '" class="text-green fw-semibold text-decoration-none">'
                    . e($row->investor->investor_name) . ' - ' . e($row->investor->investor_code) .
                    '</a>';
            })
            ->addColumn('referred_investment_amount', function ($row) {
                if (!$row->investment) {
                    return '-';
                }



                return $row->investment->investment_amount;
            })


            // action buttons
            ->addColumn('action', function ($row) {
                $action = '';

                if (auth()->user()->hasAnyPermission(['investment.view'], $row->company_id)) {
                    $action .= '<a href="' . route('referrals.show', $row->id) . '"
                        class="btn btn-sm btn-primary">
                        <i class="fas fa-eye"></i>
                    </a>';
                }

                return $action;
            })

            ->rawColumns(['action', 'referral_status', 'investor_name', 'referred_investor_name', 'referred_investment_amount', 'term_name', 'company_name'])
            ->toJson();
    }
    public function getReferralDetails($id)
    {
        return InvestmentReferral::with([
            'investor',
            'referrer',
            'investment',
            'referrer',
            'investorPayouts.investorPayoutDistribution'

        ])->findOrFail($id);
    }

    private function syncCompanyAllocations(Investment $investment, array $allocations): void
    {
        $companyIds = array_column($allocations, 'company_id');

        // Soft-delete allocations removed from the form.
        $investment->companyAllocations()
            ->whereNotIn('company_id', $companyIds)
            ->get()
            ->each(function ($allocation) {
                $allocation->delete();
            });

        foreach ($allocations as $row) {
            $allocation = $investment->companyAllocations()
                ->withTrashed()
                ->where('company_id', $row['company_id'])
                ->first();

            if (!$allocation) {
                $investment->companyAllocations()->create($row);
                continue;
            }

            $allocation->allocated_amount = $row['allocated_amount'];

            if ($allocation->trashed()) {
                // Restores the existing row and saves its updated amount.
                $allocation->restore();
            } else {
                $allocation->save();
            }
        }

        $investment->unsetRelation('companyAllocations');
    }

    private function validateCompanyAllocations(array $data): array
    {
        $moneyRules = ['required', 'numeric', 'regex:/^\d{1,12}(?:\.\d{1,2})?$/',];

        $validated = Validator::make($data, [
            'investment_amount' => array_merge($moneyRules, ['min:1']),
            'company_allocations' => ['required', 'array', 'min:1', 'max:1000',],
            'company_allocations.*' => ['required', 'array'],
            'company_allocations.*.company_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists(Company::class, 'id')->whereNull('deleted_at'),
            ],
            'company_allocations.*.allocated_amount' => array_merge($moneyRules, ['min:0.01']),
        ], [
            'company_allocations.required' => 'Please add at least one company allocation.',
            'company_allocations.*.company_id.distinct' => 'Each company can only be selected once.',
            'company_allocations.*.company_id.exists' => 'The selected company is unavailable.',
            'company_allocations.*.allocated_amount.min' => 'The allocated amount must be greater than zero.',
            'company_allocations.*.allocated_amount.regex' => 'Enter an amount with no more than two decimal places.',
        ])->validate();

        $allocations = [];
        $allocatedCents = 0;

        foreach ($validated['company_allocations'] as $row) {
            $cents = $this->allocationMoneyToCents($row['allocated_amount']);
            $allocatedCents += $cents;

            $allocations[] = [
                'company_id' => (int) $row['company_id'],
                'allocated_amount' => intdiv($cents, 100) . '.' .
                    str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT),
            ];
        }

        $investmentCents = $this->allocationMoneyToCents($validated['investment_amount']);

        if ($allocatedCents > $investmentCents) {
            throw ValidationException::withMessages([
                'company_allocations' =>
                'Total company allocations cannot exceed the investment amount.',
            ]);
        }

        return $allocations;
    }

    private function allocationMoneyToCents($amount): int
    {
        [$whole, $fraction] = array_pad(
            explode('.', (string) $amount, 2),
            2,
            ''
        );

        return ((int) $whole * 100)
            + (int) str_pad($fraction, 2, '0', STR_PAD_RIGHT);
    }

    public function shortTermTermination($data)
    {
        // dd($data);
        return DB::transaction(function () use ($data) {

            $investmentId = $data['investment_id'];

            $investment = $this->investmentRepository->find($investmentId);

            if (!$investment) {
                throw new \Exception('Investment not found.');
            }

            $investorId = $investment->investor_id;
            $companyId = $investment->company_id;

            // Mark investment as termination requested
            $this->investmentRepository->update($investmentId, [
                'termination_requested_date' => parseDate($data['termination_requested_date']),
                'termination_date' => parseDate($data['termination_date']),
                'termination_duration' => $data['duration'],
                'termination_requested_by' => auth()->user()->id,
                'terminate_status' => 1,
            ]);

            // Create termination document
            $documentData = [
                'investor_id' => $investorId,
                'company_id' => $companyId,
                'investor_agreement_template_id' => $this->investorAgreementRepository->getActiveIdBytype(5),
                'investor_agreement_type_id' => 5,
                'added_by' => auth()->user()->id,
                'applied_investments' => json_encode($investmentId),
                'investment_id' => 0,
            ];
            // dd('test');

            $document = $this->investmentContractDocumentService
                ->createInvestorDocument(
                    $investorId,
                    $companyId,
                    $documentData
                );
            // dd('test');


            // Create investor ledger transaction
            $ledgerData = [
                'investment_contract_document_id' => $document->id,
                'investor_id' => $investorId,
                'company_id' => $companyId,
                'investor_transaction_type_id' => 4,
                'transaction_amount' => $data['investment_amount'],
                'is_credit' => 0,
                'transaction_date' => parseDate($data['termination_requested_date']),
                'added_by' => auth()->user()->id,
                'investment_id' => $investmentId,
                'withdrawal_status' => 1,
                'requested_date' => parseDate($data['termination_requested_date']),
                'duration_days' => $data['duration'],
                'withdrawal_date' => parseDate($data['termination_date']),
                'withdrawal_month_profit' => $data['termination_month_profit'],
            ];

            $ledger = $this->investorLedgerRepo->create($ledgerData);
            // dd('test');
            // dd($data);

            $partialWithdrawalData = [
                'investment_id' => $investmentId,
                'ledger_id' => $ledger->id,
                'company_id' => $companyId,
                'withdrawal_amount' => $data['investment_amount'],
                'previous_amount' => $investment['investment_amount'],
                'balance_amount' => 0,
                'added_by' => auth()->user()->id,
                'requested_date' => parseDate($data['termination_requested_date']),
                'withdrawal_date' => parseDate($data['termination_date']),
                'duration_days' => $data['duration'],
                'withdrawal_month_profit' => $data['termination_month_profit'] ?? 0,
                'balance_to_pay' => $data['investment_amount'],
            ];
            // dd($partialWithdrawalData);

            $this->investorLedgerRepo->createPartialWithdrawal($partialWithdrawalData);
            // dd("test");

            return $ledger;
        });
    }

    public function getInvestmentProfitRecords(Investment $investment, $mode): Collection
    {
        $expectedCount = (int) $investment->investment_tenure;

        if ($expectedCount <= 0) {
            return new Collection();
        }

        if ($mode === 'renew') {
            $previousRecords = $investment->profitRecords()
                ->orderByDesc('profit_release_month')
                ->orderByDesc('id')
                ->limit($expectedCount)
                ->get();

            // dd($previousRecords);
            if ($previousRecords->count() < $expectedCount) {
                return new Collection();
            }

            $lastRecord = $previousRecords->first();
            // dd($lastRecord);
            $lastProfitDate = Carbon::parse($lastRecord->profit_release_month);

            $profitRecords = new Collection();

            for ($month = 1; $month <= $expectedCount; $month++) {
                // $previousRecord = $previousRecords->get($month - 1);
                $newProfitDate  = $lastProfitDate->copy()
                    ->addMonthsNoOverflow($month);

                $previousTenureDate = $newProfitDate->copy()
                    ->subMonthsNoOverflow($expectedCount);

                $previousRecord = $investment->profitRecords()
                    ->whereDate(
                        'profit_release_month',
                        $previousTenureDate->format('Y-m-d')
                    )
                    ->orderByDesc('id')
                    ->first();

                $profitRecords->push(
                    $investment->profitRecords()->make([
                        'profit_release_month' => $newProfitDate->format('Y-m-d'),

                        // Month 1 copies prior tenure month 1, etc.
                        'profit_amount' => $previousRecord?->profit_amount ?? 0,
                    ])
                );
            }
            // dd($profitRecords);
            return $profitRecords;
        }

        $latestRenewal = DB::table(
            'investment_profit_record_renewal_logs'
        )
            ->where('investment_id', $investment->id)
            ->whereColumn(
                'new_maturity_date',
                '>',
                'old_maturity_date'
            )
            ->whereNotNull('first_profit_date')
            ->whereNotNull('last_profit_date')
            ->orderByDesc('processed_at')
            ->orderByDesc('id')
            ->first();

        /*
        * No renewal log: return the latest existing tenure records.
        */
        if (!$latestRenewal) {
            $profitRecords = $investment->profitRecords()
                ->orderByDesc('profit_release_month')
                ->limit($expectedCount)
                ->get();

            return $this->sortProfitRecordsChronologically($profitRecords);
        }

        $logFirstProfitDate = Carbon::parse($latestRenewal->first_profit_date)->startOfDay();
        $logLastProfitDate = Carbon::parse($latestRenewal->last_profit_date)->endOfDay();

        /*
        * First attempt: records affected by the latest renewal log.
        */
        $profitRecords = $this->getProfitRecordsBetweenDates(
            investment: $investment,
            startDate: $logFirstProfitDate,
            endDate: $logLastProfitDate,
            limit: $expectedCount
        );

        /*
        * If the log period contains fewer records than the tenure,
        * use the novation date as the earlier starting boundary.
        */
        if (
            $profitRecords->count() < $expectedCount &&
            $investment->investor_novation_applied_at
        ) {
            $novationDate = Carbon::parse($investment->investor_novation_applied_at)->startOfDay();

            $profitRecords = $this->getProfitRecordsBetweenDates(
                investment: $investment,
                startDate: $novationDate,
                endDate: $logLastProfitDate,
                limit: $expectedCount
            );
            // dd($profitRecords);
        }

        return $profitRecords;
    }

    private function getProfitRecordsBetweenDates(Investment $investment, Carbon $startDate, Carbon $endDate, int $limit): Collection
    {
        /*
     * Select the latest required number of database records.
     */
        $profitRecords = $investment->profitRecords()
            ->whereDate(
                'profit_release_month',
                '>=',
                $startDate->toDateString()
            )
            ->whereDate(
                'profit_release_month',
                '<=',
                $endDate->toDateString()
            )
            ->orderByDesc('profit_release_month')
            ->limit($limit)
            // ->toSql();
            ->get();
        // dd($profitRecords);
        return $this->sortProfitRecordsChronologically(
            $profitRecords
        );
    }

    private function sortProfitRecordsChronologically(
        Collection $profitRecords
    ): Collection {
        // dd($profitRecords);
        return $profitRecords
            ->sortBy(function ($record) {
                /*
             * Use the original YYYY-MM-DD database value.
             * Do not sort the formatted DD-MM-YYYY accessor value.
             */
                $rawDate = $record->getRawOriginal(
                    'profit_release_month'
                );

                return Carbon::parse($rawDate)->timestamp;
            })
            ->values();
    }

    // update profit schedule
    public function updateProfitSchedule(int $investmentId, array $data): void
    {
        $investment = Investment::query()
            ->activeLongTerm()
            ->findOrFail($investmentId);

        DB::transaction(function () use ($investment, $data) {
            $submittedRecords = collect($data);

            $submittedIds = $submittedRecords
                ->pluck('id')
                ->map(fn($id) => (int) $id)
                ->values();

            /*
            * Load only records that are still editable.
            * lockForUpdate prevents another process from releasing a record
            * while it is being edited.
            */
            $editableRecords = $investment->profitRecords()
                ->editable()
                ->whereIn('id', $submittedIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $invalidIds = $submittedIds
                ->diff(
                    $editableRecords
                        ->keys()
                        ->map(fn($id) => (int) $id)
                )
                ->values()
                ->all();

            if (!empty($invalidIds)) {
                throw ValidationException::withMessages([
                    'profit_records' => sprintf(
                        'These profit records are invalid, released, historical, or belong to another investment: %s',
                        implode(', ', $invalidIds)
                    ),
                ]);
            }

            foreach ($submittedRecords as $submittedRecord) {
                $profitRecord = $editableRecords->get((int) $submittedRecord['id']);

                $profitRecord->update([
                    'profit_release_month' => $submittedRecord['profit_release_month'],
                    'profit_amount' =>  $submittedRecord['profit_amount'],
                    'has_profit_amount' =>  $submittedRecord['profit_amount'] > 0 ? 1 : 0,
                ]);
            }
        });
    }

    public function getRenewalDataTable($filters)
    {
        $query = $this->investmentRepository->getRenewalQuery($filters);

        $columns = [
            ['data' => 'DT_RowIndex', 'name' => 'id'],
            ['data' => 'company_name', 'name' => 'company.company_name'],
            ['data' => 'invested_company_name', 'name' => 'investedCompany.company_name'],
            ['data' => 'investor_name', 'name' => 'investor.investor_name'],
            ['data' => 'investment_amount', 'name' => 'investment_amount'],
            ['data' => 'total_received_amount', 'name' => 'total_received_amount'],
            ['data' => 'investment_date', 'name' => 'investment_date'],
            ['data' => 'profit_interval', 'name' => 'profit_interval_name'],
            ['data' => 'profit_perc', 'name' => 'profit_perc'],
            ['data' => 'maturity_date', 'name' => 'maturity_date'],
            ['data' => 'profit_release_date', 'name' => 'profit_release_date'],
            ['data' => 'grace_period', 'name' => 'grace_period'],
            ['data' => 'payout_batch', 'name' => 'payoutBatch.batch_name'],
            ['data' => 'nominee_name', 'name' => 'nominee_name'],
            ['data' => 'total_profit_released', 'name' => 'total_profit_released'],
            ['data' => 'current_month_released', 'name' => 'current_month_released'],
            ['data' => 'outstanding_profit', 'name' => 'outstanding_profit'],
            ['data' => 'action', 'name' => 'action', 'orderable' => false, 'searchable' => false],
        ];

        return datatables()
            ->of($query)
            ->addIndexColumn()
            ->addColumn('company_name', fn($row) => $row->company->company_name ?? '-')
            // ->addColumn(
            //     'invested_company_name',
            //     fn($row) =>
            //     $row->investedCompany->company_name ?? '-'
            // )
            ->addColumn('invested_company_name', function ($row) {
                if ($row->companyAllocations->isNotEmpty()) {
                    return $row->companyAllocations
                        ->map(function ($allocation) {
                            return ($allocation->company?->company_name ?? '-')
                                . ' - '
                                . number_format($allocation->allocated_amount, 2);
                        })
                        ->implode(', <br>');
                }

                // Fallback for older investments.
                if ($row->invested_company_id) {
                    return ($row->investedCompany?->company_name ?? '-')
                        . ' - '
                        . number_format($row->investment_amount, 2);
                }

                return '-';
            })
            ->addColumn('investor_name', fn($row) => $row->investor->investor_name . " - " . $row->investor->investor_code ?? '-')

            ->addColumn('investment_amount', fn($row) => number_format($row->investment_amount, 2))
            ->addColumn('received_amount', fn($row) => number_format($row->total_received_amount, 2))
            ->addColumn('investment_date', fn($row) => getFormattedDate($row->investment_date))
            ->addColumn('profit_interval', fn($row) => $row->profitInterval->profit_interval_name ?? '-')
            ->addColumn('profit_perc', fn($row) => $row->profit_perc . '%')
            ->addColumn('maturity_date', fn($row) => getFormattedDate($row->maturity_date))
            ->addColumn('profit_release_date', fn($row) => $row->profit_release_date)
            ->addColumn('grace_period', fn($row) => $row->grace_period ?? '-')
            ->addColumn('batch_name', fn($row) => 'Batch ' . $row->payout_batch_id . ' (' . $row->payoutBatch->batch_name . ')' ?? '-')
            ->addColumn('referral_commission_amount', fn($row) => $row->investmentReferral->referral_commission_amount ?? '-')
            ->addColumn('referral_commission_perc', fn($row) => $row->investmentReferral->referral_commission_perc ?? '-')

            ->addColumn('action', function ($row) use ($filters) {
                $action = '';

                if (auth()->user()->hasAnyPermission(['investment.renew'], $row->company_id)) {
                    $action .= '<a class="btn btn-secondary btn-sm" href="' . route('investments.renew', ['id' => $row->id]) . '" title="Renew Investment">
                            <i class="fas fa-sync-alt"></i>
                        </a> ';

                    // $reject = route('investment.reject_renew', $row->id);
                    // $action .= '<a class="btn btn-danger btn-sm openRejectModalBtn" href="#" data-url="' . route('investment.edit', $row->id) . '" data-id="' . $row->id . '" title="Reject Renewal">
                    //         <i class="fas fa-times"></i>
                    //     </a> ';
                }

                return $action;
            })
            ->rawColumns(['action', 'invested_company_name'])
            ->toJson();
    }
    public function uploadContracts($data, $id)
    {
        $this->validateContractDocuments($data);
        // dd($data);
        return DB::transaction(function () use ($data, $id) {
            $document = InvestmentContractDocuments::findOrFail($id);
            $investmentCode = $document->investment_id
                ? $document->investment?->investment_code
                : $document->investor->investor_code;
            // dd("test");
            // dd($data['documents']);

            $hasAdditionalDoc = false;

            foreach ($data['documents'] as $documentData) {
                if (!empty($documentData['additional_documents'])) {
                    foreach ($documentData['additional_documents'] as $additionalDocument) {
                        if (!empty($additionalDocument['file'])) {
                            $hasAdditionalDoc = true;
                            break;
                        }
                    }
                }
            }

            $document->update([
                'action_type' => $data['action_type'] ?? 0,
                'has_additional_doc' => $hasAdditionalDoc ? 1 : 0,
                'generated_by'     => auth()->id()
            ]);

            foreach ($data['documents'] as $documentData) {

                $fileName = null;
                $filePath = null;

                $pdfservice = new PdfCompressionService();

                if (!empty($documentData['document'])) {
                    $file = $documentData['document'];
                    $fileName = $file->getClientOriginalName();

                    // if (strtolower($file->getClientOriginalExtension()) === 'pdf') {
                    //     $filePath = $pdfservice->compress(
                    //         $file,
                    //         'investments/documents/' . $investmentCode,
                    //         $fileName
                    //     );
                    // } else {
                    $filePath = $file->storeAs(
                        'investments/documents/' . $investmentCode,
                        $fileName,
                        'public'
                    );
                    // }
                }

                $documentDate = !empty($documentData['generated_date'])
                    ? parseDate($documentData['generated_date'])
                    : null;
                if ($data['action_type'] == 0) {
                    $version_number = $documentData['version'];
                } else if ($data['action_type'] == 1) {
                    $version_number = $document->agreementTemplate->version_no;
                }

                $investmentDocument = InvestmentDocument::create([
                    'investment_contract_document_id' => $id,
                    'version_number' => $version_number ?? null,
                    'investment_agreement_type_id' => $documentData['contract_type'] ?? null,
                    'company_id' => $document->company_id ?? null,
                    'document_date' => $documentDate,
                    'investment_contract_file_name' => $fileName,
                    'investment_contract_file_path' => $filePath,
                    'investment_id' => $document->investment_id ?? null,
                    'investor_id' => $document->investor_id ?? null,
                    'added_by' => auth()->id(),
                ]);

                foreach ($documentData['additional_documents'] ?? [] as $additionalDocument) {
                    if (!empty($additionalDocument['file'])) {
                        $addFile = $additionalDocument['file'];
                        $addFileName = $addFile->getClientOriginalName();

                        // if (strtolower($addFile->getClientOriginalExtension()) === 'pdf') {
                        //     $addFilePath = $pdfservice->compress(
                        //         $addFile,
                        //         'investments/documents/' . $investmentCode . '/additional_documents',
                        //         $addFileName
                        //     );
                        // } else {
                        $addFilePath = $addFile->storeAs(
                            'investments/documents/' . $investmentCode . '/additional_documents',
                            $addFileName,
                            'public'
                        );
                        // }
                        $investmentDocument->additionalDocuments()->create([
                            'document_name' => $additionalDocument['type'],
                            'document_path' => $addFilePath,
                            'document_date' => $documentDate,
                            'created_by' => auth()->id(),
                            'investment_contract_document_id' => $id,
                        ]);
                    }
                }
            }

            return true;
        });
    }

    private function validateContractDocuments(array $data)
    {
        $validator = Validator::make($data, [
            'documents' => ['required', 'array'],

            'documents.*.document' => [
                'nullable',
                'file',
                'max:10240',
            ],

            'documents.*.additional_documents' => [
                'nullable',
                'array',
            ],

            'documents.*.additional_documents.*.file' => [
                'nullable',
                'file',
                'max:10240',
            ],
        ], [
            'documents.required' => 'Please upload at least one contract document.',
            'documents.*.document.file' => 'Contract document must be a valid file.',
            'documents.*.document.max' => 'Contract document size must not exceed 10MB.',
            'documents.*.additional_documents.*.file.file' => 'Additional document must be a valid file.',
            'documents.*.additional_documents.*.file.max' => 'Additional document size must not exceed 10MB.',
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }
    }

    public function deleteContracts($id)
    {
        $document = InvestmentDocument::with('additionalDocuments')->findOrFail($id);

        foreach ($document->additionalDocuments as $additional) {
            if ($additional->document_path && Storage::exists($additional->document_path)) {
                Storage::delete($additional->document_path);
            }

            $additional->delete();
        }

        if ($document->investment_contract_file_path && Storage::exists($document->investment_contract_file_path)) {
            Storage::delete($document->investment_contract_file_path);
        }

        $document->delete();

        $remainingDocuments = InvestmentDocument::where(
            'investment_contract_document_id',
            $document->investment_contract_document_id
        )->exists();

        if (!$remainingDocuments) {
            InvestmentContractDocuments::where('id', $document->investment_contract_document_id)
                ->update([
                    'has_additional_doc' => 0,
                ]);
        }

        return $document;
    }
    public function getProfitEditContext(Investment $investment, bool $lock = false): array
    {
        $renewal = (int) ($investment->renewal_count ?? 0);

        // only the current tenure (profit_amount belongs to the current tenure)
        $query = $investment->profitRecords()
            ->forRenewal($renewal)
            ->with('investorPayouts')
            ->orderBy('profit_release_month')
            ->orderBy('id');

        if ($lock) {
            $query->lockForUpdate();
        }

        $tenureRecords = $query->get();

        $editableIds = $investment->profitRecords()
            ->forRenewal($renewal)
            ->unreleased()
            ->pluck('id');

        $editable = $tenureRecords->whereIn('id', $editableIds)->values();
        $locked   = $tenureRecords->whereNotIn('id', $editableIds);

        $toCents = fn($v) => (int) round((float) $v * 100);

        $profitCents    = $toCents($investment->profit_amount);
        $lockedCents    = $locked->sum(fn($r) => $toCents($r->profit_amount));
        $availableCents = max($profitCents - $lockedCents, 0);

        return [
            'records'         => $editable,
            'profit_cents'    => $profitCents,
            'locked_cents'    => $lockedCents,
            'available_cents' => $availableCents,
        ];
    }

    public function updateProfitRecordAmounts(Investment $investment, array $submitted): void
    {
        DB::transaction(function () use ($investment, $submitted) {
            $ctx       = $this->getProfitEditContext($investment, true);
            $editable  = $ctx['records']->keyBy('id');
            $submitted = collect($submitted)->keyBy(fn($r) => (int) $r['id']);

            if ($editable->isEmpty()) {
                throw ValidationException::withMessages([
                    'profit_records' => 'There are no pending profit records to edit.',
                ]);
            }

            $editableIds  = $editable->keys()->map(fn($id) => (int) $id)->sort()->values()->all();
            $submittedIds = $submitted->keys()->sort()->values()->all();

            if ($editableIds !== $submittedIds) {
                throw ValidationException::withMessages([
                    'profit_records' => 'Pending profit records have changed. Please reload the page and try again.',
                ]);
            }

            $enteredCents = $submitted->sum(fn($r) => (int) round((float) $r['amount'] * 100));

            if ($enteredCents !== $ctx['available_cents']) {
                throw ValidationException::withMessages([
                    'profit_records' => sprintf(
                        'Total entered (%s) must be equal to the available profit (%s). Difference: %s. (Profit amount: %s, already paid/locked: %s)',
                        number_format($enteredCents / 100, 2),
                        number_format($ctx['available_cents'] / 100, 2),
                        number_format(($ctx['available_cents'] - $enteredCents) / 100, 2),
                        number_format($ctx['profit_cents'] / 100, 2),
                        number_format($ctx['locked_cents'] / 100, 2)
                    ),
                ]);
            }

            $changes = [];

            foreach ($editable as $id => $record) {
                $new = round((float) $submitted[$id]['amount'], 2);
                $old = round((float) $record->profit_amount, 2);

                if ($new === $old) {
                    continue;
                }

                $record->update([
                    'profit_amount'     => $new,
                    'has_profit_amount' => $new > 0 ? 1 : 0,
                ]);
                if ($record->investorPayouts) {
                    $record->investorPayouts->update([
                        'payout_amount'  => $new,
                        'amount_pending' => $new,
                    ]);
                }

                $changes[] = [
                    'action' => 'amount_updated',
                    'id'     => $record->id,
                    'old'    => ['profit_release_month' => $record->profit_release_month, 'profit_amount' => $old],
                    'new'    => ['profit_release_month' => $record->profit_release_month, 'profit_amount' => $new],
                ];
            }

            if ($changes) {
                InvestmentRenewalEditLog::create([
                    'investment_id'    => $investment->id,
                    'created_by'       => auth()->id(),
                    'reason'           => 'profit_amount_edit',
                    'before_values'    => [],
                    'after_values'     => [],
                    'changes'          => [],
                    'schedule_changes' => $changes,
                ]);
            }
        });
    }
    public function sendWhatsAppNotification($recipient, $investor, $tName,$lang)
    {
        //  $templateName = $isResign
        //     ? 'investor_signature_mismatch_template_enar_new'
        //     : 'investor_signature_template_enar_both_new';
        if ($lang == 'ar') {
            $investorName = $investor['investor_name_arabic'];
        } else {
            $investorName = $investor['investor_name'];
        }

        $payload = $this->whatsApp->buildPayload($recipient, $tName, [
            'investorName'   => $investorName,
        ]);
        // dd($recipient, $tName, $payload);

        $response = $this->whatsApp->send($payload);
        $status   = (string) ($response['status'] ?? '') === '1' ? 1 : 0;
        $variables = [
            'investorName'   => $investorName,
        ];


        WhatsappMessage::create([
            'investor_id' => $investor->id,
            'phone'       => $recipient,
            'template_id' => $tName,
            'variables'   => json_encode($variables),
            'payload'     => json_encode($this->whatsApp->sanitizePayload($payload)),
            'response'    => json_encode($response),
            'status'      => $status,
        ]);

        \Log::info('investment whatsapp message response', [
            'investor_id' => $investor->id,
            'status'      => $status,
            'response'    => $response,
        ]);

        // Stop execution and return the actual API error
        if (!$status) {
            $errorMessage = $response['message'] ?? 'WhatsApp message could not be sent.';

            throw \Illuminate\Validation\ValidationException::withMessages([
                'whatsapp' => $errorMessage,
            ]);
        }
    }

    public function notifyInvestor($id)
    {
        return DB::transaction(function () use ($id) {

            $investment = $this->investmentRepository->find($id);
            $investor = $investment->investor;

            if ($investment->is_investor_notified == 0) {

                $templates = [
                    'en' => 'investment_add_msg_en',
                    'ar' => 'investment_add_msg_ar',
                ];
                // dd($investor->investor_mobile);

                foreach ($templates as $lang => $tName) {
                    $this->sendWhatsAppNotification(
                        $investor->investor_mobile,
                        $investor,
                        $tName,
                        $lang
                    );
                }

                $investment->update([
                    'is_investor_notified' => 1
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Investor WhatsApp notification sent successfully.'
            ]);
        });
    }
}
