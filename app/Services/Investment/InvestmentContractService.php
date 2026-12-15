<?php

namespace App\Services\Investment;

use App\Models\Company;
use App\Models\Investment;
use App\Models\InvestmentContractDocuments;
use App\Models\InvestorLedger;
use App\Models\PartialWithdrawalBifurcation;
use App\Repositories\Investment\InvestmentContractDocumentRepository;
use App\Repositories\Investment\InvestmentRepository;
use App\Repositories\Investment\InvestorAgreementRepository;
use App\Repositories\Investment\InvestorLedgerRepository;
use App\Repositories\Investment\InvestorRepository;
use Carbon\Carbon;

class InvestmentContractService
{
    public function __construct(
        protected InvestmentRepository $investmentRepository,
        protected InvestorRepository $investorRepository,
        protected InvestorAgreementRepository $InvAgreementRepo,
        protected InvestmentContractDocumentRepository $investmentContractDocumentRepository,
        protected InvestorLedgerRepository $ledgerRepository
    ) {}

    public function sendContractDocument($docId, $companyId)
    {
        $docDetails = $this->investmentContractDocumentRepository->find($docId);
        // dump($docDetails);

        $docTypeId     = $docDetails->investor_agreement_type_id;
        // dd($docTypeId);

        if ($docTypeId == 1) {
            return $this->sendMudarabah($docId, $companyId);
        } elseif ($docTypeId == 2) {
            return $this->sendAddendum($docId, $companyId);
        } elseif ($docTypeId == 3) {
            return $this->sendPartWithdrawal($docId, $companyId);
        } elseif ($docTypeId == 4) {
            return $this->sendNovation($docId, $companyId);
        } elseif ($docTypeId == 5) {
            // dd("test32");
            return $this->sendTermination($docId, $companyId);
        }
    }

    public function sendMudarabah($docId, $companyId)
    {
        // dd("test");
        $invDocDetails = $this->investmentContractDocumentRepository->find($docId);

        $docTypeId     = $invDocDetails->investor_agreement_type_id;
        $investorData   = $invDocDetails->investor;
        $investmentId   = $invDocDetails->investment_id;

        // $investorData   = $this->investorRepository->find($investorId);
        $templateDocumentDetail = $this->InvAgreementRepo->findByType($docTypeId);

        if ($investmentId == 0) {
            $raw = $invDocDetails->applied_investments;

            $investmentIds = is_array($raw)
                ? $raw
                : array_filter(array_map('intval', preg_split('/[^\d]+/', (string) $raw)));

            $investments = $this->investmentRepository->getAllByConditionAndIds(
                [
                    'investor_id'       => $invDocDetails->investor_id,
                    'investment_status' => 1,
                    'company_id' => $companyId,
                ],
                $investmentIds, // e.g. [12, 15, 18]
            );

            // dd($investments);
            return $this->sendMudarabahMultiple($invDocDetails, $templateDocumentDetail, $investorData, $investments);
        }

        $investmentData = $this->investmentRepository->find($investmentId);
        // dd("test");
        //
        return $this->buildMudarabahPayload($invDocDetails, $templateDocumentDetail, $investorData, $investmentData);
    }


    /**
     * Multiple investments — Annexure A per contract, Annexure B per company.
     */
    private function sendMudarabahMultiple($invDocDetails, $documentDetail, $investorData, $investments)
    {
        $byCompany = [];
        foreach ($investments as $inv) {
            $byCompany[$inv->company_id][] = $inv;
        }

        $annexureAMulti    = '';
        // $annexureA_Ar     = '';
        $annexureB_Eng    = '';
        $annexureB_Ar     = '';
        $annexureACounter = 1;
        $annexureBCounter = 1;
        // dd('befre frch');
        foreach ($byCompany as $companyId => $companyInvestments) {
            $companyData = Company::find($companyId);
            // dd($companyData);
            // ── Annexure A: one block per contract ───────────────────────────────
            foreach ($companyInvestments as $inv) {
                // dd($inv);
                $InvestorProfitPerc = $inv->profit_perc * 100 / 50;
                $CompanyProfitPerc  = 100 - $InvestorProfitPerc;

                $annexureAMulti .= $this->buildSingleAnnexureA(
                    $companyData,
                    $inv,
                    $investorData,
                    $annexureACounter,
                    $InvestorProfitPerc,
                    $CompanyProfitPerc,
                    // 'english'
                );
                // $annexureAMulti .= $this->buildSingleAnnexureA(
                //     $companyData,
                //     $inv,
                //     $investorData,
                //     $annexureACounter,
                //     $InvestorProfitPerc,
                //     $CompanyProfitPerc,
                //     'arabic'
                // );

                $annexureACounter++;
            }

            // ── Annexure B: one profit schedule per company ──────────────────────
            [$bEng, $bAr, $totalFmtEng, $totalFmtAr, $totalCountB] = $this->buildCompanyProfitSchedule(
                $companyInvestments,
                $annexureBCounter,
                $invDocDetails
            );
            $annexureB_Eng .= $bEng;
            $annexureB_Ar  .= $bAr;

            $annexureBCounter++;
        }

        // ── Grand totals ─────────────────────────────────────────────────────────
        $investmentsCollection = collect($investments);
        $grandTotalInvested    = $investmentsCollection->sum('total_invested_amount');
        $grandTotalProfit      = $investmentsCollection->sum('profit_amount');
        $grandTotalPerInterval = $investmentsCollection->sum('profit_amount_per_interval');

        // dd($grandTotalInvested);
        $firstInv    = $investmentsCollection->first();
        $companyData = Company::find($firstInv->company_id);



        $htmlMulti = $documentDetail->template;

        $expectedProfittext_en = "Expected annual profit:";
        $expectedProfittext_ar = "الربح السنوي المتوقع:";


        $profitData = $this->profitDetailForMudarabah($firstInv);
        $InvestorProfitPerc = $profitData['InvestorProfitPerc'];
        $CompanyProfitPerc  = $profitData['CompanyProfitPerc'];
        $InvestorProfitPerctext = $profitData['InvestorProfitPerctext'];
        $InvestorProfitPerctext_ar = $profitData['InvestorProfitPerctext_ar'];

        // $InvestorProfitPerc = ($firstInv->profit_perc * (100 / 50) * $firstInv->investment_tenure) / 12;
        // $CompanyProfitPerc  = 100 - $InvestorProfitPerc;
        // $InvestorProfitPerctext = "Investor's profit share ratio:";
        // $InvestorProfitPerctext_ar = "نسبة حصة المستثمر من الربح :";

        $clauseFive = $this->clauseFive($firstInv);
        $clauseThree = $this->clauseThree($firstInv);



        // $guardian = " ";
        // $guardian_ar = " ";
        // if ($investorData->investor_type == 1) {
        //     $guardian_name = $investorData->investorGuardian?->guardian_name;
        //     $guardian_name_arabic = $investorData->investorGuardian?->guardian_name_arabic;
        //     $guardian_address = $investorData->investorGuardian?->guardian_address;
        //     $guardian_address_ar = $investorData->investorGuardian?->guardian_address_ar;
        //     $eid_number = $investorData->investorGuardian?->emirates_id_number;
        //     $guardian = "in his capacity as a Legal guardian of the minor beneficial
        //         owner  {$guardian_name},
        //         resident of {$guardian_address},
        //         having Emirates ID/Investor's ID no. {$eid_number}";

        //     $guardian_ar = " والوصي القانوني على المالك المستفيد القاصر هي {$guardian_name_arabic} المقيمة في {$guardian_address_ar}
        //         والذي يحمل بطاقة الهوية الإماراتية رقم <span class=\"ltr-number\">{$eid_number}</span>";
        // }
        // $investorParagraph = "{$investorData->investor_prefix} {$investorData->investor_name} resident of {$investorData->state}, {$investorData->countryOfResidence->nationality_name},
        // having Emirates ID/Investor's ID no. {$investorData->id_number} {$guardian}";
        // $investorParagraph_ar = "{$investorData->investor_prefix_arabic} {$investorData->investor_name_arabic} المقيم في {$investorData->state_arabic}, {$investorData->countryOfResidence->nationality_arabic_name} ،
        //  ويحمل هوية المستثمر رقم. <span class=\"ltr-number\">{$investorData->id_number}</span>{$guardian_ar}";

        // $investorSignText = '';
        // $investorSignText_ar = '';

        // $investorNameText = '';
        // $investorNameText_ar = '';

        // if ($investorData->investor_category == 1) {
        //     $investorParagraph = "{$investorData->investor_prefix} {$investorData->investor_name},
        //     a Company duly incorporated and existing under the laws of United Arab Emirates,
        //      having license number {$investorData->trade_license_number} and registration no. {$investorData->registration_number},";

        //     $investorParagraph_ar = "{$investorData->investor_prefix_arabic} {$investorData->investor_name_arabic},وهي شركة تأسست وقائمة بموجب قوانين دولة الإمارات العربية المتحدة،وتحمل الترخيص رقم
        //      {$investorData->trade_license_number}ورقم التسجيل  {$investorData->registration_number},";

        //     $investorSignText = "<p class='marginClass text-sm'>Authorized Signatory</p>";
        //     $investorSignText_ar = "<p class='marginClass text-sm'>المفوض بالتوقيع</p>";
        //     $investorNameText = "<p class='marginClass text-sm'>Investor :{$investorData->investor_name}</p>";
        //     $investorNameText_ar = "<p class='marginClass text-sm'>{$investorData->investor_name_arabic}: الوصي المست</p>";
        // }
        // if ($investorData->investor_category == 0) {
        //     if ($investorData->investor_type == 1) {
        //         $investorSignText = "<p class='marginClass text-sm'>Investor (Guardian):{$investorData->investorGuardian->guardian_name}</p>";
        //         $investorSignText_ar = "<p class='marginClass text-sm'>المستثمر (الوصي): {$investorData->investorGuardian->guardian_name_arabic}</p>";
        //     } else {
        //         $investorSignText = "<p class='marginClass text-sm'>Investor :{$investorData->investor_name}</p>";
        //         $investorSignText_ar = "<p class='marginClass text-sm'>المستثمر:{$investorData->investor_name_arabic} </p>";
        //     }
        // }

        $p = $this->buildInvestorParagraphData($investorData);

        $placeholdersMulti = [
            // Dates
            '{mudarabah_created_long_date_eng}'  => date('j \d\a\y \o\f F Y', strtotime($invDocDetails->generated_date)),
            '{mudarabah_created_long_date_ar}'   => arabicLongDate($invDocDetails->generated_date),
            '{mudarabah_created_short_date_eng}' => date('d M Y', strtotime($invDocDetails->generated_date)),
            '{mudarabah_created_short_date_ar}'  => arabicShortDate($invDocDetails->generated_date),

            // Investor
            '{investor_name_eng}'        => $investorData->investor_name,
            '{investor_name_ar}'         => $investorData->investor_name_arabic,
            '{resident_state_eng}'       => $investorData->state,
            '{resident_state_ar}'        => $investorData->state_arabic,
            '{resident_country_eng}'     => $investorData->countryOfResidence->nationality_name,
            '{resident_country_ar}'      => $investorData->countryOfResidence->nationality_arabic_name,
            '{id_number}'                => $investorData->id_number,
            '{investor_email}'           => $investorData->investor_email,
            '{investor_mobile}'          => $investorData->investor_mobile,
            '{investor_address}'         => $investorData->investor_email,
            '{investor_id_no}'           => $investorData->id_number,
            '{investor_nationality_eng}' => $investorData->nationality->nationality_name,
            '{investor_nationality_ar}'  => $investorData->nationality->nationality_arabic_name,
            '{passport_no}'              => $investorData->passport_number,
            '{mode_of_payment_eng}'      => $investorData->paymentMode->payment_mode_name,
            '{mode_of_payment_ar}'       => $investorData->paymentMode->payment_mode_arabic_name,

            // Beneficiary
            '{beneficiary_name_eng}'     => $investorData->investorBanks[0]->investor_beneficiary,
            '{beneficiary_bankname_eng}' => $investorData->investorBanks[0]->bankMaster?->investor_bank_name,
            '{beneficiary_name_ar}'      => $investorData->investorBanks[0]->investor_beneficiary_arabic,
            '{beneficiary_bankname_ar}'  => $investorData->investorBanks[0]->bankMaster?->investor_bank_name_arabic,
            '{beneficiary_iban}'         => $investorData->investorBanks[0]->investor_iban,

            // company data
            '{company_name_eng}' => $companyData->company_name,
            '{company_name_ar}' => $companyData->company_arabic_name,
            '{company_license}' => $companyData->trade_license_number,
            '{company_reg}' => $companyData->registration_no,
            '{company_email}' => $companyData->email,

            '{company_bank_eng}' => $firstInv->companyBank->bank_name,
            '{company_bank_ar}' => $firstInv->companyBank->bank_arabic_name,
            '{company_account_no}' => $firstInv->company_bank_account_number,
            '{company_iban}'       => $firstInv->company_bank_iban,

            // profit
            '{inv_profit_perc}'     => $InvestorProfitPerctext . $InvestorProfitPerc,
            '{inv_profit_perc_ar}'     => $InvestorProfitPerctext_ar . $InvestorProfitPerc,
            '{company_profit_perc}' => $CompanyProfitPerc,

            '{clause_three}' => $clauseThree,
            '{clause_five}' => $clauseFive,

            // Grand totals
            '{invested_amount}' => number_format($grandTotalInvested, 2),
            '{invested_amount_eng}' => numberToEnglishWords($grandTotalInvested),
            '{invested_amount_ar}' => numberToArabicWords($grandTotalInvested),
            '{total_invested_amount}' => number_format($grandTotalInvested, 2),
            '{total_profit}'          => number_format($grandTotalProfit, 2),
            '{monthly_estimate}'      => 0, //number_format($grandTotalPerInterval, 2)

            // Annexure blocks
            '{annexA}' => $annexureAMulti,
            // '{annexure_a_ar}'  => $annexureA_Ar,
            '{profit_month_eng}' => $annexureB_Eng,
            '{profit_month_ar}'  => $annexureB_Ar,
            '{total_count_annexB}' => $totalCountB,


            '{monthly_estimate_en}'      => '· Equivalent monthly estimate for investor: AED ' . number_format($firstInv->profit_amount_per_interval, 2) . '/-',
            '{monthly_estimate_ar}'      => '· التقدير الشهري المعادل للمستثمر' . number_format($firstInv->profit_amount_per_interval, 2) . '/- درهم إماراتي',


            '{profit_text}' => $expectedProfittext_en,
            '{profit_text_ar}' => $expectedProfittext_ar,
            // '{date}' =>  now()->format('d/m/Y')



            '{guardian}'              => $p['guardian'],
            '{guardian_ar}'           => $p['guardian_ar'],
            '{investor_paragraph}'    => $p['investor_paragraph'],
            '{investor_paragraph_ar}' => $p['investor_paragraph_ar'],
            '{investorSignText}'      => $p['investor_sign_text'],
            '{investorSignText_ar}'   => $p['investor_sign_text_ar'],
            '{investorNametext}'      => $p['investor_name_text'],
            '{investorNametext_ar}'   => $p['investor_name_text_ar'],
        ];
        // dump($annexureAMulti);
        $htmlMulti = str_replace(array_keys($placeholdersMulti), array_values($placeholdersMulti), $htmlMulti);
        // dd($htmlMulti);
        return [
            'html'       => $htmlMulti,
            'letterHead' => asset('storage/' . $companyData->letter_head_path),
        ];
    }


    /**
     * Annexure A — single contract block.
     * Called once per investment/contract.
     */
    private function buildSingleAnnexureA(
        $companyData,
        $inv,
        $investorData,
        int $annexureNo,
        float $invProfitPerc,
        ?float $companyProfitPerc = null,
        // string $lang
    ): string {
        $annexureNoR = toRoman($annexureNo);
        $annexureNoA = toarabicLetterNumber($annexureNo);
        // $isAr = $lang === 'arabic';

        $annexureLabelEng = "ANNEXURE-A";
        $annexureLabelAr  = "الملحق";

        $invDateEng = date('d M Y', strtotime($inv->investment_date));
        $invDateAr  = arabicShortDate($inv->investment_date);

        $investedAmount = number_format($inv->investment_amount, 2);
        $gracePeriod    = $inv->grace_period;
        $tenureEng      = $inv->profitInterval->profit_interval_name;
        $tenureAr       = profitInterval_ar($inv->profitInterval->profit_interval_name);

        $companyNameEng = $companyData->company_name;
        $companyNameAr  = $companyData->company_arabic_name;
        // dd($inv->investorBank);

        $term = $inv->investment_tenure == 3
            ? 'Profit Sharing Ratio for 3 months :'
            : ($inv->investment_tenure == 6 ? 'Profit Sharing Ratio for 6 months :' : 'Profit Sharing Ratio:');
        $term_ar = $inv->investment_tenure == 3
            ? 'نسبة توزيع الربح  مدة 3 أشهر:'
            : ($inv->investment_tenure == 6
                ? 'نسبة توزيع الربح  مدة 6 أشهر:'
                : 'نسبة مشاركة الأرباح:');


        $profit_ratio_text_en = ($inv->profit_perc >= 50) ? "Investor {$invProfitPerc}%" : "Investor {$invProfitPerc}% and Company {$companyProfitPerc}%";
        $profit_ratio_text_ar = ($inv->profit_perc >= 50) ? "المستثمر {$invProfitPerc}%" : "المستثمر {$invProfitPerc}% و الشركة {$companyProfitPerc}%";
        $placesOfIncorporation = getPlacesOfIncorporation();
        $legalType = getLegalTypes();

        $placeOfIncorporation = $placesOfIncorporation[$investorData->place_of_incorporation_id] ?? null;
        $legal_type =  $legalType[$investorData->legal_type_id] ?? null;
        $investorGuardian = $investorData->investorGuardian ?? null;
        $investorDocument = " ";
        if ($investorData->investor_category == 0) {
            $investorDocument = "
                <tr>
                    <td width='50%' style='border:1px solid #ccc;'>
                        <div class='english'>
                            <p class='marginClass text-sm'>Investor ID :{$investorData->id_number}</p>
                        </div>
                    </td>
                    <td width='50%' style='border:1px solid #ccc;'>
                        <div class='arabic'>
                            <p class='marginClass text-sm'>هوية المستثمر:<span class='ltr-number'> {$investorData->id_number}</span></p>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td width='50%' style='border:1px solid #ccc;'>
                        <div class='english'>
                            <p class='marginClass text-sm'>Nationality: {$investorData->nationality->nationality_name}</p>
                        </div>
                    </td>
                    <td width='50%' style='border:1px solid #ccc;'>
                        <div class='arabic'>
                            <p class='marginClass text-sm'>الجنسية: {$investorData->nationality->nationality_arabic_name}</p>
                        </div>
                    </td>
                </tr>

                <tr>
                    <td width='50%' style='border:1px solid #ccc;'>
                        <div class='english'>
                            <p class='marginClass text-sm'>Country of Residence: {$investorData->countryOfResidence->nationality_name}</p>
                        </div>
                    </td>
                    <td width='50%' style='border:1px solid #ccc;'>
                        <div class='arabic'>
                            <p class='marginClass text-sm'>بلد الإقامة: {$investorData->countryOfResidence->nationality_arabic_name}</p>
                        </div>
                    </td>
                </tr>
                <tr>
                <td width='50%' style='border:1px solid #ccc;'>
                    <div class='english'>
                        <p class='marginClass text-sm'>Passport No: {$investorData->passport_number}</p>
                    </div>
                </td>
                <td width='50%' style='border:1px solid #ccc;'>
                    <div class='arabic'>
                        <p class='marginClass text-sm'>رقم جواز السفر: {$investorData->passport_number}</p>
                    </div>
                </td>
            </tr>
                ";
            if ($investorData->investor_type == 1) {
                $guardianPassport = $investorGuardian->passport_number ?? 'Not Applicable';
                $investorDocument .= "
                <tr>
                 <td width='50%' style='border:1px solid #ccc;'>
                    <div class='english'>
                        <p class='marginClass text-sm'>Legal Guardian Name :{$investorGuardian->guardian_name}</p>
                    </div>
                </td>
                <td width='50%' style='border:1px solid #ccc;'>
                    <div class='arabic'>
                        <p class='marginClass text-sm'>الوصي القانوني: {$investorGuardian->guardian_name_arabic}</p>
                    </div>
                </td>
                </tr>
                <tr>
                <td width='50%' style='border:1px solid #ccc;'>
                    <div class='english'>
                        <p class='marginClass text-sm'>Guardian ID: {$investorGuardian->emirates_id_number}</p>
                    </div>
                </td>
                <td width='50%' style='border:1px solid #ccc;'>
                    <div class='arabic'>
                        <p class='marginClass text-sm'>الوصي القانوني: <span class='ltr-number'>{$investorGuardian->emirates_id_number}</span></p>
                    </div>
                </td>
                </tr>
                <tr>
                <td width='50%' style='border:1px solid #ccc;'>
                    <div class='english'>
                        <p class='marginClass text-sm'>Guardian Passport Number: {$investorGuardian->passport_number}</p>
                    </div>
                </td>
                <td width='50%' style='border:1px solid #ccc;'>
                    <div class='arabic'>
                        <p class='marginClass text-sm'>رقم جواز سفر الوصي: {$guardianPassport}</p>
                    </div>
                </td>
                </tr>
                 <tr>
                <td width='50%' style='border:1px solid #ccc;'>
                    <div class='english'>
                        <p class='marginClass text-sm'>Guardian Mobile: +{$investorGuardian->guardian_mobile}</p>
                    </div>
                </td>
                <td width='50%' style='border:1px solid #ccc;'>
                    <div class='arabic'>
                        <p class='marginClass text-sm'>رقم الهاتف المتحرك للوصي: <span class='ltr-number'>+{$investorGuardian->guardian_mobile}</span></p>
                    </div>
                </td>
                </tr>
                 <tr>
                <td width='50%' style='border:1px solid #ccc;'>
                    <div class='english'>
                        <p class='marginClass text-sm'>Guardian Email ID: {$investorGuardian->guardian_email}</p>
                    </div>
                </td>
                <td width='50%' style='border:1px solid #ccc;'>
                    <div class='arabic'>
                        <p class='marginClass text-sm'>البريد الالكتروني للوصي: {$investorGuardian->guardian_email}</p>
                    </div>
                </td>
                </tr>
                ";
            }
        } else {
            $investorDocument = "
                <tr>
                    <td width='50%' style='border:1px solid #ccc;'>
                        <div class='english'>
                            <p class='marginClass text-sm'>Company License No : {$investorData->trade_license_number}</p>
                        </div>
                    </td>
                    <td width='50%' style='border:1px solid #ccc;'>
                        <div class='arabic'>
                            <p class='marginClass text-sm'>رقم ترخيص الشركة: <span class='ltr-number'> {$investorData->trade_license_number}</span></p>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td width='50%' style='border:1px solid #ccc;'>
                        <div class='english'>
                            <p class='marginClass text-sm'>Place of Incorporation: {$placeOfIncorporation['name']}</p>
                        </div>
                    </td>
                    <td width='50%' style='border:1px solid #ccc;'>
                        <div class='arabic'>
                            <p class='marginClass text-sm'>مكان التأسيس: {$placeOfIncorporation['arabic']}</p>
                        </div>
                    </td>
                </tr>

                 <tr>
                    <td width='50%' style='border:1px solid #ccc;'>
                        <div class='english'>
                            <p class='marginClass text-sm'>Legal Type: {$legal_type['name']}</p>
                        </div>
                    </td>
                    <td width='50%' style='border:1px solid #ccc;'>
                        <div class='arabic'>
                            <p class='marginClass text-sm'>الشكل القانوني: {$legal_type['arabic']}</p>
                        </div>
                    </td>
                </tr>
                 <tr>
                    <td width='50%' style='border:1px solid #ccc;'>
                        <div class='english'>
                            <p class='marginClass text-sm'>Registration No: {$investorData['registration_number']}</p>
                        </div>
                    </td>
                    <td width='50%' style='border:1px solid #ccc;'>
                        <div class='arabic'>
                            <p class='marginClass text-sm'>رقم التسجيل: {$investorData['registration_number']}</p>
                        </div>
                    </td>
                </tr>


                ";
        }

        $annexureCommnt = "";
        if ($inv->annexure_comment != null) {
            $annexureCommnt = "<tr>
                            <td width='50%' style='border:1px solid #ccc;'>
                                <div class='english'>
                                    <p class='marginClass text-sm'>Note: {$inv->annexure_comment}</p>
                                </div>
                            </td>
                            <td width='50%' style='border:1px solid #ccc;'>
                                <div class='arabic'>
                                    <p class='marginClass text-sm'>ملاحظة: {$inv->annexure_comment_ar}</p>
                                </div>
                            </td>
                        </tr>";
        }


        return "
            <tr data-row data-force-page='true'>
                <td colspan='2' style='padding:0;'>
                    <table width='100%' border='1' align='center' class='mt-15' cellpadding='0'
                        cellspacing='0' style='max-width:100%;'>

                        <tr style='background-color:#F2F2F2'>
                            <td width='50%' style='border:1px solid #ccc;'>
                                <div class='english'>
                                    <p class='marginClass text-md' style='font-weight:700 !important;'>{$annexureLabelEng} ({$annexureNoR})</p>
                                </div>
                            </td>
                            <td width='50%' style='border:1px solid #ccc;'>
                                <div class='arabic'>
                                    <p class='marginClass text-md' style='font-weight:700 !important;'>{$annexureLabelAr} ({$annexureNoA})</p>
                                </div>
                            </td>
                        </tr>



                        <tr>
                            <td width='50%' style='border:1px solid #ccc;'>
                                <div class='english'>
                                    <p class='marginClass text-sm'>Investment Date: {$invDateEng}</p>
                                </div>
                            </td>
                            <td width='50%' style='border:1px solid #ccc;'>
                                <div class='arabic'>
                                    <p class='marginClass text-sm'>تاريخ الاستثمار: {$invDateAr}</p>
                                </div>
                            </td>
                        </tr>

                        <tr>
                            <td width='50%' style='border:1px solid #ccc;'>
                                <div class='english'>
                                    <p class='marginClass text-sm'>Investment Amount: {$investedAmount}/- AED</p>
                                </div>
                            </td>
                            <td width='50%' style='border:1px solid #ccc;'>
                                <div class='arabic'>
                                    <p class='marginClass text-sm'>مبلغ الاستثمار: {$investedAmount}/- درهم إماراتي</p>
                                </div>
                            </td>
                        </tr>

                        <tr>
                            <td width='50%' style='border:1px solid #ccc;'>
                                <div class='english'>
                                    <p class='marginClass text-sm'>Investor Name: {$investorData->investor_name}</p>
                                </div>
                            </td>
                            <td width='50%' style='border:1px solid #ccc;'>
                                <div class='arabic'>
                                    <p class='marginClass text-sm'>اسم المستثمر: {$investorData->investor_name_arabic}</p>
                                </div>
                            </td>
                        </tr>

                        <tr>
                            <td width='50%' style='border:1px solid #ccc;'>
                                <div class='english'>
                                    <p class='marginClass text-sm'>Mobile No: +{$investorData->investor_mobile}</p>
                                </div>
                            </td>
                            <td width='50%' style='border:1px solid #ccc;'>
                                <div class='arabic'>
                                    <p class='marginClass text-sm'>رقم الهاتف المتحرك: {$investorData->investor_mobile}+</p>
                                </div>
                            </td>
                        </tr>

                        <tr>
                            <td width='50%' style='border:1px solid #ccc;'>
                                <div class='english'>
                                    <p class='marginClass text-sm'>Email ID: {$investorData->investor_email}</p>
                                </div>
                            </td>
                            <td width='50%' style='border:1px solid #ccc;'>
                                <div class='arabic'>
                                    <p class='marginClass text-sm'>البريد الإلكتروني: {$investorData->investor_email}</p>
                                </div>
                            </td>
                        </tr>

                        <tr>
                            <td width='50%' style='border:1px solid #ccc;'>
                                <div class='english'>
                                    <p class='marginClass text-sm'>Address: {$investorData->investor_address}</p>
                                </div>
                            </td>
                            <td width='50%' style='border:1px solid #ccc;'>
                                <div class='arabic'>
                                    <p class='marginClass text-sm'>العنوان: {$investorData->investor_address_arabic}</p>
                                </div>
                            </td>
                        </tr>
                        {$investorDocument}

                        <tr>
                            <td width='50%' style='border:1px solid #ccc;'>
                                <div class='english'>
                                    <p class='marginClass text-sm'>Grace Period (Days): {$gracePeriod}</p>
                                </div>
                            </td>
                            <td width='50%' style='border:1px solid #ccc;'>
                                <div class='arabic'>
                                    <p class='marginClass text-sm'>فترة السماح (بالأيام): {$gracePeriod} يوم</p>
                                </div>
                            </td>
                        </tr>

                        <tr>
                            <td width='50%' style='border:1px solid #ccc;'>
                                <div class='english'>
                                    <p class='marginClass text-sm'>{$term} {$profit_ratio_text_en}</p>
                                </div>
                            </td>
                            <td width='50%' style='border:1px solid #ccc;'>
                                <div class='arabic'>
                                    <p class='marginClass text-sm'>{$term_ar} {$profit_ratio_text_ar}</p>
                                </div>
                            </td>
                        </tr>

                        <tr>
                            <td width='50%' style='border:1px solid #ccc;'>
                                <div class='english'>
                                    <p class='marginClass text-sm'>Mode of Payment: {$investorData->paymentMode->payment_mode_name}</p>
                                </div>
                            </td>
                            <td width='50%' style='border:1px solid #ccc;'>
                                <div class='arabic'>
                                    <p class='marginClass text-sm'>طريقة الدفع: {$investorData->paymentMode->payment_mode_arabic_name}</p>
                                </div>
                            </td>
                        </tr>

                        <tr>
                            <td width='50%' style='border:1px solid #ccc;'>
                                <div class='english'>
                                    <p class='marginClass text-sm'>Tenure of Profit: {$tenureEng}</p>
                                </div>
                            </td>
                            <td width='50%' style='border:1px solid #ccc;'>
                                <div class='arabic'>
                                    <p class='marginClass text-sm'>مدة الربح: {$tenureAr}</p>
                                </div>
                            </td>
                        </tr>

                        <tr>
                            <td width='50%' style='border:1px solid #ccc;'>
                                <div class='english'>
                                    <p class='marginClass text-sm'>Beneficiary Name: {$inv->investorBank->investor_beneficiary}</p>
                                </div>
                            </td>
                            <td width='50%' style='border:1px solid #ccc;'>
                                <div class='arabic'>
                                    <p class='marginClass text-sm'>اسم المستفيد: {$inv->investorBank->investor_beneficiary_arabic}</p>
                                </div>
                            </td>
                        </tr>

                        <tr>
                            <td width='50%' style='border:1px solid #ccc;'>
                                <div class='english'>
                                    <p class='marginClass text-sm'>Beneficiary Bank Name: {$inv->investorBank?->bankMaster?->investor_bank_name}</p>
                                </div>
                            </td>
                            <td width='50%' style='border:1px solid #ccc;'>
                                <div class='arabic'>
                                    <p class='marginClass text-sm'>البنك المستفيد: {$inv->investorBank?->bankMaster?->investor_bank_name_arabic}</p>
                                </div>
                            </td>
                        </tr>

                        <tr>
                            <td width='50%' style='border:1px solid #ccc;'>
                                <div class='english'>
                                    <p class='marginClass text-sm'>Beneficiary IBAN: {$inv->investorBank->investor_iban}</p>
                                </div>
                            </td>
                            <td width='50%' style='border:1px solid #ccc;'>
                                <div class='arabic'>
                                    <p class='marginClass text-sm'>رقم آيبان الخاص بالمستفيد: {$inv->investorBank->investor_iban}</p>
                                </div>
                            </td>
                        </tr>
                        {$annexureCommnt}

                    </table>
                </td>
            </tr>";
    }


    /**
     * Annexure B — 12-month profit schedule for one company,
     * summing all its contracts per month.
     * Called once per company.
     */
    // private function buildCompanyProfitSchedule(
    //     array $companyInvestments,
    //     int $annexureNo
    // ): array {

    //     // ── Start from next month of mudarabah created date ──────────────────────
    //     $startDate = Carbon::now()->addMonth()->startOfMonth();

    //     // ── Pre-calculate ALL upcoming profit dates for each contract ─────────────
    //     // Instead of just storing "next date", we build a full list of
    //     // payout months for each contract within the 12-month window.
    //     $contractPayoutMonths = [];

    //     foreach ($companyInvestments as $inv) {
    //         $contractPayoutMonths[$inv->id] = [];

    //         $firstPayoutDate = Carbon::createFromFormat('M Y', $inv->initial_profit_release_month)
    //             ->startOfMonth();

    //         // ── Use endOfMonth on windowEnd to avoid any startOfMonth boundary issues ─
    //         $windowEnd = $startDate->copy()->addMonths(12)->endOfMonth();

    //         $nextDate = $firstPayoutDate->copy()->startOfMonth();
    //         dump($nextDate);
    //         dump($windowEnd);
    //         while ($nextDate->lessThanOrEqualTo($windowEnd)) {

    //             if ($nextDate->greaterThanOrEqualTo($startDate)) {
    //                 $contractPayoutMonths[$inv->id][] = $nextDate->copy();
    //             }

    //             $nextDate = Carbon::parse(calculateNextProfitReleaseDate(
    //                 0,
    //                 $inv->profit_interval_id,
    //                 $nextDate->format('M Y'),
    //                 $inv->payoutBatch->batch_name
    //             ))->startOfMonth();
    //             dump($nextDate);
    //         }
    //     }
    //     // dd($contractPayoutMonths);
    //     $totalInvested = collect($companyInvestments)->sum('total_invested_amount');

    //     $rowsEng = '';
    //     $rowsAr  = '';

    //     for ($i = 0; $i < 12; $i++) {
    //         $currentMonth = $startDate->copy()->addMonths($i);
    //         $monthTotal   = 0;

    //         foreach ($companyInvestments as $inv) {
    //             // Check if any of this contract's payout months match current month
    //             foreach ($contractPayoutMonths[$inv->id] as $payoutDate) {
    //                 if ($currentMonth->equalTo($payoutDate)) {
    //                     $monthTotal += $inv->profit_amount_per_interval;
    //                     break; // No need to check further for this contract
    //                 }
    //             }
    //         }

    //         $amtFmt   = number_format($monthTotal, 2);
    //         $monthEng = ($i + 1) . ' ' . $currentMonth->format('M Y');
    //         $monthAr  = ($i + 1) . ' ' . arabicMY($currentMonth->format('M Y'));

    //         $rowsEng .= "
    //         <tr>
    //             <td width='50%' style='border:1px solid #ccc; padding:6px;'>
    //                 <div class='english'><p class='marginClass text-md'>{$monthEng}</p></div>
    //             </td>
    //             <td width='50%' style='border:1px solid #ccc; padding:6px;'>
    //                 <div class='english'><p class='marginClass text-md'>AED {$amtFmt}/-</p></div>
    //             </td>
    //         </tr>";

    //         $rowsAr .= "
    //         <tr>
    //             <td width='50%' style='border:1px solid #ccc; padding:6px;'>
    //                 <div class='arabic'><p class='marginClass text-md'>{$monthAr}</p></div>
    //             </td>
    //             <td width='50%' style='border:1px solid #ccc; padding:6px;'>
    //                 <div class='arabic'><p class='marginClass text-md'>{$amtFmt}/- درهم إماراتي</p></div>
    //             </td>
    //         </tr>";
    //     }

    //     $totalFmtEng = 'AED ' . number_format($totalInvested, 2);
    //     $totalFmtAr  = number_format($totalInvested, 2) . '/- درهم إماراتي';

    //     return [$rowsEng, $rowsAr, $totalFmtEng, $totalFmtAr];
    // }


    private function buildCompanyProfitSchedule(
        array $companyInvestments,
        int $annexureNo,
        $invDocDetails
    ): array {
        $windowStart = Carbon::parse($invDocDetails->generated_date)->startOfDay();

        // Exactly one year, with an exclusive upper boundary.
        $windowEndExclusive = $windowStart->copy()->addYear();

        $monthlyProfits = collect();

        foreach ($companyInvestments as $investment) {
            foreach ($investment->profitRecords as $profitRecord) {
                $profitDate = Carbon::parse(
                    $profitRecord->profit_release_month
                );

                if (
                    $profitDate->lessThan($windowStart) ||
                    $profitDate->greaterThanOrEqualTo($windowEndExclusive)
                ) {
                    continue;
                }

                $monthKey = $profitDate->format('Y-m');

                $monthlyProfits[$monthKey] =
                    ($monthlyProfits[$monthKey] ?? 0)
                    + (float) $profitRecord->profit_amount;
            }
        }

        $monthlyProfits = $monthlyProfits->sortKeys();


        $rowsEng = '';
        $rowsAr  = '';
        $rowNumber = 1;

        foreach ($monthlyProfits as $monthKey => $profitAmount) {
            $currentMonth = Carbon::createFromFormat('!Y-m', $monthKey);

            $amount   = number_format($profitAmount, 2);
            $monthEng = $currentMonth->format('M Y');
            $monthAr  = arabicMY($monthEng);

            $rowsEng .= "
            <tr>
                <td width='50%' style='border:1px solid #ccc; padding:6px;'>
                    <div class='english'>
                        <p class='marginClass text-md'>
                            {$rowNumber}. {$monthEng}
                        </p>
                    </div>
                </td>
                <td width='50%' style='border:1px solid #ccc; padding:6px;'>
                    <div class='english'>
                        <p class='marginClass text-md'>
                            AED {$amount}/-
                        </p>
                    </div>
                </td>
            </tr>";

            $rowsAr .= "
            <tr>
                <td width='50%' style='border:1px solid #ccc; padding:6px;'>
                    <div class='arabic'>
                        <p class='marginClass text-md'>
                            {$rowNumber}. {$monthAr}
                        </p>
                    </div>
                </td>
                <td width='50%' style='border:1px solid #ccc; padding:6px;'>
                    <div class='arabic'>
                        <p class='marginClass text-md'>
                            {$amount}/- درهم إماراتي
                        </p>
                    </div>
                </td>
            </tr>";

            $rowNumber++;
        }

        // Total profit across every profit record for this company.
        $totalProfit = $monthlyProfits->sum();

        $totalFmtEng = 'AED ' . number_format($totalProfit, 2) . '/-';
        $totalFmtAr  = number_format($totalProfit, 2) . '/- درهم إماراتي';

        return [
            $rowsEng,
            $rowsAr,
            $totalFmtEng,
            $totalFmtAr,
            $rowNumber,
        ];
    }


    public function profitDetailForMudarabah($investmentData)
    {
        $InvestorProfitPerc = ($investmentData->profit_perc * (100 / 50) * $investmentData->investment_tenure) / 12;
        // $CompanyProfitPerc  = 100 - $InvestorProfitPerc;
        $CompanyProfitPerc  = (100 / 12 * $investmentData->investment_tenure) - $InvestorProfitPerc;

        $InvestorProfitPerctext = $investmentData->investment_tenure == 3
            ? "Investor's profit share ratio for " . $investmentData->investment_tenure . " months:"
            : ($investmentData->investment_tenure == 6
                ? "Investor's profit share ratio for " . $investmentData->investment_tenure . " months:"
                : ($investmentData->investment_tenure == 12
                    ? "Investor's profit share ratio:"
                    : "Investor's profit share ratio:"));
        $InvestorProfitPerctext_ar = $investmentData->investment_tenure == 3
            ? " نسبة حصة المستثمر من الربح مدة " . $investmentData->investment_tenure . " أشهر:"
            : ($investmentData->investment_tenure == 6
                ? " نسبة حصة المستثمر من الربح مدة" . $investmentData->investment_tenure . " أشهر:"
                : "نسبة حصة المستثمر من الربح :");


        return [
            'InvestorProfitPerc' => ($investmentData->profit_perc >= 50) ? $investmentData->profit_perc : $InvestorProfitPerc,
            'CompanyProfitPerc' => ($investmentData->profit_perc >= 50) ? null : $CompanyProfitPerc,
            'InvestorProfitPerctext' => $InvestorProfitPerctext,
            'InvestorProfitPerctext_ar' => $InvestorProfitPerctext_ar
        ];
    }

    /**
     * Original single-investment path — unchanged logic.
     */
    private function buildMudarabahPayload($invDocDetails, $documentDetail, $investorData, $investmentData): array
    {

        $companyData = Company::find($investmentData->company_id);
        $html        = $documentDetail->template;
        // dd($investmentData->invetsment_tenure);

        $profitData = $this->profitDetailForMudarabah($investmentData);
        $InvestorProfitPerc = $profitData['InvestorProfitPerc'];
        $CompanyProfitPerc  = $profitData['CompanyProfitPerc'];
        $InvestorProfitPerctext = $profitData['InvestorProfitPerctext'];
        $InvestorProfitPerctext_ar = $profitData['InvestorProfitPerctext_ar'];



        // // ── Start from next month of mudarabah created date ──────────────────────
        // $startDate = Carbon::now()->addMonth()->startOfMonth();
        // $firstPayoutDate = Carbon::createFromFormat('M Y', $inv->initial_profit_release_month)
        //     ->startOfMonth();

        // // ── Use endOfMonth on windowEnd to avoid any startOfMonth boundary issues ─
        // $windowEnd = $startDate->copy()->addMonths(12)->endOfMonth();

        // $nextDate = $firstPayoutDate->copy()->startOfMonth();

        // while ($nextDate->lessThanOrEqualTo($windowEnd)) {

        //     if ($nextDate->greaterThanOrEqualTo($startDate)) {
        //         $contractPayoutMonths[$inv->id][] = $nextDate->copy();
        //     }

        //     $nextDate = Carbon::parse(calculateNextProfitReleaseDate(
        //         0,
        //         $inv->profit_interval_id,
        //         $nextDate->format('M Y'),
        //         $inv->payoutBatch->batch_name
        //     ))->startOfMonth();
        // }

        // commented bcz we created one single function for Annex B
        // $startDate = Carbon::createFromFormat('M Y', $investmentData->initial_profit_release_month)
        //     ->startOfMonth();

        // $profitEng = '';
        // $profitAr  = '';

        // $nextProfitDate = calculateNextProfitReleaseDate(
        //     0,
        //     $investmentData->profit_interval_id,
        //     $investmentData->initial_profit_release_month,
        //     $investmentData->payoutBatch->batch_name
        // );
        // // dump($startDate);
        // // dump($nextProfitDate);
        // // dd("test");
        // //

        // for ($i = 0; $i < 12; $i++) {
        //     $currentMonth = $startDate->copy()->addMonths($i);
        //     $windowEnd = $startDate->copy()->addMonths(12)->endOfMonth();
        //     $nextDate = $startDate->copy()->startOfMonth();
        //     $profitAmount = 0;
        //     // dd($currentMonth,$windowEnd,$nextDate);
        //     // dump($nextDate->lessThanOrEqualTo($windowEnd));
        //     while ($nextDate->lessThanOrEqualTo($windowEnd)) {
        //         $profitAmount = $investmentData->profit_amount_per_interval;
        //         if ($nextDate->greaterThanOrEqualTo($startDate)) {
        //             $contractPayoutMonths[$investmentData->id][] = $nextDate->copy();
        //         }

        //         $nextDate = Carbon::parse(calculateNextProfitReleaseDate(
        //             0,
        //             $investmentData->profit_interval_id,
        //             $nextDate->format('M Y'),
        //             $investmentData->payoutBatch->batch_name
        //         ))->startOfMonth();
        //         // dump($nextDate);
        //     }
        //     // dd("test");
        //     // if ($currentMonth->equalTo($nextProfitDate) || $i === 0) {
        //     //     $profitAmount = $investmentData->profit_amount_per_interval;

        //     // if ($i > 0) {
        //     //     $nextProfitDate = calculateNextProfitReleaseDate(
        //     //         0,
        //     //         $investmentData->profit_interval_id,
        //     //         $nextProfitDate,
        //     //         $investmentData->payoutBatch->batch_name
        //     //     );

        //     //     dump($nextProfitDate);
        //     // }
        //     // }

        //     $profitEng .= "
        //     <tr>
        //         <td width='50%' style='border:1px solid #ccc;'>
        //             <div class='english'>
        //                 <p class='text-md'>" . ($i + 1) . ' ' . $currentMonth->format('M Y') . "</p>
        //             </div>
        //         </td>
        //         <td width='50%' style='border:1px solid #ccc;'>
        //             <div class='english'>
        //                 <p class='text-md'>AED " . number_format($profitAmount, 2) . "/-</p>
        //             </div>
        //         </td>
        //     </tr>";

        //     $profitAr .= "
        //     <tr>
        //         <td width='50%' style='border:1px solid #ccc;'>
        //             <div class='arabic'>
        //                 <p class='text-md'>" . ($i + 1) . ' ' . arabicMY($currentMonth->format('M Y')) . "</p>
        //             </div>
        //         </td>
        //         <td width='50%' style='border:1px solid #ccc;'>
        //             <div class='arabic'>
        //                 <p class='text-md'>" . number_format($profitAmount, 2) . "/- درهم إماراتي</p>
        //             </div>
        //         </td>
        //     </tr>";
        // }

        $profitData = $this->annextureB($investmentData);

        $profitEng = $profitData['profitEng'];
        $profitAr = $profitData['profitAr'];

        // dd("test");
        $annexureA = $this->buildSingleAnnexureA(
            $companyData,
            $investmentData,
            $investorData,
            1,
            $InvestorProfitPerc,
            $CompanyProfitPerc,
            // 'english'
        );

        $clauseFive = $this->clauseFive($investmentData);
        $clauseThree = $this->clauseThree($investmentData);


        // dd($investmentData->investment_date);

        $expectedProfittext_en = $investmentData->investment_tenure == 3
            ? "Expected Profit for " . $investmentData->investment_tenure . " months:"
            : ($investmentData->investment_tenure == 6
                ? "Expected Profit for " . $investmentData->investment_tenure . " months:"
                : ($investmentData->investment_tenure == 12
                    ? "Expected annual profit:"
                    : "Expected annual profit:"));
        $expectedProfittext_ar = $investmentData->investment_tenure == 3
            ? " الربح المتوقع لمدة " . $investmentData->investment_tenure . " أشهر:"
            : ($investmentData->investment_tenure == 6
                ? " الربح المتوقع لمدة " . $investmentData->investment_tenure . " أشهر:"
                : "الربح السنوي المتوقع:");


        // $guardian = " ";
        // $guardian_ar = " ";
        // if ($investorData->investor_type == 1) {
        //     $guardian_name = $investorData->investorGuardian?->guardian_name;
        //     $guardian_name_arabic = $investorData->investorGuardian?->guardian_name_arabic;
        //     $guardian_address = $investorData->investorGuardian?->guardian_address;
        //     $guardian_address_ar = $investorData->investorGuardian?->guardian_address_ar;
        //     $eid_number = $investorData->investorGuardian?->emirates_id_number;
        //     $guardian = "in his capacity as a Legal guardian of the minor beneficial
        //         owner  {$guardian_name},
        //         resident of {$guardian_address},
        //         having Investor ID no. {$eid_number}";

        //     $guardian_ar = " والوصي القانوني على المالك المستفيد القاصر هي {$guardian_name_arabic} المقيمة في {$guardian_address_ar}
        //         والذي نحمل بطاقة الهوية الإماراتية رقم <span class=\"ltr-number\">{$eid_number}</span>";
        // }
        // $investorParagraph = "{$investorData->investor_prefix} {$investorData->investor_name} resident of {$investorData->state}, {$investorData->countryOfResidence->nationality_name},
        // having Emirates ID/Investor's ID no. {$investorData->id_number} {$guardian}";
        // $investorParagraph_ar = "{$investorData->investor_prefix_arabic} {$investorData->investor_name_arabic} المقيم في {$investorData->state_arabic}, {$investorData->countryOfResidence->nationality_arabic_name} ،
        //  ويحمل هوية المستثمر رقم. <span class=\"ltr-number\">{$investorData->id_number}</span>{$guardian_ar}";

        // $investorSignText = '';
        // $investorSignText_ar = '';

        // $investorNameText = '';
        // $investorNameText_ar = '';

        // if ($investorData->investor_category == 1) {
        //     $investorParagraph = "{$investorData->investor_prefix} {$investorData->investor_name},
        //     a Company duly incorporated and existing under the laws of United Arab Emirates,
        //      having license number {$investorData->trade_license_number} and registration no. {$investorData->registration_number},";

        //     $investorParagraph_ar = "{$investorData->investor_prefix_arabic} {$investorData->investor_name_arabic},وهي شركة تأسست وقائمة بموجب قوانين دولة الإمارات العربية المتحدة،وتحمل الترخيص رقم
        //      {$investorData->trade_license_number}ورقم التسجيل  {$investorData->registration_number},";

        //     $investorSignText = "<p class='marginClass text-sm'>Authorized Signatory</p>";
        //     $investorSignText_ar = "<p class='marginClass text-sm'>المفوض بالتوقيع</p>";
        //     $investorNameText = "<p class='marginClass text-sm'>Investor :{$investorData->investor_name}</p>";
        //     $investorNameText_ar = "<p class='marginClass text-sm'>{$investorData->investor_name_arabic}: الوصي المست</p>";
        // }
        // if ($investorData->investor_category == 0) {
        //     if ($investorData->investor_type == 1) {
        //         $investorSignText = "<p class='marginClass text-sm'>Investor (Guardian):{$investorData->investorGuardian->guardian_name}</p>";
        //         $investorSignText_ar = "<p class='marginClass text-sm'>المستثمر (الوصي): {$investorData->investorGuardian->guardian_name_arabic}</p>";
        //     } else {
        //         $investorSignText = "<p class='marginClass text-sm'>Investor :{$investorData->investor_name}</p>";
        //         $investorSignText_ar = "<p class='marginClass text-sm'>المستثمر:{$investorData->investor_name_arabic} </p>";
        //     }
        // }



        $p = $this->buildInvestorParagraphData($investorData);


        $placeholders = [
            // '{mudarabah_created_long_date_eng}'  => date('j \d\a\y \o\f F Y', strtotime($invDocDetails->generated_date)),
            // '{mudarabah_created_long_date_eng}'  => date('j \d\a\y \o\f F Y', strtotime($investmentData->investment_date)),
            // '{mudarabah_created_long_date_ar}'   => arabicLongDate($invDocDetails->generated_date),
            // '{mudarabah_created_short_date_eng}' => date('d M Y', strtotime($invDocDetails->generated_date)),
            // '{mudarabah_created_short_date_ar}'  => arabicShortDate($invDocDetails->generated_date),

            '{mudarabah_created_long_date_eng}'  => date('j \d\a\y \o\f F Y', strtotime($investmentData->investment_date)),
            '{mudarabah_created_long_date_ar}'   => arabicLongDate($investmentData->investment_date),
            '{mudarabah_created_short_date_eng}' => date('d M Y', strtotime($investmentData->investment_date)),
            '{mudarabah_created_short_date_ar}'  => arabicShortDate($investmentData->investment_date),

            '{investor_name_eng}'        => $investorData->investor_name,
            '{investor_name_ar}'         => $investorData->investor_name_arabic,
            '{resident_state_eng}'       => $investorData->state,
            '{resident_state_ar}'        => $investorData->state_arabic,
            '{resident_country_eng}'     => $investorData->countryOfResidence->nationality_name,
            '{resident_country_ar}'      => $investorData->countryOfResidence->nationality_arabic_name,
            '{id_number}'                => $investorData->id_number,
            '{investor_email}'           => $investorData->investor_email,
            '{investor_mobile}'          => $investorData->investor_mobile,
            '{investor_address}'         => $investorData->investor_email,
            '{investor_id_no}'           => $investorData->id_number,
            '{investor_nationality_eng}' => $investorData->nationality->nationality_name,
            '{investor_nationality_ar}'  => $investorData->nationality->nationality_arabic_name,
            '{passport_no}'              => $investorData->passport_number,
            '{investment_date_eng}'      => date('d M Y', strtotime($investmentData->investment_date)),
            '{investment_date_ar}'       => arabicShortDate($investmentData->investment_date),
            '{invested_amount}'          => number_format($investmentData->investment_amount, 2),
            '{invested_amount_eng}' => numberToEnglishWords($investmentData->investment_amount),
            // '{invested_amount_ar}' => numberToArabicWords($investmentData->investment_amount) . ' فقط',
            '{invested_amount_ar}' => $investmentData->investment_amount_arabic,

            '{grace_period}'             => $investmentData->grace_period,
            '{mode_of_payment_eng}'      => $investorData->paymentMode->payment_mode_name,
            '{mode_of_payment_ar}'       => $investorData->paymentMode->payment_mode_arabic_name,
            '{tenure_eng}'               => $investmentData->profitInterval->profit_interval_name,
            '{tenure_ar}'                => profitInterval_ar($investmentData->profitInterval->profit_interval_name),

            '{clause_three}' => $clauseThree,
            '{clause_five}' => $clauseFive,

            '{beneficiary_name_eng}'     => $investorData->investorBanks[0]->investor_beneficiary,
            '{beneficiary_bankname_eng}' => $investorData->investorBanks[0]->bankMaster?->investor_bank_name,
            '{beneficiary_name_ar}'      => $investorData->investorBanks[0]->investor_beneficiary_arabic,
            '{beneficiary_bankname_ar}'  => $investorData->investorBanks[0]->bankMaster?->investor_bank_name_arabic,
            '{beneficiary_iban}'         => $investorData->investorBanks[0]->investor_iban,

            '{inv_profit_perc}'     => $InvestorProfitPerctext . $InvestorProfitPerc,
            '{inv_profit_perc_ar}'     => $InvestorProfitPerctext_ar . $InvestorProfitPerc,
            '{company_profit_perc}' => $CompanyProfitPerc,

            '{company_name_eng}' => $companyData->company_name,
            '{company_name_ar}'  => $companyData->company_arabic_name,
            '{company_license}'  => $companyData->trade_license_number,
            '{company_reg}'      => $companyData->registration_no,
            '{company_email}'    => $companyData->email,
            '{company_bank_eng}' => $investmentData->companyBank->bank_name,
            '{company_bank_ar}'  => $investmentData->companyBank->bank_arabic_name,
            '{company_account_no}' => $investmentData->company_bank_account_number,
            '{company_iban}'       => $investmentData->company_bank_iban,

            '{annexA}' => $annexureA,

            '{total_invested_amount}' => number_format($investmentData->investment_amount, 2),
            '{total_profit}'          => number_format($investmentData->profit_amount, 2),
            '{monthly_estimate_en}'      => ($investmentData->profit_interval_id == 1) ? '· Equivalent monthly estimate for investor: AED ' . number_format($investmentData->profit_amount_per_interval, 2) . '/-' : '',
            '{profit_month_eng}'      => $profitData['profitEng'],
            '{profit_month_ar}'       => $profitData['profitAr'],
            '{total_count_annexB}' => $profitData['totalCount'],
            '{monthly_estimate_ar}'      => ($investmentData->profit_interval_id == 1) ? '· التقدير الشهري المعادل للمستثمر' . number_format($investmentData->profit_amount_per_interval, 2) . '/- درهم إماراتي' : '',


            '{profit_text}' => $expectedProfittext_en,
            '{profit_text_ar}' => $expectedProfittext_ar,
            '{date}' => Carbon::parse($investmentData->investment_date)->format('d/m/Y'),

            '{guardian}'              => $p['guardian'],
            '{guardian_ar}'           => $p['guardian_ar'],
            '{investor_paragraph}'    => $p['investor_paragraph'],
            '{investor_paragraph_ar}' => $p['investor_paragraph_ar'],
            '{investorSignText}'      => $p['investor_sign_text'],
            '{investorSignText_ar}'   => $p['investor_sign_text_ar'],
            '{investorNametext}'      => $p['investor_name_text'],
            '{investorNametext_ar}'   => $p['investor_name_text_ar'],
        ];

        $html = str_replace(array_keys($placeholders), array_values($placeholders), $html);
        // dd($html);

        return [
            'html'       => $html,
            'letterHead' => asset('storage/' . $companyData->letter_head_path),
        ];
    }


    public function sendAddendum($docId, $companyId)
    {
        $docDetails = $this->investmentContractDocumentRepository->find($docId);

        $docTypeId     = $docDetails->investor_agreement_type_id;
        $investor   = $docDetails->investor;
        $investment   = $docDetails->investment;

        // $investor   = $this->investorRepository->find($investorId);
        // $investment = $this->investmentRepository->find($investmentId);
        $documentDetail = $this->InvAgreementRepo->findByType($docTypeId);
        $company    = Company::findOrFail($companyId);

        $prevAmount = 0;
        $allInv = Investment::where([
            'investor_id' => $docDetails->investor_id,
            'company_id' => $companyId,
        ])
            ->where('investment_date', '<=', $docDetails->investment->investment_date)
            ->where('id', '!=', $docDetails->investment_id)->activeLongTermTerminateRequested()->get();

        foreach ($allInv as $key => $inv) {
            $prevAmount += $inv->investment_amount;
        }

        // dd($docDetails);
        // dd([
        //     'doc' => $docDetails,
        //     'investment' => $investment,
        //     'investment_id' => $investmentId ?? null,
        // ]);

        $currentTotal = $prevAmount + $investment->investment_amount;
        $investmentDate       = Carbon::parse($investment->investment_date);
        $refInvestment = $docDetails->mudarabahReference?->resolveReferenceInvestment();

        $mudarabahCreatedDate = Carbon::parse(
            $refInvestment->investor_novation_applied_at ?? $refInvestment->investment_date
        );
        $html        = $documentDetail->template;
        // dd($mudarabahCreatedDate);
        // Annexture A
        $profitData = $this->profitDetailForMudarabah($investment);
        $InvestorProfitPerc = $profitData['InvestorProfitPerc'];
        $CompanyProfitPerc  = $profitData['CompanyProfitPerc'];
        $InvestorProfitPerctext = $profitData['InvestorProfitPerctext'];
        $InvestorProfitPerctext_ar = $profitData['InvestorProfitPerctext_ar'];
        // $InvestorProfitPerc = $investment->profit_perc * 100 / 50;
        // // $CompanyProfitPerc  = 100 - $InvestorProfitPerc;
        // $CompanyProfitPerc  = (100 / 12 * $investment->investment_tenure) - $InvestorProfitPerc;
        $annexureA = $this->buildSingleAnnexureA(
            $company,
            $investment,
            $investor,
            1,
            $InvestorProfitPerc,
            $CompanyProfitPerc,
            // 'english'
        );
        // dd($annexureA);
        // Annexture B
        $profitData = $this->annextureB($investment);
        // dd($profitData);

        // $expectedProfittext_en = $investment->investment_tenure == 3
        //     ? "Expected Profit for " . $investment->investment_tenure . " months:"
        //     : ($investment->investment_tenure == 6
        //         ? "Expected Profit for " . $investment->investment_tenure . " months:"
        //         : ($investment->investment_tenure == 12
        //             ? "Expected annual profit:"
        //             : "Expected annual profit:"));
        // $expectedProfittext_ar = $investment->investment_tenure == 3
        //     ? " الربح المتوقع لمدة " . $investment->investment_tenure . " أشهر:"
        //     : ($investment->investment_tenure == 6
        //         ? " الربح المتوقع لمدة " . $investment->investment_tenure . " أشهر:"
        //         : "الربح السنوي المتوقع:");


        $p = $this->buildInvestorParagraphData($investor);
        // dd($p);
        $monthly_estimate_en = ($investment->profit_interval_id == 1) ? '· Equivalent monthly estimate for investor: AED ' . number_format($investment->profit_amount_per_interval, 2) . '/-' : '';

        $monthly_estimate_ar   = ($investment->profit_interval_id == 1) ? '· التقدير الشهري المعادل للمستثمر' . number_format($investment->profit_amount_per_interval, 2) . '/- درهم إماراتي' : '';
        $vars = [
            '{investment_date}'        => Carbon::parse($investment->investment_date)->format('d/m/Y'),
            '{investment_long_date_eng}'        => $investmentDate->format('jS \d\a\y \o\f F Y'),
            // '{mudarabah_created_long_date_eng}' => $mudarabahCreatedDate->format('jS \d\a\y \o\f F Y'),
            '{mudarabah_created_long_date_eng}'        => $mudarabahCreatedDate->format('jS \d\a\y \o\f F Y'),

            '{investment_long_date_ar}'         => arabicLongDate($investmentDate),
            '{mudarabah_created_long_date_ar}'  => arabicLongDate($mudarabahCreatedDate),

            '{company_name_eng}'  => $company->company_name,
            '{company_name_ar}'   => $company->company_arabic_name,
            '{company_license}'   => $company->trade_license_number,
            '{company_reg}'       => $company->registration_no,

            '{investor_name_eng}' => $investor->investor_name,
            '{investor_name_ar}'  => $investor->investor_name_arabic,
            '{resident_state_eng}'       => $investor->state,
            '{resident_state_ar}'        => $investor->state_arabic,
            '{resident_country_eng}'     => $investor->countryOfResidence?->nationality_name,
            '{resident_country_ar}'      => $investor->countryOfResidence?->nationality_arabic_name,
            '{id_number}'         => $investor->id_number,


            '{tot_prev_invested_amount}'     => number_format($prevAmount, 2),
            '{tot_prev_invested_amount_eng}' => numberToEnglishWords($prevAmount),
            '{tot_prev_invested_amount_ar}'  => numberToArabicWords($prevAmount),

            '{current_invested_amount}'     => number_format($investment->investment_amount, 2),
            '{current_invested_amount_eng}' => numberToEnglishWords($investment->investment_amount),
            '{current_invested_amount_ar}'  => numberToArabicWords($investment->investment_amount),

            '{new_total_investment_amount}'     => number_format($currentTotal, 2),
            '{new_total_investment_amount_eng}' => numberToEnglishWords($currentTotal),
            '{new_total_investment_amount_ar}'  => numberToArabicWords($currentTotal),

            '{annexA}' => $this->buildAnnexureARows($docDetails->investor_id, $companyId, $mudarabahCreatedDate, $docId),
            '{date}' =>  Carbon::parse($investment->investment_date)->format('d/m/Y'),

            '{annexA1}' => $annexureA,


            '{total_invested_amount}' => number_format($investment->investment_amount, 2),
            '{total_profit}'          => number_format($investment->profit_amount, 2),
            '{monthly_estimate}'      => $investment->profit_amount_per_interval,
            '{profit_month_eng}'      => $profitData['profitEng'],
            '{profit_month_ar}'       => $profitData['profitAr'],
            '{total_count_annexB}' => $profitData['totalCount'],

            '{profit_text}' => $InvestorProfitPerctext,
            '{profit_text_ar}' => $InvestorProfitPerctext_ar,

            // profit
            '{inv_profit_perc}' => $InvestorProfitPerc,
            '{company_profit_perc}' => $CompanyProfitPerc,

            '{guardian}'              => $p['guardian'],
            '{guardian_ar}'           => $p['guardian_ar'],
            '{investor_paragraph}'    => $p['investor_paragraph'],
            '{investor_paragraph_ar}' => $p['investor_paragraph_ar'],
            '{investorSignText}'      => $p['investor_sign_text'],
            '{investorSignText_ar}'   => $p['investor_sign_text_ar'],
            '{investorNametext}'      => $p['investor_name_text'],
            '{investorNametext_ar}'   => $p['investor_name_text_ar'],


            '{monthly_estimate_en}'      => $monthly_estimate_en,
            '{monthly_estimate_ar}'      => $monthly_estimate_ar,
        ];



        $html = str_replace(array_keys($vars), array_values($vars), $html);

        return [
            'html'       => $html,
            'letterHead' => asset('storage/' . $company->letter_head_path),
        ];
        // return view('documents.addendum', compact('html', 'annexureRows'));
    }

    private function buildAnnexureARows(int $investorId, int $companyId, $mudarabahCreatedDate, $docId): string
    {
        $rows = $this->ledgerRows($investorId, $companyId, $mudarabahCreatedDate, $docId);

        // ── Now build HTML from all collected rows ────────────────────────────
        $html = '';

        foreach ($rows as $row) {
            $isTotal    = $row['type'] === 'total';
            $isWithdraw = $row['type'] === 'withdrawal';

            $rowStyle   = $isTotal    ? 'background:#f0f0f0; font-weight:bold;' : '';
            $amtStyle   = $isWithdraw ? 'color:#C0392B;' : '';
            $serial     = $row['serial'] ?? '';

            // | {$row['doc_date']}

            $html .= "
                <tr style='{$rowStyle}'>
                    <td width='50%' style='border:1px solid #ccc;'>
                        <div class='english'>
                            <p class='text-sm'>
                                {$serial} | {$row['particulars_eng']} | <span style='{$amtStyle}'>{$row['amount']}</span> | {$row['received_on']}
                            </p>
                        </div>
                    </td>
                    <td width='50%' style='border:1px solid #ccc;'>
                        <div class='arabic'>
                            <p class='text-sm' dir='rtl'>
                                {$serial} | {$row['particulars_ar']} | <span style='{$amtStyle}'>{$row['amount']}</span> | {$row['received_on']}
                            </p>
                        </div>
                    </td>
                </tr>";
        }

        return $html;
    }


    public function sendNovation($docId, $companyId)
    {
        $docDetails = $this->investmentContractDocumentRepository->find($docId);

        $docTypeId     = $docDetails->investor_agreement_type_id;
        $investor   = $docDetails->investor;
        // $investments = Investment::where(['investor_id' => $docDetails->investor_id, 'company_id' => $companyId])
        //     ->orderBy('investment_date')
        //     ->get();

        $raw = $docDetails->applied_investments;

        $investmentIds = is_array($raw)
            ? $raw
            : array_filter(array_map('intval', preg_split('/[^\d]+/', (string) $raw)));

        $investments = $this->investmentRepository->getAllByConditionAndIds(
            [
                'investor_id'       => $docDetails->investor_id,
                'investment_status' => 1,
                'company_id' => $companyId,
            ],
            $investmentIds, // e.g. [12, 15, 18]
        );

        $totalInvested  = $investments->sum('total_invested_amount');

        // $investor   = $this->investorRepository->find($investorId);
        // $investment = $this->investmentRepository->find($investmentId);
        $documentDetail = $this->InvAgreementRepo->findByType($docTypeId);
        $company    = Company::findOrFail($companyId);

        $html        = $documentDetail->template;

        // $investmentDate       = Carbon::parse($investment->investment_date);
        $novationCreated       = Carbon::parse($docDetails->generated_date);
        $guardian_name = $investor->investorGuardian?->guardian_name ?? " ";


        $vars = [
            '{novation_created_date}' => $novationCreated->format('d/m/Y'),
            '{novation_created_date_long}' => $novationCreated->format('jS \d\a\y \o\f F Y'),

            '{company_name}'  => $company->company_name,
            '{company_licence_no}'   => $company->trade_license_number,
            '{company_reg_no}'       => $company->registration_no,

            '{investor_name}' => $investor->investor_name,
            '{investor_id_no}'         => $investor->id_number,

            '{total_invested_amount}'     => number_format($totalInvested, 2),
            '{total_invested_eng}' => numberToEnglishWords($totalInvested),
            '{date}' =>  Carbon::parse($novationCreated)->format('d/m/Y'),

            '{guardian}' => $guardian_name

        ];



        $html = str_replace(array_keys($vars), array_values($vars), $html);


        return [
            'html'       => $html,
            'letterHead' => asset('storage/' . $company->letter_head_path),
        ];
    }

    public function sendPartWithdrawal($docId, $companyId)
    {
        // dd("test");
        $docDetails = $this->investmentContractDocumentRepository->find($docId);

        $docTypeId     = $docDetails->investor_agreement_type_id;
        $investor   = $docDetails->investor;
        $investments = Investment::where(['investor_id' => $docDetails->investor_id, 'company_id' => $companyId])
            ->orderBy('investment_date')
            ->get();


        $ledger = $this->ledgerRepository->getfirstbyCond(['investment_contract_document_id' => $docId]);
        // dd($ledger);



        // $investor   = $this->investorRepository->find($investorId);
        // $investment = $this->investmentRepository->find($investmentId);
        $documentDetail = $this->InvAgreementRepo->findByType($docTypeId);
        $company    = Company::findOrFail($companyId);

        $html        = $documentDetail->template;

        // dd($html);

        // $investmentDate       = Carbon::parse($investment->investment_date);
        $withdrwalCreated       = Carbon::parse($docDetails->generated_date);
        $refInvestment = $docDetails->mudarabahReference?->resolveReferenceInvestment();

        $mudarabahCreatedDate = Carbon::parse(
            $refInvestment->investor_novation_applied_at ?? $refInvestment->investment_date
        );
        // $mudarabahCreatedDate       = Carbon::parse($invDocDetails->mudarabahReference?->resolveReferenceInvestment()->generated_date ?? $invDocDetails->mudarabahReference?->resolveReferenceInvestment()->created_at);
        // dd("test");

        $vars = [
            '{doc_created_date}' => $withdrwalCreated->format('d/m/Y'),

            '{mudarabah_created_date}' => $mudarabahCreatedDate->format('jS F Y'),
            '{mudarabah_created_date_ar}'  => arabicShortDate($mudarabahCreatedDate),

            '{investor_name_eng}'  => $investor->investor_name,
            '{investor_name_ar}'  => $investor->investor_name_arabic,
            '{investor_id}'  => $investor->id_number,

            '{withdrawal_amount}' => number_format($ledger->transaction_amount, 2),
            '{withdrawal_amount_eng}' => numberToEnglishWords($ledger->transaction_amount) . ' Only',
            '{withdrawal_amount_ar}' => numberToArabicWords($ledger->transaction_amount),

            '{company_name_eng}'  => $company->company_name,
            '{company_name_ar}'  => $company->company_name_arabic,
            '{company_licence_no}'   => $company->trade_license_number,
            '{company_reg_no}'       => $company->registration_no,

            '{investor_name}' => $investor->investor_name,
            '{investor_id_no}' => $investor->id_number,

            '{html_eng}' => $this->ledgerPartialWithdrawal($docDetails->investor_id, $companyId, $mudarabahCreatedDate, $docId)['html_eng'],
            '{html_ar}' => $this->ledgerPartialWithdrawal($docDetails->investor_id, $companyId, $mudarabahCreatedDate, $docId)['html_ar'],
            '{date}' =>  Carbon::parse($ledger->withdrawal_date)->format('d/m/Y')
        ];
        // dd($vars);

        $html = str_replace(array_keys($vars), array_values($vars), $html);
        // dd('test');

        return [
            'html'       => $html,
            'letterHead' => asset('storage/' . $company->letter_head_path),
        ];
    }

    public function ledgerPartialWithdrawal(int $investorId, int $companyId, $mudarabahCreatedDate, $docId)
    {
        // dd("test");
        // 1 | الاستثمار الأصلي | __________ | ______ | ______<br>
        //                                 2 | سحب جزئي | ___________ | ______ | ______<br>
        //                                 3 | استثمار إضافي | __________ | ______ | ______<br>
        //                                 4 | استثمار إضافي | __________ | ______ | ______<br>
        //                                 5 | إجمالي رأس المال المعدّل | ___________ | ______ | ______


        // 1 | Original Investment | __________ | ______ | ______<br>
        //                                 2 | Partial Withdrawal | ___________ | ______ | ______<br>
        //                                 3 | Additional Investment | __________ | ______ | ______<br>
        //                                 4 | Additional Investment | __________ | ______ | ______<br>
        //                                 5 | Total Revised Capital | ___________ | ______ | ______

        $rows = $this->ledgerRows($investorId, $companyId, $mudarabahCreatedDate, $docId);
        // dd($rows);

        // ── Now build HTML from all collected rows ────────────────────────────
        $html = '';
        $htmlAr = '';

        foreach ($rows as $row) {
            $isTotal    = $row['type'] === 'total';
            $isWithdraw = $row['type'] === 'withdrawal';

            $rowStyle   = $isTotal    ? 'background:#f0f0f0; font-weight:bold;' : '';
            $amtStyle   = $isWithdraw ? 'color:#C0392B;' : '';
            $serial     = $row['serial'] ?? '';

            $html .= "
                    {$serial} | {$row['particulars_eng']} | <span style='{$amtStyle}'>{$row['amount']}</span> | {$row['received_on']} | {$row['doc_date']}
                    <br>";
            $htmlAr .= "
                    {$serial} | {$row['particulars_ar']} | <span style='{$amtStyle}'>{$row['amount']}</span> | {$row['received_on']} | {$row['doc_date']}
                    <br>";
        }

        return [
            'html_eng' => $html,
            'html_ar' => $htmlAr
        ];
    }

    /*******************  old on 02/11/2026 by Rasmiya ****************/
    // public function ledgerRows($investorId, $companyId, $mudarabahCreatedDate, $docId)
    // {
    //     // dd("test");
    //     $rows   = [];
    //     $serial = 1;
    //     $last_invDate = date('d/m/Y');

    //     $ledger = $this->ledgerRepository->getfirstbyCond(['investor_id' => $investorId, 'company_id' => $companyId]);
    //     // dd($ledger);

    //     // $investments = Investment::where(['investor_id' => $investorId, 'company_id' => $companyId, 'investment_term_type' => 1])
    //     //     // ->orderBy('investment_date')
    //     //     ->get();

    //     // foreach ($investments as $key => $inv) {

    //     //     $rows[] = [
    //     //         'serial'          => $serial++,
    //     //         'particulars_eng' => $key == 0 ? 'Original Investment' : 'Additional Investment',
    //     //         'particulars_ar'  => $key == 0 ? 'الاستثمار الأصلي'    : 'استثمار إضافي',
    //     //         'amount'          => number_format($inv->total_invested_amount, 2),
    //     //         'received_on'     => $key == 0 ? Carbon::parse($mudarabahCreatedDate)->format('d/m/Y') : Carbon::parse($inv->investment_date)->format('d/m/Y'),
    //     //         'doc_date'        => Carbon::parse($mudarabahCreatedDate)->format('d/m/Y'),
    //     //         'type'            => 'investment',
    //     //     ];

    //     //     $last_invDate = Carbon::parse($inv->investment_date)->format('d/m/Y');


    //     //     // foreach (PartialWithdrawal::where('investment_id', $inv->id)->orderBy('withdrawal_date')->get() as $wd) {
    //     //     //     $rows[] = [
    //     //     //         'serial'          => $serial++,
    //     //     //         'particulars_eng' => 'Partial Withdrawal',
    //     //     //         'particulars_ar'  => 'سحب جزئي',
    //     //     //         'amount'          => '(' . number_format($wd->amount, 2) . ')',
    //     //     //         'received_on'     => Carbon::parse($wd->withdrawal_date)->format('d/m/Y'),
    //     //     //         'doc_date'        => Carbon::parse($wd->document_date ?? $wd->withdrawal_date)->format('d/m/Y'),
    //     //     //         'type'            => 'withdrawal',
    //     //     //     ];
    //     //     // }
    //     // }

    //     $document = InvestmentContractDocuments::with('investment')->where('investor_id', $investorId)
    //         ->where('company_id', $companyId)
    //         ->findOrFail($docId);


    //     $currentInvestment = $document->investment;
    //     // dd($document);
    //     // If generating the novated Mudarabah itself, use that document.
    //     // Otherwise, use the document's referenced Mudarabah.
    //     $reference = (int) $document->investor_agreement_type_id === 1
    //         ? $document
    //         : $document->mudarabahReference;

    //     $appliedIds = $reference?->applied_investments ?? [];

    //     if (is_string($appliedIds)) {
    //         $appliedIds = json_decode($appliedIds, true, 512, JSON_THROW_ON_ERROR);
    //     }

    //     $appliedIds = array_values(array_unique(array_map(
    //         'intval',
    //         $appliedIds
    //     )));

    //     $isNovatedMudarabah = $reference
    //         && (int) $reference->investment_id === 0
    //         && !empty($appliedIds);

    //     $investments = Investment::where([
    //         'investor_id' => $investorId,
    //         'company_id' => $companyId,
    //     ])
    //         ->activeLongTerm();
    //     if ($document->investor_agreement_type_id === 2) {
    //         $investments->whereDate('investment_date', '<=', $currentInvestment->investment_date); //if addendum then only show investments before the addendum investment date
    //     }
    //     if ($document->investor_agreement_type_id === 3) {
    //         $investments->whereDate('investment_date', '<=', $document->generated_date); // if partial withdrawal then only show investments before the withdrawal date
    //     }
    //     $investments = $investments->orderBy('investment_date')
    //         ->orderBy('id')
    //         ->get();

    //     $documentDate = Carbon::parse($mudarabahCreatedDate)->format('d/m/Y');
    //     $last_invDate = $documentDate;

    //     if ($isNovatedMudarabah) {
    //         // $mudarabahCreatedDate must be the actual novation effective date.
    //         $originalInvestments = $investments->whereIn('id', $appliedIds);
    //         // dd($originalInvestments);
    //         if ($originalInvestments->count() !== count($appliedIds)) {
    //             throw new \RuntimeException(
    //                 'Some investments listed in the novation could not be found.'
    //             );
    //         }

    //         $rows[] = [
    //             'serial' => $serial++,
    //             'particulars_eng' => 'Original Investment',
    //             'particulars_ar' => 'الاستثمار الأصلي',
    //             'amount' => number_format(
    //                 $originalInvestments->sum('total_invested_amount'),
    //                 2
    //             ),
    //             'received_on' => $documentDate,
    //             'doc_date' => $documentDate,
    //             'type' => 'investment',
    //         ];
    //     } else {
    //         foreach ($investments as $key => $inv) {
    //             $investmentDate = Carbon::parse($inv->investment_date)
    //                 ->format('d/m/Y');

    //             $rows[] = [
    //                 'serial' => $serial++,
    //                 'particulars_eng' => $key === 0 ? 'Original Investment' : 'Additional Investment',
    //                 'particulars_ar' => $key === 0 ? 'الاستثمار الأصلي' : 'استثمار إضافي',
    //                 'amount' => number_format($inv->total_invested_amount, 2),
    //                 'received_on' => $key === 0 ? $documentDate : $investmentDate,
    //                 'doc_date' => $documentDate,
    //                 'type' => 'investment',
    //             ];

    //             $last_invDate = $investmentDate;
    //         }

    //         // $additionalInvestments = $investments->whereNotIn('id', $appliedIds);
    //         // // dd($additionalInvestments);
    //         // foreach ($additionalInvestments as $inv) {
    //         //     $investmentDate = Carbon::parse($inv->investment_date)
    //         //         ->format('d/m/Y');

    //         //     // if ($inv->investment_date <= $document->investment->investment_date) {
    //         //     $rows[] = [
    //         //         'serial' => $serial++,
    //         //         'particulars_eng' => 'Additional Investment',
    //         //         'particulars_ar' => 'استثمار إضافي',
    //         //         'amount' => number_format($inv->total_invested_amount, 2),
    //         //         'received_on' => $investmentDate,
    //         //         'doc_date' => $documentDate,
    //         //         'type' => 'investment',
    //         //     ];

    //         //     $last_invDate = $investmentDate;
    //         //     // }
    //         // }
    //     }

    //     $partial_ledger = $this->ledgerRepository->findByDocId($docId);
    //     // dd
    //     $ledger_id = $partial_ledger->id;

    //     $withdrawalQuery = InvestorLedger::where([
    //         'investor_id' => $investorId,
    //         'company_id' => $companyId,
    //         'investor_transaction_type_id' => 3,

    //     ])
    //         ->where('id', '<=', $ledger_id)
    //         ->orderBy('withdrawal_date');

    //     if ($isNovatedMudarabah) {
    //         // dd($mudarabahCreatedDate);
    //         // Must contain the actual novation effective date.
    //         $novationDate = Carbon::parse($mudarabahCreatedDate)->toDateString();

    //         $withdrawalQuery->whereDate('withdrawal_date', '>=', $novationDate);
    //     }

    //     $withdrawals = $withdrawalQuery
    //         ->orderBy('withdrawal_date')
    //         ->orderBy('id')
    //         ->get();

    //     foreach ($withdrawals as $wd) {
    //         $rows[] = [
    //             'serial'          => $serial++,
    //             'particulars_eng' => 'Partial Withdrawal',
    //             'particulars_ar'  => 'سحب جزئي',
    //             'amount'          => number_format($wd->transaction_amount, 2),
    //             'received_on'     => Carbon::parse($wd->withdrawal_date)->format('d/m/Y'),
    //             'doc_date'        => Carbon::parse($wd->document_date ?? $wd->withdrawal_date)->format('d/m/Y'),
    //             'type'            => 'Partial withdrawal',
    //         ];
    //     }


    //     usort($rows, function ($a, $b) {
    //         return Carbon::createFromFormat('d/m/Y', $a['received_on'])->startOfDay()
    //             ->getTimestamp()
    //             <=> Carbon::createFromFormat('d/m/Y', $b['received_on'])->startOfDay()
    //             ->getTimestamp();
    //     });

    //     foreach ($rows as $index => &$row) {
    //         $row['serial'] = $index + 1;
    //     }
    //     unset($row);

    //     // Use the latest row date for the total row.
    //     if (!empty($rows)) {
    //         $last_invDate = $rows[count($rows) - 1]['received_on'];
    //     }


    //     // Total row
    //     // $totalInvested  = Investment::where('investor_id', $investorId)->where('company_id', $companyId)->where('investment_term_type', 1)->sum('total_invested_amount');
    //     // $totalWithdrawn = PartialWithdrawalBifurcation::whereIn(
    //     //     'investment_id',
    //     //     Investment::where('investor_id', $investorId)->where('company_id', $companyId)->where('investment_term_type', 1)->pluck('id')
    //     // )->where('ledger_id', $ledger_id)->sum('withdrawal_amount');

    //     $investmentIds = $investments->pluck('id');
    //     $totalWithdrawn = PartialWithdrawalBifurcation::whereIn(
    //         'investment_id',
    //         $investmentIds
    //     )
    //         ->whereIn('ledger_id', $withdrawals->pluck('id'))
    //         ->sum('withdrawal_amount');


    //     $totalInvested = $investments->sum('total_invested_amount');

    //     $totalRevisedCapital = $totalInvested - $totalWithdrawn;
    //     // $totalWithdrawn = 0;

    //     $rows[] = [
    //         'serial'          => null,
    //         'particulars_eng' => 'Total Revised Capital',
    //         'particulars_ar'  => 'إجمالي رأس المال المعدّل',
    //         'amount'          => number_format($totalRevisedCapital, 2),
    //         'received_on'     => $last_invDate,
    //         'doc_date'        => Carbon::parse($mudarabahCreatedDate)->format('d/m/Y'),
    //         'type'            => 'total',
    //     ];

    //     return $rows;
    // }
    /*******************  old on 02/11/2026 by Rasmiya ****************/


    public function ledgerRows($investorId, $companyId, $mudarabahCreatedDate, $docId)
    {
        $rows   = [];
        $serial = 1;

        $document = InvestmentContractDocuments::with('investment')
            ->where('investor_id', $investorId)
            ->where('company_id', $companyId)
            ->findOrFail($docId);

        $docTypeId         = (int) $document->investor_agreement_type_id;
        $currentInvestment = $document->investment;

        // If generating the novated Mudarabah itself, use that document.
        // Otherwise, use the document's referenced Mudarabah.
        $reference = $docTypeId === 1
            ? $document
            : $document->mudarabahReference;

        $appliedIds = $reference?->applied_investments ?? [];

        if (is_string($appliedIds)) {
            $appliedIds = json_decode($appliedIds, true, 512, JSON_THROW_ON_ERROR);
        }

        $appliedIds = array_values(array_unique(array_map('intval', (array) $appliedIds)));

        $isNovatedMudarabah = $reference
            && (int) $reference->investment_id === 0
            && !empty($appliedIds);

        $investments = Investment::where([
            'investor_id' => $investorId,
            'company_id'  => $companyId,
        ])->activeLongTerm();

        if ($docTypeId === 2) {
            // Addendum: only investments up to the addendum's investment date
            $investments->whereDate('investment_date', '<=', $currentInvestment->investment_date);
        }
        if ($docTypeId === 3) {
            // Partial withdrawal: only investments up to the withdrawal date
            $investments->whereDate('investment_date', '<=', $document->generated_date);
        }

        $investments = $investments->orderBy('investment_date')
            ->orderBy('id')
            ->get();

        // $mudarabahCreatedDate must be the actual novation effective date for novated mudarabahs.
        $documentDate = Carbon::parse($mudarabahCreatedDate)->format('d/m/Y');
        $last_invDate = $documentDate;

        if ($isNovatedMudarabah) {
            $novationDate = Carbon::parse($mudarabahCreatedDate)->startOfDay();

            // Keep only:
            //  (a) investments rolled into the novation
            //  (b) investments made on/after the novation date (post-novation addendums)
            // Anything older that is not part of the novation (e.g. investments 80, 81, 82) is dropped.
            $investments = $investments->filter(function ($inv) use ($appliedIds, $novationDate, $docTypeId) {
                if (in_array((int) $inv->id, $appliedIds, true)) {
                    return true;
                }

                // The novated mudarabah document itself lists only the rolled-in investments.
                if ($docTypeId === 1) {
                    return false;
                }

                return Carbon::parse($inv->investment_date)->startOfDay()->gte($novationDate);
            })->values();

            $originalInvestments = $investments->whereIn('id', $appliedIds);

            if ($originalInvestments->count() !== count($appliedIds)) {
                throw new \RuntimeException(
                    'Some investments listed in the novation could not be found.'
                );
            }

            $rows[] = [
                'serial'          => $serial++,
                'particulars_eng' => 'Original Investment',
                'particulars_ar'  => 'الاستثمار الأصلي',
                'amount'          => number_format($originalInvestments->sum('total_invested_amount'), 2),
                'received_on'     => $documentDate,
                'doc_date'        => $documentDate,
                'type'            => 'investment',
            ];

            // Post-novation additions only (already limited by the filter above)
            foreach ($investments->whereNotIn('id', $appliedIds) as $inv) {
                $investmentDate = Carbon::parse($inv->investment_date)->format('d/m/Y');

                $rows[] = [
                    'serial'          => $serial++,
                    'particulars_eng' => 'Additional Investment',
                    'particulars_ar'  => 'استثمار إضافي',
                    'amount'          => number_format($inv->total_invested_amount, 2),
                    'received_on'     => $investmentDate,
                    'doc_date'        => $documentDate,
                    'type'            => 'investment',
                ];

                $last_invDate = $investmentDate;
            }
        } else {
            foreach ($investments as $key => $inv) {
                $investmentDate = Carbon::parse($inv->investment_date)->format('d/m/Y');

                $rows[] = [
                    'serial'          => $serial++,
                    'particulars_eng' => $key === 0 ? 'Original Investment' : 'Additional Investment',
                    'particulars_ar'  => $key === 0 ? 'الاستثمار الأصلي' : 'استثمار إضافي',
                    'amount'          => number_format($inv->total_invested_amount, 2),
                    'received_on'     => $key === 0 ? $documentDate : $investmentDate,
                    'doc_date'        => $documentDate,
                    'type'            => 'investment',
                ];

                $last_invDate = $investmentDate;
            }
        }

        // ── Withdrawals ──────────────────────────────────────────────────────────
        $partial_ledger = $this->ledgerRepository->findByDocId($docId);
        $ledger_id      = $partial_ledger->id;

        $withdrawalQuery = InvestorLedger::where([
            'investor_id'                  => $investorId,
            'company_id'                   => $companyId,
            'investor_transaction_type_id' => 3,
        ])->where('id', '<=', $ledger_id);

        if ($isNovatedMudarabah) {
            // Only withdrawals on/after the actual novation effective date.
            $withdrawalQuery->whereDate('withdrawal_date', '>=', $novationDate->toDateString());
        }

        $withdrawals = $withdrawalQuery
            ->orderBy('withdrawal_date')
            ->orderBy('id')
            ->get();

        foreach ($withdrawals as $wd) {
            $rows[] = [
                'serial'          => $serial++,
                'particulars_eng' => 'Partial Withdrawal',
                'particulars_ar'  => 'سحب جزئي',
                'amount'          => number_format($wd->transaction_amount, 2),
                'received_on'     => Carbon::parse($wd->withdrawal_date)->format('d/m/Y'),
                'doc_date'        => Carbon::parse($wd->document_date ?? $wd->withdrawal_date)->format('d/m/Y'),
                'type'            => 'withdrawal', // must match the 'withdrawal' check in the HTML builders
            ];
        }

        // ── Sort by date and renumber ────────────────────────────────────────────
        usort($rows, function ($a, $b) {
            return Carbon::createFromFormat('d/m/Y', $a['received_on'])->startOfDay()->getTimestamp()
                <=> Carbon::createFromFormat('d/m/Y', $b['received_on'])->startOfDay()->getTimestamp();
        });

        foreach ($rows as $index => &$row) {
            $row['serial'] = $index + 1;
        }
        unset($row);

        // Use the latest row date for the total row.
        if (!empty($rows)) {
            $last_invDate = $rows[count($rows) - 1]['received_on'];
        }

        // ── Total row ────────────────────────────────────────────────────────────
        // $investments is already filtered, so the total matches the rows shown.
        $totalWithdrawn = PartialWithdrawalBifurcation::whereIn('investment_id', $investments->pluck('id'))
            ->whereIn('ledger_id', $withdrawals->pluck('id'))
            ->sum('withdrawal_amount');

        $totalInvested       = $investments->sum('total_invested_amount');
        $totalRevisedCapital = $totalInvested - $totalWithdrawn;

        $rows[] = [
            'serial'          => null,
            'particulars_eng' => 'Total Revised Capital',
            'particulars_ar'  => 'إجمالي رأس المال المعدّل',
            'amount'          => number_format($totalRevisedCapital, 2),
            'received_on'     => $last_invDate,
            'doc_date'        => $documentDate,
            'type'            => 'total',
        ];

        return $rows;
    }


    public function sendTermination($docId, $companyId)
    {
        // dd("test");
        $docDetails = $this->investmentContractDocumentRepository->find($docId);

        // dd($docDetails);

        $docTypeId     = $docDetails->investor_agreement_type_id;
        $investor   = $docDetails->investor;
        // dd($investor);
        $investments = Investment::where(['investor_id' => $docDetails->investor_id, 'company_id' => $companyId])
            ->orderBy('investment_date')
            ->get();
        // dd($investments);
        // dd(json_decode($docDetails->applied_investments));
        $appliedInvestments = json_decode($docDetails->applied_investments, true);
        $appliedInvestmentIds = is_array($appliedInvestments)
            ? $appliedInvestments
            : [$appliedInvestments];
        $investment = $this->investmentRepository->find($appliedInvestmentIds[0]);
        // dd($investment);

        $invDocDetails = $this->investmentContractDocumentRepository->find($docId);
        // dd($invDocDetails);

        $ledger = $this->ledgerRepository->getfirstbyCond(['investment_contract_document_id' => $docId]);
        // dd($ledger);

        $total_amount = ($ledger->transaction_amount ?? 0) + ($ledger->withdrawal_month_profit ?? 0);



        // $investor   = $this->investorRepository->find($investorId);
        // $investment = $this->investmentRepository->find($investmentId);
        $documentDetail = $this->InvAgreementRepo->findByType($docTypeId);
        $company    = Company::findOrFail($companyId);
        // dd($company);

        $html        = $documentDetail->template;

        // dd($html);

        $day = Carbon::parse($docDetails->created_at);
        $termination_requested_date = carbon::parse($ledger->requested_date);
        // $termination_requested_date = carbon::parse($ledger->termination_requested_date);


        // $investmentDate       = Carbon::parse($investment->investment_date);
        $withdrwalCreated       = Carbon::parse($docDetails->generated_date);
        if ($investment->investment_term_type == 2) {
            $mudarabahCreatedDate = Carbon::parse($investment->investment_date);
        } else {
            $mudarabahCreatedDate       = Carbon::parse($invDocDetails->mudarabahReference?->resolveReferenceInvestment()->generated_date ?? $invDocDetails->mudarabahReference?->resolveReferenceInvestment()->created_at);
        }
        // dd($mudarabahCreatedDate);


        // Build the underlined, "date1, date2 and date3" addendum dates string
        if ($investment && $investment->investment_term_type == 2) {
            $addendumDates = '';
        } else {
            $addendumDates = $this->joinWithAnd(
                $investments->map(fn($inv) => '<span class="underline-date">'
                    . Carbon::parse($inv->investment_date)->format('jS F Y')
                    . '</span>')->toArray()
            );
        }

        $addendumText = '';
        $clause2text = '';

        if ($investment->investment_term_type != 2) {
            $addendumText = ' and Additional capital contribution document(s)
        ("Addendum(s)") dated '
                . $addendumDates .
                ' (Collectively referred to as the "Investment Documents").';
        }
        if ($investment->investment_term_type != 2) {
            $clause2text = 'The Original Agreement and all related addendums or additional capital contribution documents shall stand terminated by performance and mutual settlement.';
        } else {
            $clause2text = 'The Original Agreement shall stand terminated by performance and mutual settlement.';
        }
        $vars = [

            '{settlement_day}'   => $withdrwalCreated->format('d'),      // e.g. 15
            '{settlement_month}' => $withdrwalCreated->format('F'),      // e.g. July
            '{settlement_year}'  => $withdrwalCreated->format('Y'),       // e.g. 2026


            '{doc_created_date}' => $withdrwalCreated->format('d/m/Y'),

            '{mudarabah_created_date}' => $mudarabahCreatedDate->format('jS F Y'),
            '{mudarabah_created_date_ar}'  => arabicShortDate($mudarabahCreatedDate),

            '{investor_name_eng}'  => $investor->investor_name,
            '{investor_name_ar}'  => $investor->investor_name_arabic,
            '{investor_id}'  => $investor->id_number,

            // '{withdrawal_amount}' => number_format($ledger->transaction_amount, 2),
            // '{withdrawal_amount_eng}' => numberToEnglishWords($ledger->transaction_amount) . ' Only',
            // '{withdrawal_amount_ar}' => numberToArabicWords($ledger->transaction_amount),

            '{company_name_eng}'  => $company->company_name,
            // '{company_name_ar}'  => $company->company_name_arabic,
            '{company_licence_no}'   => $company->trade_license_number,
            '{company_reg_no}'       => $company->registration_no,

            '{investor_name}' => $investor->investor_name,
            '{investor_id_no}' => $investor->id_number,

            '{termination_requested_date}' => $termination_requested_date->format('d-m-Y'),

            '{addendum_dates}'    => $addendumDates,
            '{addendum_text}' => $addendumText,
            '{capital}'      => formatAmount($ledger->transaction_amount ?? 0),
            '{profit}'       => formatAmount($ledger->withdrawal_month_profit ?? 0),
            '{total_amount}' => formatAmount($total_amount),

            '{date}' =>  Carbon::parse($ledger->withdrawal_date)->format('d/m/Y'),
            '{claude2text}' => $clause2text

            // '{html_eng}' => $this->ledgerPartialWithdrawal($docDetails->investor_id, $companyId, $mudarabahCreatedDate, $docId)['html_eng'],
            // '{html_ar}' => $this->ledgerPartialWithdrawal($docDetails->investor_id, $companyId, $mudarabahCreatedDate, $docId)['html_ar']

        ];
        // dd($vars);

        $html = str_replace(array_keys($vars), array_values($vars), $html);
        // dd($html);

        return [
            'html'       => $html,
            'letterHead' => asset('storage/' . $company->letter_head_path),
            'investments'      => $investments,
        ];
    }

    private function joinWithAnd(array $items, bool $arabic = false): string
    {
        if (empty($items)) {
            return '____________________';
        }

        if (count($items) === 1) {
            return $items[0];
        }

        $last = array_pop($items);
        $andWord = $arabic ? 'و' : 'and';

        return implode(', ', $items) . ' ' . $andWord . ' ' . $last;
    }


    function annextureB($investmentData)
    {
        $profitRecord = $investmentData->profitRecords;
        // dd($profitRecord);
        // // dd($investmentData);
        // $startDate = Carbon::createFromFormat('M Y', $investmentData->initial_profit_release_month)
        //     ->startOfMonth();

        $profitEng = '';
        $profitAr  = '';


        // for ($i = 0; $i < 12; $i++) {
        //     $currentMonth = $startDate->copy()->addMonths($i);
        //     $windowEnd = $startDate->copy()->addMonths(12)->endOfMonth();
        //     $nextDate = $startDate->copy()->startOfMonth();
        //     $profitAmount = 0;

        //     while ($nextDate->lessThanOrEqualTo($windowEnd)) {
        //         $profitAmount = $investmentData->profit_amount_per_interval;
        //         if ($nextDate->greaterThanOrEqualTo($startDate)) {
        //             $contractPayoutMonths[$investmentData->id][] = $nextDate->copy();
        //         }

        //         $nextDate = Carbon::parse(calculateNextProfitReleaseDate(
        //             0,
        //             $investmentData->profit_interval_id,
        //             $nextDate->format('M Y'),
        //             $investmentData->payoutBatch->batch_name
        //         ))->startOfMonth();
        //     }
        foreach ($profitRecord as $key => $profit) {
            $profitAmount = $profit->profit_amount;
            $currentMonth = Carbon::parse($profit->profit_release_month);

            $profitEng .= "
            <tr>
                <td width='50%' style='border:1px solid #ccc;'>
                    <div class='english'>
                        <p class='text-md'>" . $key + 1 . ' . ' . $currentMonth->format('M Y') . "</p>
                    </div>
                </td>
                <td width='50%' style='border:1px solid #ccc;'>
                    <div class='english'>
                        <p class='text-md'>AED " . number_format($profitAmount, 2) . "/-</p>
                    </div>
                </td>
            </tr>";

            $profitAr .= "
            <tr>
                <td width='50%' style='border:1px solid #ccc;'>
                    <div class='arabic'>
                        <p class='text-md'>" . $key + 1 . ' . ' . arabicMY($currentMonth->format('M Y')) . "</p>
                    </div>
                </td>
                <td width='50%' style='border:1px solid #ccc;'>
                    <div class='arabic'>
                        <p class='text-md'>" . number_format($profitAmount, 2) . "/- درهم إماراتي</p>
                    </div>
                </td>
            </tr>";
            // }
        }

        return [
            'profitEng' => $profitEng,
            'profitAr'  => $profitAr,
            'totalCount' => count($profitRecord) + 1
        ];
    }


    function clauseFive($investmentData)
    {

        if ($investmentData->investment_tenure != 12) {
            // dd($investmentData->investment_tenure);

            if ($investmentData->investment_tenure == 6) {
                $tenure['months_en'] = 'six (6) months';
                $tenure['months_ar'] = 'ستة (6) أشهر';
                $tenure['return_en'] = 'One hundred twenty (120) days';
                $tenure['return_ar'] = 'مائة وعشرون (120) يومًا';
            } elseif ($investmentData->investment_tenure == 3) {
                $tenure['months_en'] = 'Three (3) months';
                $tenure['months_ar'] = 'ثلاثة (3) أشهر';
                $tenure['return_en'] = 'Ninety (90) days';
                $tenure['return_ar'] = 'تسعون (90) يومًا';
            } else {
                $returnDays = 60 + ($investmentData->investment_tenure * 10);
                $tenure['months_en'] = numberToEnglishWords($investmentData->investment_tenure) . ' (' . $investmentData->investment_tenure . ') months';
                $tenure['months_ar'] = numberToArabicWords($investmentData->investment_tenure) . ' (' . $investmentData->investment_tenure . ') أشهر';
                $tenure['return_en'] = numberToEnglishWords($returnDays) . ' (' . $returnDays . ') days';
                $tenure['return_ar'] = numberToArabicWords($returnDays) . ' (' . $returnDays . ') يومًا';
            }

            $fifthClause = '<tr data-row>
                        <td width="50%" style="border:1px solid #ccc;">
                            <div class="english">
                                <p class="marginClass text-sm">5.1 This Agreement shall remain valid for an initial period of ' . $tenure['months_en'] . ' from the date the Company receives the Investment Capital. </p>
                            </div>
                        </td>
                        <td width="50%" style="border:1px solid #ccc;">
                            <div class="arabic">
                                <p class="marginClass text-sm"> <span>5.1 </span>تسري هذه الاتفاقية لمدة أولية قدرها أربعة عشرتظل هذه الاتفاقية سارية لمدة أولية قدرها ' . $tenure['months_ar'] . ' من تاريخ استلام الشركة لرأس مال الاستثمار. </p>
                            </div>
                        </td>
                    </tr>

                    <tr data-row>
                        <td width="50%" style="border:1px solid #ccc;">
                            <div class="english">
                                <p class="marginClass text-sm">5.2 The Investor may terminate this Agreement by giving the Company not less than thirty (30) days\' written notice prior to expiry of the current term. Upon such termination, the Company shall settle the accounts and pay the Investor the Capital together with any profit due under this Agreement within ' . $tenure['return_en'] . ' from the effective date of termination.</p>
                            </div>
                        </td>
                        <td width="50%" style="border:1px solid #ccc;">
                            <div class="arabic">
                                <p class="marginClass text-sm"><span>5.2 </span>يحق للمستثمر إنهاء هذه الاتفاقية من خلال توجيه إشعار خطي إلى الشركة قبل انتهاء المدة السارية وقتها، بما لايقل عن ثلاثين (30) يوماً. وعند إنهاء هذه الاتفاقية، تلتزم الشركة بإجراء التسوية النهائية للحسابات، وسداد رأس المال للمستثمر، بالإضافة إلى أي أرباح مستحقة له بموجب هذه الاتفاقية، وذلك خلال ' . $tenure['return_ar'] . '  من تاريخ سريان الإنهاء.</p>
                            </div>
                        </td>
                    </tr>

                    <tr data-row>
                        <td width="50%" style="border:1px solid #ccc;">
                            <div class="english">
                                <p class="marginClass text-sm">5.3 Pre-mature Termination - The Investor may request for premature termination of the investment by giving the Company not less than thirty (30) days’ prior written notice. The Company shall use reasonable commercial efforts to complete settlement as early as practicable and shall not delay settlement without genuine operational, commercial, or liquidation necessity.</p>
                                <p class="marginClass text-sm">Where the Capital has already been deployed, the Company may defer settlement until orderly liquidation, replacement of the Investor’s Capital, completion of the relevant rental or commercial cycle, or final reconciliation of accounts, provided that the repayment of the Investor\'s Capital and any profit due under this Agreement shall be completed within ' . $tenure['return_en'] . ' from the date of the Investor\'s withdrawal notice, unless otherwise mutually agreed by the Parties. In case of premature termination, the Investor shall bear actual and reasonable operational costs, liquidation expenses, Mudarib’s service compensation, third-party charges, or direct costs necessarily incurred due to pre-mature withdrawal, in accordance with prevailing market practice and subject to mutual settlement.</p>
                            </div>
                        </td>
                        <td width="50%" style="border:1px solid #ccc;">
                            <div class="arabic">
                                <p class="marginClass text-sm"><span>5.3 </span>الإنهاء المبكر - يجوز للمستثمر طلب الإنهاء المبكر للاستثمار من خلال تقديم إشعار كتابي مسبق إلى الشركة قبل مدة لا تقل عن ثلاثين (30) يوماً. تبذل الشركة جهوداً تجارية معقولة لإتمام التسوية في أقرب وقت عملي ممكن، ولا يجوز لها تأخير التسوية دون وجود ضرورة تشغيلية أو تجارية أو متعلقة بالتصفية.</p>
                                <p class="marginClass text-sm">إذا كان رأس المال قد تم استثماره بالفعل، فيجوز للشركة تأجيل التسوية إلى حين التصفية المنظمة، أو استبدال رأس مال المستثمر، أو استكمال الدورة الإيجارية أو التجارية ذات الصلة، أو إجراء التسوية النهائية للحسابات، على أن يتم سداد رأس مال المستثمر وأي أرباح مستحقة له بموجب هالاتفاقية خلال ' . $tenure['return_ar'] . '  من تاريخ إشعار المستثمر بالانسحاب، ما لم يتفق الطرفين على خلاف ذلك. وفي حال الإنهاء قبل انتهاء مدة هالاتفاقية، يتحمل المستثمر التكاليف التشغيلية الفعلية والمعقولة، ومصاريف التصفية، ومقابل خدمات المضارب، وأي رسوم مستحقة للغير، أو أي تكاليف مباشرة تم تكبدها بشكل ضروري بسبب الانسحاب المبكر، وذلك وفقًا للممارسات السائدة في السوق وبعد إجراء التسوية بين الطرفين.</p>
                            </div>
                        </td>
                    </tr>

                    <tr data-row>
                        <td width="50%" style="border:1px solid #ccc;">
                            <div class="english">
                                <p class="marginClass text-sm">5.4 Termination by Company - The Company may terminate this Agreement by giving written notice to the Investor. Upon such termination, the Company shall settle the accounts and pay the Investor the Capital together with any profit due under this Agreement within ninety (90) days from the date of the termination notice.</p>
                            </div>
                        </td>
                        <td width="50%" style="border:1px solid #ccc;">
                            <div class="arabic">
                                <p class="marginClass text-sm"><span>5.4 </span>إنهاء هذه الاتفاقية من قبل الشركة: يحق للشركة إنهاء هذه الاتفاقية من خلال توجيه إشعار خطي إلى المستثمر. وعند إنهاء هذه الاتفاقية، تلتزم الشركة بإجراء التسوية النهائية للحسابات، وسداد رأس المال للمستثمر، بالإضافة إلى أي أرباح مستحقة له بموجب هذه الاتفاقية، وذلك خلال تسعين (90) يومًا من تاريخ إشعار الإنهاء.</p>
                            </div>
                        </td>
                    </tr>

                    <tr data-row>
                        <td width="50%" style="border:1px solid #ccc;">
                            <div class="english">
                                <p class="marginClass text-sm">5.5 Termination Upon Breach - Either Party may terminate this Agreement immediately if the other Party commits a material breach of its obligations and fails to remedy such breach within 30 days of receiving written notice thereof.</p>
                            </div>
                        </td>
                        <td width="50%" style="border:1px solid #ccc;">
                            <div class="arabic">
                                <p class="marginClass text-sm"><span>5.5 </span>الإنهاء عند الإخلال - يجوز لأي من الطرفين إنهاء هذه الاتفاقية فوراً إذا ارتكب الطرف الآخر إخلالاً جوهرياً بالتزاماته ولم يقم بمعالجة ذلك الإخلال خلال ثلاثين (30) يوماً من استلام إشعار كتابي بذلك.</p>
                            </div>
                        </td>
                    </tr>';
        } else {
            $fifthClause = '<tr data-row>
                        <td width="50%" style="border:1px solid #ccc;">
                            <div class="english">
                                <p class="marginClass text-sm">5.1 This Agreement is valid for an initial period of 14 months from
                                    the date
                                    of the receipt of investment amount to the Company. If not terminated by either
                                    Party, the
                                    Agreement shall automatically renew for further term(s) of twelve (12) months each
                                    and shall
                                    continue to remain in force unless terminated by either Party in accordance with the
                                    provisions of this Agreement.</p>
                            </div>
                        </td>
                        <td width="50%" style="border:1px solid #ccc;">
                            <div class="arabic">
                                <p class="marginClass text-sm"> <span>5.1 </span>تسري هذه الاتفاقية لمدة أولية قدرها أربعة عشر (14)
                                    شهراً
                                    من تاريخ استلام الشركة لمبلغ الاستثمار. وإذا لم ينهيها أي طرف من الطرفين فتتجدد
                                    الاتفاقية
                                    تلقائياً لمدة أو مدد إضافية، كل منها اثنا عشر (12) شهراً، وتظل نافذة ما لم ينهيها أي
                                    طرف من
                                    الطرفين وفقاً لما نصت عليه هذه الاتفاقية من أحكام. </p>
                            </div>
                        </td>
                    </tr>


                    <tr data-row>
                        <td width="50%" style="border:1px solid #ccc;">
                            <div class="english">
                                <p class="marginClass text-sm">5.2 Termination by Investor - The Investor may terminate this
                                    Agreement by
                                    issuing a termination notice/non-renewal notice to the Company thirty (30) days
                                    prior to the
                                    renewal date of the Agreement. In such case, the Company shall settle the accounts
                                    and pay
                                    the Investor the due profit and principal amount as per this Agreement within six
                                    (6) months
                                    of such termination notice.</p>
                            </div>
                        </td>
                        <td width="50%" style="border:1px solid #ccc;">
                            <div class="arabic">
                                <p class="marginClass text-sm"> <span>5.2 </span>الإنهاء من جانب المستثمر - يجوز للمستثمر إنهاء هذه
                                    الاتفاقية من خلال تقديم إشعار إنهاء أو إشعار بعدم التجديد إلى الشركة قبل ثلاثين (30)
                                    يوماً
                                    من تاريخ تجديد الاتفاقية .في هذه الحالة، تقوم الشركة بتسوية الحسابات ودفع الأرباح
                                    المستحقة
                                    ومبلغ رأس المال للمستثمر وفقاً لهذه الاتفاقية خلال ستة (6) أشهر من تاريخ إشعار
                                    الإنهاء .
                                </p>
                            </div>
                        </td>
                    </tr>


                    <tr data-row>
                        <td width="50%" style="border:1px solid #ccc;">
                            <div class="english">
                                <p class="marginClass text-sm">5.3 Pre-mature Termination - The Investor may request for premature
                                    termination of the investment by giving the Company not less than thirty (30) days’
                                    prior
                                    written notice. The Company shall use reasonable commercial efforts to complete
                                    settlement
                                    as early as practicable and shall not delay settlement without genuine operational,
                                    commercial, or liquidation necessity.</p>

                                <p class="marginClass text-sm">Where the Capital has already been deployed, the Company may defer
                                    settlement until orderly liquidation, replacement of the Investor’s Capital,
                                    completion of
                                    the relevant rental or commercial cycle, or final reconciliation of accounts,
                                    provided that
                                    such period shall not exceed twelve (12) months from the date of the Investor’s
                                    withdrawal
                                    notice unless otherwise mutually agreed by the Parties. In case of premature
                                    termination,
                                    the Investor shall bear actual and reasonable operational costs, liquidation
                                    expenses,
                                    Mudarib’s service compensation, third-party charges, or direct costs necessarily
                                    incurred
                                    due to pre-mature withdrawal, in accordance with prevailing market practice and
                                    subject to
                                    mutual settlement.</p>
                            </div>
                        </td>
                        <td width="50%" style="border:1px solid #ccc;">
                            <div class="arabic">
                                <p class="marginClass text-sm"> <span>5.3 </span> الإنهاء المبكر - يجوز للمستثمر طلب الإنهاء المبكر
                                    للاستثمار من خلال تقديم إشعار كتابي مسبق إلى الشركة قبل مدة لا تقل عن ثلاثين (30)
                                    يوماً.
                                    تبذل الشركة جهوداً تجارية معقولة لإتمام التسوية في أقرب وقت عملي ممكن، ولا يجوز لها
                                    تأخير
                                    التسوية دون وجود ضرورة تشغيلية أو تجارية أو متعلقة بالتصفية .
                                </p>

                                <p class="marginClass text-sm"> إذا كان رأس المال قد تم توظيفه بالفعل، فيجوز للشركة تأجيل التسوية
                                    إلى حين
                                    التصفية المنظمة أو استبدال رأس مال المستثمر أو إتمام دورة الإيجار أو الدورة التجارية
                                    ذات
                                    الصلة أو التسوية النهائية للحسابات، على ألا تتجاوز هذه المدة اثني عشر (12) شهراً من
                                    تاريخ
                                    إشعار السحب المقدم من المستثمر ما لم يتفق الطرفان على خلاف ذلك. في حالة الإنهاء
                                    المبكر،
                                    يتحمل المستثمر التكاليف التشغيلية الفعلية والمعقولة ومصاريف التصفية وتعويض خدمات
                                    المضارب
                                    ورسوم الأطراف الثالثة أو أي تكاليف مباشرة تنشأ بالضرورة بسبب السحب المبكر، وذلك
                                    وفقاً
                                    للممارسات السوقية السائدة وبما يخضع للتسوية المتبادلة .</p>
                            </div>
                        </td>
                    </tr>


                    <tr data-row>
                        <td width="50%" style="border:1px solid #ccc;">
                            <div class="english">
                                <p class="marginClass text-sm">5.4 Termination by Company - The Company may terminate this
                                    Agreement at any
                                    time by providing written notice to the Investor. In such case, the Company shall
                                    settle the
                                    accounts and pay the Investor the due profit and principal amount as per this
                                    Agreement
                                    within six (6) months of such termination notice.</p>
                            </div>
                        </td>
                        <td width="50%" style="border:1px solid #ccc;">
                            <div class="arabic">
                                <p class="marginClass text-sm"> <span>5.4 </span>الإنهاء من جانب الشركة - يجوز للشركة إنهاء هذه
                                    الاتفاقية
                                    في أي وقت عن طريق تقديم إشعار كتابي إلى المستثمر. في هذه الحالة، تقوم الشركة بتسوية
                                    الحسابات
                                    ودفع الأرباح المستحقة ومبلغ رأس المال للمستثمر وفقاً لهذه الاتفاقية خلال ستة (6)
                                    أشهر من
                                    تاريخ إشعار الإنهاء .</p>
                            </div>
                        </td>
                    </tr>


                    <tr data-row>
                        <td width="50%" style="border:1px solid #ccc;">
                            <div class="english">
                                <p class="marginClass text-sm">5.5 Termination Upon Breach - Either Party may terminate this
                                    Agreement
                                    immediately if the other Party commits a material breach of its obligations and
                                    fails to
                                    remedy such breach within 30 days of receiving written notice thereof.</p>
                            </div>
                        </td>
                        <td width="50%" style="border:1px solid #ccc;">
                            <div class="arabic">
                                <p class="marginClass text-sm"> <span>5.5 </span>الإنهاء عند الإخلال - يجوز لأي من الطرفين إنهاء
                                    هذه
                                    الاتفاقية فوراً إذا ارتكب الطرف الآخر إخلالاً جوهرياً بالتزاماته ولم يقم بمعالجة ذلك
                                    الإخلال
                                    خلال ثلاثين (30) يوماً من استلام إشعار كتابي بذلك .</p>
                            </div>
                        </td>
                    </tr>';
        }

        return $fifthClause;
    }

    function clauseThree($investmentData)
    {
        if ($investmentData->investment_tenure != 12) {
            $thirdClause = '<tr data-row style="background-color:#F2F2F2">
                        <td width="50%" style="border:1px solid #ccc;">
                            <div class="english">
                                <p class="marginClass text-md" style="font-weight:700 !important;">3. Profit Disbursement:</p>
                            </div>
                        </td>
                        <td width="50%" style="border:1px solid #ccc;">
                            <div class="arabic">
                                <p class="marginClass text-md" style="font-weight:700 !important;"><strong>3 - </strong> فترة توظيف رأس المال وصرف الأرباح:</p>
                            </div>
                        </td>
                    </tr>

                    <tr data-row>
                        <td width="50%" style="border:1px solid #ccc;">
                            <div class="english">
                                <p class="marginClass text-sm">3.1 The Company shall calculate and disburse the Investor\'s share of actual realised profits monthly, or as otherwise mutually agreed between the Parties, subject to final reconciliation of accounts.</p>
                            </div>
                        </td>
                        <td width="50%" style="border:1px solid #ccc;">
                            <div class="arabic">
                                <p class="marginClass text-sm"><span>3.1</span> تلتزم الشركة بحساب وصرف حصة المستثمر من الأرباح الفعلية المحققة بشكل شهري، أو بأي طريقة أو فترة ثانية يتفق عليها الطرفين ، وذلك مع مراعاة التسوية النهائية للحسابات </p>
                            </div>
                        </td>
                    </tr>';
        } else {
            $thirdClause = ' <tr data-row style="background-color:#F2F2F2">
                        <td width="50%" style="border:1px solid #ccc;">
                            <div class="english">
                                <p class="marginClass text-md" style="font-weight:700 !important;">3. Deployment Period and Profit
                                    Disbursement:</p>
                            </div>
                        </td>
                        <td width="50%" style="border:1px solid #ccc;">
                            <div class="arabic">
                                <p class="marginClass text-md" style="font-weight:700 !important;"><strong>3 - </strong> فترة
                                    توظيف رأس المال وصرف الأرباح:</p>
                            </div>
                        </td>
                    </tr>


                    <tr data-row>
                        <td width="50%" style="border:1px solid #ccc;">
                            <div class="english">
                                <p class="marginClass text-sm">3.1 A deployment period of up to forty-five (45) days shall apply
                                    from the date the Capital is received by the Company for purposes of identifying,
                                    structuring, and deploying the Capital. The deployment period is not absolute and
                                    may, where reasonably necessary, be extended for an additional period not exceeding
                                    fifteen (15) days. During any period in which the Capital remains undeployed, no
                                    profit-sharing shall be applicable.</p>
                                <p class="marginClass text-sm">If the Company deploys all or any portion of the Capital before
                                    expiry of the deployment period and actual profits are realized from such
                                    deployment, the Investor shall be entitled to the agreed share of actual realized
                                    profits from the date of such deployment. However, the Investor acknowledges that
                                    these realized profits, if any, shall be paid only after completion of the
                                    deployment period mentioned in Clause 3.1.</p>
                            </div>
                        </td>
                        <td width="50%" style="border:1px solid #ccc;">
                            <div class="arabic">
                                <p class="marginClass text-sm"><span>3.1</span> تطبق فترة توظيف تصل إلى خمسة وأربعين (45) يوماً من
                                    تاريخ استلام الشركة لرأس المال، وذلك لأغراض تحديد وهيكلة وتوظيف رأس المال. لا تعتبر
                                    فترة التوظيف مطلقة، ويجوز، عند الضرورة المعقولة تمديدها لمدة إضافية لا تتجاوز خمسة
                                    عشر (15) يوماً . خلال أي فترة يبقى فيها رأس المال غير موظف، لاتسري أي مشاركة في
                                    الأرباح.</p>
                                <p class="marginClass text-sm">إذا قامت الشركة بتوظيف كامل رأس المال أو أي جزء منه قبل انتهاء فترة
                                    التوظيف وتم تحقيق أرباح فعلية من ذلك التوظيف، فيحق للمستثمر الحصول على حصته المتفق
                                    عليها من الأرباح الفعلية المحققة اعتباراً من تاريخ ذلك التوظيف.</p>
                                <p class="marginClass text-sm">و مع ذلك ، يقر المستثمر بأن هذه الأرباح المحققة، إن وجدت، لن يتم
                                    دفعها إلا بعد انتهاء فترة التوظيف المشار إليها في البند 3-1.</p>
                            </div>
                        </td>
                    </tr>


                    <tr data-row>
                        <td width="50%" style="border:1px solid #ccc;">
                            <div class="english">
                                <p class="marginClass text-sm">3.2 After deployment of the Capital, the Company shall calculate and
                                    disburse the Investor\'s share of actual realized profits on a monthly basis, or as
                                    otherwise mutually agreed between the Parties, subject to final reconciliation of
                                    accounts.</p>
                            </div>
                        </td>
                        <td width="50%" style="border:1px solid #ccc;">
                            <div class="arabic">
                                <p class="marginClass text-sm">3.2 بعد توظيف رأس المال، تقوم الشركة باحتساب وصرف حصة المستثمر من
                                    الأرباح الفعلية المحققة على أساس شهري، أو وفقاً لما يتفق عليه الطرفان خلاف ذلك، وذلك
                                    مع مراعاة التسوية النهائية للحسابات.</p>
                            </div>
                        </td>
                    </tr>';
        }

        return $thirdClause;
    }

    private function buildInvestorParagraphData($investor): array
    {
        $guardian = " ";
        $guardian_ar = " ";
        if ($investor->investor_type == 1) {
            $guardian_name = $investor->investorGuardian?->guardian_name;
            $guardian_name_arabic = $investor->investorGuardian?->guardian_name_arabic;
            $guardian_address = $investor->investorGuardian?->guardian_address;
            $guardian_address_ar = $investor->investorGuardian?->guardian_address_ar;
            $eid_number = $investor->investorGuardian?->emirates_id_number;
            $guardian = "in his capacity as a Legal guardian of the minor beneficial
                owner  {$guardian_name},
                resident of {$guardian_address},
                having Emirates ID/Investor's ID no. {$eid_number}";

            $guardian_ar = " والوصي القانوني على المالك المستفيد القاصر هي {$guardian_name_arabic} المقيمة في {$guardian_address_ar}
                والذي نحمل بطاقة الهوية الإماراتية رقم <span class=\"ltr-number\">{$eid_number}</span>";
        }
        $investorParagraph = "{$investor->investor_prefix}. {$investor->investor_name} resident of {$investor->state}, {$investor->countryOfResidence?->nationality_name},
        having Emirates ID/Investor's ID no. {$investor->id_number} {$guardian}";
        $investorParagraph_ar = "{$investor->investor_prefix_arabic}. {$investor->investor_name_arabic} المقيم في {$investor->state_arabic}, {$investor->countryOfResidence?->nationality_arabic_name} ،
         ويحمل هوية المستثمر رقم. <span class=\"ltr-number\">{$investor->id_number}</span>{$guardian_ar}";

        $investorSignText = '';
        $investorSignText_ar = '';

        $investorNameText = '';
        $investorNameText_ar = '';

        if ($investor->investor_category == 1) { // If investor is Company
            $investorParagraph = "{$investor->investor_prefix}. {$investor->investor_name},
            a Company duly incorporated and existing under the laws of United Arab Emirates,
             having license number {$investor->trade_license_number} and registration no. {$investor->registration_number},";

            $investorParagraph_ar = "{$investor->investor_prefix_arabic}. {$investor->investor_name_arabic},وهي شركة تأسست وقائمة بموجب قوانين دولة الإمارات العربية المتحدة،وتحمل الترخيص رقم
             {$investor->trade_license_number}ورقم التسجيل  {$investor->registration_number},";

            $investorSignText = "<p class='marginClass text-sm'>Authorized Signatory</p>";
            $investorSignText_ar = "<p class='marginClass text-sm'>المفوض بالتوقيع</p>";
            $investorNameText = "<p class='marginClass text-sm'>Investor :{$investor->investor_name}</p>";
            $investorNameText_ar = "<p class='marginClass text-sm'>{$investor->investor_name_arabic}: الوصي المست</p>";
        }
        if ($investor->investor_category == 0) { // Individual Investor
            if ($investor->investor_type == 1) { // Minor
                $investorSignText = "<p class='marginClass text-sm'>Investor (Guardian):{$investor->investorGuardian->guardian_name}</p>";
                $investorSignText_ar = "<p class='marginClass text-sm'>المستثمر (الوصي): {$investor->investorGuardian->guardian_name_arabic}</p>";
            } else {  // Major
                $investorSignText = "<p class='marginClass text-sm'>Investor :{$investor->investor_prefix}. {$investor->investor_name}</p>";
                $investorSignText_ar = "<p class='marginClass text-sm'>المستثمر:{$investor->investor_prefix_arabic}. {$investor->investor_name_arabic} </p>";
            }
        }

        return [
            'guardian'               => $guardian,
            'guardian_ar'            => $guardian_ar,
            'investor_paragraph'     => $investorParagraph,
            'investor_paragraph_ar'  => $investorParagraph_ar,
            'investor_sign_text'     => $investorSignText,
            'investor_sign_text_ar'  => $investorSignText_ar,
            'investor_name_text'     => $investorNameText,
            'investor_name_text_ar'  => $investorNameText_ar,
        ];
    }
}
