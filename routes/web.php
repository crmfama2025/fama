<?php

use App\Http\Controllers\AgreementController;
use App\Http\Controllers\AreaController;
use App\Http\Controllers\BankController;
use App\Http\Controllers\InvestorBankMasterController;
use App\Http\Controllers\PayableClearingController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\ContractController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FcmController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\InstallmentController;
use App\Http\Controllers\InvesmentSOAController;
use App\Http\Controllers\InvestmentContractsController;
use App\Http\Controllers\InvestmentController;
use App\Http\Controllers\InvestorAgreementTemplateController;
use App\Http\Controllers\InvestorController;
use App\Http\Controllers\InvestorPaymentDistributionController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\LocalityController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\NationalityController;
use App\Http\Controllers\PaymentModeController;
use App\Http\Controllers\PdfSignController;
use App\Http\Controllers\PropertyController;
use App\Http\Controllers\PropertyTypeController;
use App\Http\Controllers\ReceivablesClearingController;
use App\Http\Controllers\ReferralController;
use App\Http\Controllers\reports\ContractReportController;
use App\Http\Controllers\reports\InvestmentReportController;
use App\Http\Controllers\reports\ReceivableReportController;
use App\Http\Controllers\TenantController;
use App\Http\Controllers\TenantregistrationController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VendorController;
use App\Models\FcmToken;
use App\Services\BrevoService;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Http\Controllers\InvestorGuardianController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/


Route::get('/', [LoginController::class, 'login'])->name('login');
Route::post('do-login', [LoginController::class, 'doLogin'])->name('do.login');
Route::get('forgot-password', [LoginController::class, 'forgotPassword'])->name('forgot.password');
Route::post('do-forgotpassword', [LoginController::class, 'doForgotPassword'])->name('do.forgot.password');
Route::get('reset-password/{token}', [LoginController::class, 'resetPassword'])->name('reset.password');
Route::post('do-reset-password', [LoginController::class, 'doResetPassword'])->name('do.reset.password');

Route::get('investor-contract/{uniqueId}/{docId}', [InvestorAgreementTemplateController::class, 'investorContractView'])->name('legal_template.investorContractView');
Route::get('/agreements/sign/{token}', [InvestorAgreementTemplateController::class, 'showByToken'])
    ->name('agreements.sign.byToken');
Route::post('/agreements/{contract}/sign', [InvestorAgreementTemplateController::class, 'signAgreement'])
    ->name('agreements.sign');

Route::middleware(['auth', 'update.fcm'])->group(function () {
    Route::post('logout', [LoginController::class, 'logout'])->name('logout');

    Route::resource('areas', AreaController::class);
    Route::resource('dashboard', DashboardController::class);
    Route::resource('locality', LocalityController::class);
    Route::resource('property_type', PropertyTypeController::class);
    Route::resource('property', PropertyController::class);
    Route::resource('vendors', VendorController::class);
    Route::resource('bank', BankController::class);
    Route::resource('installment', InstallmentController::class);
    Route::resource('payment_mode', PaymentModeController::class);
    Route::resource('nationality', NationalityController::class);
    Route::resource('user', UserController::class);
    Route::resource('company', CompanyController::class);
    Route::resource('contract', ContractController::class);
    Route::resource('agreement', AgreementController::class);
    Route::resource('investment', InvestmentController::class);
    Route::resource('investor', InvestorController::class);
    Route::resource('investorPayout', InvestorPaymentDistributionController::class);
    Route::resource('tenant', TenantController::class);
    Route::resource('tenant-registration', TenantregistrationController::class);
    Route::resource('invoices', InvoiceController::class);
    Route::resource('legal_template', InvestorAgreementTemplateController::class);
    Route::resource('investmentReport', InvestmentReportController::class);
    Route::resource('contractReport', ContractReportController::class);
    Route::resource('lead', LeadController::class);
    Route::resource('investor-guardian', InvestorGuardianController::class);



    Route::post('import-area', [AreaController::class, 'import'])->name('import.area');
    Route::get('area-list', [AreaController::class, 'getAreas'])->name('area.list');
    Route::get('export-areas', [AreaController::class, 'export'])->name('area.export');
    Route::get('get-by-company/{company_id?}', [AreaController::class, 'getByCompany'])->name('area.getbycompany');

    Route::get('export-localities', [LocalityController::class, 'export'])->name('locality.export');
    Route::get('locality-list', [LocalityController::class, 'getLocalities'])->name('locality.list');
    Route::post('import-locality', [LocalityController::class, 'import'])->name('import.locality');

    Route::post('/locality/pricing', [LocalityController::class, 'storePricing'])->name('locality.pricing.store');
    Route::get('/locality/{locality}/pricing', [LocalityController::class, 'getPricing'])->name('locality.pricing.show');

    Route::get('propertyType-list', [PropertyTypeController::class, 'getPropertyType'])->name('property_type.list');
    Route::post('import-property-type', [PropertyTypeController::class, 'importPropertyType'])->name('import.propertytype');
    Route::get('export-property-type', [PropertyTypeController::class, 'exportPropertyType'])->name('propertyType.export');

    Route::get('property-list', [propertyController::class, 'getProperties'])->name('property.list');
    Route::get('export-property', [PropertyController::class, 'exportProperty'])->name('property.export');
    Route::post('import-property', [PropertyController::class, 'importProperty'])->name('import.property');
    // Route::post('property/makani-check', [PropertyController::class, 'checkMakani'])->name('property.makani.check');
    Route::post('property/makani/locate', [PropertyController::class, 'makaniLocate'])->name('property.makani.locate');
    Route::post('property/makani/verify', [PropertyController::class, 'makaniVerify'])->name('property.makani.verify');

    Route::get('vendor-list', [VendorController::class, 'getVendors'])->name('vendor.list');
    Route::post('import-vendor', [VendorController::class, 'importVendor'])->name('import.vendor');
    Route::get('export-vendor', [VendorController::class, 'exportVendor'])->name('vendor.export');

    Route::get('bank-list', [BankController::class, 'getBanks'])->name('bank.list');
    Route::get('export-bank', [BankController::class, 'exportBanks'])->name('bank.export');
    Route::post('import-bank', [BankController::class, 'importBank'])->name('import.bank');

    Route::resource('master-investor-bank', InvestorBankMasterController::class)
        ->names('investor_bank_master')
        ->parameters(['master-investor-bank' => 'investor_bank_master']);

    Route::get('master-investor-bank-list', [InvestorBankMasterController::class, 'getBanks'])->name('investor_bank_master.list');
    Route::get('export-master-investor-bank', [InvestorBankMasterController::class, 'exportBanks'])->name('investor_bank_master.export');
    Route::post('import-master-investor-bank', [InvestorBankMasterController::class, 'importBank'])->name('investor_bank_master.import');
    Route::get('master-investor-bank-by-region/{region}', [InvestorBankMasterController::class, 'byRegion'])
        ->name('investor_bank_master.by_region');

    Route::get('installment-list', [InstallmentController::class, 'getInstallments'])->name('installment.list');
    Route::get('export-installment', [InstallmentController::class, 'exportInstallments'])->name('installment.export');
    Route::post('import-installment', [InstallmentController::class, 'importInstallment'])->name('import.installment');

    Route::get('payment-mode-list', [PaymentModeController::class, 'getPaymentModes'])->name('paymentMode.list');
    Route::get('export-payment-mode', [PaymentModeController::class, 'exportPaymentModes'])->name('paymentMode.export');
    Route::post('import-payment-mode', [PaymentModeController::class, 'importPaymentMode'])->name('import.paymentMode');

    Route::get('nationality-list', [NationalityController::class, 'getNationalities'])->name('nationality.list');
    Route::get('export-nationality', [NationalityController::class, 'exportNationalities'])->name('nationality.export');
    Route::post('import-nationality', [NationalityController::class, 'importNationality'])->name('import.nationality');

    Route::get('user-list', [UserController::class, 'getUsers'])->name('user.list');
    Route::get('user-createoredit/{id?}', [UserController::class, 'createOrEdit'])->name('user.createoredit');
    Route::get('export-user', [UserController::class, 'exportUsers'])->name('user.export');
    Route::get('user-profile', [UserController::class, 'userProfile'])->name('user.profile');



    Route::get('company-list', [CompanyController::class, 'getCompanies'])->name('company.list');
    Route::get('export-company', [CompanyController::class, 'exportCompany'])->name('company.export');

    Route::get('contract-list', [ContractController::class, 'getContracts'])->name('contract.list');
    Route::get('contract-documents/{id}', [ContractController::class, 'contract_documents'])->name('contract.documents');
    Route::post('contract-documents/contract-document-upload', [ContractController::class, 'document_upload'])->name('contract.document_upload');
    Route::get('contract-allocated/{id}', [ContractController::class, 'allocatedDetails'])->name('contract.allocated');
    Route::get('export-contract', [ContractController::class, 'exportContract'])->name('contract.export');

    Route::delete('contracts/unit-detail/{id}', [ContractController::class, 'deleteUnitDetail'])
        ->name('contracts.unit-detail.delete');
    Route::delete('contracts/payment-detail/{id}', [ContractController::class, 'deletePaymentDetail'])
        ->name('contracts.payment-detail.delete');
    Route::delete('contracts/payment-receivable/{id}', [ContractController::class, 'deletePaymentReceivable'])
        ->name('contracts.payment-receivable.delete');


    Route::get('agreement-list', [AgreementController::class, 'getAgreements'])->name('agreement.list');
    Route::get('export-agreement', [AgreementController::class, 'exportAgreement'])->name('agreement.export');
    Route::get('print-view/{id}', [AgreementController::class, 'print_view'])->name('agreement.printview');
    Route::get('agreement/{id}/print', [AgreementController::class, 'print'])->name('agreement.print');
    Route::get('agreement-documents/{id}', [AgreementController::class, 'agreementDocuments'])->name('agreement.documents');
    Route::post('agreement-documents-upload/{id}', [AgreementController::class, 'documentUpload'])->name('agreement.documentUpload');
    Route::post('agreement-terminate', [AgreementController::class, 'terminate'])->name('agreement.terminate');
    Route::post('agreement-invoice-upload', [AgreementController::class, 'invoice_upload'])->name('agreement.invoiceUpload');
    Route::post('/agreement-unit/delete/{unitId}', [AgreementController::class, 'delete_unit'])->name('agreement.deleteUnit');
    Route::get('expiring-list', [AgreementController::class, 'getAgreementsExpiring'])->name('agreement.expiring-list');
    Route::get('expiring-lists', [AgreementController::class, 'getAgreementsExpiringTable'])->name('agreement.expiringlisttable');
    Route::get('agreement/{id}/renew', [AgreementController::class, 'renewAgreement'])->name('agreement.renew');

    // renewal
    Route::get('renewal-pending-list', [ContractController::class, 'getRenewalPendingContracts'])->name('contract.renewal_pending_list');
    Route::get('renewal-list', [ContractController::class, 'getRenewalContractsList'])->name('contract.renewal_list');
    Route::get('contract/{id}/renew', [ContractController::class, 'renewContracts'])->name('contract.renew');
    Route::post('contract/{id}/reject-renewal', [ContractController::class, 'rejectRenewal'])->name('contract.reject_renew');


    // projectScope
    Route::get('/export-building-summary/{id}', [ContractController::class, 'exportBuildingSummary']);
    Route::get('/download-summary/{id}/{filename}', [ContractController::class, 'downloadSummary'])
        ->name('contract.downloadSummary');
    Route::get('/download-scope/{id}', [ContractController::class, 'downloadScope']);

    Route::get(
        '/contracts/{id}/terminated-agreement-details',
        [ContractController::class, 'getTerminatedAgreementDetails']
    )->name('contracts.terminatedAgreementDetails');
    Route::get('/contracts/{contract}/check-agreement', [ContractController::class, 'checkAgreement'])->name('contracts.check-agreement');
    Route::get('contract-approval/{id}', [ContractController::class, 'contractApproval'])->name('contract.approve');
    Route::post('contract-reject', [ContractController::class, 'rejectContract'])->name('contract.reject');
    Route::post('contract-sendcomment', [ContractController::class, 'sendComments'])->name('contract.sendComment');
    Route::get('contract-approval-list', [ContractController::class, 'approvalListContract'])->name('contract.approve.list');
    Route::post('contract-send-for-approval', [ContractController::class, 'sendForApproval'])->name('contract.sendapprove');
    Route::post('approve', [ContractController::class, 'approveContract'])->name('approve');

    // test sign
    Route::get('/signed-pdf/{id}', [PdfSignController::class, 'signedPdf'])->name('sign.contract');

    Route::post('/save-signed-pdf', [PdfSignController::class, 'saveSignedPdf']);
    Route::get('/contracts/{id}/comments', [ContractController::class, 'getComments'])->name('contracts.comments');
    Route::get('/contracts/{id}/acknowledgement', [ContractController::class, 'acknowledgement_view'])->name('contracts.acknowledgement');
    Route::get('/contracts/{id}/print-acknowledgement', [ContractController::class, 'acknowledgement_print'])->name('contracts.acknowledgement.print');
    Route::get('/contracts/{id}/release', [ContractController::class, 'release'])->name('contracts.release');



    Route::get('finance/receivable-cheque-clearing', [ReceivablesClearingController::class, 'receivableChequeClearing'])->name('tenant.cheque.clearing');
    Route::get('finance/receivable-cheque-clearing-list', [ReceivablesClearingController::class, 'receivableChequeClearingList'])->name('tenant.cheque.list');
    Route::post('finance/receivable-cheque-clear', [ReceivablesClearingController::class, 'receivableChequeClearSubmit'])->name('receivable.cheque.clear.submit');
    Route::post('finance/bounced_cheque', [ReceivablesClearingController::class, 'receivableChequeBounceSubmit'])->name('receivable.cheque.bounce.submit');
    Route::post('finance/receivables/export', [ReceivablesClearingController::class, 'export'])->name('tanantReceivables.export');

    Route::get('finance/receivable-report', [ReceivablesClearingController::class, 'receivableReport'])->name('finance.receivables.report');
    Route::get('finance/receivable-report-list', [ReceivablesClearingController::class, 'receivableReportList'])->name('tenant.receivables.report.list');
    Route::post('finance/receivable-report-export', [ReceivablesClearingController::class, 'receivableReportExport'])->name('receivableReport.export');

    Route::get('finance/payable-cheque-clearing', [PayableClearingController::class, 'payableChequeClearing'])->name('finance.payable.clearing');
    Route::get('finance/payable-list', [PayableClearingController::class, 'getPayables'])->name('payable.list');
    Route::post('finance/payable-save', [PayableClearingController::class, 'submitPayables'])->name('payable.save');
    Route::post('finance/payable/discount', [PayableClearingController::class, 'saveDiscount'])->name('payable.discount');
    Route::post('finance/retun-save', [PayableClearingController::class, 'submitReturns'])->name('return.save');
    Route::get('finance/cleared-list', [PayableClearingController::class, 'crearedList'])->name('cleared.list');
    Route::get('finance/cleared-data', [PayableClearingController::class, 'getClearedData'])->name('cleared.data');
    Route::get('finance/export-payables', [PayableClearingController::class, 'exportPayables'])->name('payables.report.export');
    Route::post('finance/export-payable-pending', [PayableClearingController::class, 'exportPayablePending'])->name('payables.pending.export');


    Route::get('finance/payable-discount-list', [PayableClearingController::class, 'discountList'])->name('payable.discount.list');
    Route::get('finance/payable-discount-data', [PayableClearingController::class, 'getDiscountData'])->name('payable.discount.data');
    Route::post('finance/payable-discount/{id}/revert', [PayableClearingController::class, 'revertDiscount'])->name('payable.discount.revert');

    Route::get('investor-list', [InvestorController::class, 'getInvestors'])->name('investor.list');
    Route::post('investor/add-investor-bank', [InvestorController::class, 'addorUpdateInvestorBank'])->name('investor.bank.save');
    Route::prefix('admin')->group(function () {
        Route::get(
            'investor/export-investors',
            [InvestorController::class, 'exportInvestors']
        )->name('investor.export');
    });
    Route::get('investor/get-investor-bank/{id}', [InvestorController::class, 'getInvestorBankDetails'])->name('investor.bank');


    Route::get('payout/payout-pending-list', [InvestorPaymentDistributionController::class, 'getPayouts'])->name('payout.pending.list');
    Route::get('payout/payout-pending-select-all', [InvestorPaymentDistributionController::class, 'getSelectAllPayouts'])->name('payout.pending.select_all');
    Route::get('payout/distributed-report', [InvestorPaymentDistributionController::class, 'distributedReport'])->name('distributed.report');
    Route::get('payout/distributed-list', [InvestorPaymentDistributionController::class, 'getDistributedList'])->name('distributed.list');
    Route::post('payout/payout-distribute-save', [InvestorPaymentDistributionController::class, 'savePayouts'])->name('payout.distribute.save');
    Route::get('payout/export-distribute', [InvestorPaymentDistributionController::class, 'exportDistribute'])->name('payout.report.export');
    Route::get('payout/export-payout-pending', [InvestorPaymentDistributionController::class, 'exportPayoutPending'])->name('payout.pending.export');


    Route::get('investments/investments', [InvestmentController::class, 'getInvestments'])->name('investment.list');
    Route::post('investments/investments', [InvestmentController::class, 'addpendingInvestment'])->name('investment.submit.pending');
    Route::get('investments/export-investment', [InvestmentController::class, 'exportInvestment'])->name('investment.export');
    Route::post('investments/investments/update', [InvestmentController::class, 'updatePendingInvestment'])->name(('investment.submit.pending.update'));
    Route::post('investments/investments/terminate-request', [InvestmentController::class, 'terminateRequestSubmit'])->name(('investment.submit.termination'));

    Route::get('investments/investment-soa', [InvesmentSOAController::class, 'index'])->name('investment-soa.list');
    Route::get('investments/investment-soa/data', [InvesmentSOAController::class, 'getData'])->name('investment-soa.data');
    Route::get('investments/breakdown', [InvestmentController::class, 'getInvestmentBreakdown'])->name('investment.breakdown');
    Route::post('investment/{investment}/profit-records/amounts', [InvestmentController::class, 'updateProfitRecordAmounts'])
        ->name('investment.profit-records.update-amounts');


    Route::get('/send-test-template', function () {

        $brevoService = new BrevoService();

        $result = $brevoService->sendEmail(
            [
                ['email' => 'geethufama@gmail.com', 'name' => 'Test User']
            ],
            'Test Stripo Template', // Subject
            'admin.emails.test-email', // Blade template
            ['name' => 'Test User'] // Data for template
        );

        return $result; // Will return "true" if email sent successfully
    });
    Route::get('/preview-email', function () {
        return view('admin.emails.test-email', ['name' => 'Test User']);
    });

    Route::post('/contracts/terminate', [ContractController::class, 'terminate'])->name('contract.terminate');

    Route::post('agreement/rent-bifurcation', [AgreementController::class, 'rentBifurcationStore'])->name('rent-bifurcation.store');
    Route::get('investments/referrals', [ReferralController::class, 'referrals'])->name('referrals.index');
    Route::get('investments/referrals-list', [ReferralController::class, 'getReferrals'])->name('referrals.list');
    Route::get('investments/referrals-view/{referral}', [ReferralController::class, 'show'])->name('referrals.show');
    Route::get('referrals/export-referral', [ReferralController::class, 'exportReferral'])->name('referral.export');

    Route::get('user-managePermission/{id?}', [UserController::class, 'managePermission'])->name('user.managePermission');
    Route::post('/user/company-permissions', [UserController::class, 'getCompanyPermissions'])
        ->name('user.company.permissions');
    Route::post(
        '/user/company-permissions/store',
        [UserController::class, 'storeCompanyPermissions']
    )->name('user.company.permissions.store');
    Route::get('/dashboard/filter', [DashboardController::class, 'show'])
        ->name('dashboard.filter');

    Route::get('/expiring_tenant_documents', [AgreementController::class, 'getInvestmentExpiredDocuments'])->name('tenantDocument.expiringList');
    Route::get('/expiring_tenant_documentsData', [AgreementController::class, 'getInvestmentExpiredDocumentslist'])->name('tenantDocument.expiringListdata');
    Route::get('/documentExpiry/export', [AgreementController::class, 'exportDocumentExpiry'])->name('documentexpiry.export');


    Route::get('tenants/list', [TenantController::class, 'list'])->name('tenant.list');
    Route::get('tenants/edit/{id}', [TenantController::class, 'edit'])->name('tenant.edit');
    Route::post('/tenant/remove-owner-documents', [TenantController::class, 'removeOwnerDocuments'])->name('tenant.remove.owner.documents');
    Route::get('export-tenant', [TenantController::class, 'export'])->name('tenant.export');

    Route::get('tenantRegistration/list', [TenantregistrationController::class, 'getList'])->name('tenant-registration.list');
    Route::get('tenantRegistration/documents', [TenantregistrationController::class, 'documents'])->name('tenant-registration.documents');
    Route::post('/tenantRegistration/approve/{id}', [TenantregistrationController::class, 'approve'])
        ->name('tenant-registration.approve');
    Route::post('tenantRegistration/reject/{id}', [TenantregistrationController::class, 'reject'])->name('tenant-registration.reject');
    Route::delete('/agreements/{agreement}/unit/{unitId}', [TenantregistrationController::class, 'deleteAgreementUnit'])
        ->name('salesAgreement.unit.delete');
    Route::delete('/agreements/{agreementId}/document/{docId}', [TenantregistrationController::class, 'deleteAgreementDocumentB2c'])
        ->name('agreement.document.delete');
    Route::get('tenantRegistration/make-agreement/{id}', [TenantregistrationController::class, 'makeAgreement'])->name('tenant-registration.make-agreement');
    Route::get('export-tenant-registration', [TenantregistrationController::class, 'export'])->name('tenant-registraion.export');
    Route::post('/tenantRegistration/sendForApproval/{id}', [TenantregistrationController::class, 'sendForApproval'])
        ->name('tenant-registration.send-for-approval');
    Route::get('make-agreement/{id}', [TenantregistrationController::class, 'makeAgreement'])->name('tenant-registration.make-agreement');
    Route::get(
        'tenant-registration/{id}/make-agreement-b2b',
        [TenantRegistrationController::class, 'makeAgreementB2B']
    )
        ->name('tenant-registration.make-agreement-b2b');

    // Route::post('/save-fcm-token', function (Request $request) {
    //     $user = auth()->user(); // make sure user is logged in
    //     // dd($user);

    //     if (!$user) {
    //         return response()->json(['error' => 'Unauthenticated'], 401);
    //     }

    //     $request->validate([
    //         'token' => 'required|string',
    //         'device_name' => 'nullable|string',
    //     ]);
    //     dd($request->all());

    //     // Save or update token
    //     FcmToken::updateOrCreate(
    //         [
    //             'user_id' => $user->id,
    //             'token' => $request->token,
    //         ],
    //         [
    //             'device_name' => $request->device_name ?? 'unknown device',
    //             'updated_at' => now(),
    //         ]
    //     );

    //     return response()->json(['success' => true]);
    // });
    Route::post('/save-fcm-token', [FcmController::class, 'saveToken'])->name('fcm.saveToken');


    Route::get('/finance/tenant-pending-receivables', [ReceivablesClearingController::class, 'getTenantPendingReceivables'])
        ->name('tenant.pending.receivables');
    Route::get('/finance/pending-receivables', [ReceivablesClearingController::class, 'getAllPendingReceivables'])
        ->name('tenant.pending.receivables.all');



    Route::get('invoice-list', [InvoiceController::class, 'getInvoiceList'])->name('invoices.list');
    Route::get('invoices/{id}/generate', [InvoiceController::class, 'generate'])
        ->name('invoices.generate');

    Route::post('invoices/{id}/approve', [InvoiceController::class, 'approve'])
        ->name('invoices.approve');
    Route::get('invoices/{id}/admin-view', [InvoiceController::class, 'admin_view'])
        ->name('invoices.admin-view');
    Route::post('invoices/{id}/comment', [InvoiceController::class, 'comment'])
        ->name('invoices.comment');
    Route::get('/invoices/{id}/comments', [InvoiceController::class, 'getComments'])->name('invoices.comments');
    Route::get('/generated_invoices', [InvoiceController::class, 'getGeneratedInvoices'])->name('invoices.generated');
    Route::get('/generated_invoices_list', [InvoiceController::class, 'getGenerated'])->name('invoices.generated-list');
    Route::get('invoices/{invoice}/pdf', [InvoiceController::class, 'downloadPdf'])
        ->name('invoices.pdf');

    Route::get('doc_view', [InvestorAgreementTemplateController::class, 'doc_view'])->name('legal_template.doc_view'); //only for reference
    Route::get('contract-view/{docId}/{companyId}', [InvestorAgreementTemplateController::class, 'contract_view'])->name('legal_template.contractview');
    Route::get('inv-agreement-list', [InvestorAgreementTemplateController::class, 'getInvestorAgreements'])->name('legal_template.list');

    Route::post('/agreements/{contract}/send', [InvestorAgreementTemplateController::class, 'sendForSignature'])
        ->middleware('auth')
        ->name('agreements.send');

    Route::get('investment-documents/{id}', [InvestmentContractsController::class, 'document'])->name('investment.document');
    Route::post('investments/contracts/{id}', [InvestmentContractsController::class, 'updateContract'])->name('investment.contracts.submit');
    Route::get('investments/contracts/{id?}', [InvestmentController::class, 'contractsList'])->name('investment.contracts.list');
    Route::get('investments/contract-list/{id?}', [InvestmentController::class, 'getContracts'])->name('investment.contracts');
    Route::get('investment-documents-view/{id}', [InvestmentContractsController::class, 'documentView'])->name('investment.document.view');
    Route::get('investments/ledger/{id}', [InvestmentController::class, 'ledgerList'])->name('investment.ledger.list');
    Route::get('investments/ledger-list/{id}', [InvestmentController::class, 'getLedgerData'])->name('investment.ledgers');
    Route::get('investment_contracts', [InvestmentContractsController::class, 'index'])->name('investmentContracts');
    Route::get('investment_contracts/list', [InvestmentContractsController::class, 'getContracts'])->name('investmentContracts.list');
    Route::get('investment_contracts/export', [InvestmentContractsController::class, 'export'])->name('investment_contracts.export');
    Route::get('investor/partial-withdrawal/{id}', [InvestorController::class, 'partialWithdrawal'])->name('investor.partial_withdrawal');
    Route::get('investor/ledger/{investorId}', [InvestorController::class, 'getInvestorLedger'])->name('investor.ledger');
    Route::get(
        'investor/{investorId}/company/{companyId}/investments',
        [InvestorController::class, 'getCompanyInvestments']
    )->name('investor.company.investments');
    Route::post('investor/partial-withdrawal/{id}', [InvestorController::class, 'partialWithdrawalSubmit'])->name('investor.partial-withdrawal.store');
    Route::get('partial-withdrawals', [InvestorController::class, 'partialWithdrawallist'])->name('investor.partial-withdrawal-list');
    Route::get('partial-withdrawals/getList', [InvestorController::class, 'getPartialWithdrawals'])->name('investor.partial-withdrawals');
    Route::get('partial-withdrawals/edit/{id}/edit', [InvestorController::class, 'editPartialWithdrawal'])->name('investor.partial-withdrawals.edit');
    Route::put('investor/partial-withdrawal/{id}', [InvestorController::class, 'updatePartialWithdrawal'])
        ->name('investor.partial-withdrawal.update');
    Route::post('investor/partial-withdrawal/approve/{id}', [InvestorController::class, 'approvePartialWithdrawal'])
        ->name('investor.partial-withdrawals.approve');

    Route::post('/contracts/{id}/update-payables', [ContractController::class, 'updatePayables'])->name('contracts.updatePayables');
    Route::get('partial-withdrawal/export-withdrawal', [InvestorController::class, 'exportPartialWithdrawals'])->name('investor.partial-withdrawal.export');
    // Route::get('investor/investment-annexture/{id}', [InvestorController::class, 'investmentAnnexture'])->name('investor.investment_annexture');
    // Route::get('/investors/{investorId}/investment-annexure', [InvestorController::class, 'downloadInvestmentAnnexure'])->name('investor.investment-annexure');
    Route::delete('investor/partial-withdrawal/delete/{id}', [InvestorController::class, 'deleteTermination'])
        ->name('investor.partial-withdrawals.delete');


    Route::delete('investment/profit-record/{id}', [InvestmentController::class, 'destroyProfitRecord'])
        ->name('investment.profitRecord.destroy');


    Route::post('/sendpdf/{contract}', [InvestorAgreementTemplateController::class, 'sendPDFEmail'])
        ->name('agreements.sendpdf');
    Route::get('/agreements/{contract}/signed-pdf', [InvestmentContractsController::class, 'viewSignedPdf'])->name('agreements.viewpdf');



    Route::get(
        'agreements/export-expiry',
        [AgreementController::class, 'exportExpiryAgreement']
    )->name('agreement.export.expired');


    // Reports

    // investment list
    Route::get('report/investment-report', [InvestmentReportController::class, 'getInvestmentDatatable'])->name('investment-report.list');

    // Investor payout
    Route::get('report/payout-report', [InvestmentReportController::class, 'payoutIndex'])->name('investment-payout.index');
    Route::get('report/payout-report-list', [InvestmentReportController::class, 'getPayoutDatatable'])->name('investment-payout.list');
    Route::get('report/investment-report-export', [InvestmentReportController::class, 'exportInvestments'])->name('investment-report.export');
    Route::get('report/payout-report-export', [InvestmentReportController::class, 'exportPending'])->name('payout-report.export');

    // payable report
    Route::get('report/payable-report', [ContractReportController::class, 'payableReport'])->name('payable-report.index');
    Route::get('report/payable-data', [ContractReportController::class, 'payableReportData'])->name('payable-report.data');
    Route::get('report/payable-export', [ContractReportController::class, 'payableReportExport'])->name('payable-report.export');

    //Receivable Report
    Route::get('report/receivable-report', [ReceivableReportController::class, 'index'])->name('receivable-report.index');
    Route::get('report/receivable-report-list', [ReceivableReportController::class, 'getReceivables'])->name('receivable-report.list');
    Route::get('report/receivable-report-export', [ReceivableReportController::class, 'exportReceivables'])->name('receivable-report.export');

    // inventory report
    Route::get('report/inventory', [ContractReportController::class, 'inventoryReport'])->name('inventory-report.index');
    Route::get('report/inventory/data', [ContractReportController::class, 'inventoryReportData'])->name('inventory-report.data');
    Route::get('report/inventory/export', [ContractReportController::class, 'inventoryReportExport'])->name('inventory-report.export');

    // occupancy report
    Route::get('/report/occupancy', [ContractReportController::class, 'occupancyReport'])->name('occupancy-report');
    Route::get('/report/occupancy/data', [ContractReportController::class, 'occupancyReportData'])->name('occupancy-report.data');
    Route::get('/report/occupancy/export', [ContractReportController::class, 'occupancyReportExport'])->name('occupancy-report.export');
    //Receivable Report
    Route::get('report/receivable-report', [ReceivableReportController::class, 'index'])->name('receivable-report.index');
    Route::get('report/receivable-report-list', [ReceivableReportController::class, 'getReceivables'])->name('receivable-report.list');
    Route::get('report/receivable-report-export', [ReceivableReportController::class, 'exportReceivables'])->name('receivable-report.export');

    // Project Report
    Route::get('/report/projects', [ContractReportController::class, 'projectReport'])->name('project-report');
    Route::get('/report/projects/data', [ContractReportController::class, 'projectReportData'])->name('project-report.data');
    Route::get('/report/projects/export', [ContractReportController::class, 'projectReportExport'])->name('project-report.export');
    Route::get('/reports/contracts/projects', [ContractReportController::class, 'projectReport'])->name('project-report');
    Route::get('/reports/contracts/projects/data', [ContractReportController::class, 'projectReportData'])->name('project-report.data');
    Route::get('/reports/contracts/projects/export', [ContractReportController::class, 'projectReportExport'])->name('project-report.export');

    Route::get('lead-list', [LeadController::class, 'getData'])->name('lead.list');
    Route::get('lead-locations', [LeadController::class, 'locations'])->name('lead.locations');
    Route::get('lead-export', [LeadController::class, 'export'])->name('lead.export');
    Route::post('lead-assign/{id}', [LeadController::class, 'assign'])->name('lead.assign');
    Route::post('lead/{id}/approve', [LeadController::class, 'approve'])->name('lead.approve');
    Route::post('lead/{id}/reject',  [LeadController::class, 'reject'])->name('lead.reject');
    Route::post('leads/{lead}/comments', [LeadController::class, 'addComment'])->name('lead.comment.store');
    Route::post('leads/{lead}/verification', [LeadController::class, 'updateVerification'])->name('lead.verification.update');
    Route::post('lead/{id}/follow-up', [LeadController::class, 'storeFollowUp'])
        ->name('lead.follow-up.store');

    Route::post(
        'lead/{lead}/follow-up/{followUp}',
        [LeadController::class, 'updateFollowUp']
    )->name('lead.follow-up.update');

    Route::delete('/lead-follow-up/{id}', [LeadController::class, 'destroyFollowup'])
        ->name('lead-follow-up.destroy');

    Route::get(
        'receivable-report/projects-by-company',
        [ReceivableReportController::class, 'projectsByCompany']
    )->name('receivable-report.projects-by-company');


    Route::get('/investors/{investor}/novation-investments', [InvestmentContractsController::class, 'novationInvestments'])->name('investor.novation.investments');

    Route::post('/investors/apply-selected-novation', [InvestmentContractsController::class, 'applyNovation'])->name('investor.novation.apply');

    Route::post('investments/short-term-termination', [InvestmentController::class, 'shortTermTermination'])->name(('investment.submit.shortTerm-termination'));

    // profit record management
    Route::get('/investments/{investment}/profit-schedule/edit', [InvestmentController::class, 'editProfitSchedule'])->name('investments.profit-schedule.edit');
    Route::put('/investments/{investment}/profit-schedule', [InvestmentController::class, 'updateProfitSchedule'])->name('investments.profit-schedule.update');
    Route::post('/investor/guardian/store', [InvestorController::class, 'storeGuardian'])
        ->name('investor.guardian.store');

    Route::get('/investor-guardians/list', [InvestorGuardianController::class, 'getData'])->name('investor-guardian.list');

    Route::get('investment-renewal', [InvestmentController::class, 'investmentRenewal'])->name('investment.renew');
    Route::get('investment-renewal-list', [InvestmentController::class, 'getRenewalList'])->name('investment.renew.list');
    Route::get('/investments/{id}/renew', [InvestmentController::class, 'edit'])->name('investments.renew');
    Route::post('investments/upload-contracts/{id}', [InvestmentController::class, 'uploadContracts'])->name('investment.contracts.upload');
    Route::post('investments/delete-contracts/{id}', [InvestmentController::class, 'deleteDocument'])->name('investment.documents.delete');

    Route::get('investor/contract-list/{id?}', [InvestorController::class, 'getContracts'])->name('investor.contracts');

    // routes/web.php
    Route::get('/leads/follow-ups/calendar', [LeadController::class, 'calendarEvents'])
        ->name('lead.calendar-events');

    Route::post('/loss-discount', [ReceivablesClearingController::class, 'storeLossDiscount'])
        ->name('receivable.loss-discount');

    Route::post('/receivables/excess-amount', [ReceivablesClearingController::class, 'saveExcessAmount'])
        ->name('receivables.excess-amount');
    Route::get('/receivables/allocations', [ReceivablesClearingController::class, 'receivableAllocations'])
        ->name('finance.receivables.allocations-report');

    Route::get('/receivables/loss-discount', [ReceivablesClearingController::class, 'lossDiscountPage'])
        ->name('finance.receivables.loss-discount');
    Route::get('/receivables/loss-discount/list', [ReceivablesClearingController::class, 'lossDiscountList'])
        ->name('receivables.loss-discount.list');
    Route::post('/receivables/loss-discount/revert', [ReceivablesClearingController::class, 'revertLossDiscount'])
        ->name('receivable.loss-discount.revert');

    Route::get(
        '/receivable/data',
        [ReceivablesClearingController::class, 'receivableAllocationslist']
    )->name('receivable.allocations.data');
    Route::get('allocations/{allocation}/project-units', [ReceivablesClearingController::class, 'projectUnits'])
        ->name('allocations.project-units');

    Route::get('allocations/export', [ReceivablesClearingController::class, 'allocationsExport'])->name('receipt-allocation.export');
    Route::delete('allocations/delete/{allocation}', [ReceivablesClearingController::class, 'deleteAllocation'])->name('cleared-receivable-allocation.destroy');

    Route::get('/test-agreement-status/{id}', [ContractController::class, 'testAgreementStatus']);



    Route::get('/payout/investor-pending-payouts', [InvestorPaymentDistributionController::class, 'getInvestorPendingPayouts'])->name('investor.pending.payouts');
    Route::post('investor/payouts/fifo-save', [InvestorPaymentDistributionController::class, 'saveFifoPayment'])->name('investor.payout.fifo.save');
     Route::post('/investment/notify', [InvestmentController::class, 'notifyInvestor'])->name('investment.send-whatsapp');
});



// Route::get('/download-scope/{id}', [ContractController::class, 'downloadScope']);

Route::get('/investor-sign-success', function () {
    return view('admin.investment.investor_success_page');
})->name('investor.sign.success');

// Route::get('/investment_annexture', function () {
//     return view('admin.investment.inv_agreement.investment_annexture');
// })->name('investment.annexture');

// // pdf sending html view for debugging
// Route::get('/debug/contract-html/{contractId}', function (int $contractId) {
//     $contract = \App\Models\InvestmentContractDocuments::with(['investor', 'company'])
//         ->findOrFail($contractId);

//     $bodyHtml = $contract->contract_document_html;

//     // same URL-normalization the job does, so what you see matches what DomPDF sees
//     $bodyHtml = str_replace(
//         ['http://127.0.0.1:8000', 'https://famacrm.cloud/test', 'http://famacrm.cloud/test', 'https://famacrm.cloud', 'http://famacrm.cloud'],
//         rtrim(config('app.url'), '/'),
//         $bodyHtml
//     );

//     return view('pdf.signed-agreement-wrapper', ['bodyHtml' => $bodyHtml]);
// })->name('debug.contract-html'); // add ->middleware('auth') if you want it gated

Route::get('/debug/contract-html/{contractId}',  [InvestorAgreementTemplateController::class, 'contractHtml'])->name('debug.contract-html');
