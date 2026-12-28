@php
    $parents = $investment->parentInvestment()->orderBy('investment_code')->get();

    $allocations = DB::table('investment_reinvestment_allocations as a')
        ->join('investor_payouts as p', 'p.id', '=', 'a.payout_id')
        ->where('a.child_investment_id', $investment->id)
        ->whereNull('p.deleted_at')
        ->selectRaw(
            '
            a.parent_investment_id,
            p.payout_type,
            SUM(a.allocated_amount) as total
        ',
        )
        ->groupBy('a.parent_investment_id', 'p.payout_type')
        ->get()
        ->groupBy('parent_investment_id');

    $totalReinvested = $allocations->flatten(1)->sum('total');
@endphp

@if ($parents->isNotEmpty())
    <div class="card card-outline card-info">
        <div class="card-header">
            <h3 class="card-title text-teal text-bold">
                <i class="fas fa-exchange-alt mr-2"></i>
                Reinvestment Details
            </h3>
            <span class="float-right text-muted">
                {{ $parents->count() }} Investments
            </span>
        </div>

        <div class="card-body p-3">
            <div class="table-responsive reinvestment-table-wrap">
                <table class="table table-sm table-hover mb-0 reinvestment-table">
                    <thead class="bg-light" style="position: sticky; top: 0; z-index: 1;">
                        <tr>
                            <th>Sl.No</th>
                            <th>Investment Date</th>
                            <th class="pl-3">Parent Investment</th>
                            <th class="text-right">Withdrawal / Settlement</th>
                            <th class="text-right">Profit</th>
                            <th class="text-right pr-3">Total (AED)</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($parents as $parent)
                            @php
                                $items = $allocations->get($parent->id, collect());

                                $profit = $items->where('payout_type', 1)->sum('total');

                                $settlement = $items->where('payout_type', 6)->sum('total');
                            @endphp

                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td class="pl-3 py-2">
                                    {{ dateFormatChange($parent->investment_date, 'd/m/Y') }}
                                </td>

                                <td class="pl-3 py-2">
                                    <a href="{{ route('investment.show', $parent->id) }}"
                                        class="text-info font-weight-bold">
                                        {{ $parent->investment_code }}
                                    </a>
                                </td>

                                <td class="text-right">
                                    {{ $settlement > 0 ? number_format($settlement, 2) : '—' }}
                                </td>

                                <td class="text-right text-success">
                                    {{ $profit > 0 ? number_format($profit, 2) : '—' }}
                                </td>

                                <td class="text-right pr-3 font-weight-bold">
                                    {{ number_format($items->sum('total'), 2) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-light">
                        <tr class="font-weight-bold" style="position: sticky; bottom: 0; z-index: 1;">

                            <td class="pl-3 py-3" colspan="3">
                                Grand Total
                            </td>

                            <td class="text-right">
                                {{ number_format($allocations->flatten(1)->where('payout_type', 6)->sum('total'), 2) }}
                            </td>


                            <td class="text-right text-success">
                                {{ number_format($allocations->flatten(1)->where('payout_type', 1)->sum('total'), 2) }}
                            </td>


                            <td class="text-right pr-3 text-teal">
                                {{ number_format($totalReinvested, 2) }}
                            </td>

                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        {{-- <div class="card-footer bg-light">
            <div class="row text-center">
                <div class="col-md-4 border-right">
                    <small class="text-muted">Total Profit</small>
                    <h5 class="text-success font-weight-bold mb-0">
                        {{ number_format($allocations->flatten(1)->where('payout_type', 1)->sum('total'), 2) }}
                    </h5>
                </div>

                <div class="col-md-4 border-right">
                    <small class="text-muted">Total Withdrawal / Settlement</small>
                    <h5 class="font-weight-bold mb-0">
                        {{ number_format($allocations->flatten(1)->where('payout_type', 6)->sum('total'), 2) }}
                    </h5>
                </div>

                <div class="col-md-4">
                    <small class="text-muted">Total Reinvested</small>
                    <h5 class="text-teal font-weight-bold mb-0">
                        AED {{ number_format($totalReinvested, 2) }}
                    </h5>
                </div>
            </div>
        </div> --}}
    </div>
@endif
{{-- @if ($investment->parentInvestment)
     <div class="alert alert-default-info ">
         <strong>Reinvestment</strong><br>
         Parent Investment:
         <a href="{{ route('investment.show', $investment->parentInvestment->id) }}" class="text-bold text-info">
             #{{ $investment->parentInvestment->investment_code }}
         </a>
     </div>
 @endif --}}
<div class="card card-outline card-info">


    <div class="card-header">
        <h3 class="card-title text-teal text-bold">
            <i class="fas fa-file-invoice-dollar mr-2"></i> Investment Details
        </h3>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered table-striped ">
                <thead class="bg-light">
                    <tr>
                        {{-- <th>#</th> --}}
                        <th>Investment Code</th>
                        <th>Company</th>
                        <th>Investment Date</th>
                        <th>Investment Amount</th>
                        <th>Investment Type</th>
                        <th>Received</th>
                        <th>Pending</th>
                        <th>Profit %</th>
                        <th>Profit</th>
                        <th>Maturity Date</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                    <tr>
                        <td>{{ $investment->investment_code }}</td>
                        <td>{{ $investment->company->company_name }}</td>
                        <td>{{ getFormattedDate($investment->investment_date) }}</td>
                        <td>{{ number_format($investment->investment_amount, 2) }} -
                            {{ $investment->investment_amount_arabic ?? ' - ' }}</td>
                        <td>{{ $investment->investment_term_type == 1 ? 'Long Term' : 'Short Term' }}</td>
                        <td class="text-success">
                            {{ number_format($investment->total_received_amount, 2) }}
                        </td>
                        <td class="text-danger">
                            {{ number_format($investment->balance_amount, 2) }}
                        </td>
                        <td class="text-info">
                            {{ $investment->profit_perc }}%
                        </td>
                        <td class="text-info">
                            {{ number_format($investment->profit_amount, 2) }}
                        </td>
                        <td>{{ getFormattedDate($investment->maturity_date) }}</td>
                        <td>
                            @if ($investment->investment_status == 1)
                                <span class="badge badge-success">Active</span>
                            @else
                                <span class="badge badge-secondary">Terminated</span>
                            @endif
                        </td>
                    </tr>

                </tbody>
            </table>
        </div>

    </div>

</div>

<div class="card card-outline card-info">


    <div class="card-header">
        <h3 class="card-title text-teal text-bold">
            <i class="fas fa-file-invoice-dollar mr-2"></i> Allocated Company
        </h3>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered table-striped ">
                <thead class="bg-light">
                    <tr>
                        <th>#</th>
                        <th>Invested Company</th>
                        <th>Allocated Amount</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($investment->companyAllocations as $item)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $item->company?->company_name ?? '-' }}</td>
                            <td>{{ number_format($item->allocated_amount, 2) }}</td>
                        </tr>
                    @empty
                        @if ($investment->invested_company_id)
                            <tr>
                                <td>1</td>
                                <td>
                                    {{ $investment->investedCompany?->company_name ?? '-' }}
                                </td>
                                <td>{{ number_format($investment->investment_amount, 2) }}</td>
                            </tr>
                        @else
                            <tr>
                                <td colspan="3" class="text-center text-muted">
                                    No company allocation recorded.
                                </td>
                            </tr>
                        @endif
                    @endforelse
                </tbody>
            </table>
        </div>

    </div>

</div>

<div class="card card-outline card-info">
    <div class="card-header">
        <h3 class="card-title text-teal text-bold">
            <i class="fas fa-user mr-2"></i> Bank Details
        </h3>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead class="bg-light">
                    <tr>
                        {{-- <th>#</th> --}}
                        <th>Bank Name</th>
                        <th>Iban</th>
                        <th>Account Number</th>

                    </tr>
                </thead>

                <tbody>
                    <tr>
                        <td>{{ $investment->companyBank->bank_name ?? ' - ' }}</td>
                        <td>{{ $investment->company_bank_iban ?? ' - ' }}</td>
                        <td>{{ $investment->company_bank_account_number ?? ' - ' }}</td>
                    </tr>

                </tbody>
            </table>
        </div>
    </div>

</div>

<div class="card card-outline card-info">
    <div class="card-header">
        <h3 class="card-title text-teal text-bold">
            <i class="fas fa-file-alt mr-2"></i> Investment Document
        </h3>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead class="bg-light">
                    <tr>
                        <th>Uploaded On</th>
                        <th>Type</th>
                        <th>File</th>
                    </tr>
                </thead>

                <tbody>
                    @if ($document)
                        <tr>
                            <td>
                                {{ $document->created_at?->format('d M Y') ?? '-' }}
                            </td>
                            <td>Contract File</td>

                            <td>
                                @if (!empty($document->investment_contract_file_path))
                                    <a href="{{ asset('storage/' . $document->investment_contract_file_path) }}"
                                        target="_blank" class="btn btn-xs btn-primary">
                                        <i class="fas fa-eye"></i> view
                                    </a>

                                    <a href="{{ asset('storage/' . $document->investment_contract_file_path) }}"
                                        download class="btn btn-xs btn-success">
                                        <i class="fas fa-download"></i>Download
                                    </a>
                                @endif

                            </td>
                        </tr>
                    @else
                        <tr>
                            <td colspan="5" class="text-center text-muted">
                                <i class="fas fa-exclamation-triangle"></i>
                                No document found for this investment
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>
</div>
@if ($investment->terminate_status !== 0)
    <div class="card card-outline card-info">
        <div class="card-header">
            <h3 class="card-title text-teal text-bold">
                <i class="fas fa-file-alt mr-2"></i> Investment Termination
            </h3>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead class="bg-light">
                        <tr>
                            <th>Termination Status</th>
                            <th>Requested Date</th>
                            <th>Duration</th>
                            <th>Termination Date</th>
                            <th>Document</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr>
                            <td>
                                @if ($investment->terminate_status == 1)
                                    <span class="badge badge-warning">Termination Requested</span>
                                @elseif($investment->terminate_status == 2)
                                    <span class="badge badge-danger">Terminated</span>
                                @endif
                            </td>
                            <td><span
                                    class="badge badge-light text-sm">{{ getFormattedDate($investment->termination_requested_date) }}</span>
                            </td>
                            <td><span
                                    class="badge badge-light text-sm text-danger">{{ $investment->termination_duration }}
                                    Days</span>
                            </td>
                            <td><span
                                    class="badge badge-light text-sm">{{ getFormattedDate($investment->termination_date) }}</span>
                            </td>
                            <td>
                                @if (!empty($investment->termination_document))
                                    <a href="{{ asset('storage/' . $investment->termination_document) }}"
                                        target="_blank" class="btn btn-xs btn-primary">
                                        <i class="fas fa-eye"></i> view
                                    </a>

                                    <a href="{{ asset('storage/' . $investment->termination_document) }}" download
                                        class="btn btn-xs btn-success">
                                        <i class="fas fa-download"></i>Download
                                    </a>
                                @endif
                            </td>

                        </tr>

                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endif

<div class="card card-outline card-info">
    <div class="card-header">
        <h3 class="card-title text-teal text-bold">
            <i class="fas fa-user mr-2"></i> Nominee Details
        </h3>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead class="bg-light">
                    <tr>
                        {{-- <th>#</th> --}}
                        <th>Nominee Name</th>
                        <th>Nominee Email</th>
                        <th>Nominee Phone</th>

                    </tr>
                </thead>

                <tbody>
                    <tr>
                        <td>{{ $investment->nominee_name ?? ' - ' }}</td>
                        <td>{{ $investment->nominee_email ?? ' - ' }}</td>
                        <td>{{ $investment->nominee_phone ?? ' - ' }}</td>
                    </tr>

                </tbody>
            </table>
        </div>
    </div>

</div>

<div class="card card-outline card-info">
    <div class="card-header">
        <h3 class="card-title text-teal font-weight-bold">
            <i class="fas fa-comments mr-2"></i> Comments
        </h3>
    </div>

    <div class="card-body">
        <div class="row">

            {{-- Annexure Comment --}}
            <div class="col-md-4 mb-3">
                <h6 class="font-weight-bold">
                    Annexure Comment
                </h6>

                <div class="border rounded p-3 bg-light h-100" style="overflow-wrap: anywhere;">
                    {{ $investment->annexure_comment ?: 'No comment available.' }}
                </div>
            </div>

            {{-- Annexure Comment Arabic --}}
            <div class="col-md-4 mb-3">
                <h6 class="font-weight-bold">
                    Annexure Comment (Arabic)
                </h6>

                <div class="border rounded p-3 bg-light h-100" dir="rtl" lang="ar"
                    style=" overflow-wrap: anywhere; text-align: right;">
                    {{ $investment->annexure_comment_ar ?: 'لا توجد تعليقات.' }}
                </div>
            </div>

            {{-- Remarks --}}
            <div class="col-md-4 mb-3">
                <h6 class="font-weight-bold">
                    Remarks
                </h6>

                <div class="border rounded p-3 bg-light h-100" style="overflow-wrap: anywhere;">
                    {{ $investment->common_comment ?: 'No remarks available.' }}
                </div>
            </div>

        </div>
    </div>
</div>



<div class="card card-outline card-info">


    <div class="card-header">
        <h3 class="card-title text-teal text-bold">
            <i class="fas fa-file-invoice-dollar mr-2"></i> Investment Renewal Record
        </h3>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered table-striped ">
                <thead class="bg-light">
                    <tr>
                        <th>#</th>
                        <th>Renewal Date</th>
                        <th>Renewal Count</th>
                        <th>Modifications</th>
                    </tr>
                </thead>

                <tbody>
                    @php
                        $renewalLogs = $investment->RenewalEditLog()->where('reason', 'renewal')->get();

                        $renewalCount = 0;
                        $previousRenewalDate = null;

                        $renewalLogs->each(function ($item) use (&$renewalCount, &$previousRenewalDate) {
                            $renewalDate = $item->created_at; //->toDateString()

                            if ($renewalDate !== $previousRenewalDate) {
                                $renewalCount++;
                                $previousRenewalDate = $renewalDate;
                            }

                            $item->renewal_count = $renewalCount;
                        });
                    @endphp
                    @forelse ($renewalLogs as $item)

                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $item->created_at?->format('d-m-Y') }}</td>
                            <td>Renewal {{ $item->renewal_count }}</td>
                            <td>
                                @if (!empty($item->changes))
                                    <table class="table table-sm table-bordered mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Field Name</th>
                                                <th>Previous value</th>
                                                <th>New value</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($item->changes as $field => $change)
                                                @php
                                                    $old = data_get($change, 'old', '-');
                                                    $new = data_get($change, 'new', '-');

                                                    //  if ($field === 'maturity_date') {
                                                    //      $old =
                                                    //          $old !== '-' && $old
                                                    //              ? \Carbon\Carbon::parse($old)->format('d/m/Y')
                                                    //              : '-';

                                                    //      $new =
                                                    //          $new !== '-' && $new
                                                    //              ? \Carbon\Carbon::parse($new)->format('d/m/Y')
                                                    //              : '-';
                                                    //  }
                                                    $label = str_replace('_', ' ', $field);

                                                    if ($field === 'maturity_date') {
                                                        $old =
                                                            $old !== '-' && $old
                                                                ? \Carbon\Carbon::parse($old)->format('d/m/Y')
                                                                : '-';
                                                        $new =
                                                            $new !== '-' && $new
                                                                ? \Carbon\Carbon::parse($new)->format('d/m/Y')
                                                                : '-';
                                                    }

                                                    if ($field === 'profit_interval_id') {
                                                        $label = 'Profit Interval';
                                                        $old = $profitIntervals->get($old, $old);
                                                        $new = $profitIntervals->get($new, $new);
                                                    }
                                                @endphp

                                                <tr>
                                                    <td class="text-capitalize">
                                                        {{ str_replace('_', ' ', $label) }}
                                                    </td>
                                                    <td>{{ $old }}</td>
                                                    <td>{{ $new }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                @else
                                    <span class="text-muted">No field modifications</span>
                                @endif
                            </td>
                        </tr>


                        {{-- @foreach ($item->schedule_changes ?? [] as $scheduleChange)
                             <tr>
                                 <td>{{ $item->created_at?->format('d-m-Y H:i') }}</td>
                                 <td>Schedule: {{ $scheduleChange['action'] ?? '-' }}</td>
                                 <td>
                                     {{ data_get($scheduleChange, 'old.profit_amount', '-') }}
                                 </td>
                                 <td>
                                     {{ data_get($scheduleChange, 'new.profit_amount', '-') }}
                                 </td>
                             </tr>
                         @endforeach --}}
                    @empty
                        <tr>
                            <td colspan="4" class="text-center">No renewal modifications found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    </div>

</div>


@php
    $selectedRenewalCount = $renewalCounts->isNotEmpty() ? $renewalCounts->max() : null;
@endphp

<div class="card card-outline card-success">
    <div class="card-header">
        <h3 class="card-title font-weight-bold">
            <i class="fas fa-file-invoice-dollar text-success mr-2"></i>
            Profit Details
        </h3>
        @if ($editableProfitRecords->contains('release_status', 'pending'))
            <div class="card-tools">
                <button type="button" class="btn btn-sm btn-warning" data-toggle="modal"
                    data-target="#editProfitAmountsModal">
                    <i class="fas fa-edit mr-1"></i> Edit Profit Records
                </button>
            </div>
        @endif

        @if ($investment->investor_novation_applied_at)
            <br>
            <small class="text-gray">Novation Applied:
                {{ getFormattedDate($investment->investor_novation_applied_at) }}</small>
        @endif

    </div>

    <div class="card-body">

        <div class="row mb-3">
            <div class="col-md-3">
                <label for="renewalFilter">Show Schedule</label>

                <select id="renewalFilter" class="form-control form-control-md">
                    <option value="">All Schedules</option>

                    @foreach ($renewalCounts as $renewalCount)
                        <option value="{{ $renewalCount }}"
                            {{ $renewalCount === $selectedRenewalCount ? 'selected' : '' }}>
                            {{ $renewalCount === 0 ? 'New Investment' : 'Renewal ' . $renewalCount }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-striped table-sm">
                <thead>
                    <tr>
                        <th style="width: 70px;">#</th>
                        <th>Profit Date</th>
                        <th>Profit Amount</th>
                        <th>Renewal Count</th>
                        <th>Release Status</th>
                        <th>Total Released</th>
                        <th>Released Date</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($profitRecords as $profitRecord)
                        @php
                            $renewalCount = (int) ($profitRecord->renewal_count ?? 0);

                        @endphp

                        <tr class="profit-record-row" data-renewal="{{ $renewalCount }}">

                            <td class="profit-row-number">
                                {{ $loop->iteration }}
                            </td>

                            <td>
                                <span class="badge badge-light text-sm">
                                    {{ getFormattedDate($profitRecord->profit_release_month) }}
                                </span>
                            </td>

                            <td>
                                <span class="badge badge-light text-sm">
                                    {{ $profitRecord->profit_amount !== null ? number_format($profitRecord->profit_amount, 2) : '-' }}
                                </span>
                            </td>

                            <td>
                                <span class="badge badge-light text-sm">
                                    {{ $renewalCount === 0 ? 'New' : 'Renewal ' . $renewalCount }}
                                </span>
                            </td>

                            <td>
                                <span class="badge badge-light text-sm text-danger">
                                    {{ toFirstCaps($profitRecord->release_status) }}
                                </span>
                            </td>

                            <td>
                                <span class="text-bold text-sm">
                                    {{ $profitRecord->released_total_amount !== null ? number_format($profitRecord->released_total_amount, 2) : '-' }}
                                </span>
                            </td>

                            <td>
                                <span class="text-bold text-sm">
                                    @php
                                        $paidDate =
                                            $profitRecord->investorPayouts?->latestPaymentDistribution?->paid_date;
                                    @endphp
                                    {{ $paidDate ? getFormattedDate($paidDate) : '-' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted">
                                No profit records found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@if (
    $editableProfitRecords->isNotEmpty() &&
        auth()->user()->hasAnyPermission(['investment.edit'], $investment->company_id))
    <div class="modal fade" id="editProfitAmountsModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <form id="editProfitAmountsForm"
                action="{{ route('investment.profit-records.update-amounts', $investment->id) }}"
                data-available="{{ $profitEdit['available_cents'] }}">
                @csrf
                <div class="modal-content">
                    <div class="modal-header bg-warning">
                        <h5 class="modal-title"><i class="fas fa-edit mr-2"></i>Edit Pending Profit Records</h5>
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                    </div>

                    <div class="modal-body">
                        <div class="table-responsive" style="max-height: 55vh;">
                            <table class="table table-bordered table-sm mb-0">
                                <thead class="bg-light">
                                    <tr>
                                        <th style="width:50px;">#</th>
                                        <th>Profit Date</th>
                                        {{-- <th>Renewal</th>
                                        <th>Status</th> --}}
                                        <th style="width:200px;">Profit Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($editableProfitRecords as $record)
                                        @php $rc = (int) ($record->renewal_count ?? 0); @endphp
                                        <tr>
                                            <td>{{ $loop->iteration }}</td>
                                            <td>
                                                <input type="text" class="form-control form-control-sm"
                                                    value="{{ getFormattedDate($record->profit_release_month) }}"
                                                    readonly>
                                            </td>
                                            {{-- <td>
                                                <input type="text" class="form-control form-control-sm"
                                                    value="{{ $rc === 0 ? 'New' : 'Renewal ' . $rc }}" readonly>
                                            </td>
                                            <td>
                                                <input type="text" class="form-control form-control-sm"
                                                    value="{{ toFirstCaps($record->release_status) }}" readonly>
                                            </td> --}}
                                            <td>
                                                <input type="hidden" name="profit_records[{{ $loop->index }}][id]"
                                                    value="{{ $record->id }}">
                                                <input type="number" step="0.01" min="0"
                                                    class="form-control form-control-sm profit-amount-input"
                                                    name="profit_records[{{ $loop->index }}][amount]"
                                                    value="{{ number_format($record->profit_amount, 2, '.', '') }}"
                                                    data-original="{{ number_format($record->profit_amount, 2, '.', '') }}"
                                                    required>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="row mt-3 text-center">
                            <div class="col">
                                <small class="text-muted d-block">Profit Amount</small>
                                <strong>{{ number_format($profitEdit['profit_cents'] / 100, 2) }}</strong>
                            </div>
                            <div class="col">
                                <small class="text-muted d-block">Paid</small>
                                <strong>{{ number_format($profitEdit['locked_cents'] / 100, 2) }}</strong>
                            </div>
                            <div class="col">
                                <small class="text-muted d-block">Available</small>
                                <strong>{{ number_format($profitEdit['available_cents'] / 100, 2) }}</strong>
                            </div>
                            <div class="col">
                                <small class="text-muted d-block">Entered Total</small>
                                <strong id="profitEnteredTotal">0.00</strong>
                            </div>
                            <div class="col">
                                <small class="text-muted d-block">Remaining</small>
                                <strong id="profitDifference">0.00</strong>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning" id="saveProfitAmountsBtn">
                            <i class="fas fa-save mr-1"></i> Update
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endif

{{-- @section('custom_js') --}}

{{-- @endsection --}}


{{-- <div class="card card-outline card-info">
     <div class="card-header">
         <h3 class="card-title text-teal text-bold">
             <i class="fas fa-file-invoice-dollar mr-2"></i> Profit Release Details
         </h3>
     </div>

     <div class="card-body p-0">
         <div class="table-responsive">
             <table class="table table-bordered table-striped ">
                 <thead class="bg-light">
                     <tr>
                         <th>Last Profit Released on</th>
                         <th>Profit Release Due on</th>
                         <th>Outstanding Profit</th>
                         <th>Payout Batch</th>
                         <th>Profit Interval</th>

                     </tr>
                 </thead>

                 <tbody>
                     <tr>
                         <td>
                             <span class="badge badge-light text-sm">
                                 {{ getFormattedDate($investment->last_profit_released_date) }}
                             </span>
                         </td>
                         <td>
                             <span class="badge badge-light text-sm">
                                 {{ getFormattedDate($investment->next_profit_release_date) ?? ' - ' }}
                             </span>
                         </td>
                         <td>
                             <span class="badge badge-light text-sm text-danger">
                                 {{ number_format($investment->outstanding_profit, 2) }}
                             </span>
                         </td>
                         <td>
                             <span class="text-bold text-sm ">
                                 {{ $investment->payoutBatch->batch_name }}
                             </span>
                         </td>
                         <td>
                             <span class="text-bold text-sm ">
                                 {{ $investment->profitInterval->profit_interval_name }}
                             </span>
                         </td>

                     </tr>

                 </tbody>
             </table>
         </div>

     </div>

 </div> --}}
