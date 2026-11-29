@extends('admin.layout.admin_master')

@section('custom_css')
    <!-- Select2 -->
    <link rel="stylesheet" href="{{ asset('assets/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">

    <!-- Tempusdominus Bootstrap 4 -->
    <link rel="stylesheet" href="{{ asset('assets/tempusdominus-bootstrap-4/css/tempusdominus-bootstrap-4.min.css') }}">

    <!-- DataTables -->
    <link rel="stylesheet" href="{{ asset('assets/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/datatables-responsive/css/responsive.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/datatables-buttons/css/buttons.bootstrap4.min.css') }}">
@endsection

@section('content')
    <div class="content-wrapper">

        <!-- Page Header -->
        <section class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1>Investment</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{ url('dashboard') }}">Home</a></li>
                            <li class="breadcrumb-item active">Investment</li>
                        </ol>
                    </div>
                </div>
            </div>
        </section>

        <!-- Main Content -->
        <section class="content">
            <div class="container-fluid">

                <div class="row">
                    <div class="col-12">
                        <div class="card">

                            <!-- Card Header -->
                            <div class="card-header">
                                <div class=" d-flex justify-content-between align-items-center">
                                    <!-- Title on the right -->
                                    <h3 class="card-title font-weight-bold m-0">Add Investment</h3>
                                    <!-- Back button on the left -->
                                    <a href="{{ route('investment.index') }}" class="btn btn-info">
                                        <i class="fas fa-arrow-left"></i> Back
                                    </a>
                                </div>
                            </div>


                            <!-- Card Body -->
                            <div class="card-body">
                                <form id="investmentForm" method="POST" enctype="multipart/form-data" novalidate>
                                    @csrf
                                    @php
                                        $mode = $mode ?? (isset($investment) ? 'edit' : 'create');
                                        $isRenewal = $mode === 'renew';
                                        $maturityDateValue = '';

                                        if (isset($investment)) {
                                            $maturityDate = !empty($investment->maturity_date)
                                                ? \Carbon\Carbon::parse($investment->maturity_date)
                                                : null;

                                            if ($isRenewal && $maturityDate) {
                                                // Assumes investment_tenure is in months.
                                                $maturityDate->addMonthsNoOverflow(
                                                    (int) $investment->investment_tenure,
                                                );
                                            }

                                            $maturityDateValue = $maturityDate ? $maturityDate->format('d-m-Y') : '';
                                        }
                                    @endphp
                                    @if (isset($investment))
                                        @method('PUT')
                                        <input type="hidden" name="investment_id" id="investment_id"
                                            value="{{ $investment->id }}">
                                    @endif

                                    <input type="hidden" name="mode" value="{{ $mode }}">

                                    <!-- ================= Investor Information ================= -->
                                    <div class="card card-outline card-info ">
                                        <div class="card-header">
                                            <h3 class="card-title font-weight-bold">Investor Information</h3>
                                        </div>

                                        <div class="card-body">
                                            <div class="row">
                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label class="asterisk">Investor</label>
                                                        <select class="form-control select2" name="investor_id"
                                                            id="investor_id" required>
                                                            <option value="">Select Investor</option>
                                                            @foreach ($data['investors'] as $investor)
                                                                <option value="{{ $investor->id }}"
                                                                    data-reference-id="{{ $investor->referral_id }}"
                                                                    data-referror="{{ $investor->referral ? $investor->referral->investor_name . ' - ' . $investor->referral->investor_code : '' }}"
                                                                    data-payout-batch-id="{{ $investor->payout_batch_id }}"
                                                                    data-profit-release-date="{{ $investor->profit_release_date }}"
                                                                    data-banks='@json($investor->investorBanks)'
                                                                    data-investments='@json($investor->total_no_of_investments)'
                                                                    {{ (isset($investment) && $investment->investor_id) || $parent['investor_id'] == $investor->id ? 'selected' : '' }}>
                                                                    {{ $investor->investor_name }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </div>

                                                </div>

                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label class="asterisk">Investment Amount</label>
                                                        <input type="number" step="0.01" class="form-control"
                                                            id="investment_amount" name="investment_amount"
                                                            placeholder="Enter Investment Amount"
                                                            value="{{ old('investment_amount', isset($investment) && $investment->investment_amount ? $investment->investment_amount : $parent['amount'] ?? '') }}"
                                                            required @readonly($isRenewal)>
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label class="asterisk">Investment Amount in Arabic(
                                                            Words)</label>
                                                        <input type="text" class="form-control arabic-input"
                                                            id="investment_amount_arabic" name="investment_amount_arabic"
                                                            placeholder="Enter Investment Amount In Arabic Words"
                                                            value="{{ old('investment_amount_arabic', isset($investment) ? $investment->investment_amount_arabic : '') }}"
                                                            required @readonly($isRenewal)>
                                                    </div>
                                                </div>

                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label class="asterisk">Received Amount</label>
                                                        <input type="number" step="0.01" class="form-control"
                                                            name="received_amount" id="received_amount"
                                                            placeholder="Enter Received Amount"
                                                            value="{{ old('received_amount', isset($investment) && $investment->received_amount ? $investment->received_amount : $parent['amount'] ?? '') }}"
                                                            @readonly($isRenewal || $paymentsCount > 1)>
                                                    </div>
                                                </div>

                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label class="asterisk">Investment Date</label>
                                                        <div class="input-group date" id="investmentdate"
                                                            data-target-input="nearest">
                                                            <input type="text" class="form-control datetimepicker-input"
                                                                name="investment_date" id="investment_date"
                                                                data-target="#investmentdate" placeholder="DD-MM-YYYY"
                                                                value="{{ old('investment_date', isset($investment->investment_date) ? \Carbon\Carbon::parse($investment->investment_date)->format('d-m-Y') : $parent['date'] ?? '') }}"
                                                                required @readonly($isRenewal)>
                                                            <div class="input-group-append" data-target="#investmentdate"
                                                                data-toggle="datetimepicker">
                                                                <div class="input-group-text">
                                                                    <i class="fa fa-calendar"></i>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                            </div>
                                        </div>
                                    </div>

                                    <!-- ================= Investment Terms ================= -->
                                    <div class="card card-outline card-info ">
                                        <div class="card-header">
                                            <h3 class="card-title font-weight-bold">Investment Terms</h3>
                                        </div>

                                        <div class="card-body">
                                            <div class="row">

                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label class="asterisk">Investment Tenure (Months)</label>
                                                        <input type="number" class="form-control"
                                                            name="investment_tenure"
                                                            value="{{ old('investment_tenure', $investment->investment_tenure ?? '') }}"
                                                            id="investment_tenure" placeholder="Invesmnet Tenure" required
                                                            @readonly($isRenewal)>
                                                    </div>
                                                </div>



                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label class="asterisk">Grace Period (Days)</label>
                                                        <input type="number" class="form-control" name="grace_period"
                                                            value="{{ old('grace_period', $investment->grace_period ?? '') }}"
                                                            id="grace_period" placeholder="Grace Period" required
                                                            @readonly($isRenewal)>
                                                    </div>
                                                </div>

                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label class="asterisk">Maturity Date</label>
                                                        <div class="input-group date" id="maturityDate"
                                                            data-target-input="nearest">
                                                            <input type="text"
                                                                class="form-control {{ $isRenewal ? '' : 'datetimepicker-input' }}"
                                                                value="{{ $isRenewal ? $maturityDateValue : old('maturity_date', $maturityDateValue) }}"
                                                                name="maturity_date" id="maturity_date" required
                                                                data-target="#maturityDate" placeholder="DD-MM-YYYY"
                                                                @readonly($isRenewal)>
                                                            @if (!$isRenewal)
                                                                <div class="input-group-append"
                                                                    data-target="#maturityDate"
                                                                    data-toggle="datetimepicker">
                                                                    <div class="input-group-text">
                                                                        <i class="fa fa-calendar"></i>
                                                                    </div>
                                                                </div>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- ================= Profit ================= -->
                                    <div class="card card-outline card-info ">
                                        <div class="card-header">
                                            <h3 class="card-title font-weight-bold">Profit Details</h3>
                                        </div>

                                        <div class="card-body">
                                            <div class="row">

                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label class="asterisk">Profit %</label>
                                                        <input type="number" step="0.000001" class="form-control"
                                                            name="profit_perc"
                                                            value="{{ old('profit_perc', $investment->profit_perc ?? '') }}"
                                                            id="profit_perc" placeholder="Profit Percentage" required>
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label>Profit Amount</label>
                                                        <input type="text" class="form-control" name="profit_amount"
                                                            value="{{ old('profit_amount', $investment->profit_amount ?? '') }}"
                                                            id="profit_amount" placeholder="Profit Amount" readonly>
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label class="asterisk">Profit Interval</label>
                                                        <select class="form-control select2" id="profit_interval_id"
                                                            name="profit_interval_id" required>
                                                            <option value="">Select Interval</option>
                                                            @foreach ($data['profitInterval'] as $interval)
                                                                <option value="{{ $interval->id }}"
                                                                    {{ old('profit_interval_id', isset($investment->profit_interval_id) ? $investment->profit_interval_id : '') == $interval->id ? 'selected' : '' }}>
                                                                    {{ $interval->profit_interval_name }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                </div>


                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label>Profit Amount per Interval</label>
                                                        <input type="text" class="form-control"
                                                            name="profit_amount_per_interval"
                                                            id="profit_amount_per_interval"
                                                            value="{{ old('profit_amount_per_interval', $investment->profit_amount_per_interval ?? '') }}"
                                                            placeholder="Profit Amount per Interval" readonly>
                                                    </div>
                                                </div>



                                                {{-- <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label class="asterisk">Profit Release Date</label>
                                                        <div class="input-group date" id="profitreleasedate"
                                                            data-target-input="nearest">
                                                            <input type="text"
                                                                class="form-control datetimepicker-input"
                                                                name="profit_release_date" id="profit_release_date"
                                                                value="{{ old('profit_release_date', isset($investment->profit_release_date) ? $investment->profit_release_date : '') }}"
                                                                data-target="#profitreleasedate" placeholder="DD-MM-YYYY">
                                                            <div class="input-group-append"
                                                                data-target="#profitreleasedate"
                                                                data-toggle="datetimepicker">
                                                                <div class="input-group-text">
                                                                    <i class="fa fa-calendar"></i>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div> --}}
                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label>Profit Release Date</label>
                                                        <select name="profit_release_date" id="profit_release_date"
                                                            class="form-control">
                                                            <option value="">Select Date</option>
                                                            @for ($i = 1; $i <= 31; $i++)
                                                                <option value="{{ $i }}"
                                                                    {{ old('profit_release_date', $investment->profit_release_date ?? '') == $i ? 'selected' : '' }}>
                                                                    {{ $i }}
                                                                </option>
                                                            @endfor
                                                        </select>
                                                    </div>
                                                </div>

                                                {{-- @dd($investment->payout_batch_id) --}}

                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label>Payout Batch</label>
                                                        <select class="form-control select2" id="payout_batch_id"
                                                            name="payout_batch_id" required>
                                                            <option value="">Select Payout Batch</option>
                                                            @foreach ($data['payoutBatches'] as $batch)
                                                                <option value="{{ $batch->id }}"
                                                                    {{ old('payout_batch_id', isset($investment->payout_batch_id) ? $investment->payout_batch_id : '') == $batch->id ? 'selected' : '' }}>
                                                                    {{ $batch->batch_name }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                </div>
                                                {{-- @dump($investment->next_profit_release_date) --}}
                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label class="asterisk">First Profit Release Date</label>
                                                        <div class="input-group date" id="firstprofitreleasedate"
                                                            data-target-input="nearest">
                                                            <input type="text"
                                                                class="form-control datetimepicker-input"
                                                                name="next_profit_release_date"
                                                                id="first_profit_release_date"
                                                                value="{{ old('next_profit_release_date', isset($investment->next_profit_release_date) ? \Carbon\Carbon::parse($investment->next_profit_release_date)->format('d-m-Y') : '') }}"
                                                                data-target="#firstprofitreleasedate"
                                                                placeholder="DD-MM-YYYY" @disabled($isRenewal)>
                                                            @if (!$isRenewal)
                                                                <div class="input-group-append"
                                                                    data-target="#firstprofitreleasedate"
                                                                    data-toggle="datetimepicker">
                                                                    <div class="input-group-text">
                                                                        <i class="fa fa-calendar"></i>
                                                                    </div>
                                                                </div>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>


                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label class="asterisk">Investor Bank</label>
                                                        <select class="form-control select2" name="investor_bank_id"
                                                            id="investor_bank_id" required>
                                                        </select>
                                                    </div>
                                                </div>





                                            </div>
                                        </div>
                                    </div>

                                    <!-- ================== profit record ================= -->

                                    <div class="card card-outline card-info">
                                        <div class="card-header">
                                            <h3 class="card-title font-weight-bold">Profit Payout Schedule</h3>
                                        </div>
                                        <div class="card-body">
                                            <table class="table table-bordered table-sm" id="profitScheduleTable">
                                                <thead>
                                                    <tr>
                                                        <th style="width:50px">#</th>
                                                        <th>Date</th>
                                                        <th>Amount</th>
                                                        <th style="width:50px"></th>
                                                    </tr>
                                                </thead>
                                                <tbody id="profitScheduleBody">

                                                    @if (isset($investment))
                                                        {{-- @foreach ($profitRecords as $i => $record)
                                                            <tr>
                                                                <td class="row-index">{{ $i + 1 }}</td>
                                                                <input type="hidden"
                                                                    name="profit_records[{{ $i }}][id]"
                                                                    class="profit-row-id" value="{{ $record->id }}">
                                                                <td>
                                                                    <div class="input-group date profit-row-date-group"
                                                                        id="profitRowDate_{{ $i }}"
                                                                        data-target-input="nearest">
                                                                        <input type="text"
                                                                            class="form-control form-control-sm datetimepicker-input profit-row-date"
                                                                            name="profit_records[{{ $i }}][date]"
                                                                            value="{{ $record->profit_release_month }}"
                                                                            placeholder="DD-MM-YYYY"
                                                                            data-target="#profitRowDate_{{ $i }}">
                                                                        <div class="input-group-append"
                                                                            data-target="#profitRowDate_{{ $i }}"
                                                                            data-toggle="datetimepicker">
                                                                            <div class="input-group-text"><i
                                                                                    class="fa fa-calendar"></i></div>
                                                                        </div>
                                                                    </div>
                                                                </td>
                                                                <td>
                                                                    <input type="number" step="0.01"
                                                                        class="form-control form-control-sm profit-row-amount"
                                                                        name="profit_records[{{ $i }}][amount]"
                                                                        value="{{ $record->profit_amount }}"
                                                                        placeholder="0.00">
                                                                </td>
                                                                <td class="text-center profit-row-delete-cell"></td>
                                                            </tr>
                                                        @endforeach --}}
                                                        @foreach ($profitRecords as $i => $record)
                                                            @php
                                                                $isPaid =
                                                                    (float) ($record->released_total_amount ?? 0) > 0;
                                                            @endphp

                                                            <tr class="{{ $isPaid ? 'profit-row-locked bg-light' : '' }}"
                                                                data-paid="{{ $isPaid ? 1 : 0 }}">
                                                                <td class="row-index">
                                                                    {{ $i + 1 }}

                                                                    @if (!$isPaid)
                                                                        <input type="hidden"
                                                                            name="profit_records[{{ $i }}][id]"
                                                                            class="profit-row-id"
                                                                            value="{{ $record->id }}">
                                                                    @endif
                                                                </td>

                                                                <td>
                                                                    <div class="input-group date profit-row-date-group"
                                                                        id="profitRowDate_{{ $i }}"
                                                                        data-target-input="nearest">
                                                                        <input type="text"
                                                                            class="form-control form-control-sm datetimepicker-input profit-row-date"
                                                                            name="profit_records[{{ $i }}][date]"
                                                                            value="{{ \Carbon\Carbon::parse($record->profit_release_month)->format('d-m-Y') }}"
                                                                            placeholder="DD-MM-YYYY"
                                                                            data-target="#profitRowDate_{{ $i }}"
                                                                            {{ $isPaid ? 'disabled' : '' }}>

                                                                        @if (!$isPaid)
                                                                            <div class="input-group-append"
                                                                                data-target="#profitRowDate_{{ $i }}"
                                                                                data-toggle="datetimepicker">
                                                                                <div class="input-group-text">
                                                                                    <i class="fa fa-calendar"></i>
                                                                                </div>
                                                                            </div>
                                                                        @else
                                                                            <div class="input-group-append">
                                                                                <div class="input-group-text text-muted"
                                                                                    title="Paid record cannot be edited">
                                                                                    <i class="fa fa-lock"></i>
                                                                                </div>
                                                                            </div>
                                                                        @endif
                                                                    </div>
                                                                </td>

                                                                <td>
                                                                    <input type="number" step="0.01" min="0"
                                                                        class="form-control form-control-sm profit-row-amount"
                                                                        name="profit_records[{{ $i }}][amount]"
                                                                        value="{{ $record->profit_amount }}"
                                                                        placeholder="0.00"
                                                                        {{ $isPaid ? 'disabled' : '' }}>
                                                                </td>

                                                                <td class="text-center profit-row-delete-cell">
                                                                    @if ($isPaid)
                                                                        <span class="badge badge-success"
                                                                            title="Paid or partially paid record">
                                                                            <i class="fa fa-lock"></i>
                                                                            Paid
                                                                        </span>
                                                                    @else
                                                                        <button type="button"
                                                                            class="btn btn-sm btn-danger remove-profit-row"
                                                                            title="Remove profit record">
                                                                            <i class="fa fa-trash"></i>
                                                                        </button>
                                                                    @endif
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    @endif
                                                </tbody>
                                                <tfoot>
                                                    <tr>
                                                        <th colspan="2" class="text-right">Total</th>
                                                        <th><span id="profitScheduleTotal">
                                                                {{ number_format($profitRecords->sum('profit_amount'), 2, '.', '') }}
                                                            </span></th>
                                                        <th></th>
                                                    </tr>
                                                </tfoot>
                                            </table>
                                            <small class="text-danger" id="profitScheduleMismatch" style="display:none;">

                                            </small>
                                        </div>
                                    </div>


                                    <!-- ================== Referral ================= -->
                                    @if (isset($investment) && $investment->investmentReferral)
                                        {{-- @dd($investment->investmentReferral); --}}
                                        <input type="hidden" name="investment_referral_id"
                                            value="{{ $investment->investmentReferral->id }}">
                                        <div class="card card-outline card-info ">
                                            <div class="card-header">
                                                <h3 class="card-title font-weight-bold">Referral Details :- <span
                                                        class="referror-det text-success">{{ $investment->investmentReferral->referrer ? $investment->investmentReferral->referrer->investor_name . ' - ' . $investment->investmentReferral->referrer->investor_code : '' }}</span>
                                                </h3>
                                            </div>

                                            <div class="card-body">
                                                <div class="row">
                                                    <div class="col-md-3">
                                                        <div class="form-group">
                                                            <label class="asterisk">Referral Commission %</label>
                                                            <input type="text" class="form-control"
                                                                name="referral_commission_perc"
                                                                id="referral_commission_perc"
                                                                value="{{ old('referral_commission_perc', $investment->investmentReferral->referral_commission_perc ?? '') }}"
                                                                placeholder="Referral Commission Percentage">
                                                        </div>
                                                    </div>
                                                    <input type="hidden" name="referral_id" id="referral_id"
                                                        value="{{ $investment->investmentReferral->investor_referror_id }}">
                                                    <div class="col-md-3">
                                                        <div class="form-group">
                                                            <label class="asterisk">Referral Commission Amount</label>
                                                            <input type="text" class="form-control"
                                                                name="referral_commission_amount"
                                                                id="referral_commission_amount"
                                                                value="{{ old('referral_commission_amount', $investment->investmentReferral->referral_commission_amount ?? '') }}"
                                                                placeholder="Referral Commission Amount">
                                                        </div>
                                                    </div>
                                                    <div class="col-md-3">
                                                        <div class="form-group">
                                                            <label class="asterisk">Referral Commission Frequency</label>
                                                            <select class="form-control select2"
                                                                name="referral_commission_frequency_id"
                                                                id="referral_commission_frequency_id">
                                                                <option value="">Select Frequency</option>
                                                                @foreach ($data['frequency'] as $freq)
                                                                    <option value="{{ $freq->id }}"
                                                                        {{ old('referral_commission_frequency_id', isset($investment->investmentReferral->referral_commission_frequency_id) ? $investment->investmentReferral->referral_commission_frequency_id : '') == $freq->id ? 'selected' : '' }}>
                                                                        {{ $freq->commission_frequency_name }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-3">
                                                        <div class="form-group">
                                                            <label class="asterisk">Payment Terms</label>
                                                            <select class="form-control select2" name="payment_terms_id"
                                                                id="payment_terms_id" @disabled($isRenewal)>
                                                                <option value="">Select Payment Term</option>
                                                                @foreach ($data['paymentTerms'] as $term)
                                                                    <option value="{{ $term->id }}"
                                                                        {{ old('payment_terms_id', isset($investment->investmentReferral->payment_terms_id) ? $investment->investmentReferral->payment_terms_id : '') == $term->id ? 'selected' : '' }}>
                                                                        {{ $term->term_name }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-3">
                                                        <div class="form-group">
                                                            <label class="asterisk">First Referral Commission Release
                                                                Date</label>
                                                            <div class="input-group date"
                                                                id="firstreferralcommissionreleasedate"
                                                                data-target-input="nearest">
                                                                <input type="text"
                                                                    class="form-control datetimepicker-input"
                                                                    name="next_referral_commission_release_date"
                                                                    id="first_referral_commission_release_date"
                                                                    value="{{ old('next_referral_commission_release_date', isset($investment->next_referral_commission_release_date) ? \Carbon\Carbon::parse($investment->next_referral_commission_release_date)->format('d-m-Y') : '') }}"
                                                                    data-target="#firstreferralcommissionreleasedate"
                                                                    placeholder="DD-MM-YYYY" @disabled($isRenewal)>
                                                                @if (!$isRenewal)
                                                                    <div class="input-group-append"
                                                                        data-target="#firstreferralcommissionreleasedate"
                                                                        data-toggle="datetimepicker">
                                                                        <div class="input-group-text">
                                                                            <i class="fa fa-calendar"></i>
                                                                        </div>
                                                                    </div>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @else
                                        <div class="card card-outline card-info " id="referral-section">
                                            <div class="card-header">
                                                <h3 class="card-title font-weight-bold">Referral Details :- <span
                                                        class="referror-det text-success"></span></h3>
                                            </div>

                                            <div class="card-body">
                                                <div class="row">
                                                    <div class="col-md-3">
                                                        <div class="form-group">
                                                            <label class="asterisk">Referral Commission %</label>
                                                            <input type="text" class="form-control"
                                                                name="referral_commission_perc"
                                                                id="referral_commission_perc"
                                                                placeholder="Referral Commission Percentage">
                                                        </div>
                                                    </div>
                                                    <input type="hidden" name="referral_id" id="referral_id">
                                                    <div class="col-md-3">
                                                        <div class="form-group">
                                                            <label class="asterisk">Referral Commission Amount</label>
                                                            <input type="text" class="form-control"
                                                                name="referral_commission_amount"
                                                                id="referral_commission_amount"
                                                                placeholder="Referral Commission Amount">
                                                        </div>
                                                    </div>
                                                    <div class="col-md-3">
                                                        <div class="form-group">
                                                            <label class="asterisk">Referral Commission Frequency</label>
                                                            <select class="form-control select2"
                                                                name="referral_commission_frequency_id"
                                                                id="referral_commission_frequency_id">
                                                                <option value="">Select Frequency</option>
                                                                @foreach ($data['frequency'] as $freq)
                                                                    <option value="{{ $freq->id }}">
                                                                        {{ $freq->commission_frequency_name }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-3">
                                                        <div class="form-group">
                                                            <label class="asterisk">Payment Terms</label>
                                                            <select class="form-control select2" name="payment_terms_id"
                                                                id="payment_terms_id">
                                                                <option value="">Select Payment Term</option>
                                                                @foreach ($data['paymentTerms'] as $term)
                                                                    <option value="{{ $term->id }}">
                                                                        {{ $term->term_name }} </option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-3">
                                                        <div class="form-group">
                                                            <label class="asterisk">First Referral Commission Release
                                                                Date</label>
                                                            <div class="input-group date"
                                                                id="firstreferralcommissionreleasedate"
                                                                data-target-input="nearest">
                                                                <input type="text"
                                                                    class="form-control datetimepicker-input"
                                                                    name="next_referral_commission_release_date"
                                                                    id="first_referral_commission_release_date"
                                                                    data-target="#firstreferralcommissionreleasedate"
                                                                    placeholder="DD-MM-YYYY" @disabled($isRenewal)>
                                                                @if (!$isRenewal)
                                                                    <div class="input-group-append"
                                                                        data-target="#firstreferralcommissionreleasedate"
                                                                        data-toggle="datetimepicker">
                                                                        <div class="input-group-text">
                                                                            <i class="fa fa-calendar"></i>
                                                                        </div>
                                                                    </div>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endif



                                    <!-- ================= Nominee & Documents ================= -->
                                    <div class="card card-outline card-info ">
                                        <div class="card-header">
                                            <h3 class="card-title font-weight-bold">Nominee</h3>
                                        </div>

                                        <div class="card-body">
                                            <div class="row">

                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label>Nominee Name</label>
                                                        <input type="text" class="form-control" name="nominee_name"
                                                            value="{{ old('nominee_name', $investment->nominee_name ?? '') }}"
                                                            placeholder="Nominee Name" @readonly($isRenewal)>
                                                    </div>
                                                </div>

                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label>Nominee Email</label>
                                                        <input type="email" class="form-control" name="nominee_email"
                                                            value="{{ old('nominee_email', $investment->nominee_email ?? '') }}"
                                                            placeholder="Nominee email" @readonly($isRenewal)>
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label>Nominee Phone</label>
                                                        <input type="number" class="form-control" name="nominee_phone"
                                                            value="{{ old('nominee_phone', $investment->nominee_phone ?? '') }}"
                                                            placeholder="Nominee Phone" @readonly($isRenewal)>
                                                    </div>
                                                </div>



                                            </div>
                                        </div>
                                    </div>

                                    <!-- ================= Comments ================= -->
                                    <div class="card card-outline card-info ">
                                        <div class="card-header">
                                            <h3 class="card-title font-weight-bold">Comments</h3>
                                        </div>

                                        <div class="card-body">
                                            <div class="row">

                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label>Annexure Comment</label>
                                                        <textarea class="form-control" rows="5" name="annexure_comment" >{{ old('annexure_comment', $investment->annexure_comment ?? '') }}</textarea>
                                                    </div>
                                                </div>

                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label>Annexure Comment (Arabic)</label>
                                                        <textarea class="form-control" rows="5" name="annexure_comment_ar">{{ old('annexure_comment_ar', $investment->annexure_comment_ar ?? '') }}</textarea>
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label>Remarks</label>
                                                        <textarea class="form-control" rows="5" name="remarks">{{ old('common_comment', $investment->common_comment ?? '') }}</textarea>
                                                    </div>
                                                </div>



                                            </div>
                                        </div>
                                    </div>

                                    <!-- ================= Company & Bank ================= -->
                                    <div class="card card-outline card-info ">
                                        <div class="card-header">
                                            <h3 class="card-title font-weight-bold">Company & Bank Details</h3>
                                        </div>

                                        <div class="card-body">
                                            <div class="row">

                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label class="asterisk">Company</label>
                                                        <select class="form-control select2" name="company_id"
                                                            id="company_id" required @disabled($isRenewal)>
                                                            <option value="">Select Company</option>
                                                            @foreach ($data['companyBanks'] as $company)
                                                                <option value="{{ $company->id }}"
                                                                    data-banks='@json($company->banks)'
                                                                    {{ old('company_id', isset($investment->company_id) ? $investment->company_id : '') == $company->id ? 'selected' : '' }}>
                                                                    {{ $company->company_name }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                </div>


                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label class="asterisk">Company Bank</label>
                                                        <select class="form-control select2" name="company_bank_id"
                                                            id="company_bank_id" required @disabled($isRenewal)>
                                                            <option value="">Select Company Bank</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                {{-- <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label class="asterisk">Invested Company</label>
                                                        <select class="form-control select2" name="invested_company_id"
                                                            id="invested_company_id" required>
                                                            <option value="">Select Company</option>
                                                            @foreach ($data['investedCompanyBanks'] as $company)
                                                                <option value="{{ $company->id }}"
                                                                    data-banks='@json($company->banks)'
                                                                    {{ old('invested_company_id', isset($investment->invested_company_id) ? $investment->invested_company_id : '') == $company->id ? 'selected' : '' }}>
                                                                    {{ $company->company_name }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                </div> --}}

                                                <div class="col-md-4">

                                                    <div class="form-group ">
                                                        <label for="iban" class="asterisk">IBAN</label>
                                                        <input type="text" name="company_bank_iban"
                                                            id="company_bank_iban" class=" form-control"
                                                            placeholder="IBAN" required @disabled($isRenewal)>
                                                    </div>
                                                </div>
                                                <div class="col-md-4">

                                                    <div class="form-group ">
                                                        <label for="account_number" class="asterisk">Account
                                                            Number</label>
                                                        <input type="text" name="company_bank_account_number"
                                                            id="company_bank_account_number" class=" form-control"
                                                            placeholder="Account Number" required @readonly($isRenewal)>
                                                    </div>
                                                </div>


                                            </div>
                                            <div class="row">
                                                <div class="col-md-12">
                                                    {{-- @php
                                                        $allocationRows = old('company_allocations');

                                                        if ($allocationRows === null) {
                                                            $allocationRows = isset($investment)
                                                                ? $investment->companyAllocations
                                                                    ->map(function ($allocation) {
                                                                        return [
                                                                            'company_id' => $allocation->company_id,
                                                                            'allocated_amount' =>
                                                                                $allocation->allocated_amount,
                                                                        ];
                                                                    })
                                                                    ->values()
                                                                    ->all()
                                                                : [];

                                                            // Existing investments using the previous single-company field.
                                                            if (
                                                                empty($allocationRows) &&
                                                                isset($investment) &&
                                                                $investment->invested_company_id
                                                            ) {
                                                                $allocationRows = [
                                                                    [
                                                                        'company_id' =>
                                                                            $investment->invested_company_id,
                                                                        'allocated_amount' =>
                                                                            $investment->investment_amount,
                                                                    ],
                                                                ];
                                                            }
                                                        }

                                                        $allocationRows = array_values(
                                                            $allocationRows ?: [
                                                                [
                                                                    'company_id' => '',
                                                                    'allocated_amount' => '',
                                                                ],
                                                            ],
                                                        );
                                                    @endphp --}}
                                                    @php
                                                        $allocationRows = old('company_allocations');

                                                        if ($allocationRows === null) {
                                                            $allocationRows = isset($investment)
                                                                ? $investment->companyAllocations
                                                                    ->map(function ($allocation) use ($investment, $isRenewal) {
                                                                        return [
                                                                            'company_id' => $allocation->company_id,
                                                                            'allocated_amount' => $isRenewal
                                                                                ? $investment->investment_amount
                                                                                : $allocation->allocated_amount,
                                                                        ];
                                                                    })
                                                                    ->values()
                                                                    ->all()
                                                                : [];

                                                            if (
                                                                empty($allocationRows) &&
                                                                isset($investment) &&
                                                                $investment->invested_company_id
                                                            ) {
                                                                $allocationRows = [[
                                                                    'company_id' => $investment->invested_company_id,
                                                                    'allocated_amount' => $investment->investment_amount,
                                                                ]];
                                                            }
                                                        }

                                                        $allocationRows = array_values(
                                                            $allocationRows ?: [[
                                                                'company_id' => '',
                                                                'allocated_amount' => '',
                                                            ]]
                                                        );
                                                    @endphp

                                                    <div class="card card-info">
                                                        {{-- <div class="card-header">
                                                            <h3 class="card-title">Company Allocations</h3>
                                                        </div> --}}

                                                        <div class="card-body">
                                                            <div class="table-responsive">
                                                                <table class="table table-bordered">
                                                                    <thead>
                                                                        <tr>
                                                                            <th class="asterisk">Invested Company </th>
                                                                            <th style="width: 30%" class="asterisk">
                                                                                Allocated Amount</th>
                                                                            <th style="width: 100px">Action</th>
                                                                        </tr>
                                                                    </thead>

                                                                    <tbody id="allocationRows">
                                                                        @foreach ($allocationRows as $index => $allocation)
                                                                            <tr>
                                                                                <td>
                                                                                    <select
                                                                                        name="company_allocations[{{ $index }}][company_id]"
                                                                                        class="form-control allocation-company"
                                                                                        aria-label="Invested company"
                                                                                        required
                                                                                        @disabled($isRenewal)>
                                                                                        <option value="">Select
                                                                                            company
                                                                                        </option>

                                                                                        @foreach ($data['investedCompanyBanks'] as $company)
                                                                                            <option
                                                                                                value="{{ $company->id }}"
                                                                                                {{ (string) ($allocation['company_id'] ?? '') === (string) $company->id ? 'selected' : '' }}>
                                                                                                {{ $company->company_name }}
                                                                                            </option>
                                                                                        @endforeach
                                                                                    </select>
                                                                                </td>

                                                                                <td>
                                                                                    <input type="number"
                                                                                        name="company_allocations[{{ $index }}][allocated_amount]"
                                                                                        class="form-control allocation-amount"
                                                                                        aria-label="Allocated amount"
                                                                                        value="{{ $allocation['allocated_amount'] ?? '' }}"
                                                                                        min="0.01"
                                                                                        max="999999999999.99"
                                                                                        step="0.01" placeholder="0.00"
                                                                                        required @readonly($isRenewal)>
                                                                                </td>

                                                                                <td>
                                                                                    <button type="button"
                                                                                        class="btn btn-outline-danger btn-sm remove-allocation"
                                                                                        @disabled($isRenewal)>
                                                                                        Remove
                                                                                    </button>
                                                                                </td>
                                                                            </tr>
                                                                        @endforeach
                                                                    </tbody>
                                                                </table>
                                                            </div>

                                                            <button type="button" id="addAllocation"
                                                                class="btn btn-info btn-sm" @disabled($isRenewal)>
                                                                <i class="fas fa-plus"></i> Add Company
                                                            </button>

                                                            <div class="row mt-3" aria-live="polite">
                                                                <div class="col-md-4">
                                                                    <strong>Investment Amount:</strong>
                                                                    <span id="allocationInvestmentTotal">0.00</span>
                                                                </div>

                                                                <div class="col-md-4">
                                                                    <strong>Total Allocated:</strong>
                                                                    <span id="allocationTotal">0.00</span>
                                                                </div>

                                                                <div class="col-md-4">
                                                                    <strong>Unallocated Amount:</strong>
                                                                    <span id="allocationRemaining">0.00</span>
                                                                </div>
                                                            </div>

                                                            <div id="allocationClientError" class="text-danger mt-2"
                                                                role="alert"></div>

                                                            <div id="allocationServerErrors" class="text-danger mt-2"
                                                                role="alert">
                                                                @foreach ($errors->getMessages() as $field => $messages)
                                                                    @if ($field === 'company_allocations' || strpos($field, 'company_allocations.') === 0)
                                                                        @foreach ($messages as $message)
                                                                            <div>{{ $message }}</div>
                                                                        @endforeach
                                                                    @endif
                                                                @endforeach
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <template id="allocationRowTemplate">
                                                        <tr>
                                                            <td>
                                                                <select name="company_allocations[__INDEX__][company_id]"
                                                                    class="form-control allocation-company"
                                                                    aria-label="Invested company" required>
                                                                    <option value="">Select company</option>

                                                                    @foreach ($data['investedCompanyBanks'] as $company)
                                                                        <option value="{{ $company->id }}">
                                                                            {{ $company->company_name }}
                                                                        </option>
                                                                    @endforeach
                                                                </select>
                                                            </td>

                                                            <td>
                                                                <input type="number"
                                                                    name="company_allocations[__INDEX__][allocated_amount]"
                                                                    class="form-control allocation-amount"
                                                                    aria-label="Allocated amount" min="0.01"
                                                                    max="999999999999.99" step="0.01"
                                                                    placeholder="0.00" required>
                                                            </td>

                                                            <td>
                                                                <button type="button"
                                                                    class="btn btn-outline-danger btn-sm remove-allocation">
                                                                    Remove
                                                                </button>
                                                            </td>
                                                        </tr>
                                                    </template>
                                                </div>

                                            </div>
                                        </div>
                                    </div>

                                    <!-- ================= Nominee & Documents ================= -->
                                    {{-- <div class="card card-outline card-info ">
                                        <div class="card-header">
                                            <h3 class="card-title font-weight-bold">Documents</h3>
                                        </div>

                                        <div class="card-body">
                                            <div class="row">
                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label>Upload Contract</label>
                                                        <input type="file" class="form-control" name="contract_file">
                                                        @if (isset($investment) && $investment->investmentDocument)
                                                            <input type="hidden" name="document_id"
                                                                value="{{ $investment->investmentDocument->id }}">
                                                            <div class="mt-2">
                                                                <strong>Existing File:</strong>
                                                                <a href="{{ asset('storage/' . $investment->investmentDocument->investment_contract_file_path) }}"
                                                                    target="_blank">
                                                                    {{ basename($investment->investmentDocument->investment_contract_file_name) }}
                                                                </a>
                                                            </div>
                                                        @endif
                                                    </div>
                                                </div>

                                            </div>
                                        </div>
                                    </div> --}}

                                    {{-- Reinvestment hidden Inputs --}}
                                    <input type="hidden" name="reinvestment_or_not" value="{{ $reinvestment }}">
                                    <input type="hidden" name="parent_investment_id"
                                        value="{{ $parent_investment_id }}">

                                    <!-- ================= Submit ================= -->
                                    <div class="text-right">
                                        <button type="submit" class="btn btn-info px-4" id="investmentSubmitButton">
                                            <i class="fa fa-save"></i> Save Investment
                                        </button>
                                    </div>

                                </form>


                            </div>

                        </div>
                    </div>
                </div>

            </div>
        </section>

    </div>
@endsection

@section('custom_js')
    <!-- Select2 -->
    <script src="{{ asset('assets/select2/js/select2.full.min.js') }}"></script>

    <!-- Moment & Date Picker -->
    <script src="{{ asset('assets/moment/moment.min.js') }}"></script>
    <script src="{{ asset('assets/tempusdominus-bootstrap-4/js/tempusdominus-bootstrap-4.min.js') }}"></script>

    <!-- DataTables -->
    <script src="{{ asset('assets/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('assets/datatables-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('assets/datatables-responsive/js/dataTables.responsive.min.js') }}"></script>
    <script src="{{ asset('assets/datatables-buttons/js/dataTables.buttons.min.js') }}"></script>
    <script src="{{ asset('assets/datatables-buttons/js/buttons.bootstrap4.min.js') }}"></script>


    <script>
        $(function() {

            // Select2
            $('.select2').select2({
                theme: 'bootstrap4'
            });

            // Date Pickers
            @if (!$isRenewal)
                $('#investmentdate').datetimepicker({
                    format: 'DD-MM-YYYY'
                });

                $('#maturityDate').datetimepicker({
                    format: 'DD-MM-YYYY'
                });
            @endif

            $('#profitreleasedate').datetimepicker({
                format: 'DD-MM-YYYY'
            });
            $('#firstprofitreleasedate').datetimepicker({
                format: 'DD-MM-YYYY'
            });

            $('#firstreferralcommissionreleasedate').datetimepicker({
                format: 'DD-MM-YYYY'
            });


        });
    </script>

    <script>
        $(document).ready(function() {
            $('#referral-section').hide();
            @if (isset($investment) || $parent['investor_id'])
                $('#investor_id').on('select2:opening', function(e) {
                    e.preventDefault();
                });
            @endif
        });

        function calculateProfit() {
            let investmentAmount = parseFloat($('#investment_amount').val()) || 0;
            let profitPerc = parseFloat($('#profit_perc').val()) || 0;

            let tenure = parseInt($('#investment_tenure').val()) || 0;

            let profitAmount = (investmentAmount * profitPerc) / 100;

            let actual_profit = profitAmount / 12 * tenure;

            // $('#profit_amount').val(profitAmount.toFixed(2));
            $('#profit_amount').val(actual_profit.toFixed(2));

        }

        $('#investment_amount').on('keyup change', function() {
            calculateProfit();
            convertAmountToArabic();
        });

        // $('#investment_tenure').on('keyup change', function() {
        //     calculateProfit();
        // });

        // convert to investment amount to words in arabic
        function convertAmountToArabic() {
            let investmentAmount = parseFloat($('#investment_amount').val()) || 0;

            if (!investmentAmount) {
                $('#investment_amount_arabic').val('');
                return;
            }
            $('#investment_amount_arabic').val(
                numberToArabicWords(investmentAmount)
            );
        }

        function calculateProfitPerInterval() {
            let profitAmount = parseFloat($('#profit_amount').val()) || 0;
            let interval = $('#profit_interval_id').val();
            let tenure = $('#investment_tenure').val();
            let divisor = 0;
            switch (interval) {
                case '1':
                    if (tenure != 12) {
                        divisor = tenure;
                    } else {
                        divisor = 12;
                    }
                    break;
                case '2':
                    divisor = 4;
                    break;
                case '3':
                    divisor = 2;
                    break;
                case '4':
                    divisor = 1;
                    break;
                case '5':
                    divisor = 6;
                    break;
            }
            if (divisor === 0) {
                $('#profit_amount_per_interval').val('');
                return;
            }

            let profitPerInterval = profitAmount / divisor;
            $('#profit_amount_per_interval').val(profitPerInterval.toFixed(2));
            // Commended because not able to adjust if the toatal of row amount is not matching
            // $('.profit-row-amount').attr('max', profitPerInterval.toFixed(2));
        }

        $('#profit_perc').on('change', function() {
            calculateProfit();
            calculateProfitPerInterval();
            updateProfitScheduleTotal();
        });

        $('#profit_amount, #profit_interval_id').on('keyup change', function() {
            calculateProfitPerInterval();
        });


        function calculateMaturityDate() {
            // alert("hi");
            let investmentDate = $('#investment_date').val();
            let tenure = parseInt($('#investment_tenure').val()) || 0;
            let grace = parseInt($('#grace_period').val()) || 0;

            if (investmentDate) {
                let parts = investmentDate.split('-');
                let dateObj = new Date(parts[2], parts[1] - 1, parts[0]);

                dateObj.setMonth(dateObj.getMonth() + tenure);

                dateObj.setDate(dateObj.getDate() + grace);

                let day = ("0" + dateObj.getDate()).slice(-2);
                let month = ("0" + (dateObj.getMonth() + 1)).slice(-2);
                let year = dateObj.getFullYear();

                $('#maturity_date').val(`${day}-${month}-${year}`);
            }
        }

        $('#investment_tenure').on('change', function() {

            calculateMaturityDate();
            syncRowsToTenure();
            calculateProfit();
            calculateProfitPerInterval();
            // Finally validate schedule total
            updateProfitScheduleTotal();
        });

        $('#grace_period').on('change keyup', function() {
            calculateMaturityDate();
            syncRowsToTenure();
            calculateFirstProfitReleaseDate();
            regenerateProfitScheduleDates();
        });


        const savedInvestmentDate = @json(isset($investment) && $investment->investment_date
                ? \Carbon\Carbon::parse($investment->investment_date)->format('d-m-Y')
                : '');
        const isEditMode = {{ isset($investment) ? 'true' : 'false' }};

        $('#investmentdate').on('change.datetimepicker', function() {

            if (isEditMode && $('#investment_date').val() === savedInvestmentDate) {
                return;
            }
            calculateMaturityDate();
            calculateFirstProfitReleaseDate();
            regenerateProfitScheduleDates();
            let term = $('#payment_terms_id').val();
            if (term) {
                calculateFirstReferralCommissionReleaseDate();
            }
        });

        function calculateReferralCommission() {
            let investmentAmount = parseFloat($('#investment_amount').val()) || 0;
            let referalprofitPerc = parseFloat($('#referral_commission_perc').val()) || 0;

            let commissionAmount = (investmentAmount * referalprofitPerc) / 100;

            $('#referral_commission_amount').val(commissionAmount.toFixed(2));
        }

        $('#referral_commission_perc,#investment_amount').on('keyup change', function() {
            calculateReferralCommission();
        });

        let editPayoutBatch = $('#payout_batch_id').val();
        let editProfitReleaseDate = $('#profit_release_date').val();

        function investorChange(selectedBankId = null) {
            let investorId = $('#investor_id').val();
            let selectedOption = $('#investor_id').find(':selected');
            let referenceId = selectedOption.data('reference-id');
            let payoutBatchId = selectedOption.data('payout-batch-id');
            let profitReleaseDate = selectedOption.data('profit-release-date');
            let banks = selectedOption.data('banks');
            let $bankSelect = $('#investor_bank_id');
            let investments = parseInt(selectedOption.data('investments')) || 0;
            // console.log(referenceId, investments);

            if (editPayoutBatch) {
                $('#payout_batch_id').val(editPayoutBatch || '').trigger('change');
            } else {
                if (payoutBatchId) {
                    $('#payout_batch_id').val(payoutBatchId).trigger('change');
                } else {
                    $('#payout_batch_id').val('').trigger('change');
                }
            }


            if (editProfitReleaseDate) {

                $('#profit_release_date').val(editProfitReleaseDate)
            } else {
                if (profitReleaseDate) {
                    $('#profit_release_date').val(profitReleaseDate);

                } else {
                    $('#profit_release_date').val('');
                }
            }
            //
            if (referenceId && referenceId > 0 && investments === 0) {
                $('#referral-section').show();
                $('#referral_id').val(referenceId);
                $('.referror-det').text(selectedOption.data('referror'));
            } else {
                $('#referral-section').hide();
            }

            // Populate investor banks
            $bankSelect.empty().append('<option value="">Select Bank</option>');
            if (!banks || banks.length === 0) return;

            $.each(banks, function(index, bank) {
                $bankSelect.append(
                    `<option value="${bank.id}">${bank.investor_bank_name} - ${bank.investor_iban}</option>`
                );
            });

            // For edit: select saved bank, otherwise primary bank
            if (selectedBankId) {
                $bankSelect.val(selectedBankId).trigger('change');
            } else {
                let primaryBank = banks.find(b => b.is_primary == 1);
                if (primaryBank) {
                    $bankSelect.val(primaryBank.id).trigger('change');
                }
            }
        }

        // On change
        $('#investor_id').on('change', function() {
            investorChange();
        });


        $('#profit_interval_id').on('change keyup', function() {
            calculateFirstProfitReleaseDate();
        });

        function calculateFirstProfitReleaseDate() {


            let investmentDate = $('#investment_date').val();
            let gracePeriod = parseInt($('#grace_period').val()) || 0;
            let profitIntervalId = $('#profit_interval_id').val();
            // let releaseDay = parseInt($('#profit_release_day').val()) || null;

            if (!investmentDate || !profitIntervalId) {
                $('#first_profit_release_date').val('');
                return;
            }

            // Only calculate
            // if the input is empty
            // let firstProfitInput = $('#first_profit_release_date');
            // if (firstProfitInput.val().trim() !== '') {
            //     return; // keep existing value
            // }

            let parts = investmentDate.split('-');
            let date = new Date(parts[2], parts[1] - 1, parts[0]);

            if (isNaN(date.getTime())) {
                $('#first_profit_release_date').val('');
                return;
            }
            // console.log('grace period', gracePeriod);

            if (gracePeriod == 0) {
                date.setDate(date.getDate() + 30);

            } else {
                date.setDate(date.getDate() + gracePeriod);

            }

            // console.log("Date after grace period:", date);

            switch (profitIntervalId) {
                case '1':
                    date.setMonth(date.getMonth());
                    break;
                case '2':
                    date.setMonth(date.getMonth() + 3);
                    break;
                case '3':
                    date.setMonth(date.getMonth() + 6);
                    break;
                case '4':
                    date.setFullYear(date.getFullYear() + 1);
                    break;
                case '5':
                    date.setMonth(date.getMonth() + 2);
                    break;
            }


            let d = String(date.getDate()).padStart(2, '0');
            let m = String(date.getMonth() + 1).padStart(2, '0');
            let y = date.getFullYear();


            $('#first_profit_release_date').val(`${d}-${m}-${y}`);
            // $('#first_referral_commission_release_date').val(`${d}-${m}-${y}`);
        }


        // On page load for edit
        let selectedInvestorBankId = "{{ old('investor_bank_id', $investment->investor_bank_id ?? '') }}";
        @php
            $investorId = old('investor_id', isset($investment) ? $investment->investor_id : $parent['investor_id'] ?? '');
        @endphp

        $('#investor_id').val("{{ old('investor_id', $investorId) }}").trigger('change');
        investorChange(selectedInvestorBankId);


        function companyChange(selectedBankId = null) {
            let companyId = $('#company_id').val();
            let selectedOption = $('#company_id option:selected');
            let banks = selectedOption.data('banks');
            let $bankSelect = $('#company_bank_id');

            $bankSelect.empty().append('<option value="">Select Bank</option>');

            if (!banks || banks.length === 0) {
                return;
            }

            $.each(banks, function(index, bank) {
                $bankSelect.append(
                    `<option value="${bank.id}">${bank.bank_name}</option>`
                );
            });

            // Select the bank if provided (for edit)
            if (selectedBankId) {
                $bankSelect.val(selectedBankId).trigger('change');
            }
        }

        // On page load for edit
        let selectedCompanyBankId = "{{ old('company_bank_id', $investment->company_bank_id ?? '') }}";
        $('#company_id').val("{{ old('company_id', $investment->company_id ?? '') }}").trigger('change');
        companyChange(selectedCompanyBankId);

        // When user changes company
        $('#company_id').on('change', function() {
            companyChange();
        });


        let existing_iban = "{{ old('company_bank_iban', $investment->company_bank_iban ?? '') }}";
        let existing_account_number =
            "{{ old('company_bank_account_number', $investment->company_bank_account_number ?? '') }}";
        if (existing_account_number) {
            $('#company_bank_account_number').val(existing_account_number);
        }
        if (existing_iban) {
            $('#company_bank_iban').val(existing_iban);
        }

        // Store original bank id from investment table
        let existing_bank_id = "{{ old('company_bank_id', $investment->company_bank_id ?? '') }}";


        function companyBankChange() {
            let bankId = $('#company_bank_id').val();
            let selectedOption = $('#company_id option:selected');
            let banks = selectedOption.data('banks');

            // If user selected the same bank as in investment table
            // show investment table values
            if (existing_bank_id && bankId == existing_bank_id) {
                $('#company_bank_iban').val(existing_iban);
                $('#company_bank_account_number').val(existing_account_number);
                return;
            }

            if (banks && bankId) {
                // Find the selected bank from the banks array
                let selectedBank = banks.find(bank => bank.id == bankId);

                if (selectedBank) {
                    $('#company_bank_iban').val(selectedBank.iban);
                    $('#company_bank_account_number').val(selectedBank.account_number);
                } else {
                    $('#company_bank_iban').val('');
                    $('#company_bank_account_number').val('');
                }
            } else {
                $('#company_bank_iban').val('');
                $('#company_bank_account_number').val('');
            }
        }

        $('#company_bank_id').on('change', function() {
            companyBankChange();
        });
    </script>
    <script>
        function validateReceivedAmount() {
            let investment = parseFloat($('#investment_amount').val()) || 0;
            let received = parseFloat($('#received_amount').val()) || 0;

            if (received > investment) {
                Swal.fire({
                    icon: 'warning',
                    text: 'Received Amount cannot be greater than Investment Amount.',
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 2500,
                });
                $('#investmentForm button[type="submit"]').attr('disabled', true);
            } else {
                $('#investmentForm button[type="submit"]').attr('disabled', false);
            }
        }

        $('#investment_amount, #received_amount').on('input', function() {
            validateReceivedAmount();
        });
    </script>

    <script>
        $('#investmentForm').on('submit', function(e) {
            e.preventDefault();

            if (!window.validateInvestmentAllocations()) {
                return;
            }

            // HTML5 validation
            // if (!this.checkValidity()) {
            //     // Trigger native browser validation UI
            //     this.reportValidity();
            //     return;
            // }
            const form = this;


            // let invalidFields = $("#investmentForm").find('.is-invalid');
            // alert(invalidFields);
            // console.log(invalidFields)


            // if ($("#investmentForm").find('.is-invalid').length > 0) {
            //     toastr.error('Please fill all required fields before submitting.');
            //     return;
            // }

            // Run custom validation
            if (!validateFormFields(form)) {
                // Optional: scroll to first error
                const firstError = form.querySelector('.is-invalid');
                if (firstError) {
                    firstError.scrollIntoView({
                        behavior: 'smooth',
                        block: 'center'
                    });
                    Swal.fire({
                        icon: 'warning',
                        title: 'Incomplete Step',
                        text: 'Please complete all required inputs.',
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 2500,
                    });
                }
                return;
            }
            validateReceivedAmount();



            let investmentId = $('#investment_id').val();
            let url = investmentId ?
                "{{ route('investment.update', ':id') }}".replace(':id', investmentId) :
                "{{ route('investment.store') }}";

            let formData = new FormData(this);
            if (investmentId) {
                formData.append('_method', 'PUT');
            }
            showLoader();

            $.ajax({
                url: url,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                beforeSend: function() {
                    // Optional: disable submit button
                    $('#investmentForm button[type="submit"]').attr('disabled', true);
                },
                success: function(response) {
                    // Handle success
                    hideLoader();

                    toastr.success(response.message);

                    $('#investmentForm')[0].reset();
                    $('.select2').val(null).trigger('change');
                    $('#referral-section').hide();
                    window.location.href = "{{ route('investment.index') }}";
                },
                error: function(xhr) {
                    // Handle error
                    hideLoader();

                    let errMsg = 'Something went wrong!';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errMsg = xhr.responseJSON.message;
                    }

                    if (xhr.status === 422) {
                        const container = $('#allocationServerErrors').empty();
                        const errors = xhr.responseJSON?.errors || {};

                        Object.entries(errors).forEach(function([field, messages]) {
                            if (
                                field === 'company_allocations' ||
                                field.startsWith('company_allocations.')
                            ) {
                                messages.forEach(function(message) {
                                    $('<div>').text(message).appendTo(container);
                                });
                            }
                        });
                    }
                    toastr.error(errMsg);
                },
                complete: function() {
                    $('#investmentForm button[type="submit"]').attr('disabled', false);
                }
            });

        });
    </script>
    <script>
        // $('#firstprofitreleasedate').on('change.datetimepicker', function(e) {
        //     // e.date is a moment object
        //     let fp_date = e.date ? e.date.format('DD-MM-YYYY') : '';
        //     let $commission = $('#first_referral_commission_release_date');

        //     if (!$commission.val()) {
        //         $commission.val(fp_date);
        //     }
        // });
    </script>
    <script>
        function validateFormFields(form) {
            let isValid = true;

            form.querySelectorAll('[required]:not([type="radio"])').forEach(field => {
                // Skip hidden fields
                if (field.offsetParent === null) return;

                if (!field.checkValidity()) {
                    field.classList.add('is-invalid');
                    field.classList.remove('is-valid');
                    isValid = false;
                } else {
                    field.classList.add('is-valid');
                    field.classList.remove('is-invalid');
                }
            });

            // Validate Select2 fields
            $(form).find('select.select2[required]').each(function() {
                if (!$(this).is(':visible')) return;

                const value = $(this).val();
                const container = $(this).next('.select2-container');

                if (!value || value.length === 0) {
                    container.addClass('is-invalid').removeClass('is-valid');
                    isValid = false;
                } else {
                    container.addClass('is-valid').removeClass('is-invalid');
                }
            });

            return isValid;
        }
    </script>
    <script>
        $('#referral_commission_frequency_id, #payment_terms_id').on('change keyup', function() {
            calculateFirstReferralCommissionReleaseDate();
        });

        function calculateFirstReferralCommissionReleaseDate() {
            let freq = $('#referral_commission_frequency_id').val();
            let term = $('#payment_terms_id').val();
            let inv_date = $('#investment_date').val();
            let gp = parseInt($('#grace_period').val(), 10);

            // console.log('in,gp', inv_date, gp);

            // Parse DD-MM-YYYY from datepicker
            let parts = inv_date.split('-'); // ["10", "02", "2026"]
            let investmentDate = new Date(parts[2], parts[1] - 1, parts[0]);

            let releaseDate = new Date(investmentDate);
            let formattedDate = '';

            // Decide how many days to add based on term
            let daysToAdd = 0;

            switch (term) {
                case '1': // end of year
                    daysToAdd = gp + 365;
                    break;
                case '2': // monthly
                case '3': // on contract date
                case '5': // twice in a year
                    daysToAdd = gp;
                    break;
                case '4': // every two months
                    // daysToAdd = gp + 60; // example logic
                    daysToAdd = gp;
                    break;
                default:
                    daysToAdd = gp;
            }

            // Add the total days
            releaseDate.setDate(releaseDate.getDate() + daysToAdd);

            // Format as DD-MM-YYYY
            let day = String(releaseDate.getDate()).padStart(2, '0');
            let month = String(releaseDate.getMonth() + 1).padStart(2, '0');
            let year = releaseDate.getFullYear();

            formattedDate = `${day}-${month}-${year}`;

            // Set the input value
            $('#first_referral_commission_release_date').val(formattedDate);
        }
    </script>

    {{-- profit record script --}}
    <script>
        function regenerateProfitScheduleDates() {

            /*
             * Keep all database dates unchanged on the edit page.
             */
            if (isEditMode) {
                return;
            }

            let baseDate = calculateProfitEligibleDate();
            // console.log('calculateProfitEligibleDate', baseDate);

            if (!baseDate || isNaN(baseDate.getTime())) {
                return;
            }

            // for (let i = 0; i < profitRowUid; i++) {
            //     let $group = $('#profitRowDate_' + i);
            //     if (!$group.length) continue; // row may have been deleted

            //     let d = new Date(baseDate);
            //     d.setMonth(d.getMonth() + i); // row 0 = base date, each next row +1 month

            //     let dp = $group.data('DateTimePicker');
            //     if (dp) {
            //         dp.date(moment(formatDMY(d), 'DD-MM-YYYY'));
            //     } else {
            //         $group.find('input').val(formatDMY(d));
            //     }
            // }

            $('#profitScheduleBody tr').each(function(index) {
                const $row = $(this);

                /*
                 * Never change the date of a paid record.
                 */
                if ($row.data('paid') == 1) {
                    return;
                }

                const $group = $row.find('.profit-row-date-group');

                if (!$group.length) {
                    return;
                }

                let date = new Date(baseDate);
                date.setMonth(date.getMonth() + index);

                const dateValue = formatDMY(date);
                const datePicker = $group.data('DateTimePicker');

                if (datePicker) {
                    datePicker.date(
                        moment(dateValue, 'DD-MM-YYYY')
                    );
                } else {
                    $group.find('.profit-row-date').val(dateValue);
                }
            });
        }

        function calculateProfitEligibleDate() {
            let investmentDate = $('#investment_date').val();
            let grace = parseInt($('#grace_period').val()) || 0;

            if (grace == 0) {
                grace = 30;
            } else {
                grace = grace;
            }

            if (investmentDate) {
                let parts = investmentDate.split('-');
                let dateObj = new Date(parts[2], parts[1] - 1, parts[0]);
                dateObj.setDate(dateObj.getDate() + grace);
                // dateObj.setMonth(dateObj.getMonth() + 1);

                return dateObj;
            }

            return new Date();
        }

        function parseDMY(str) {
            let p = str.split('-');
            return new Date(p[2], p[1] - 1, p[0]);
        }

        function formatDMY(date) {
            let day = ("0" + date.getDate()).slice(-2);
            let month = ("0" + (date.getMonth() + 1)).slice(-2);
            let year = date.getFullYear();

            return `${day}-${month}-${year}`;
        }


        function nextRowDate() {
            // let step = getIntervalStepMonths();
            let $lastRow = $('#profitScheduleBody tr:last');

            if ($lastRow.length) {
                let lastDate = parseDMY($lastRow.find('.profit-row-date').val());
                lastDate.setMonth(lastDate.getMonth() + 1);
                return lastDate;
            }

            return calculateProfitEligibleDate();
        }

        function initRowDatePicker($row) {
            const $input = $row.find('.profit-row-date');
            /*
             * Paid or partially paid records are displayed but their
             * date picker must not be initialized.
             */
            if ($row.data('paid') == 1 || $input.prop('disabled')) {
                return;
            }

            $row.find('.profit-row-date-group').datetimepicker({
                format: 'DD-MM-YYYY'
            });
        }

        function destroyRowDatePicker($row) {
            let $dp = $row.find('.profit-row-date-group');
            if ($dp.data('DateTimePicker')) {
                $dp.data('DateTimePicker').destroy();
            }
        }

        let profitRowUid = 0; // unique id counter for dynamically added rows

        function addProfitRow(forceAdd = false) {
            if (isEditMode && !forceAdd) {
                return;
            }

            let rowDate = nextRowDate();
            let uid = `profitRowDate_${profitRowUid++}`;

            let $row = $(`
                <tr>
                    <td class="row-index"></td>
                    <td>
                        <div class="input-group date profit-row-date-group" id="${uid}" data-target-input="nearest">
                            <input type="text"
                                class="form-control form-control-sm datetimepicker-input profit-row-date"
                                name="profit_records[__i__][date]" value="${formatDMY(rowDate)}"
                                placeholder="DD-MM-YYYY" data-target="#${uid}">
                            <div class="input-group-append" data-target="#${uid}" data-toggle="datetimepicker">
                                <div class="input-group-text"><i class="fa fa-calendar"></i></div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <input type="number" step="0.01" class="form-control form-control-sm profit-row-amount"
                            name="profit_records[__i__][amount]" placeholder="0.00">
                    </td>
                    <td class="text-center profit-row-delete-cell"></td>
                </tr>
            `);

            $('#profitScheduleBody').append($row);
            initRowDatePicker($row);
            reindexProfitRows();
        }

        function reindexProfitRows() {
            $('#profitScheduleBody tr').each(function(i) {
                $(this).find('.row-index').text(i + 1);
                $(this).find('.profit-row-date').attr('name', `profit_records[${i}][date]`);
                $(this).find('.profit-row-amount').attr('name', `profit_records[${i}][amount]`);
            });
        }

        function calculateDisplayedProfitTotal() {
            let sum = 0;

            $('#profitScheduleBody .profit-row-amount')
                .each(function() {
                    const amount = parseFloat($(this).val());

                    if (!isNaN(amount)) {
                        sum += amount;
                    }
                });

            return Math.round(
                (sum + Number.EPSILON) * 100
            ) / 100;
        }

        function updateProfitScheduleTotal() {
            let totalProfit =
                parseFloat($('#profit_amount').val()) || 0;

            let sum = calculateDisplayedProfitTotal();

            totalProfit = Math.round(
                (totalProfit + Number.EPSILON) * 100
            ) / 100;

            let tenure =
                parseInt($('#investment_tenure').val(), 10) || 0;

            let currentCount =
                $('#profitScheduleBody tr').length;

            if (currentCount !== tenure) {
                $('#investmentSubmitButton').prop(
                    'disabled',
                    true
                );

                const difference = Math.abs(
                    currentCount - tenure
                );

                $('#profitScheduleMismatch')
                    .text(
                        `Tenure is ${tenure} months, but there are ${currentCount} profit records. Difference: ${difference}.`
                    )
                    .show();

                $('#profitScheduleTotal').text(
                    sum.toFixed(2)
                );

                return;
            }

            const amountDifference = Math.abs(
                totalProfit - sum
            );

            if (amountDifference > 0.01) {
                $('#investmentSubmitButton').prop(
                    'disabled',
                    true
                );

                $('#profitScheduleMismatch')
                    .text(
                        `Mismatch: records total differs from Profit Amount by ${amountDifference.toFixed(2)}`
                    )
                    .show();
            } else {
                $('#profitScheduleMismatch').hide();

                $('#investmentSubmitButton').prop(
                    'disabled',
                    false
                );
            }

            $('#profitScheduleTotal').text(
                sum.toFixed(2)
            );
        }

        // delete buttons only appear when there are MORE rows than tenure (i.e. tenure was reduced)
        // function updateDeleteButtonsVisibility() {
        //     let tenure = parseInt($('#investment_tenure').val()) || 0;
        //     let currentCount = $('#profitScheduleBody tr').length;

        //     if (currentCount > tenure) {
        //         // console.log(currentCount, tenure)
        //         $('#profitScheduleBody tr').each(function() {
        //             let $cell = $(this).find('.profit-row-delete-cell');
        //             if (!$cell.find('.remove-profit-row').length) {
        //                 $cell.html(`
    //             <button type="button" class="btn btn-danger btn-sm remove-profit-row" title="Delete" data-toggle="tooltip">
    //                 <i class="fa fa-trash"></i>
    //             </button>
    //         `);
        //             }
        //         });
        //         showTenureMismatch(currentCount, tenure);
        //     } else {
        //         // console.log("hide called");
        //         // console.log(currentCount, tenure)
        //         $('.profit-row-delete-cell').empty();
        //         // hideTenureMismatch();
        //         $('#profitScheduleTenureMismatch').remove();
        //     }
        //     updateProfitScheduleTotal();

        // }

        function updateDeleteButtonsVisibility() {
            const tenure =
                parseInt($('#investment_tenure').val(), 10) || 0;

            const currentCount =
                $('#profitScheduleBody tr').length;

            $('#profitScheduleBody tr').each(function() {
                const $row = $(this);
                const $cell = $row.find(
                    '.profit-row-delete-cell'
                );

                if ($row.data('paid') == 1) {
                    /*
                     * Preserve the Paid badge and never add a delete button.
                     */
                    $cell.html(`
                <span
                    class="badge badge-success"
                    title="Paid or partially paid record"
                >
                    <i class="fa fa-lock"></i>
                    Paid
                </span>
            `);

                    return;
                }

                if (currentCount > tenure) {
                    if (!$cell.find('.remove-profit-row').length) {
                        $cell.html(`
                    <button
                        type="button"
                        class="btn btn-danger btn-sm remove-profit-row"
                        title="Delete"
                        data-toggle="tooltip"
                    >
                        <i class="fa fa-trash"></i>
                    </button>
                `);
                    }
                } else {
                    /*
                     * Clear delete controls only from editable rows.
                     * Do not clear locked-row badges.
                     */
                    $cell.empty();
                }
            });

            if (currentCount > tenure) {
                showTenureMismatch(currentCount, tenure);
            } else {
                $('#profitScheduleTenureMismatch').remove();
            }

            updateProfitScheduleTotal();
        }

        function showTenureMismatch(currentCount, tenure) {
            let extra = currentCount - tenure;
            let $msg = $('#profitScheduleTenureMismatch');
            if (!$msg.length) {
                // alert("test");
                // $msg = $(`<small class="text-warning d-block" id="profitScheduleTenureMismatch"></small>`);
                // $('#profitScheduleMismatch').after($msg);
                // console.log('alert showtenuremistch');
                toastr.error(`Row total does not match Total Profit Amount.`);
                $('#investmentSubmitButton').prop('disabled', true);
            }
            $msg.text(`Tenure reduced — remove ${extra} row(s) manually using the delete button.`).show();
        }

        // function hideTenureMismatch() {
        //     $('#profitScheduleTenureMismatch').remove();
        //     $('#investmentSubmitButton').prop('disabled', false);
        // }

        // sync row count to tenure: add rows if increased; on decrease, DON'T auto-remove -
        // just expose delete buttons so the user picks which row(s) to delete
        function syncRowsToTenure() {
            let tenure = parseInt($('#investment_tenure').val()) || 0;
            let currentCount = $('#profitScheduleBody tr').length;

            /*
             * Create schedule rows only for a new investment.
             *
             * During edit, every row must come from the database.
             */
            if (!isEditMode && tenure > currentCount) {
                for (let index = currentCount; index < tenure; index++) {
                    addProfitRow();
                }
            }

            if (isEditMode && currentCount < tenure) {
                $('#profitScheduleMismatch').text(
                    `Only ${currentCount} database profit records were found. Expected ${tenure}.`).show();

                $('#investmentSubmitButton').prop('disabled', true);
            }

            updateDeleteButtonsVisibility();


            // tenure < currentCount: leave rows/amounts untouched, just reveal delete buttons below

            updateDeleteButtonsVisibility();
        }


        // manual row delete (only visible when tenure was reduced)
        // $(document).on('click', '.remove-profit-row', function() {
        //     let $row = $(this).closest('tr');
        //     // destroyRowDatePicker($row);

        //     let $idInput = $row.find('.profit-row-id');
        //     let recordId = $idInput.length ? $idInput.val() : null;
        //     // alert(recordId);
        //     if (recordId) {
        //         removeProfitRecordFromTable(recordId, $row);
        //     } else {
        //         removeRowFromDom($row);
        //         return;
        //     }

        //     // reindexProfitRows();
        //     // updateProfitScheduleTotal();

        //     // let tenure = parseInt($('#investment_tenure').val()) || 0;
        //     // let currentCount = $('#profitScheduleBody tr').length;

        //     // if (currentCount < tenure) {
        //     //     // deleted past the target - resync tenure field down rather than silently regenerating
        //     //     $('#investment_tenure').val(currentCount);
        //     // }

        //     // updateDeleteButtonsVisibility();
        // });

        $(document).on(
            'click',
            '.remove-profit-row',
            function() {
                const $row = $(this).closest('tr');

                if ($row.data('paid') == 1) {
                    toastr.error(
                        'Paid profit records cannot be deleted.'
                    );

                    return;
                }

                const $idInput = $row.find('.profit-row-id');

                const recordId = $idInput.length ?
                    $idInput.val() :
                    null;

                if (recordId) {
                    removeProfitRecordFromTable(
                        recordId,
                        $row
                    );
                } else {
                    removeRowFromDom($row);
                }
            }
        );

        function removeRowFromDom($row) {
            destroyRowDatePicker($row);
            $row.remove();

            reindexProfitRows();
            updateProfitScheduleTotal();

            let tenure = parseInt($('#investment_tenure').val()) || 0;
            let currentCount = $('#profitScheduleBody tr').length;

            if (currentCount < tenure) {
                $('#investment_tenure').val(currentCount);
            }

            updateDeleteButtonsVisibility();
        }

        $(document).on('change.datetimepicker', '#profitRowDate_0', function() {
            /*
             * On edit, allow each unpaid date to be changed separately.
             * Do not overwrite all following database records.
             */
            if (isEditMode) {
                return;
            }
            calculateProfitDates();
        });

        // function calculateProfitDates() {
        //     for (let i = 1; i < profitRowUid; i++) {

        //         let startDateVal = $('#profitRowDate_' + (i - 1)).find('input').val();
        //         // let step = getIntervalStepMonths();
        //         // console.log('startDateVal', parseDMY(startDateVal));
        //         let startDate = parseDMY(startDateVal);

        //         if (!startDate || isNaN(startDate.getTime())) {
        //             return;
        //         }
        //         let $group = $('#profitRowDate_' + i);
        //         if (!$group.length) continue; // row may have been deleted

        //         let d = new Date(startDate);
        //         // console.log('date before month', formatDMY(d));
        //         d.setMonth(d.getMonth() + 1);
        //         // console.log('date', formatDMY(d));
        //         let dp = $group.data('DateTimePicker');
        //         if (dp) {
        //             dp.date(moment(formatDMY(d), 'DD-MM-YYYY'));
        //         } else {
        //             $group.find('input').val(formatDMY(d));
        //         }

        //     }
        // }

        let updatingProfitDates = false;

        // Calendar selection.
        $(document).on(
            'change.datetimepicker',
            '#profitScheduleBody .profit-row-date-group',
            function() {
                handleFirstProfitDateChange(
                    $(this).find('.profit-row-date')[0]
                );
            }
        );

        // Manually typed date.
        $(document).on(
            'change',
            '#profitScheduleBody .profit-row-date',
            function() {
                handleFirstProfitDateChange(this);
            }
        );

        function handleFirstProfitDateChange(input) {
            if (updatingProfitDates || !input) {
                return;
            }

            const firstInput = $('#profitScheduleBody .profit-row-date').first()[0];

            // Only changing the first schedule date updates subsequent dates.
            if (input !== firstInput || $(input).is(':disabled, [readonly]')) {
                return;
            }

            calculateProfitDates();
        }

        function calculateProfitDates() {
            if (updatingProfitDates) {
                return;
            }

            const $rows = $('#profitScheduleBody tr').filter(function() {
                return $(this).find('.profit-row-date').length > 0;
            });

            const $firstRow = $rows.first();

            if (!$firstRow.length || $firstRow.data('paid') == 1) {
                return;
            }

            const firstDate = moment(
                $firstRow.find('.profit-row-date').val(),
                'DD-MM-YYYY',
                true
            );

            if (!firstDate.isValid()) {
                return;
            }

            updatingProfitDates = true;

            try {
                $rows.each(function(index) {
                    if (index === 0) {
                        return;
                    }

                    const $row = $(this);
                    const $input = $row.find('.profit-row-date');

                    // Preserve paid and locked records.
                    if (
                        $row.data('paid') == 1 ||
                        $input.is(':disabled, [readonly]')
                    ) {
                        return;
                    }

                    // Calculate from the first date to prevent month-end drift.
                    const nextDate = firstDate.clone().add(index, 'months');

                    const $group = $row.find('.profit-row-date-group');
                    const datePicker = $group.data('DateTimePicker');

                    if (datePicker) {
                        datePicker.date(nextDate);
                    } else {
                        $input.val(nextDate.format('DD-MM-YYYY'));
                    }
                });
            } finally {
                updatingProfitDates = false;
            }
        }

        // manual per-row amount edit - only refresh total/mismatch, don't touch other rows
        $(document).on('input', '.profit-row-amount', function() {
            let max = parseFloat($(this).attr('max'));
            let val = parseFloat($(this).val());
            let total_prof = $('#profit_amount').val();
            let total_prof_interval = $('#profitScheduleTotal').val();

            if (!isNaN(max) && !isNaN(val) && val > max) {
                $(this).val(max);
                // if toatl of rows is not matching sometimes need to exceed the amount
                if (total_prof == total_prof_interval) {
                    toastr.error(`Amount cannot exceed ${max.toFixed(2)} for this row.`);

                }
            }

            updateProfitScheduleTotal();
        });

        $(function() {
            let $existingRows = $('#profitScheduleBody tr');
            // console.log($existingRows);
            if ($existingRows.length) {
                profitRowUid = $existingRows.length; // continue uid sequence after prefilled rows
                $existingRows.each(function() {
                    initRowDatePicker($(this));
                });
                updateProfitScheduleTotal();
                updateDeleteButtonsVisibility();
            }
        });

        function removeProfitRecordFromTable(recordId, $row) {
            // Existing DB record - confirm, then delete via AJAX
            Swal.fire({
                icon: 'warning',
                title: 'Delete this profit record?',
                text: 'This will permanently remove the payout record from the database.',
                showCancelButton: true,
                confirmButtonText: 'Yes, delete it',
                cancelButtonText: 'Cancel',
                confirmButtonColor: '#dc3545',
            }).then((result) => {
                if (!result.isConfirmed) return;

                showLoader();

                $.ajax({
                    url: "{{ route('investment.profitRecord.destroy', ':id') }}".replace(':id',
                        recordId),
                    type: 'POST', // Laravel method-spoofed DELETE
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content'),
                        _method: 'DELETE'
                    },
                    success: function(response) {
                        hideLoader();
                        toastr.success(response.message || 'Profit record deleted.');
                        removeRowFromDom($row);
                    },
                    error: function(xhr) {
                        hideLoader();
                        let errMsg = 'Failed to delete profit record.';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errMsg = xhr.responseJSON.message;
                        }
                        toastr.error(errMsg);
                    }
                });
            });
        }
    </script>

    <script>
        $(function() {
            const rows = document.getElementById('allocationRows');
            const form = rows.closest('form');
            const investmentInput = form.querySelector('[name="investment_amount"]');
            const template = document.getElementById('allocationRowTemplate');

            let nextIndex = rows.rows.length;

            function toCents(value) {
                const text = String(value ?? '').trim();

                if (!/^\d{1,12}(?:\.\d{1,2})?$/.test(text)) {
                    return null;
                }

                const [whole, fraction = ''] = text.split('.');

                return Number(whole) * 100 +
                    Number(fraction.padEnd(2, '0'));
            }

            function formatCents(cents) {
                return (cents / 100).toLocaleString('en-US', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
            }

            function refreshAllocations() {
                const investmentCents = toCents(investmentInput.value);
                let totalCents = 0;
                let invalidAmount = false;
                let duplicateCompany = false;
                const selectedCompanies = new Set();

                rows.querySelectorAll('.allocation-company').forEach(function(select) {
                    select.setCustomValidity('');

                    if (!select.value) {
                        return;
                    }

                    if (selectedCompanies.has(select.value)) {
                        duplicateCompany = true;
                        select.setCustomValidity('This company is already selected.');
                    }

                    selectedCompanies.add(select.value);
                });

                const amountInputs = rows.querySelectorAll('.allocation-amount');

                amountInputs.forEach(function(input) {
                    input.setCustomValidity('');

                    const cents = toCents(input.value);

                    if (cents === null || cents <= 0) {
                        invalidAmount = true;

                        if (input.value !== '') {
                            input.setCustomValidity(
                                'Enter a positive amount with up to two decimal places.'
                            );
                        }

                        return;
                    }

                    totalCents += cents;
                });

                const overAllocated =
                    investmentCents !== null && totalCents > investmentCents;

                const underAllocated =
                    investmentCents !== null && totalCents < investmentCents;

                if (overAllocated && amountInputs.length) {
                    amountInputs[amountInputs.length - 1].setCustomValidity(
                        'Total allocations cannot exceed the investment amount.'
                    );
                }

                $('#allocationInvestmentTotal').text(
                    investmentCents === null ? '—' : formatCents(investmentCents)
                );

                $('#allocationTotal').text(formatCents(totalCents));

                $('#allocationRemaining')
                    .text(
                        investmentCents === null ?
                        '—' :
                        formatCents(investmentCents - totalCents)
                    )
                    .toggleClass('text-danger', overAllocated || underAllocated);

                let message = '';

                if (duplicateCompany) {
                    message = 'Each company can only be selected once.';
                } else if (overAllocated) {
                    message = 'Total allocations cannot exceed the investment amount.';
                } else if (invalidAmount) {
                    message = 'Enter a positive amount for every allocation.';
                } else if (underAllocated) {
                    message =
                        'Allocate the full investment amount before submitting. Unallocated amount: ' +
                        formatCents(investmentCents - totalCents) + '.';
                }

                $('#allocationClientError').text(message);

                $(rows).find('.remove-allocation')
                    .prop('disabled', rows.rows.length <= 1);

                return !duplicateCompany &&
                    !invalidAmount &&
                    amountInputs.length > 0 &&
                    investmentCents !== null &&
                    investmentCents >= 100 &&
                    totalCents === investmentCents;
            }

            $('#addAllocation').on('click', function() {
                rows.insertAdjacentHTML(
                    'beforeend',
                    template.innerHTML.replace(/__INDEX__/g, String(nextIndex++))
                );

                refreshAllocations();
                rows.lastElementChild.querySelector('select').focus();
            });

            $(rows).on('click', '.remove-allocation', function() {
                if (rows.rows.length > 1) {
                    $(this).closest('tr').remove();
                    refreshAllocations();
                }
            });

            $(rows).on('input change', 'input, select', refreshAllocations);
            $(investmentInput).on('input change', refreshAllocations);

            // Call this at the beginning of your existing AJAX submit handler.
            window.validateInvestmentAllocations = function() {
                const validAllocations = refreshAllocations();
                const validForm = form.reportValidity();

                return validAllocations && validForm;
            };

            refreshAllocations();
        });
    </script>
@endsection
