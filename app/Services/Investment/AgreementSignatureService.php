<?php

namespace App\Services\Investment;

use App\Models\AgreementSignatureEvent;
use App\Models\ContractDocument;
use App\Models\Investment;
use App\Models\InvestmentContractDocuments;
use App\Models\InvestorDocumentResignRequestLog;
use App\Models\WhatsappMessage;
use App\Repositories\Investment\InvestmentContractDocumentRepository;
use App\Services\BrevoService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class AgreementSignatureService
{
    public function __construct(
        protected InvestmentContractDocumentRepository $InvContractDocRepo,
        protected WhatsAppMsgService $whatsApp,
        protected BrevoService $brevoService,
    ) {}
    /**
     * Whose turn it is to sign next.
     */
    public function currentSignerRole($contract)
    {
        return $this->InvContractDocRepo->isInvestorSigned($contract->id) ? 'company' : 'investor';
    }

    /**
     * Dispatch the signing link via WhatsApp or Email, and log the send.
     */
    // private const MAX_RESIGN_ATTEMPTS = 3;

    public function sendForSignature($contractId, string $channel, bool $isResign = false, ?string $reason = null, ?string $resignRole = null): void
    {
        $contract = $this->InvContractDocRepo->find($contractId);

        if ($isResign) {
            abort_unless(in_array($resignRole, ['investor', 'company'], true), 422, 'Invalid signer role.');
            abort_if(blank($reason), 422, 'A reason is required for re-sign.');
            abort_if(
                $contract->resign_pending_for,
                422,
                'A re-sign request is already pending for the ' . $contract->resign_pending_for . '. Wait for them to sign, or use the normal Send to remind them.'
            );

            if ($resignRole === 'investor') {
                abort_unless($contract->is_investor_signed, 422, 'Investor has not signed yet.');
                abort_if($contract->is_company_signed, 422, 'Company has already signed.');
            } else {
                abort_unless($contract->is_company_signed, 422, 'Company has not signed yet.');
            }

            // $used = InvestorDocumentResignRequestLog::where('investment_contract_document_id', $contract->id)
            // ->where('signer_role', $resignRole)->count();
            // abort_if($used >= self::MAX_RESIGN_ATTEMPTS, 422, 'Maximum re-sign attempts reached. Please escalate.');
        }
        // var_dump('isResign: ', $isResign, 'resignRole: ', $resignRole, 'reason: ', $reason);
        $signerRole = $isResign ? $resignRole : $this->currentSignerRole($contract);

        if (! $contract->sign_token) {
            $contract->sign_token = str()->random(8);
            $contract->save();
        }

        $docIdHash = substr(md5($contract->id), 0, 8);
        $routeParams = [
            'uniqueId' => $contract->sign_token,
            'docId' => $docIdHash,
        ];

        $prefix = trim(config('services.whatchimp.link_prefix'), '/');
        $path   = ltrim(route('legal_template.investorContractView', $routeParams, false), '/');

        $signLink_whatsap = $prefix ? $prefix . '/' . $path : $path;

        // $signLink = route('legal_template.investorContractView', $routeParams);
        // // $signLink_whatsap = str_replace('https://famacrm.cloud/', '', $signLink);
        // $signLink_whatsap = ltrim(route('legal_template.investorContractView', $routeParams, false), '/');

        $channel === 'whatsapp'
            ? $this->sendViaWhatsApp($contract, $signerRole, $signLink_whatsap, $isResign)
            : $this->sendViaEmail($contract, $signerRole, $signLink_whatsap);
        // if ($signerRole === 'investor') {
        //     $this->sendOwnerNotification($contract);
        // }

        DB::transaction(function () use ($contract, $signerRole, $channel, $isResign, $reason) {
            if ($isResign) {
                // dd($signerRole, $channel, $reason);
                $this->archiveAndResetSignature($contract, $signerRole, $channel, $reason);
            }

            if ($signerRole === 'investor') {
                $contract->sendto_investor_by   = auth()->id();
                $contract->sendto_investor_date = now();
            } else {
                $contract->sendto_management_by   = auth()->id();
                $contract->sendto_management_date = now();   // was sendto_investor_date (typo)
            }

            $contract->investor_sign_channel = $channel;
            $contract->save();

            $this->logEvent($contract, $signerRole, $isResign ? 'resign_requested' : 'sent', $channel);
        });

        // Owner notification only for the first send to the investor
        if (!$isResign && $signerRole === 'investor') {
            // dd($isResign);
            $this->sendOwnerNotification($contract);
        }
    }

    private function archiveAndResetSignature($contract, string $role, string $channel, string $reason): void
    {
        $isCompany = $role === 'company';

        $attempt = InvestorDocumentResignRequestLog::where('investment_contract_document_id', $contract->id)
            ->where('signer_role', $role)->count() + 1;

        InvestorDocumentResignRequestLog::create([
            'investment_contract_document_id'     => $contract->id,
            'signer_role'              => $role,
            'attempt_no'               => $attempt,
            'reason'                   => $reason,
            'channel'                  => $channel,
            'requested_by'             => auth()->id(),
            'rejected_signed_html'     => $contract->contract_document_html,
            'rejected_signature_image' => $isCompany ? $contract->company_sign : $contract->investor_sign,
            'signed_at'                => $isCompany ? $contract->company_signed_at : $contract->investor_signed_at,
        ]);

        if ($isCompany) {
            $contract->is_company_signed = false;
            $contract->company_sign = null;
            // Keep the investor's signature: remove only the company's stamps from the snapshot
            $contract->contract_document_html = $this->stripSignerStamps($contract->contract_document_html, 'company');
        } else {
            $contract->is_investor_signed     = false;
            $contract->investor_sign     = null;
            $contract->contract_document_html = null;   // company hasn't signed, so nothing else to keep
        }

        $contract->resign_count      = $contract->resign_count + 1;   // total across both roles
        $contract->last_resign_reason = $reason;
        $contract->last_resign_role   = $role;
        $contract->last_resign_at     = now();
    }

    /**
     * Remove the placed-signature wrappers for one signer from the saved snapshot.
     * Works on any attribute order; each wrapper only contains an <img>, so the lazy match is safe.
     */
    private function stripSignerStamps(?string $html, string $role): ?string
    {
        if (blank($html)) {
            return $html;
        }

        $pattern = '#<div\b(?=[^>]*\bsig-placed-wrap\b)(?=[^>]*\bdata-signer="' . preg_quote($role, '#') . '")[^>]*>.*?</div>#s';

        return preg_replace($pattern, '', $html) ?? $html;   // if the regex fails, keep the original
    }

    /**
     * How many signature spots this role must fill, parsed from the
     * document as it existed BEFORE this submission.
     */
   /* public function expectedSignatureCountFor($contract, string $signerRole): int
    {
        $sourceHtml = $contract->contract_document_html;

        if (!$sourceHtml) {
            return 1;
        }

        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>' . $sourceHtml);
        libxml_clear_errors();

        $xpath = new \DOMXPath($dom);
logEvent
        $namedSlots = $xpath->query("//*[@data-signature-slot][@data-signer='{$signerRole}']");
        $namedCount = $namedSlots->length;

        if ($namedCount > 0) {
            return $namedCount;
        }

        if ($signerRole === 'investor') {
            $pages = $xpath->query("//*[contains(concat(' ', normalize-space(@class), ' '), ' new-page ')]");
            return max($pages->length, 1);
        }

        return 1;
    } */

    /**
     * Persist the signed HTML + signature image, flip flags, log the event.
     */
    /*public function recordSignature(
        $contract,
        string $signerRole,
        string $signedHtml,
        string $rawSignatureDataUrl,
        ?int $updatedBy
    ): string {
        $imageUrl = $this->storeSignatureImage($contract, $signerRole, $rawSignatureDataUrl);

        $html = str_replace($rawSignatureDataUrl, $imageUrl, $signedHtml);
        $html = $this->stripInteractiveElements($html);

        $usedChannel = $contract->sign_channel;

        DB::transaction(function () use ($contract, $signerRole, $html, $imageUrl, $updatedBy, $usedChannel) {
            $contract->contract_document_html = $html;

            if ($signerRole === 'investor') {
                $contract->is_investor_signed = true;
                $contract->investor_signed_at = now();
                $contract->investor_sign = $imageUrl;
            } else {
                $contract->is_company_signed = true;
                $contract->company_signed_at = now();
                $contract->company_sign = $imageUrl;
            }

            $contract->updated_by = $updatedBy;
            $contract->save();

            $this->logEvent($contract, $signerRole, 'signed', $usedChannel);
        });

        return $imageUrl;
    }

    // ── Private helpers ─────────────────────────────────────────────

    private function storeSignatureImage($contract, string $signerRole, string $rawSignatureDataUrl): string
    {
        $base64Data = $rawSignatureDataUrl;
        if (str_contains($base64Data, ',')) {
            $base64Data = substr($base64Data, strpos($base64Data, ',') + 1);
        }

        if ($signerRole === 'investor') {
            $fileName = 'Investors/' . $contract->investor->investor_code . '/signature/' . Str::random(8) . '-' . $contract->id . '.png';
        } else {
            $fileName = 'companies/' . $contract->company->company_name . '/signature/' . Str::random(8) . '-' . $contract->id . '.png';
        }

        Storage::disk('public')->put($fileName, base64_decode($base64Data));

        return asset('storage/' . $fileName);
    }

    private function stripInteractiveElements(string $html): string
    {
        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        $xpath = new \DOMXPath($dom);

        foreach ($xpath->query("//button[contains(@class,'sig-placed-remove')]") as $btn) {
            $btn->parentNode->removeChild($btn);
        }
        foreach ($xpath->query("//button[contains(@class,'sig-placeholder-btn')]") as $btn) {
            $btn->parentNode->removeChild($btn);
        }

        return $dom->saveHTML();
    }*/

    private function logEvent($contract, string $signerRole, string $eventType, ?string $channel): void
    {
        AgreementSignatureEvent::create([
            'contract_id' => $contract->id,
            'signer_role' => $signerRole,
            'event_type' => $eventType,
            'channel' => $channel,
            'occurred_at' => now(),
            'send_by' => auth()->user()->id ?? null
        ]);
    }

    private function sendViaWhatsApp($contract, string $signerRole, string $signLink, bool $isResign = false): void
    {
        // dump($contract->toArray());
        $recipient = $signerRole === 'investor'
            ? $contract->investor->investor_mobile
            : $contract->company->owner_number;

        $recipientName = $signerRole === 'investor'
            ? $contract->investor->investor_name
            : $contract->company->company_name;
        $recipientName_arabic = $signerRole === 'investor'
            ? $contract->investor->investor_name_arabic
            : $contract->company->company_arabic_name;


        // $recipient = '971567623806';
        // dd($recipient);
        $variables = [
            // 'investor_name' => $contract->investor->investor_name ?? 'Investor',
            'investor_name' => $recipientName,

            'document_name' => $contract->agreementType->investor_agreement_type ?? 'Document',
            // 'investor_name_ar' => $contract->investor->investor_name_arabic ?? 'Investor',
            'investor_name_ar' => $recipientName_arabic,

            'document_name_ar' => document_name_ar($contract->agreementType->short_code) ?? 'Document',
        ];

        // if ($isResign) {
        //     $templateName = 'investor_signature_mismatch_template_enar_both';
        //     $templateId = '455728';
        // } else {
        //     $templateName = 'investor_signature_template_enar_both';
        //     $templateId = '407226';
        // }

        // // -d "templateVariable-investorName-1=investor_name" \
        // // -d "templateVariable-documentName-2=document_name" \
        // // -d "templateVariable-investorName-3=investor_name_ar" \
        // // -d "templateVariable-documentName-4=document_name_ar" \
        // $payload = [
        //     'apiToken' => env('WHATCHIMP_API_KEY'),
        //     'phone_number_id' => env('WHATSAPP_NUMBER_ID'),
        //     // 'template_id' => $templateId,
        //     'template_name' => $templateName,
        //     'phone_number' => $recipient,
        //     // Whatchimp variable syntax: templateVariable-<name>-1
        //     'variable1' => $variables['investor_name'],
        //     'Variable2' => $variables['document_name'],
        //     'Variable3' => $variables['investor_name_ar'],
        //     'Variable4' => $variables['document_name_ar'],
        //     'Variable5' => $signLink,
        // ];
        // $response = $this->whatsApp->sendTemplateById($payload);
        // $templateName = $isResign
        //     ? 'investor_signature_mismatch_template_enar_both'
        //     : 'investor_signature_template_enar_both';
            $templateName = $isResign
            ? 'investor_signature_mismatch_template_enar_new'
            : 'investor_signature_template_enar_both_new';

        $payload = $this->whatsApp->buildPayload($recipient, $templateName, [
            'investorName'   => $variables['investor_name'],
            'documentName'   => $variables['document_name'],
            'investorNameAr' => $variables['investor_name_ar'],
            'documentNameAr' => $variables['document_name_ar'],
            'signLink'       => $signLink,
        ]);

        $response = $this->whatsApp->send($payload);
        $status   = (string) ($response['status'] ?? '') === '1' ? 1 : 0;

        WhatsappMessage::create([
            'investor_id' => $contract->investor_id,
            'phone'       => $recipient,
            'template_id' => $templateName,
            'variables'   => json_encode($variables),
            'payload'     => json_encode($this->whatsApp->sanitizePayload($payload)),
            'response'    => json_encode($response),
            'status'      => $status,
        ]);

        \Log::info('WhatsApp signature document response', [
            'contract_id' => $contract->id,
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

    private function sendViaEmail($contract, string $signerRole, string $signLink): void
    {

        $recipientEmail = $signerRole === 'investor'
            ? $contract->investor->investor_email
            : $contract->company->owner_email;

        $recipientName = $signerRole === 'investor'
            ? $contract->investor->investor_name
            : $contract->company->owner_name;

        $investorhtml = '<p>
                    Dear ' . $contract->investor->investor_name . ',
                </p>

                <p>Greetings.</p>

                <p>Please find the link to the
                    updated ' . $contract->agreementType->investor_agreement_type . '
                    for
                    your review.</p>

                <p>Kindly review all pages
                    carefully and sign exactly
                    as per your ID using "Add
                    Signature", then use "Place
                    Signature" option to place
                    your signature in all the
                    designated locations
                    throughout before submitting
                    the document.</p>

                <p>Once done, please submit the
                    document.</p>

                <p>If you need any assistance,
                    feel free to contact me.</p>

                <p>Thank you for your
                    cooperation and continued
                    trust.</p>

                <p>Kind Regards,</p>

                <p>عزيزي/تي
                    ' . $contract->investor->investor_name_arabic . '</p>

                <p> تحية طيبة وبعد </p>

                <p>يرجى التكرم بمراجعة اتفاقية الاستثمار المرفقة ، و التوقيع على
                    ' . document_name_ar($contract->agreementType->short_code) . ' من خلال الضغط على الرابط أدناه
                   </p>
                <p>لاستخدام خيار "Add Signature"  يرجى التوقيع بما يتطابق مع التوقيع المعتمد في بطاقة الهوية الإماراتية او جواز السفر و من ثم اختيار "Submit" لارسال المستند ، و ذلك لاتمام التوقيع في جميع الأوراق بالأماكن المخصصة و من ثم الضغط على " Place Signature"  </p>

                <p>في حال احتجتم اي مساعدة يرجى عدم التردد في التواصل معنا.</p>

                <p>شكرًا لكم على تعاونكم
                    وثقتكم.</p>

                <p>مع خالص التحية والتقدير،</p>';


        $Companyhtml = '<p>
                    Dear ' . $recipientName . ',
                </p>

                <p>Greetings.</p>

                <p>Please find the link to the
                    updated ' . $contract->agreementType->investor_agreement_type . '
                    for
                    your review.</p>

                <p>Kindly review all pages
                    carefully and sign using "Add
                    Signature", then use "Place
                    Signature" option to place
                    your signature in all the
                    designated locations
                    throughout before submitting
                    the document.</p>

                <p>Once done, please submit the
                    document.</p>

                <p>Kind Regards,</p>';
        // dd($signerRole);
        if ($signerRole == 'investor') {
            $result = $this->brevoService->sendEmail(
                [
                    // ['email' => 'crmfama2025@gmail.com', 'name' => 'Test User']
                    ['email' => $recipientEmail, 'name' => $contract->investor->investor_name]

                ],
                'Investment Document Signature Request',
                'admin.emails.investment-document-signature-email',
                [
                    // 'name'           => $contract->investor->investor_name,
                    // 'name_ar'           => $contract->investor->investor_name_arabic,
                    // 'document_name'           => $contract->agreementType->investor_agreement_type,
                    // 'document_name_ar'           => document_name_ar($contract->agreementType->short_code),
                    'document_path' => $signLink,
                    'content' => $investorhtml,

                ]
            );
        } else {
            $result = $this->brevoService->sendEmail(
                [
                    ['email' => $recipientEmail, 'name' => $contract->company->company_name]
                ],
                'Investment Document Signature Request',
                'admin.emails.investment-document-signature-email',
                [
                    // 'name'           => $contract->investor->investor_name,
                    // 'name_ar'           => $contract->investor->investor_name_arabic,
                    // 'document_name'           => $contract->agreementType->investor_agreement_type,
                    // 'document_name_ar'           => document_name_ar($contract->agreementType->short_code),
                    'document_path' => $signLink,
                    'content' => $Companyhtml,
                ]
            );
        }

        // Mail::send('emails.sign-agreement', [
        //     'signLink' => $signLink,
        //     'signerRole' => $signerRole,
        //     'contract' => $contract,
        // ], function ($message) use ($recipientEmail) {
        //     $message->to($recipientEmail)
        //         ->subject('Your Investment Agreement Is Ready to Sign');
        // });
    }

    private function sendOwnerNotification($contract)
    {
        $investor_name = $contract->investor->investor_name;
        $sendBy = $contract->sendToInvestorBy->first_name . ' ' . $contract->sendToInvestorBy->last_name;
        $sentAt = $contract->sendto_investor_date->format('d M Y, h:i A');
        $contract_name = $contract->agreementType->investor_agreement_type;
        $amount = $this->getAmountByType($contract);
        $result = $this->brevoService->sendEmail(
            [
                // ['email' => 's.hussain@famagrp.ae', 'name' => 'Test User']
                ['email' => $contract->company->owner_email, 'name' => $contract->company->company_name]
            ],
            'Investment Document Sent for Investor Signature',
            'admin.emails.owner_notification_email',
            [

                'user_name' => $sendBy,
                'investor_name' => $investor_name,
                'sent_at' => $sentAt,
                'contract_name' => $contract_name,
                'amount' => $amount,
                'name' => $contract->company->owner_name
            ]
        );
    }
    private function getAmountByType($contract)
    {
        // dd($contract);
        // dd($contract->investor_agreement_type_id);
        if (in_array($contract->investor_agreement_type_id, [1, 2])) { // Mudarabah / Addendum
            return $contract->investment?->investment_amount ?? 0;
        }

        if ($contract->investor_agreement_type_id == 3) { // Partial Withdrawal
            return $contract->ledger?->transaction_amount ?? 0;
        }
        if ($contract->investor_agreement_type_id == 4) { // Novation
            $totalInvested  = Investment::where('investor_id', $contract->investor_id)->sum('total_invested_amount');
            return $totalInvested ?? 0;
        }

        if ($contract->investor_agreement_type_id == 5) { // Settlement

            return ($contract->ledger?->transaction_amount ?? 0)
                + ($contract->ledger?->withdrawal_month_profit ?? 0);
        }

        return 0;
    }
    public function sendSignedNotification($contract)
    {
        $investorName = $contract->investor->investor_name;

        $sendByUser = $contract->sendToInvestorBy;

        $sendByEmail = $sendByUser->email;
        $sendByName = $sendByUser->first_name . ' ' . $sendByUser->last_name;

        $signedAt = $contract->investor_signed_at->format('d M Y, h:i A');

        $contractName = $contract->agreementType->investor_agreement_type;

        $recipients = [
            [
                'email' => $sendByEmail,
                'name' => $sendByName,
            ],
            [
                'email' => $contract->company->owner_email,
                'name' => $contract->company->owner_name,
            ],
        ];

        foreach ($recipients as $recipient) {
            $this->brevoService->sendEmail(
                [
                    [
                        'email' => $recipient['email'],
                        'name' => $recipient['name'],
                    ]
                ],
                'Investment Document Signed by Investor',
                'admin.emails.investorSignedNotification',
                [
                    'investor_name' => $investorName,
                    'signed_at' => $signedAt,
                    'contract_name' => $contractName,
                    'receiver_name' => $recipient['name']
                ]
            );
        }
    }
}
