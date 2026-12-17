<?php

use App\Models\Agreement;
use App\Models\AgreementDocument;
use App\Models\AgreementPaymentDetail;
use App\Models\AgreementSubunitRentBifurcation;
use App\Models\Area;
use App\Models\ClearedReceivable;
use App\Models\Company;
use App\Models\Contract;
use App\Models\ContractPayableClear;
use App\Models\ContractPaymentDetail;
use App\Models\ContractSubunitDetail;
use App\Models\ContractUnitDetail;
use App\Models\Installment;
use App\Models\Investment;
use App\Models\InvestmentProfitRecord;
use App\Models\InvestmentReceivedPayment;
use App\Models\InvestmentReferral;
use App\Models\Investor;
use App\Models\InvestorLedger;
use App\Models\InvestorPayout;
use App\Models\Locality;
use App\Models\PartialWithdrawalBifurcation;
use App\Models\PaymentMode;
use App\Models\Property;
use App\Models\SalesTenantAgreement;
use App\Models\Vendor;
use App\Repositories\Agreement\AgreementRepository;
use App\Repositories\Contracts\ContractRepository;
use App\Repositories\Investment\InvestmentReferralRepository;
use App\Repositories\Investment\InvestmentRepository;
use App\Repositories\Investment\InvestorRepository;
use App\Services\Contracts\ContractService;
use App\Services\TenantChequeService;
use Carbon\Carbon;

if (!function_exists('toNumeric')) {
    /**
     * Convert a mixed value (like "60,000.00" or "AED 5,500") to a clean float.
     */
    function toNumeric($value): float
    {
        if (is_null($value)) {
            return 0.0;
        }

        // Remove commas, currency symbols, and any non-numeric chars except dot and minus
        $cleaned = preg_replace('/[^\d.\-]/', '', $value);

        return (float) $cleaned;
    }
}
if (!function_exists('formatAmount')) {
    function formatAmount($value): string
    {
        return number_format(toNumeric($value), 2, '.', ',');
    }
}

function dateFormatChange($value, $format)
{
    return $value ? Carbon::parse($value)->format($format) : null;
}

function toFirstCaps($string)
{
    return Str::ucfirst($string);
}


function subunitNoGeneration($subUnitData, $key, $i, $subunit_type)
{
    // // dd($subUnitData);
    // // print_r($subunit_type);
    // // dd('increement room no - ' . $i);
    // // if (isset($subUnitData['is_partition'][$key])) {
    // if ($subunit_type == '1') {
    //     $subunitno = 'P' . $i;
    //     $subunitrent = $subUnitData['rent_per_partition'] ?? $subUnitData['rent_per_partition'][$key];
    // }
    // // }
    // // if (isset($subUnitData['is_bedspace'][$key])) {
    // else if ($subunit_type == '2') {
    //     $subunitno = 'BS' . $i;
    //     $subunitrent = $subUnitData['rent_per_bedspace'] ?? $subUnitData['rent_per_bedspace'][$key];
    // }
    // // }
    // // if (isset($subUnitData['is_room'][$key])) {
    // else if ($subunit_type == '3') {
    //     $subunitno = 'R' . $i;
    //     $subunitrent = $subUnitData['rent_per_room'] ?? $subUnitData['rent_per_room'][$key];
    // }
    // // }

    // else {
    //     $subunitno = 'FL' . $i;
    //     $subunitrent = $subUnitData['rent_per_flat'] ?? $subUnitData['rent_per_flat'][$key];
    // }
    // dump($subunitno);
    // dd($subunitrent);
    // return ['subunitno' => $subunitno, 'subunitrent' => $subunitrent];

    // map subunit type => [prefix, rent field name]
    $map = [
        '1' => ['P',  'rent_per_partition'],
        '2' => ['BS', 'rent_per_bedspace'],
        '3' => ['R',  'rent_per_room'],
    ];

    // default is flat
    [$prefix, $rentField] = $map[$subunit_type] ?? ['FL', 'rent_per_flat'];

    $subunitno = $prefix . $i;

    $rent = $subUnitData[$rentField] ?? null;

    // if rent is an array -> take rent by $key, otherwise use the single value
    $subunitrent = is_array($rent) ? ($rent[$key] ?? null) : $rent;
    // dd($subunitrent);
    return [
        'subunitno'   => $subunitno,
        'subunitrent' => $subunitrent,
    ];
}


function subUnitCount($subUnitData, $i)
{
    // dd($subUnitData);
    $subunitcount = 0;
    if (isset($subUnitData['is_partition'][$i])) {
        if ($subUnitData['is_partition'][$i]) {
            $subunitcount += $subUnitData['partition'][$i];
        }
    }

    if (isset($subUnitData['is_bedspace'][$i])) {
        if ($subUnitData['is_bedspace'][$i]) {
            $subunitcount += $subUnitData['bedspace'][$i];
        }
    }

    if (isset($subUnitData['is_room'][$i])) {
        if ($subUnitData['is_room'][$i]) {
            $subunitcount += $subUnitData['room'][$i];
        }
    }

    if (!isset($subUnitData['is_room'][$i]) && !isset($subUnitData['is_bedspace'][$i]) && !isset($subUnitData['is_partition'][$i])) {
        $subunitcount = 1;
    }

    return $subunitcount;
}

function subUnitTypeSingle($subUnitData, $i)
{
    $subunit_type = '0';
    if (!empty($subUnitData['is_partition'][$i]) && $subUnitData['is_partition'][$i] == '1') {
        $subunit_type = 1;
    }

    if (!empty($subUnitData['is_bedspace'][$i]) && $subUnitData['is_bedspace'][$i] == '2') {
        $subunit_type = 2;
    }

    if (!empty($subUnitData['is_room'][$i]) && $subUnitData['is_room'][$i] == '3') {
        $subunit_type = 3;
    }

    if (empty($subUnitData['is_room'][$i]) && empty($subUnitData['is_bedspace'][$i]) && empty($subUnitData['is_partition'][$i])) {
        $subunit_type = 4;
    }

    // if (isset($subUnitData['is_partition'][$i])) {
    //     if ($subUnitData['is_partition'][$i] == '1') {
    //         $subunit_type = '1';
    //     } else if ($subUnitData['is_partition'][$i] == '2') {
    //         $subunit_type = '2';
    //     } else {
    //         $subunit_type = '3';
    //     }
    // } else {
    //     $subunit_type = '4';
    // }

    return $subunit_type;
}

function subUnitType($subUnitData, $i)
{
    $types = [];

    if (!empty($subUnitData['is_partition'][$i]) && $subUnitData['is_partition'][$i] == '1') {
        $types[1] = $subUnitData['partition'][$i] ?? 0;
    }

    if (!empty($subUnitData['is_bedspace'][$i]) && $subUnitData['is_bedspace'][$i] == '2') {
        $types[2] = $subUnitData['bedspace'][$i] ?? 0;
    }

    if (!empty($subUnitData['is_room'][$i]) && $subUnitData['is_room'][$i] == '3') {
        $types[3] = $subUnitData['room'][$i] ?? 0;
    }

    if (empty($subUnitData['is_room'][$i]) && empty($subUnitData['is_bedspace'][$i]) && empty($subUnitData['is_partition'][$i])) {
        $types[4] = 1;
    }

    return $types; // [type => requiredCount]
}

function getPartitionValue($dataArr, $ct_detail, $key, $receivable_installments)
{
    // dd($dataArr);
    $partition = 0;
    $bedspace = 0;
    $room = 0;
    $rent_per_unit_per_month = 0;
    $rent_per_unit_per_annum = 0;
    $subunittype = 0;
    $subunitcount_per_unit = 0;
    $subunit_rent_per_unit = 0;
    $total_rent_per_unit_per_month = 0;
    // dump('hiii');
    $rentPerFlat = $dataArr['rent_per_flat'] ?? null;

    if (is_array($rentPerFlat)) {
        $rentprFlat = $rentPerFlat[$key] ?? ($dataArr['rent_per_flat_cmn'] ?? 0);
    } else {
        $rentprFlat = $dataArr['rent_per_flat_cmn'] ?? 0;
    }

    // dump($dataArr);
    if (array_key_exists('partition', $dataArr) && isset($dataArr['partition'][$key])) {
        // dd($dataArr['partition'][$key]);
        if ($dataArr['partition'][$key] == 1) {
            $partition = 1;
            // dd($dataArr['rent_per_partition']);
            $rent_per_unit_per_month += $dataArr['rent_per_partition'][$key];
            $subunittype = 1;
            $subunitcount_per_unit += $dataArr['total_partition'][$key];
            $subunit_rent_per_unit += $dataArr['rent_per_partition'][$key];
            $total_rent_per_unit_per_month += $dataArr['total_partition'][$key] * $dataArr['rent_per_partition'][$key];
        }
    }

    if (array_key_exists('bedspace', $dataArr) && isset($dataArr['bedspace'][$key])) {
        if ($dataArr['bedspace'][$key] == 2) {
            $bedspace = 1;
            $rent_per_unit_per_month += $dataArr['rent_per_bedspace'][$key];
            $subunittype = $subunittype ? $subunittype . ', 2' : 2;
            $subunitcount_per_unit += $dataArr['total_bedspace'][$key];
            $subunit_rent_per_unit += $dataArr['rent_per_bedspace'][$key];
            $total_rent_per_unit_per_month += $dataArr['total_bedspace'][$key] * $dataArr['rent_per_bedspace'][$key];
        }
    }

    if (array_key_exists('room', $dataArr) && isset($dataArr['room'][$key])) {
        if ($dataArr['room'][$key] == 3) {
            $room = 1;
            $rent_per_unit_per_month += $dataArr['rent_per_room'][$key];
            $subunittype = $subunittype ? $subunittype . ', 3' : 3;
            $subunitcount_per_unit += $dataArr['total_room'][$key];
            $subunit_rent_per_unit += $dataArr['rent_per_room'][$key];
            $total_rent_per_unit_per_month += $dataArr['total_room'][$key] * $dataArr['rent_per_room'][$key];
        }
    }

    if (!isset($dataArr['partition'][$key]) && !isset($dataArr['bedspace'][$key]) && !isset($dataArr['room'][$key])) {
        $rent_per_unit_per_month = $rentprFlat;
        $subunittype = 4;
        $subunitcount_per_unit = 1;
        $subunit_rent_per_unit = $rentprFlat;
        $total_rent_per_unit_per_month  = $rentprFlat;
    }

    // dump($subunittype);
    // dump($room);
    $rent_per_flat = $rentprFlat;
    // dd($rent_per_unit_per_month, $rent_per_flat);
    $installment = Installment::find($receivable_installments);
    // dd($installment);
    // dd($installment->installment_name, $ct_detail->duration_in_months);
    if ($installment->installment_name == '14') {
        $installment = '13';
        // dd($installment);
    } else if ($installment->installment_name == '13') {

        if ($ct_detail->duration_in_months == 12.8) {
            $installment = '12.8';
        } else if ($ct_detail->duration_in_months == 13) {
            $installment = '13';
        } else {
            $installment = '12';
        }
    } else {
        $installment = $installment->installment_name;
        // dd($installment);
    }
    // dd($installment);

    if (isset($dataArr['unit_profit'])) {
        // print('profit');
        $rent_per_flat = $dataArr['unit_revenue'][$key] / $installment;
        // dd($dataArr['unit_revenue'][$key], $installment, $rent_per_flat);
        // dd($rent_per_flat);
        $rent_per_unit_per_month = $rent_per_flat;
        $subunit_rent_per_unit = $rent_per_flat;
        $total_rent_per_unit_per_month  = $rent_per_flat;
    }
    // print('rent_per_unit_per_month - ' . $rent_per_unit_per_month);
    // print('subunit_rent_per_unit - ' . $subunit_rent_per_unit);
    // print('total_rent_per_unit_per_month - ' . $total_rent_per_unit_per_month);
    // dd($rent_per_unit_per_month, $installment);
    $rent_per_unit_per_annum = $rent_per_unit_per_month * $installment;

    $total_rent_per_unit_per_annum = $total_rent_per_unit_per_month * $installment;
    // dd($rent_per_unit_per_month, $rent_per_unit_per_annum, $total_rent_per_unit_per_month, $total_rent_per_unit_per_annum);
    // dd($rent_per_unit_per_month, $rent_per_unit_per_annum, $total_rent_per_unit_per_month, $total_rent_per_unit_per_annum);
    // dd($installment, $rent_per_unit_per_month, $rent_per_unit_per_annum, $total_rent_per_unit_per_annum);

    $retData = array(
        'partition' => $partition,
        'bedspace' => $bedspace,
        'room' => $room,
        'rent_per_flat' => $rent_per_flat,
        'rent_per_unit_per_month' => $rent_per_unit_per_month,
        'rent_per_unit_per_annum' => $rent_per_unit_per_annum,
        'subunittype' => $subunittype,
        'subunitcount_per_unit' => $subunitcount_per_unit,
        'subunit_rent_per_unit' => $subunit_rent_per_unit,
        'total_rent_per_unit_per_month' => $total_rent_per_unit_per_month,
        'total_rent_per_unit_per_annum' => $total_rent_per_unit_per_annum
    );

    return $retData;
}

function subunittypeName($subunittype)
{
    $types = array_unique(explode(', ', $subunittype));

    $subunit_name = '';
    foreach ($types as $key => $type) {
        if ($type == 1) {
            $name = 'PARTITION';
        } else if ($type == 2) {
            $name = 'BEDSPACE';
        } else if ($type == 3) {
            $name = 'ROOM';
        } else {
            $name = 'FULL FLAT';
        }

        $subunit_name = ($subunit_name) ? $subunit_name . ', ' . $name : $name;
    }

    return $subunit_name;
}

function subunittypeCount($unitDetails)
{
    $types = explode(',', $unitDetails->subunittype);

    $subunitCount = '';
    $unitrent = '';
    foreach ($types as $key => $type) {
        if ($type == 1) {
            $unitCount = $unitDetails->total_partition;
            $rent = $unitDetails->rent_per_partition;
        } else if ($type == 2) {
            $unitCount = $unitDetails->total_bedspace;
            $rent = $unitDetails->rent_per_bedspace;
        } else if ($type == 3) {
            $unitCount = $unitDetails->total_room;
            $rent = $unitDetails->rent_per_room;
        } else {
            $unitCount = 1;
            $rent = $unitDetails->rent_per_flat;
        }

        $subunitCount = ($subunitCount) ? $subunitCount . ', ' . $unitCount : $unitCount;
        $unitrent = ($unitrent) ? $unitrent . ' - ' . 'AED ' . $rent : 'AED ' . $rent;
    }

    return ['subunitCount' => $subunitCount, 'unitrent' => $unitrent];
}


// need to changex
function getAccommodationDetails($unitDetails)
{
    // // dd($unitDetails);
    // $accocmmodation = $title = $price_title = '';
    // $total_price = $price = 0;

    // if ($unitDetails->partition != null) {
    //     $title = 'Partition';
    //     $price_title = 'Per Partiton';
    //     $accocmmodation = $unitDetails->total_partition;
    //     $price = $unitDetails->rent_per_partition;
    // }
    // if ($unitDetails->bedspace != null) {
    //     $title = 'Bedspace';
    //     $price_title = 'Per Bedspace';
    //     $accocmmodation = $unitDetails->total_bedspace;
    //     $price = $unitDetails->rent_per_bedspace;
    // }
    // if ($unitDetails->room != null) {
    //     $title = 'Room';
    //     $price_title = 'Per Room';
    //     $accocmmodation = $unitDetails->total_room;
    //     $price = $unitDetails->rent_per_room;
    // }

    // if ($unitDetails->partition == null && $unitDetails->bedspace == null && $unitDetails->room == null) {
    //     $title = 'Full Flat';
    //     $price_title = 'Per Flat';
    //     $accocmmodation = 1;
    //     $price = $unitDetails->rent_per_flat;
    // }

    // $total_price = $unitDetails->total_rent_per_unit_per_month;

    // $return = array(
    //     'title' => $title,
    //     'price_title' => $price_title,
    //     'accommodation' => $accocmmodation,
    //     'price' => $price,
    //     'total_price' => $total_price
    // );

    // return $return;

    $rows = [];

    if (!empty($unitDetails->total_room)) {
        $rows[] = [
            'type'  => 'Room',
            'count' => $unitDetails->total_room,
            'rent'  => tonumeric($unitDetails->rent_per_room),
        ];
    }

    if (!empty($unitDetails->total_partition)) {
        $rows[] = [
            'type'  => 'Partition',
            'count' => $unitDetails->total_partition,
            'rent'  => tonumeric($unitDetails->rent_per_partition),
        ];
    }

    if (!empty($unitDetails->total_bedspace)) {
        $rows[] = [
            'type'  => 'BS',
            'count' => $unitDetails->total_bedspace,
            'rent'  => tonumeric($unitDetails->rent_per_bedspace),
        ];
    }

    if (empty($unitDetails->total_bedspace) && empty($unitDetails->total_room) && empty($unitDetails->total_partition)) {
        $rows[] = [
            'type'  => 'FL',
            'count' => 1,
            'rent'  => tonumeric($unitDetails->rent_per_flat),
        ];
    }


    return [
        'subunits'    => $rows,
        'total_price' => $unitDetails->total_rent_per_unit_per_month,
    ];
}

function formatNumber($number)
{
    return $number ? number_format(toNumeric($number), 2, '.', ',') : '-';
}
function getOccupiedDetails($unitId)
{
    $totalSubunits = ContractSubunitDetail::where('contract_unit_detail_id', $unitId)->count();
    $OccupiedSubunitCount = ContractSubunitDetail::where('contract_unit_detail_id', $unitId)
        ->where('is_vacant', 1)
        ->count();

    $VacantSubunitCount = $totalSubunits - $OccupiedSubunitCount;
    return [
        'occupied' => $OccupiedSubunitCount,
        'vacant' => $VacantSubunitCount,
        'totalsubunits' => $totalSubunits
    ];
}
function getPaymentDetails($paymentId, $unitId)
{
    $payment_details = AgreementPaymentDetail::where('agreement_payment_id', $paymentId)
        ->where('contract_unit_id', $unitId)
        ->where('terminate_status', 0);
    // $totalPaidAmount = 0;
    // foreach ($payment_details as $detail) {
    //     $totalPaidAmount += $payment_details->clearedReceivables->paid_amount;
    // }
    $totalPaidAmount = $payment_details->sum('paid_amount');
    $totalPaymentAmount = $payment_details->sum('payment_amount');
    $pendingAmount = $totalPaymentAmount - $totalPaidAmount;
    return [
        'received' => $totalPaidAmount,
        'pending' => $pendingAmount,
        'total' => $totalPaymentAmount
    ];
}
function makeUnitVacant($unitId, $contract_id)
{
    $unit = ContractUnitDetail::findOrFail($unitId);
    $unit->update([
        'is_vacant' => 0,
        'subunit_occupied_count' => 0,
        'subunit_vacant_count' => $unit->subunitcount_per_unit,
    ]);
    $subunit = ContractSubunitDetail::where('contract_unit_detail_id', $unitId)->get();
    foreach ($subunit as $sub) {
        $sub->is_vacant = 0;
        $sub->save();
    }
}

function getVacantUnits($id)
{
    $unit_count = ContractUnitDetail::where('contract_id', $id)->where('is_vacant', 0)->count();
    return $unit_count;
}

function getOccupiedUnits($id)
{
    $contract = Contract::find($id);

    $occupied = $vacant = $paymentReceived = $payamentPending = 0;
    foreach ($contract->contract_unit_details as $contractUnitdetail) {
        $occupied += $contractUnitdetail->subunit_occupied_count;
        $vacant += $contractUnitdetail->subunit_vacant_count;
        $paymentReceived += $contractUnitdetail->total_payment_received;
        $payamentPending += $contractUnitdetail->total_payment_pending;
    }

    return [
        'occupied' => $occupied,
        'vacant' => $vacant,
        'paymentReceived' => $paymentReceived,
        'payamentPending' => $payamentPending
    ];
}
// function paymentStatus($agreementid)
// {
//     $paid = AgreementPaymentDetail::where('agreement_id', $agreementid)
//         ->where('terminate_status', 0)
//         ->SUM('paid_amount');
//     // dd($paid);

//     return $paid;
// }
function paymentStatus($agreementid)
{
    // $payment = AgreementPaymentDetail::where('agreement_id', $agreementid)
    //     ->where('terminate_status', 0)
    //     ->first();

    // if ($payment && in_array($payment->is_payment_received, [0])) {
    //     return true;
    // }

    // return false;
    return AgreementPaymentDetail::where('agreement_id', $agreementid)
        ->where('terminate_status', 0)
        ->whereIn('is_payment_received', [1, 2])
        ->exists();
}
function makeContractAvailable($contract_id)
{
    $contract = Contract::find($contract_id);
    $contract->is_agreement_added = 0;
    $hasagreement = Agreement::where('contract_id', $contract_id)->exists();
    if (!$hasagreement) {
        $contract->has_agreement = 0;
    }
    $contract->save();
}

function contractStatusUpdate($status, $contract_id)
{
    $data = ['contract_status' => $status];
    $contract = Contract::find($contract_id);
    $contract->update($data);

    // dump($data);
}

function renewalCount()
{
    $service = app(ContractService::class);  // resolve service
    return $service->getRenewalDataCount();
}

function contractStatusName($contract_status)
{
    if ($contract_status == 0) return 'Pending';
    elseif ($contract_status == 1) return 'Processing';
    elseif ($contract_status == 2) return 'Approved';
    elseif ($contract_status == 3) return 'Rejected';
    elseif ($contract_status == 4) return 'Approval Pending';
    elseif ($contract_status == 5) return 'Approval on Hold';
    elseif ($contract_status == 6) return 'Partially Signed';
    elseif ($contract_status == 7) return 'Fully Signed';
    elseif ($contract_status == 8) return 'Expired';
    elseif ($contract_status == 9) return 'Terminated';
}

function contractStatusClass($contract_status)
{
    if ($contract_status == 0) return 'badge badge-warning text-black';
    elseif ($contract_status == 1) return 'badge badge-info text-white';
    elseif ($contract_status == 2) return 'badge badge-success text-white';
    elseif ($contract_status == 3) return 'badge badge-danger text-white';
    elseif ($contract_status == 4) return 'badge badge-df text-white';
    elseif ($contract_status == 5) return 'badge badge-secondary text-white';
    elseif ($contract_status == 6) return 'badge bg-gradient-maroon text-white';
    elseif ($contract_status == 7) return 'badge bg-gradient-lightblue text-white';
    elseif ($contract_status == 8) return 'badge badge-dark text-white';
    elseif ($contract_status == 9) return 'badge badge-danger text-white';
}

// function statusCount($status)
// {
//     $repository = app(ContractRepository::class);

//     $filter = [
//         'search' => contractStatusName($status)
//     ];
//     return $repository->getQuery($filter)->count();
// }
function statusCount($status): int
{
    return app(ContractRepository::class)
        ->getQuery()
        ->where('contracts.contract_status', $status)
        ->distinct()
        ->count('contracts.id');
}
function getAgreementExpiringCounts()
{
    // $today = Carbon::today();
    // $oneMonthLater = Carbon::today()->addMonth(1)->format('Y-m-d');


    // $expiredCount = Agreement::where('agreement_status', [0, 2])
    //     ->where('end_date', '<=', $oneMonthLater)
    //     ->count();
    // dd($expiredCount);
    $repo = app(AgreementRepository::class);
    $expired = $repo->getExpired();
    $expiredCount = $expired->count();
    // dd($expiredCount);

    return $expiredCount;
}

function getVendorsHaveContract()
{
    $vendors = Vendor::where('status', 1)
        ->whereHas('contracts')
        ->get();

    return $vendors;
}

function getPropertiesHaveContract()
{
    $properties = Property::where('status', 1)
        ->whereHas('contracts')
        ->get();

    return $properties;
}
function getPropertiesHaveContractLean()
{
    return Property::select('id', 'property_name')->where('status', 1)->whereHas('contracts')->get();
}
function getPropertiesHaveContractB2b()
{
    $properties = Property::select('id', 'property_name')->where('status', 1)
        ->whereHas('contracts', function ($q) {
            $q->where('contract_type_id', 1)
                ->whereHas('contract_unit', function ($q2) {
                    $q2->where('business_type', 1);
                });
        })
        ->get();

    return $properties;
}
function getContractsHaveAgreementB2b()
{
    $contracts = Contract::select('id', 'project_number', 'company_id')->where('contract_type_id', 1)
        ->whereHas('agreements') // only contracts that have agreements
        ->whereHas('contract_unit', function ($q) {
            $q->where('business_type', 1);
        })
        ->get();

    return $contracts;
}
function getPaymentModeHaveContract()
{
    $paymentmodes = PaymentMode::where('status', 1)
        ->whereHas('paymentDetails')
        ->get();

    return $paymentmodes;
}

function totalPaidPayable($payables)
{
    $paid = 0;
    foreach ($payables as $payable) {
        $paid += $payable->paid_amount;
    }

    return $paid;
}


function totalPaidPayablesByContract($contractId)
{
    $totalPaid = ContractPayableClear::where('contract_id', $contractId)
        ->where('returned_status', 0)
        ->sum('paid_amount');

    $returned = ContractPayableClear::where('contract_id', $contractId)
        ->where('returned_status', 1)
        ->where('paid_mode', '>', 0)
        ->sum('paid_amount');

    return [
        'totalPaid' => $totalPaid,
        'returned'  => $returned,
        'netPaid'   => $totalPaid - $returned,
    ];
}

function totalPaidReceivablesByContract($contractId)
{
    $totalPaid = ClearedReceivable::where('contract_id', $contractId)
        ->where('returned_status', 0)
        ->sum('paid_amount');

    $returned = ClearedReceivable::where('contract_id', $contractId)
        ->where('returned_status', 1)
        ->sum('paid_amount');

    return [
        'totalPaid' => $totalPaid,
        'returned' => $returned,
        'netPaid' => $totalPaid - $returned,
    ];
}

function getComposition($contractId, $detailId)
{
    $details = ContractPaymentDetail::where('contract_id', $contractId)->orderBy('id')->get();

    $totalInstallments = $details->count();
    $currentInstallmentIndex = $details->pluck('id')->search($detailId) + 1;

    return $currentInstallmentIndex . '/' . $totalInstallments;
}

function getUnitshaveAgreement()
{
    $units = ContractUnitDetail::with('contract')->whereHas('agreementUnits')
        ->get();

    return $units;
}
function getUnitsHaveAgreementForReport()
{

    return ContractUnitDetail::query()
        ->select([
            'contract_unit_details.id',
            'contract_unit_details.unit_number',
            'contracts.property_id',
        ])
        ->join(
            'contracts',
            'contracts.id',
            '=',
            'contract_unit_details.contract_id'
        )
        ->whereNull('contract_unit_details.deleted_at')
        ->whereNull('contracts.deleted_at')
        ->whereExists(function ($query) {
            $query->select(DB::raw(1))
                ->from('agreement_units')
                ->whereColumn(
                    'agreement_units.contract_unit_details_id',
                    'contract_unit_details.id'
                )
                ->whereNull('agreement_units.deleted_at');
        })
        ->get();
}
function getUnitshaveAgreementB2b()
{
    // $cunits = ContractUnitDetail::with('contract')->whereHas('agreementUnits')
    //     ->get();

    $units = ContractUnitDetail::with('contract')
        ->whereHas('agreementUnits')
        ->whereHas('contract', function ($q) {
            $q->where('contract_type_id', 1)
                ->whereHas('contract_unit', function ($q2) {
                    $q2->where('business_type', 1);
                });
        })
        ->select('id', 'contract_id', 'unit_number')
        ->get();
    // dd($cunits->count(), $units->count());

    return $units;
}
function getAllAgreementsB2b()
{
    $agreements = Agreement::whereHas('contract', function ($q) {
        $q->where('contract_type_id', 1)
            ->whereHas('contract_unit', function ($q2) {
                $q2->where('business_type', 1);
            });
    })->get();

    return $agreements;
}
function getPaymentModeHaveAgreement()
{
    $paymentmodes = PaymentMode::where('status', 1)
        ->whereHas('agreementPaymentDetails')
        ->get();

    return $paymentmodes;
}
function checkAgreementPayment($agreement_payment_id)
{
    $total = AgreementPaymentDetail::where('agreement_payment_id', $agreement_payment_id)
        ->where('terminate_status', 0)
        ->count();

    $received = AgreementPaymentDetail::where('agreement_payment_id', $agreement_payment_id)
        ->where('terminate_status', 0)
        ->where('is_payment_received', 1)
        ->count();
    if ($total === $received) {
        return true;
    } else {
        return false;
    }
}
function getReceivableAmount($agreement_payment_detail_id)
{
    // dd("test");
    $received_amount = ClearedReceivable::where('agreement_payment_details_id', $agreement_payment_detail_id)->sum('paid_amount');
    $receivable = AgreementPaymentDetail::where('id', $agreement_payment_detail_id)->first();

    $receivable_amount = $receivable?->payment_amount;
    $balance_to_pay = $receivable_amount - $received_amount;
    return $balance_to_pay;
}
function updateContractUnitPayments($contract_unit_details_id, $paid_amount)
{
    // dd($paid_amount);
    $contract_unit_detail = ContractUnitDetail::find($contract_unit_details_id);
    // dd($contract_unit_detail);

    if (!$contract_unit_detail) {
        return false;
    }

    $contract_unit = $contract_unit_detail->contract_unit;
    // dd($contract_unit);
    if ($contract_unit) {
        // dd($contract_unit);
        $contract_unit->total_payment_received += $paid_amount;
        $contract_unit->total_payment_pending -= $paid_amount;
        $contract_unit->save();
    }

    // dd($contract_unit_detail);
    $contract_unit_detail->total_payment_received += $paid_amount;
    $contract_unit_detail->total_payment_pending -= $paid_amount;
    $contract_unit_detail->save();

    return $contract_unit_detail;
}
function investmentStatus($invest_amount, $received_amount)
{
    if ($invest_amount == $received_amount) {
        return 1;
    } elseif ($invest_amount > $received_amount) {
        return 2;
    } else {
        return 0;
    }
}
function InvestmentTypestatus($investor_id)
{
    return Investment::where('investor_id', $investor_id)->exists() ? 1 : 0;
}
function updateInvestor($investorId, $investmentId)
{
    $investmentCount = Investment::where('investor_id', $investorId)->count();

    $investedAmount = Investment::where('investor_id', $investorId)->sum('total_invested_amount');


    Investor::where('id', $investorId)->update([
        'total_no_of_investments' => $investmentCount,
        'total_invested_amount' => $investedAmount,
        'status' => 1
    ]);
}
function updateReferralCommission($referrorId)
{
    $investor = Investor::find($referrorId);
    $totalPending = InvestmentReferral::where('investor_referror_id', $referrorId)
        ->sum('referral_commission_amount');

    $investor->total_referal_commission = $totalPending;
    $investor->save();

    return $investor;
}
function parseDate($date)
{
    if (!$date) return null;
    return Carbon::parse($date)->format('Y-m-d');
}
function paymentFullyReceived($investmentId)
{
    $investment = Investment::with('investmentReceivedPayments')->find($investmentId);

    if (!$investment) {
        return false;
    }

    $investmentAmount = (float) $investment->investment_amount;

    // Sum only received payments
    $totalReceived = (float) $investment->investmentReceivedPayments()
        ->where('status', 1)
        ->sum('received_amount');

    if ($investmentAmount == $totalReceived) {
        return true;
    } else {
        return false;
    }
}
function getFormattedDate($date)
{
    if (!$date) return null;
    return Carbon::parse($date)->format('d-m-Y');
}
function updateInvestmentBalance($investmentId)
{
    $investment = Investment::find($investmentId);

    $totalReceived = InvestmentReceivedPayment::where('investment_id', $investmentId)
        ->sum('received_amount');

    $balanceAmount = $investment->investment_amount - $totalReceived;


    $investment->balance_amount = $balanceAmount;
    $investment->total_received_amount = $totalReceived;
    if ($totalReceived == $investment->investment_amount) {
        $investment->has_fully_received = 1;
    }
    $investment->save();

    return $investment;
}

function calculateNextProfitDateFromRecord($investmentId, $profitRecordId)
{
    $currentProfitRecord = InvestmentProfitRecord::find($profitRecordId);

    if (!$currentProfitRecord) {
        return null;
    }

    $nextProfitRecord = InvestmentProfitRecord::where('investment_id', $investmentId)
        ->where('profit_release_month', '>', $currentProfitRecord->profit_release_month)
        // ->where('id', '>', $profitRecordId)
        ->where('has_profit_amount', 1)
        ->where('profit_amount', '>', 0)
        ->orderBy('profit_release_month', 'asc')
        ->first();
    // dd($nextProfitRecord ? Carbon::parse($nextProfitRecord->profit_release_month) : null);
    // $currentMonth = Carbon::parse($currentMonth);

    // $profitRecords = InvestmentProfitRecord::where('investment_id', $investmentId)
    //     ->whereRaw(
    //         "DATE_FORMAT(profit_release_month, '%Y-%m') <= ?",
    //         [$currentMonth->format('Y-m')]
    //     )
    //     ->where('has_profit_amount', 1)
    //     ->orderBy('profit_release_month', 'asc')
    //     ->first();

    return $nextProfitRecord ? Carbon::parse($nextProfitRecord->profit_release_month) : null;
}


function calculateNextProfitReleaseDate($grace_period, $profit_interval_id, $investment_date, $batch_name)
{
    $date = Carbon::parse($investment_date)
        ->addDays($grace_period);
    // dd($date);

    // Extract batch start day from range (e.g. "11-20" → 11)
    [$batchStartDay] = explode('-', $batch_name);
    $batchStartDay = (int) $batchStartDay;

    switch ($profit_interval_id) {
        case 1: // Monthly
            $date;
            break;
        case 2: // Quarterly
            $date->addMonths(3);
            break;
        case 3: // Half-Yearly
            $date->addMonths(6);
            break;
        case 4: // Yearly
            $date->addYear();
            break;
        case 5: // Every 2 months
            $date->addMonths(2);
            break;
    }
    // dd($date);

    // Set date to batch first day (avoid invalid dates like Feb 30)
    $date->day = min($batchStartDay, $date->daysInMonth);

    return $date->format('Y-m-d');
}

function currMonthProfit($colname, $investor_id)
{
    $investment = Investment::where('investor_id', $investor_id)
        ->selectRaw('
        SUM(' . $colname . ') as total
    ')
        ->first();

    return $investment->total;
}



function getPayoutDate($row)
{
    $date = match ($row->payout_type) {
        1 => $row->original_profit_date,
        2 => optional($row->investment)->next_referral_commission_release_date,
        6 => optional($row->bifurcation)->withdrawal_date,
        default => null,
    };

    return $date
        ? \Carbon\Carbon::parse($date)->format('d-m-Y')
        : '-';
}


function getPayoutTypeLabel(int $type): string
{
    return match ($type) {
        1 => 'Profit',
        2 => 'Referral Commission',
        3 => 'Principal',
        default => 'Unknown',
    };
}


function calculateNextReferralReleaseDate($referral_commission_frequency_id, $last_released_date)
{
    $investmentDate = Carbon::parse($last_released_date);

    $nextProfitReleaseDate = null;
    switch ($referral_commission_frequency_id) {
        case 1: // single
            $nextProfitReleaseDate = $investmentDate->copy()->addMonth();
            break;
        // case 2: // twice
        //     $nextProfitReleaseDate = $investmentDate->copy()->addMonths(6);
        //     break;
        case 2: // multiple
            $nextProfitReleaseDate = $investmentDate->copy()->addMonths(2);
            break;
    }

    return $nextProfitReleaseDate->format('Y-m-d');
}
function  next_referralcomm_date($referral, $last_released_date, $payment_terms_id, $payoutdata)
{
    // dd("test");
    $investmentDate = Carbon::parse($last_released_date);
    // dd($investmentDate);

    $nextRefComReleaseDate = null;

    if ($referral->referral_commission_frequency_id == 1) {
        // dd("test");

        if ($payment_terms_id == 1) {
            if ($payoutdata->is_processed == 1) {
                $nextRefComReleaseDate = null;
            }
        } elseif ($payment_terms_id == 2) {
            if ($payoutdata->is_processed == 1) {
                $nextRefComReleaseDate = null;
            } elseif ($payoutdata->is_processed == 2) {
                $nextRefComReleaseDate = $investmentDate->copy()->addMonth();
            }
        } elseif ($payment_terms_id == 3) {
            if ($payoutdata->is_processed == 1) {
                $nextProfitReleaseDate = null;
            }
        } elseif ($payment_terms_id == 4) {
            if ($payoutdata->is_processed == 1) {
                $nextRefComReleaseDate = null;
            } elseif ($payoutdata->is_processed == 2) {
                $nextRefComReleaseDate = $investmentDate->copy()->addMonths(2);
            }
        } elseif ($payment_terms_id == 5) {
            if ($payoutdata->is_processed == 1) {
                $nextRefComReleaseDate = null;
            } elseif ($payoutdata->is_processed == 2) {
                $nextRefComReleaseDate = $investmentDate->copy()->addMonths(6);
            }
        }
    } elseif ($referral->referral_commission_frequency_id == 2) {
        // dd("test");

        if ($payment_terms_id == 1) {
            // dd("test");
            $nextRefComReleaseDate = $investmentDate->copy()->addMonths(12);
        } elseif ($payment_terms_id == 2) {
            // dd("test");
            $nextRefComReleaseDate = $investmentDate->copy()->addMonth();
        } elseif ($payment_terms_id == 3) {
            $nextRefComReleaseDate = $investmentDate->copy()->addMonths(12);
            // dd("test");
        } elseif ($payment_terms_id == 4) {
            // dd("test");
            $nextRefComReleaseDate = $investmentDate->copy()->addMonths(2);
        } elseif ($payment_terms_id == 5) {
            // dd("test");
            $nextRefComReleaseDate = $investmentDate->copy()->addMonths(6);
        }
    }
    if ($nextRefComReleaseDate) {
        // dd($nextRefComReleaseDate);
        return $nextRefComReleaseDate->format('Y-m-d');
    } else {
        return $nextRefComReleaseDate;
    }
}


// payout distribution updates
// investor issue fix
// function  updateInvestmentOnDistribution($payoutData, $distributedData)
// {
//     // dd("test");
//     $repository = app(InvestmentRepository::class);
//     $investmentId = $payoutData->investment_id;


//     $investment = $repository->find($investmentId);

//     $nextCommDate = Carbon::parse($investment->next_referral_commission_release_date)->format('Y-m-d');
//     $nextProfitRelDate = Carbon::parse($investment->next_profit_release_date)->format('Y-m-d');
//     $lastProfitReleased = Carbon::parse($investment->last_profit_released_date)->format('Y-m-d');

//     $profitReleased = $principalReleased = 0;

//     if ($payoutData->payout_type == 2) {
//         // dd("test2");

//         // $nextCommDate = calculateNextReferralReleaseDate($investment->investmentReferral->referral_commission_frequency_id, $distributedData->paid_date);
//         $nextCommDate = next_referralcomm_date($investment->investmentReferral, $distributedData->paid_date, $investment->investmentReferral->payment_terms_id, $payoutData);
//     } elseif ($payoutData->payout_type == 3) {
//         // dd("test3");
//         $principalReleased = toNumeric($distributedData->amount_paid);
//     } else {
//         // dd("test4");

//         $lastProfitReleased = Carbon::parse($distributedData->paid_date)->format('Y-m-d');
//         $profitReleased = toNumeric($distributedData->amount_paid);
//         $nextProfitRelDate = null;
//         $nextCommDate = null;

//         if ($payoutData->amount_pending != 0) {
//             // dd("test5");
//             $nextProfitRelDate = calculateNextProfitDateFromRecord($investment->id, $payoutData->investment_profit_record_id);
//             // $nextProfitRelDate = calculateNextProfitReleaseDate(0, $investment->profit_interval_id, $distributedData->paid_date, $investment->payoutBatch->batch_name);
//             $nextProfitRelDate = $nextProfitRelDate ? $nextProfitRelDate->format('Y-m-d') : null;
//         }
//     }

//     $investmentArr = array(
//         'total_profit_released' => toNumeric($investment->total_profit_released) + $profitReleased,
//         'current_month_released' => getcurrMonthRelease(date('Y-m'), $investmentId, 1),
//         'outstanding_profit' => getOutstangingInvestmentProfit($investmentId, $payoutData->payout_type),
//         'last_profit_released_date' => $lastProfitReleased,
//         'next_profit_release_date' => $nextProfitRelDate,
//         'next_referral_commission_release_date' => $nextCommDate,
//         'updated_by' => auth()->user()->id,
//     );
//     // dd($investmentArr);
//     // if ($payoutData->amount_pending == 0) {
//     //     terminateStatusChange($investmentId);
//     // }

//     return $repository->update($investmentId, $investmentArr);
// }
function updateInvestmentOnDistribution($payoutData, $distributedData)
{
    $repository = app(InvestmentRepository::class);
    $investmentId = $payoutData->investment_id;

    $investment = $repository->find($investmentId);

    // Null-safe: Carbon::parse(null) returns "now", which would overwrite empty dates with today
    $nextCommDate = $investment->next_referral_commission_release_date
        ? Carbon::parse($investment->next_referral_commission_release_date)->format('Y-m-d')
        : null;
    $nextProfitRelDate = $investment->next_profit_release_date
        ? Carbon::parse($investment->next_profit_release_date)->format('Y-m-d')
        : null;
    $lastProfitReleased = $investment->last_profit_released_date
        ? Carbon::parse($investment->last_profit_released_date)->format('Y-m-d')
        : null;

    $profitReleased = $principalReleased = 0;

    if ($payoutData->payout_type == 2) {

        $nextCommDate = next_referralcomm_date(
            $investment->investmentReferral,
            $distributedData->paid_date,
            $investment->investmentReferral->payment_terms_id,
            $payoutData
        );
    } elseif ($payoutData->payout_type == 3) {

        $principalReleased = toNumeric($distributedData->amount_paid);
    } else {

        $lastProfitReleased = Carbon::parse($distributedData->paid_date)->format('Y-m-d');
        $profitReleased = toNumeric($distributedData->amount_paid);

        // Next profit date = earliest profit record that is not fully released yet.
        // savePayout() has already updated released_total_amount before this runs.
        if ((int) $payoutData->payout_type === 1) {
            $next = InvestmentProfitRecord::where('investment_id', $investment->id)
                ->where('has_profit_amount', 1)
                ->where('profit_amount', '>', 0)
                ->whereRaw('COALESCE(released_total_amount, 0) < profit_amount')
                ->min('profit_release_month');

            $nextProfitRelDate = $next ? Carbon::parse($next)->format('Y-m-d') : null;
        }
    }

    $investmentArr = [
        'total_profit_released' => toNumeric($investment->total_profit_released) + $profitReleased,
        'current_month_released' => getcurrMonthRelease(date('Y-m'), $investmentId, 1),
        'outstanding_profit' => getOutstangingInvestmentProfit($investmentId, $payoutData->payout_type),
        'last_profit_released_date' => $lastProfitReleased,
        'next_profit_release_date' => $nextProfitRelDate,
        'next_referral_commission_release_date' => $nextCommDate,
        'updated_by' => auth()->user()->id,
    ];

    return $repository->update($investmentId, $investmentArr);
}


function refCommUpdateOnDistribution($payoutData, $distributedData)
{
    $repository = app(InvestmentReferralRepository::class);
    $referralId = $payoutData->payout_reference_id;


    $refComm = $repository->find($referralId);

    $bal = toNumeric($refComm->referral_commission_amount) - toNumeric($payoutData->amount_paid);
    $totCommRel = toNumeric($refComm->total_commission_released) + toNumeric($distributedData->amount_paid);

    $refCommArr = array(
        // 'referral_commission_status' => ($bal > 0) ? 2 : 1,
        'referral_commission_status' => referral_commission_status($bal, $refComm),
        'last_referral_commission_released_date' => Carbon::parse($distributedData->paid_date)->format('Y-m-d'),
        'total_commission_pending' => $bal,
        'total_commission_released' => $totCommRel,
        'current_month_commission_released' => getcurrMonthRelease(date('Y-m'), $payoutData->investment_id, 2),
        'commission_released_perc' => $totCommRel / $refComm->referral_commission_amount,
        'updated_by' => auth()->user()->id,
    );

    return $repository->update($referralId, $refCommArr);
}
function referral_commission_status($bal, $refComm)
{
    if ($bal == 0) {
        if ($refComm->referral_commission_frequency_id == 1) {
            return 1;
        } elseif ($refComm->referral_commission_frequency_id == 2) {
            return 2;
        }
    } elseif ($bal > 0) {
        return 2;
    }
}

function investorUpdateOnDistribution($payoutData, $distributedData)
{
    $repository = app(InvestorRepository::class);
    $investorId = $payoutData->investor_id;

    $investor = $repository->find($payoutData->investor_id);

    $investorArr = array(
        'total_profit_received' => getcurrMonthRelease(null, null, 1, $investorId),
        'total_referral_commission_received' => getcurrMonthRelease(null, null, 2, $investorId),
        'total_principal_received' => getcurrMonthRelease(null, null, 3, $investorId),
        'updated_by' => auth()->user()->id,
    );

    if ($payoutData->amount_pending == 0) {
        terminateInvestorUpdates($investorId);
    }
    // dd($investorArr);
    return $repository->update($payoutData->investor_id, $investorArr);
}


function getcurrMonthRelease($month = null, $investmentId = null, $type = null, $investorId = null)
{
    if ($investorId) {
        $cond = array(
            'investor_id' => $investorId,
            'payout_type' => $type
        );
    } else {
        $cond = array(
            'payout_release_month' => $month,
            'investment_id' => $investmentId,
            'payout_type' => $type
        );
    }


    $payouts = InvestorPayout::where($cond)->get();

    $release = 0;
    foreach ($payouts as $payout) {
        $release += $payout->amount_paid;
    }

    return $release;
}

function getOutstangingInvestmentProfit($investmentId, $payoutType)
{
    $payouts = InvestorPayout::where([
        'investment_id' => $investmentId,
        'is_processed' => 0,
        'payout_type' => 1
    ])->get();

    $balance = 0;
    foreach ($payouts as $payout) {
        $balance += $payout->amount_pending;
    }

    return $balance;
}

function terminateStatusChange($investmentId)
{
    $data = [
        'investment_status' => 0,
        'terminate_status' => 2,
        'terminated_by' => auth()->user()->id
    ];
    $inv = Investment::find($investmentId);
    $inv->update($data);
}

function terminateInvestorUpdates($investorid)
{
    $repository = app(InvestmentRepository::class);
    $activeInvestments = $repository->getActiveInvestmentByInvestment($investorid);

    if ($activeInvestments->count() == 0) {
        $data['status'] = 0;
    }

    $inv = Investor::find($investorid);
    $data['total_terminated_investments'] = $inv->total_terminated_investments + 1;
    $inv->update($data);
}

function paymentModeCount($details): string
{
    $modes = $details
        ->groupBy(fn($item) => $item->payment_mode->payment_mode_name)
        ->map(fn($items) => $items->count());

    return collect($modes)->map(function ($count, $mode) {

        $countText = $count === 1 ? 'One' : $count;
        $modeText  = strtoupper($mode === 'Cheque' ? 'PDC' : $mode);

        if ($count > 1) {
            if ($modeText === 'PDC') {
                $modeText = "PDC's";   // 👈 required format
            } else {
                $modeText = Str::plural($modeText);
            }
        }

        return "{$countText} {$modeText}";
    })->implode(' & ');
}

function formatUnitTypes(string $text): string
{
    return collect(explode(',', $text))
        ->map(function ($item) {
            // Match: number (TYPE)
            preg_match('/(\d+)\s*\(([^)]+)\)/', trim($item), $matches);

            $count = $matches[1];              // 1
            $type  = $matches[2]; // 1bhk, 2bhk

            return "{$type}({$count})";
        })
        ->implode(',');
}


function userAddedCount($model = null, $userId = null)
{
    if (!$model || !class_exists($model)) {
        return 0;
    }

    $query = $model::query();

    if ($userId != null) {
        $query->where('added_by', $userId);
    }

    return $query->count();
}
// function format_k($number)
// {
//     if ($number >= 1000000000) {
//         return rtrim(rtrim(number_format($number / 1000000000, 1), '0'), '.') . 'B';
//     }

//     if ($number >= 1000000) {
//         return rtrim(rtrim(number_format($number / 1000000, 1), '0'), '.') . 'M';
//     }

//     if ($number >= 1000) {
//         return rtrim(rtrim(number_format($number / 1000, 1), '0'), '.') . 'K';
//     }

//     return number_format($number);
// }
function format_k($number)
{
    $number = (float) str_replace(',', '', $number);

    if ($number >= 1000000000) {
        $value = floor($number / 100000000) / 10;
        return rtrim(rtrim(number_format($value, 1), '0'), '.') . 'B';
    }

    if ($number >= 1000000) {
        $value = floor($number / 100000) / 10;
        return rtrim(rtrim(number_format($value, 1), '0'), '.') . 'M';
    }

    if ($number >= 1000) {
        $value = floor($number / 100) / 10;
        return rtrim(rtrim(number_format($value, 1), '0'), '.') . 'K';
    }

    return number_format($number);
}
function deleteBifurcations($contract_unit_details_id)
{
    $bifurcations = AgreementSubunitRentBifurcation::where('contract_unit_details_id', $contract_unit_details_id)->get();

    foreach ($bifurcations as $bifurcation) {
        $bifurcation->delete();
    }
}

function updateContractUnitReceivablePayback($contract_unit_details_id, $paid_amount)
{
    // dd($paid_amount);
    $contract_unit_detail = ContractUnitDetail::find($contract_unit_details_id);
    // dd($contract_unit_detail);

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
    // dd();
    $contract_unit_detail->save();

    return $contract_unit_detail;
}

function hasPermission($userId, $permissionNames, $companyId = null)
{
    // Ensure $permissionNames is an array
    if (!is_array($permissionNames)) {
        $permissionNames = [$permissionNames];
    }

    // Get permission records
    $permissions = \DB::table('permissions')
        ->whereIn('permission_name', $permissionNames)
        ->whereNull('parent_id')
        ->get();

    if ($permissions->isEmpty()) {
        return false;
    }

    // Extract permission IDs
    $permissionIds = $permissions->pluck('id')->toArray();

    return \DB::table('user_permissions as up')
        ->join('permissions as p', 'p.id', '=', 'up.permission_id')
        ->where('up.user_id', $userId)
        ->where(function ($query) use ($permissionIds) {
            // Exact permission match (any of the permissions)
            $query->whereIn('p.id', $permissionIds);

            // OR any permission under same parent(s)
            $query->orWhereIn('p.parent_id', $permissionIds);
        })
        // ->where(function ($q) use ($companyId) {
        //     if ($companyId) {
        //         $q->where('up.company_id', $companyId)
        //             ->orWhereNull('up.company_id');
        //     } else {
        //         $q->whereNull('up.company_id');
        //     }
        // })
        ->exists();
}

function getUserPermittedCompanyIds($userId, $permissionNames)
{
    if (!is_array($permissionNames)) {
        $permissionNames = [$permissionNames];
    }

    return \DB::table('user_permissions as up')
        ->join('permissions as p', 'p.id', '=', 'up.permission_id')
        ->where('up.user_id', $userId)
        ->where(function ($q) use ($permissionNames) {
            foreach ($permissionNames as $permission) {
                $q->orWhere('p.permission_name', $permission)
                    ->orWhere('p.permission_name', 'LIKE', $permission . '.%');
            }
        })
        ->pluck('up.company_id')
        ->unique()
        ->toArray();
}


function getModuleArray()
{
    return [
        'area',
        'locality',
        'property_type',
        'property',
        'vendor',
        'bank',
        'investor_bank',
        'installments',
        'payment_mode',
        'nationality',
        'company',
        'user',
        'contract',
        'agreement',
        'investor',
        'investment',
        'finance',
        'report',
        'tenant',
        'tenant-registration',
        'invoice',
        'investor_legal_documents',
        'leads',
        'investor-guardian'
    ];
}

function getSubModuleArray()
{
    return [
        'add',
        'view',
        'edit',
        'delete',
        'approve',
        'reject',
        'makani_verification',
        'document_upload',
        'renew',
        'send_for_approval',
        'sign_after_approval',
        'terminate',
        'invoice_upload',
        'agreement_view',
        'payout',
        'payable_cheque_clearing',
        'receivable_cheque_clearing',
        'receivable_loss_discount_revert',
        'payable_discount_revert',
        'submit_pending',
        'soa',
        'referrals',
        'rent_split',
        'edit_after_approval',
        'make-agreement',
        'admin-view',
        'withdrawal',
        'withdrawal-approve',
        'withdrawal-delete',
        'novation',
        'payable_report',
        'inventory_report',
        'occupancy_report',
        'project_report',
        'receivable_report',
        'payout_report',
        'investment_report',
        'assign',
        'convert',
        'location_pricing',
        'add_excess',
        'add_loss_or_discount',
        'delete-allocation',
        'comment_add',
        'approved_list',
        'notify_investor'
    ];
}
function getMasterArray()
{
    return [
        'area',
        'locality',
        'property',
        'vendor',
        'tenant',
        'bank',
        'investor_bank',
        'installments',
        'payment_mode',
        'nationality',
        'investor_legal_documents',
    ];
}
function hasAnyMasterPermission($userId)
{
    $masters = getMasterArray();

    return DB::table('user_permissions as up')
        ->join('permissions as p', 'p.id', '=', 'up.permission_id')
        ->where('up.user_id', $userId)
        ->where(function ($query) use ($masters) {
            foreach ($masters as $master) {
                $query->orWhere('p.permission_name', 'LIKE', $master . '.%');
            }
        })
        ->exists();
}

function iscontractRenewed($contractId)
{
    $contract = Contract::find($contractId);
    if ($contract->contract_renewal_status == 1) {
        return true;
    } else {
        return false;
    }
}
function getAgreementDocumentExpiringCounts()
{
    $today = Carbon::today();
    $nextMonth = Carbon::today()->addMonth();

    return AgreementDocument::whereNotNull('expiry_date')
        // ->whereBetween('expiry_date', [$today, $nextMonth])
        ->where('expiry_date', '<=', $nextMonth)
        ->count();
}


function unitDetailCount($payment_details, $type, $stage = null)
{
    $occupied = $vacant = $paymentReceived = $payamentPending = 0;
    foreach ($payment_details as $detail) {
        if ($stage == 2) {
            $occupied += $detail->contractUnitDetail->subunit_occupied_count;
            $vacant += $detail->contractUnitDetail->subunit_vacant_count;
            $paymentReceived += $detail->contractUnitDetail->total_payment_received;
            $payamentPending += $detail->contractUnitDetail->unit_revenue - $detail->contractUnitDetail->total_payment_received;
        } else {
            $occupied += $detail->subunit_occupied_count;
            $vacant += $detail->subunit_vacant_count;
            $paymentReceived += $detail->total_payment_received;
            $payamentPending += $detail->unit_revenue - $detail->total_payment_received;
        }
    }

    return [
        'occupied' => $occupied,
        'vacant' => $vacant,
        'paymentReceived' => $paymentReceived,
        'paymentPending' => $payamentPending
    ];
}


if (! function_exists('transliterateToArabic')) {
    function transliterateToArabic(string $name): string
    {
        // Basic English → Arabic phonetic map
        $map = [
            'a' => 'ا',
            'b' => 'ب',
            'c' => 'ك',
            'd' => 'د',
            'e' => 'ي',
            'f' => 'ف',
            'g' => 'ج',
            'h' => 'ه',
            'i' => 'ي',
            'j' => 'ج',
            'k' => 'ك',
            'l' => 'ل',
            'm' => 'م',
            'n' => 'ن',
            'o' => 'و',
            'p' => 'ب',
            'q' => 'ق',
            'r' => 'ر',
            's' => 'س',
            't' => 'ت',
            'u' => 'و',
            'v' => 'ف',
            'w' => 'و',
            'x' => 'كس',
            'y' => 'ي',
            'z' => 'ز',
            ' ' => ' ',
            '-' => '-',
            '\'' => '',
        ];

        $arabic = '';
        foreach (mb_str_split(mb_strtolower($name)) as $char) {
            $arabic .= $map[$char] ?? $char;
        }

        return $arabic;
    }
}
function tenentAgreement($tenantId)
{
    $agreements = Agreement::where('tenant_id', $tenantId)->get();
    return $agreements->count();
}
function UpdateSalesTenantAgreement($sales_agreement_id)
{
    SalesTenantAgreement::where('id', $sales_agreement_id)
        ->update(['is_agreement_added' => 1]);
}
function updateSalesTenantAgreementOnAgreementDelete($sales_tenant_agreement_id)
{
    SalesTenantAgreement::where('id', $sales_tenant_agreement_id)
        ->update(['is_agreement_added' => 0]);
}
function UpdateSalesTenantAgreementB2B($sales_agreement_id)
{
    // $agreements = Agreement::with('agreement_units')->where('sales_tenant_agreement_id', $sales_agreement_id)->get();
    // $salesAgreement = SalesTenantAgreement::with('agreementUnits')->where('id', $sales_agreement_id)->get();
    // dd($agreements, $salesAgreement);
    // ✅ Get all agreement unit contract IDs
    $agreementUnitIds = \App\Models\AgreementUnit::whereHas('agreement', function ($q) use ($sales_agreement_id) {
        $q->where('sales_tenant_agreement_id', $sales_agreement_id);
    })
        ->pluck('contract_unit_details_id')
        ->toArray();

    // ✅ Get all sales agreement unit contract IDs
    $salesUnitIds = \App\Models\SalesTenantUnit::where('sales_tenant_agreement_id', $sales_agreement_id)
        ->pluck('contract_unit_details_id')
        ->toArray();
    // dd($salesUnitIds, $agreementUnitIds);

    // ✅ Check if ALL sales units are present in agreement units
    $missingUnits = array_diff($salesUnitIds, $agreementUnitIds);
    // dd($missingUnits);

    if (empty($missingUnits)) {
        // dd
        SalesTenantAgreement::where('id', $sales_agreement_id)
            ->update(['is_agreement_added' => 1]);
    } else {
        SalesTenantAgreement::where('id', $sales_agreement_id)
            ->update(['is_agreement_added' => 0]);
    }
}


function getFcmAccessToken()
{
    $jsonKey = json_decode(file_get_contents(storage_path('app/firebase-service-account.json')), true);

    $header = json_encode(['alg' => 'RS256', 'typ' => 'JWT']);
    $now = time();
    $payload = json_encode([
        'iss' => $jsonKey['client_email'],
        'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
        'aud' => 'https://oauth2.googleapis.com/token',
        'iat' => $now,
        'exp' => $now + 3600
    ]);

    // Base64 URL encode
    $base64UrlHeader = rtrim(strtr(base64_encode($header), '+/', '-_'), '=');
    $base64UrlPayload = rtrim(strtr(base64_encode($payload), '+/', '-_'), '=');
    $signatureInput = $base64UrlHeader . "." . $base64UrlPayload;

    // Sign with private key
    openssl_sign($signatureInput, $signature, $jsonKey['private_key'], OPENSSL_ALGO_SHA256);
    $base64UrlSignature = rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');

    $jwt = $signatureInput . "." . $base64UrlSignature;

    // Request OAuth token
    $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
        'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
        'assertion' => $jwt,
    ]);

    return $response['access_token'];
}


function InvestorDocVersion()
{
    return array(
        1 => 'V1',
        2 => 'V2',
        3 => 'V3',
        4 => 'V4',
        5 => 'V5',
        6 => 'V6',
    );
}

// app/Helpers/FileHelper.php
if (!function_exists('is_file_ready')) {
    function is_file_ready(string $filePath): bool
    {
        return file_exists(storage_path('app/public/' . $filePath));
    }
}

// Partial withdrawal Bifurcations table status updation on withdrawal/Settlement
function updateBifuractionOnWithdrawal($bifurcation, $balance, $paidAmount)
{
    // $bifurcation = PartialWithdrawalBifurcation::find($bifucationId);
    $updateArr = [];
    $totalPaid = ($bifurcation->total_paid ?? 0) + $paidAmount;
    if ($balance == 0) {
        $updateArr = [
            'payout_status' => 2,
            'total_paid' => $totalPaid
        ];
    } elseif ($balance > 0 && $balance != $bifurcation->withdrawal_amount) {
        $updateArr = [
            'payout_status' => 2,
            'balance_to_pay' => $balance,
            'total_paid' => $totalPaid
        ];
    }
    $bifurcation->update($updateArr);

    return true;
}

function updateBifuractionOnProfitPayout($bifurcation, $balance, $paidAmount)
{
    // dd("test");
    // dd($bifucationId);

    // $bifurcation = PartialWithdrawalBifurcation::find($bifucationId);
    // dd($bifurcation);
    $updateArr = [];
    $totalPaid = ($bifurcation->total_paid ?? 0) + $paidAmount;
    // dd($totalPaid);
    if ($balance == 0) {
        $updateArr = [
            'profit_payout_status' => 2,
            'total_paid' => $totalPaid
        ];
    } elseif ($balance > 0 && $balance != $bifurcation->withdrawal_month_profit) {
        $updateArr = [
            'profit_payout_status' => 2,
            'balance_to_pay' => $balance,
            'total_paid' => $totalPaid
        ];
    }
    $bifurcation->update($updateArr);

    return true;
}

// Investor ledger table status updation on payout
function updateInvestorLedgerOnPayout($ledgerId, $payoutType)
{
    $ledger = InvestorLedger::find($ledgerId);

    if (!$ledger) {
        return false;
    }

    $bifurcations = PartialWithdrawalBifurcation::where('ledger_id', $ledgerId)->get();

    if ($bifurcations->isEmpty()) {
        return false;
    }

    // Withdrawal/Settlement
    if ($payoutType == 6) {
        // Check if ALL payout_status == 2
        if ($bifurcations->where('payout_status', 2)->count() === $bifurcations->count()) {
            $ledger->update([
                'withdrawal_status' => 3
            ]);
        }
    } elseif ($payoutType == 1) {  // profit payout of withdrawal / settlement Month

        // Check if ALL profit_payout_status == 2
        if ($bifurcations->where('profit_payout_status', 2)->count() === $bifurcations->count()) {
            $ledger->update([
                'profit_payout_status' => 2
            ]);
        }
    }
}

if (!function_exists('getBankListByRegion')) {
    function getBankListByRegion($region = null)
    {
        $banks = [

            // Local Banks
            1 => [
                [
                    'name' => 'Abu Dhabi Commercial Bank',
                    'arabic' => 'بنك أبوظبي التجاري',
                ],
                [
                    'name' => 'Abu Dhabi Islamic Bank',
                    'arabic' => 'بنك أبوظبي الإسلامي',
                ],
                [
                    'name' => 'Arab Bank',
                    'arabic' => 'البنك العربي',
                ],
                [
                    'name' => 'Citibank',
                    'arabic' => 'سيتي بنك',
                ],
                [
                    'name' => 'Dubai Islamic Bank',
                    'arabic' => 'بنك دبي الإسلامي',
                ],
                [
                    'name' => 'Emirates Islamic Bank',
                    'arabic' => 'بنك الإمارات الإسلامي',
                ],
                [
                    'name' => 'Emirates NBD Bank',
                    'arabic' => 'بنك الإمارات دبي الوطني',
                ],
                [
                    'name' => 'First Abu Dhabi Bank',
                    'arabic' => 'بنك أبوظبي الأول',
                ],
                [
                    'name' => 'Mashreqbank',
                    'arabic' => 'بنك المشرق',
                ],
                [
                    'name' => 'National Bank of Ras Al-Khaimah',
                    'arabic' => 'بنك رأس الخيمة الوطني',
                ],
                [
                    'name' => 'Sharjah Islamic Bank',
                    'arabic' => 'بنك الشارقة الإسلامي',
                ],
                [
                    'name' => 'Wio Bank',
                    'arabic' => 'بنك ويو',
                ],
                [
                    'name' => 'National Bank of Abu Dhabi',
                    'arabic' => 'بنك أبوظبي الوطني',
                ],
                [
                    'name' => 'HSBC Bank',
                    'arabic' => 'بنك إتش إس بي سي',
                ],
            ],

            // International Banks
            2 => [
                [
                    'name' => 'Arab Bank',
                    'arabic' => 'البنك العربي',
                ],
                [
                    'name' => 'Arab Jordan Investment Bank',
                    'arabic' => 'بنك الاستثمار العربي الأردني',
                ],
                [
                    'name' => 'Bank Albilad',
                    'arabic' => 'بنك البلاد',
                ],
                [
                    'name' => 'Bank Muscat',
                    'arabic' => 'بنك مسقط',
                ],
                [
                    'name' => 'Bank Of Jordan',
                    'arabic' => 'بنك الأردن',
                ],
                [
                    'name' => 'Housing Bank',
                    'arabic' => 'بنك الإسكان',
                ],
                [
                    'name' => 'Housing Bank for Trade and Finance',
                    'arabic' => 'بنك الإسكان للتجارة والتمويل',
                ],
                [
                    'name' => 'Islamic International Arab Bank',
                    'arabic' => 'البنك العربي الإسلامي الدولي',
                ],
                [
                    'name' => 'Jordan Ahli Bank',
                    'arabic' => 'البنك الأهلي الأردني',
                ],
                [
                    'name' => 'Safwa Islamic Bank',
                    'arabic' => 'بنك صفوة الإسلامي',
                ],
                [
                    'name' => 'COMMERCIAL BANK OF QATAR',
                    'arabic' => 'البنك التجاري القطري',
                ],
                [
                    'name' => 'Qatar National Bank',
                    'arabic' => 'بنك قطر الوطني',
                ],
                [
                    'name' => 'Sohar International Bank',
                    'arabic' => 'بنك صحار الدولي',
                ],
            ],
        ];

        // If a specific region is requested
        if ($region !== null) {
            return $banks[$region] ?? [];
        }

        // Return all banks
        return $banks;
    }
}
function getTermType($tenure)
{
    if ($tenure == 6 || $tenure == 3) {
        return 2;
    } elseif ($tenure >= 11) {
        return 1;
    }
}



// Report Helpers
function getInvsetmentCompanies()
{
    return Company::whereHas('investments')
        ->orderBy('company_name')
        ->get();
}
function getInvestorsHaveInvestment()
{
    return Investor::whereHas('investments')
        ->orderBy('investor_name', 'asc')
        ->get();
}
function getInvestmentTenures()
{
    return Investment::whereNotNull('investment_tenure')
        ->distinct()
        ->orderBy('investment_tenure')
        ->pluck('investment_tenure')
        ->toArray();
}

function getInvestmentProfitPerc()
{
    return Investment::whereNotNull('profit_perc')
        ->distinct()
        ->orderBy('profit_perc')
        ->pluck('profit_perc')
        ->toArray();
}

// payable report
function getAreasHaveContract()
{
    $areas = Area::where('status', 1)
        ->whereHas('contracts')
        ->get();

    return $areas;
}

function getLocalitiesHaveContract()
{
    $localities = Locality::where('status', 1)
        ->whereHas('contracts')
        ->get();

    return $localities;
}

function getPlacesOfIncorporation()
{
    return [
        1 => [
            'name' => 'Dubai, UAE',
            'arabic' => 'دبي، الإمارات العربية المتحدة',
        ],
        2 => [
            'name' => 'Abu Dhabi, UAE',
            'arabic' => 'أبوظبي، الإمارات العربية المتحدة',
        ],
        3 => [
            'name' => 'Sharjah, UAE',
            'arabic' => 'الشارقة، الإمارات العربية المتحدة',
        ],
        4 => [
            'name' => 'Ajman, UAE',
            'arabic' => 'عجمان، الإمارات العربية المتحدة',
        ],
        5 => [
            'name' => 'Umm Al Quwain, UAE',
            'arabic' => 'أم القيوين، الإمارات العربية المتحدة',
        ],
        6 => [
            'name' => 'Ras Al Khaimah, UAE',
            'arabic' => 'رأس الخيمة، الإمارات العربية المتحدة',
        ],
        7 => [
            'name' => 'Fujairah, UAE',
            'arabic' => 'الفجيرة، الإمارات العربية المتحدة',
        ],
        8 => [
            'name' => 'Other',
            'arabic' => 'أخرى',
        ],
    ];
}

function getLegalTypes()
{
    return [
        1 => [
            'name' => 'Limited Liability Company',
            'arabic' => 'شركة ذات مسؤولية محدودة',
        ],
        2 => [
            'name' => 'Sole Proprietorship',
            'arabic' => 'مؤسسة فردية',
        ],
    ];
}

function getContractUnitSummary($units)
{
    $grouped = [];

    foreach ($units as $unit) {

        $type = $unit->unit_type->unit_type ?? 'Unknown';

        $maid = $unit->maid_room == 1;

        $key = $type . ($maid ? '_maid' : '');

        if (!isset($grouped[$key])) {
            $grouped[$key] = [
                'count' => 0,
                'type' => $type,
                'maid' => $maid
            ];
        }

        $grouped[$key]['count']++;
    }

    $result = [];

    foreach ($grouped as $item) {

        $description = $item['type'] . '(' . $item['count'] . ')';

        if ($item['maid']) {
            $description .= ' + M';
        }

        $result[] = $description;
    }

    return implode(', ', $result);
}
