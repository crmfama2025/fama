@extends('admin.layout.admin_master')

@section('custom_css')
    <!-- DataTables -->
    <link rel="stylesheet" href="{{ asset('assets/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/datatables-responsive/css/responsive.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/datatables-buttons/css/buttons.bootstrap4.min.css') }}">
@endsection

@section('content')
    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <section class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1>{{ $title }}</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard.index') }}">Home</a></li>
                            <li class="breadcrumb-item active">{{ $title }}</li>
                        </ol>
                    </div>
                </div>
            </div><!-- /.container-fluid -->
        </section>

        <section class="content">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-3 col-sm-6 col-12">
                        <div class="info-box">
                            <span class="info-box-icon bg-info"><i class="fas fa-hand-holding-usd"></i></span>

                            <div class="info-box-content">
                                <span class="info-box-text">Investments</span>
                                <span class="info-box-number">{{ $investor->total_no_of_investments }}</span>
                            </div>
                            <!-- /.info-box-content -->
                        </div>
                        <!-- /.info-box -->
                    </div>

                    <div class="col-md-3 col-sm-6 col-12">
                        <div class="info-box">
                            <span class="info-box-icon bg-gradient-maroon"><i class="fas fa-piggy-bank"></i></span>

                            <div class="info-box-content">
                                <span class="info-box-text">Tot. Investment</span>
                                <span class="info-box-number">{{ $investor->total_invested_amount }}</span>
                            </div>
                            <!-- /.info-box-content -->
                        </div>
                        <!-- /.info-box -->
                    </div>

                    <div class="col-md-3 col-sm-6 col-12">
                        <div class="info-box">
                            <span class="info-box-icon bg-gradient-olive"><i class="fas fa-dollar-sign"></i></span>

                            <div class="info-box-content">
                                <span class="info-box-text">Profit Released</span>
                                <span class="info-box-number">{{ $investor->total_profit_received }}</span>
                            </div>
                            <!-- /.info-box-content -->
                        </div>
                        <!-- /.info-box -->
                    </div>

                    <div class="col-md-3 col-sm-6 col-12">
                        <div class="info-box">
                            <span class="info-box-icon bg-danger"><i class="fas fa-funnel-dollar"></i></span>

                            <div class="info-box-content">
                                <span class="info-box-text">Tot. Commission Amount</span>
                                <span class="info-box-number">{{ $investor->total_referal_commission }}</span>
                            </div>
                            <!-- /.info-box-content -->
                        </div>
                        <!-- /.info-box -->
                    </div>
                    <!-- /.col -->
                </div>
                <!-- /.row -->

                <div class="card">
                    <div class="card-header p-2">
                        <ul class="nav nav-pills">
                            <li class="nav-item"><a class="nav-link active" href="#investor" data-toggle="tab">Investor
                                    Details</a>
                            </li>
                            <li class="nav-item"><a class="nav-link" href="#investment" data-toggle="tab">Investments</a>
                            </li>
                            @if ($investor->investor_type == 1)
                                <li class="nav-item"> <a class="nav-link" href="#guardian" data-toggle="tab"> Guardian
                                        Details </a> </li>
                            @endif
                            <li class="nav-item"><a class="nav-link" href="#investmentDocuments"
                                    data-toggle="tab">Investment
                                    Documents</a>
                            </li>

                        </ul>
                    </div><!-- /.card-header -->
                    <div class="card-body">
                        <div class="tab-content mt-4">
                            <div class="active tab-pane" id="investor">
                                <!-- About Me Box -->
                                <div class="card card-outline card-info">
                                    <div class="card-header">
                                        <strong>
                                            <h3 class="card-title font-weight-bold text-lg text-maroon">
                                                {{ $investor->investor_name }} - {{ $investor->investor_name_arabic }}
                                            </h3>
                                        </strong>
                                    </div>
                                    <!-- /.card-header -->
                                    <div class="card-body">
                                        <strong><i class="fas fa-book mr-1"></i> Basic Details</strong>

                                        <p class="text-muted m-0">
                                            <i class="fas fa-phone-alt text-grey mr-1"></i>
                                            {{ $investor->investor_mobile }}

                                        </p>
                                        <p class="text-muted m-0">
                                            <i class="fas fa-envelope text-grey mr-1"></i>
                                            {{ $investor->investor_email }}
                                        </p>
                                        <p class="text-muted m-0">
                                            <i class="fas fa-flag text-grey mr-1"></i>
                                            {{ $investor->nationality?->nationality_name }}
                                        </p>

                                        <hr>

                                        <strong><i class="fas fa-map-marker-alt mr-1"></i> Address</strong>

                                        <p class="text-muted m-0">{{ $investor->countryOfResidence?->nationality_name }}
                                        </p>
                                        <p class="text-muted m-0">{{ $investor->investor_address }}</p>
                                        <p class="text-muted m-0">{{ $investor->adressline2 ?? ' - ' }}</p>
                                        <p class="text-muted m-0">{{ $investor->state }}</p>
                                        <p class="text-muted m-0">{{ $investor->city }}</p>
                                        <p class="text-muted m-0">{{ $investor->postal_code ?? ' - ' }}</p>

                                        <strong>Arabic Address</strong>

                                        <p class="text-muted m-0">{{ $investor->investor_address_arabic }}</p>
                                        <p class="text-muted m-0">{{ $investor->adress_line2_arabic ?? ' - ' }}</p>
                                        <p class="text-muted m-0">{{ $investor->state_arabic }}</p>
                                        <p class="text-muted m-0">{{ $investor->city_arabic }}</p>

                                        <hr>
                                        @if ($investor->investor_category == 1)
                                            <strong><i class="fas fa-pencil-alt mr-1"></i> Company Details</strong>
                                            <p class="text-muted m-0">
                                                Place of Incorporation :
                                                {{ getPlacesOfIncorporation()[$investor->place_of_incorporation_id]['name'] ?? '-' }}
                                            </p>

                                            <p class="text-muted m-0">
                                                Legal Type :
                                                {{ getLegalTypes()[$investor->legal_type_id]['name'] ?? '-' }}
                                            </p>

                                            <hr>
                                        @endif

                                        <strong><i class="fas fa-pencil-alt mr-1"></i> Identity Details</strong>

                                        <p class="text-muted m-0">Emirates ID / Other ID : {{ $investor->id_number }}
                                        </p>
                                        <p class="text-muted m-0">Passport : {{ $investor->passport_number }}</p>
                                        @if ($investor->investor_category == 1)
                                            <p class="text-muted m-0">Trade License Number :
                                                {{ $investor->trade_license_number }}
                                            </p>
                                            <p class="text-muted m-0">Registration Number :
                                                {{ $investor->registration_number }}
                                            </p>
                                        @endif

                                        <hr>




                                        <strong><i class="far fa-file-alt mr-1"></i> Documents Received</strong>



                                        @foreach ($investorDocuments as $doc)
                                            @php
                                                $href = $doc->document_type_id
                                                    ? asset('storage/' . $doc->document_path)
                                                    : 'javascript:void(0)';
                                            @endphp

                                            <p class="text-muted m-0">{{ $doc->documentType->label_name }}
                                                :
                                                <a href="{{ $href }}"
                                                    @if ($href !== 'javascript:void(0)') target="_blank" @endif
                                                    class="text-bold">{{ $doc->document_name }}</a>
                                            </p>
                                        @endforeach

                                        <hr>


                                    </div>
                                    <!-- /.card-body -->
                                </div>

                                <div class="card card-outline card-info">
                                    <div class="card-header">
                                        <h3 class="card-title"><i class="fas fa-university mr-1"></i> Bank Details
                                        </h3>
                                    </div>
                                    <div class="card-body">
                                        <table class="table table-striped text-muted">
                                            <thead>
                                                <tr>
                                                    <th>#</th>
                                                    <th>Banking Region</th>
                                                    <th>Bank name</th>
                                                    <th>Bank Name Arabic</th>
                                                    <th>Beneficiary</th>
                                                    <th>Beneficiary Arabic</th>
                                                    <th>IBAN</th>
                                                    <th>Action</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($investorBanks as $investorBank)
                                                    <tr>
                                                        <td>{{ $loop->iteration }}</td>
                                                        <td>{{ $investorBank->banking_region == 1 ? 'Local' : 'International' }}
                                                        </td>
                                                        <td>{{ $investorBank->bankMaster?->investor_bank_name ?? '-' }}</td>
                                                        <td>{{ $investorBank->bankMaster?->investor_bank_name_arabic ?? $investorBank->investor_bank_name_arabic }}</td>
                                                        <td>{{ $investorBank->investor_beneficiary }}</td>
                                                        <td>{{ $investorBank->investor_beneficiary_arabic }}</td>
                                                        <td>{{ $investorBank->investor_iban }}</td>
                                                        <td>
                                                            <button class="btn btn-info btn-sm"
                                                                data-id="{{ $investorBank->id }}"
                                                                data-investor-id="{{ $investorBank->investor_id }}"
                                                                data-target="#modal-add-bank" data-toggle="modal"
                                                                title="Add Bank"><i
                                                                    class="fas fa-pencil-alt"></i></button>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                            </div>
                            <!-- /.tab-pane -->
                            <div class="tab-pane" id="investment">
                                {{-- Investment Breakdown --}}
                                <div class="card card-outline card-info mb-3">
                                    <div class="card-body">

                                        <h3 class="card-title mb-3"><i class="fas fa-chart-pie mr-1"></i>
                                            Investment Breakdown:
                                        </h3>

                                        <div class="table-responsive">
                                            <table id="investmentsBreakdown" class="table table-bordered mb-0"
                                                style="width: 100%;">

                                                <thead>
                                                    <tr style="background-color: #e9ecef;">
                                                        <th style="width: 40%;">Company Name</th>
                                                        <th class="text-right">Long Term Amount</th>
                                                        <th class="text-right">Short Term Amount</th>
                                                        <th class="text-right">Invested Amount</th>
                                                    </tr>
                                                </thead>

                                                <tbody id="investmentBreakdownBody">
                                                    <tr>
                                                        <td colspan="2" class="text-center">
                                                            Open the Investment tab to load data.
                                                        </td>
                                                    </tr>
                                                </tbody>

                                                <tfoot>
                                                    <tr style="background-color: #e9ecef;">
                                                        <th>Total</th>
                                                        <th class="text-right" id="investmentBreakdownLongTotal">
                                                            AED 0.00/-
                                                        </th>
                                                        <th class="text-right" id="investmentBreakdownShortTotal">
                                                            AED 0.00/-
                                                        </th>
                                                        <th class="text-right" id="investmentBreakdownTotal">
                                                            AED 0.00/-
                                                        </th>
                                                    </tr>
                                                </tfoot>

                                            </table>
                                        </div>

                                    </div>
                                </div>
                                <div class="card card-outline card-info">
                                    <div class="card-header">
                                        <h3 class="card-title"><i class="fas fa-coins mr-1"></i> Investment Details
                                        </h3>
                                    </div>
                                    <div class="card-body table-responsive">
                                        <table id="investmentsTable" class="table table-striped display nowrap"
                                            width="100%">
                                            <thead>
                                                <tr>
                                                    <th>#</th>
                                                    <th>Action</th>
                                                    <th>Company</th>
                                                    <th>Investment</th>
                                                    <th>Investment Amount</th>
                                                    <th>Investment Date</th>
                                                    <th>Profit Interval</th>
                                                    <th>Investment Type</th>
                                                    <th>Profit %</th>
                                                    <th>Profit Amount</th>
                                                    <th>Invested Company</th>
                                                    <th>Maturity Date</th>
                                                    <th>Tot. Profit Released</th>
                                                    <th>Active Month Release</th>
                                                    <th>Outstanding Profit</th>
                                                    <th>Grace Period </th>
                                                    <th>Payout Batch</th>
                                                    <th>Nominee Details</th>
                                                </tr>
                                            </thead>
                                            <tbody>

                                            </tbody>
                                        </table>
                                    </div>
                                    <!-- /.card-body -->
                                </div>
                            </div>
                            <!-- /.tab-pane -->
                            @include('admin.investment.investor-guardian-view')
                            @include('admin.investment.investor-documents')

                        </div>
                        <!-- /.tab-content -->
                    </div><!-- /.card-body -->
                </div>
                <!-- /.card -->
            </div><!-- /.container-fluid -->
        </section>
        <!-- /.content -->
    </div>
    <!-- /.content-wrapper -->
@endsection
@section('custom_js')
    <!-- DataTables  & Plugins -->
    <script src="{{ asset('assets/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('assets/datatables-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('assets/datatables-responsive/js/dataTables.responsive.min.js') }}"></script>
    <script src="{{ asset('assets/datatables-responsive/js/responsive.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('assets/datatables-buttons/js/dataTables.buttons.min.js') }}"></script>
    <script src="{{ asset('assets/datatables-buttons/js/buttons.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('assets/jszip/jszip.min.js') }}"></script>
    <script src="{{ asset('assets/pdfmake/pdfmake.min.js') }}"></script>
    <script src="{{ asset('assets/pdfmake/vfs_fonts.js') }}"></script>
    <script src="{{ asset('assets/datatables-buttons/js/buttons.html5.min.js') }}"></script>
    <script src="{{ asset('assets/datatables-buttons/js/buttons.print.min.js') }}"></script>
    <script src="{{ asset('assets/datatables-buttons/js/buttons.colVis.min.js') }}"></script>

    @include('admin.investment.investor-bank-modal')

    <script>
        $(function() {

            const investorId = @json($investor->id);
            let breakdownLoaded = false;

            function formatAED(amount) {
                return 'AED ' + Number(amount || 0).toLocaleString('en-US', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }) + '/-';
            }

            function loadInvestmentBreakdown(forceReload = false) {

                if (breakdownLoaded && !forceReload) {
                    return;
                }

                $('#investmentBreakdownBody').html(`
                <tr>
                    <td colspan="2" class="text-center">
                        Loading investment breakdown...
                    </td>
                </tr>
            `);

                $.ajax({
                    url: "{{ route('investment.breakdown') }}",
                    type: 'GET',
                    data: {
                        investor_id: investorId
                    },
                    dataType: 'json',

                    success: function(response) {
                        const tbody = $('#investmentBreakdownBody');
                        tbody.empty();

                        if (!response.companies || response.companies.length === 0) {
                            tbody.append(
                                $('<tr>').append(
                                    $('<td>')
                                    .attr('colspan', 4)
                                    .addClass('text-center')
                                    .text('No investment details available.')
                                )
                            );
                        } else {
                            response.companies.forEach(function(company) {
                                const row = $('<tr>');

                                row.append(
                                    $('<td>').text(company.company_name)
                                );

                                row.append(
                                    $('<td>')
                                    .addClass('text-right')
                                    .text(formatAED(company.long_term_amount))
                                );

                                row.append(
                                    $('<td>')
                                    .addClass('text-right')
                                    .text(formatAED(company.short_term_amount))
                                );

                                row.append(
                                    $('<td>')
                                    .addClass('text-right')
                                    .text(formatAED(company.total_invested))
                                );

                                tbody.append(row);
                            });
                        }

                        $('#investmentBreakdownShortTotal').text(
                            formatAED(response.short_term_total)
                        );

                        $('#investmentBreakdownLongTotal').text(
                            formatAED(response.long_term_total)
                        );

                        $('#investmentBreakdownTotal').text(
                            formatAED(response.grand_total)
                        );

                        breakdownLoaded = true;
                    },

                    error: function(xhr) {
                        breakdownLoaded = false;

                        console.error(
                            'Investment breakdown error:',
                            xhr.responseText
                        );

                        $('#investmentBreakdownBody').html(`
                        <tr>
                            <td colspan="4" class="text-center text-danger">
                                Failed to load investment breakdown.
                            </td>
                        </tr>
                    `);

                        $('#investmentBreakdownShortTotal').text('AED 0.00/-');
                        $('#investmentBreakdownLongTotal').text('AED 0.00/-');
                        $('#investmentBreakdownTotal').text('AED 0.00/-');
                    }


                });
            }

            // Initialize Investment Details DataTable
            const table = $('#investmentsTable').DataTable({

                processing: true,
                serverSide: true,
                responsive: true,
                pageLength: 10,

                ajax: {
                    url: "{{ route('investment.list') }}",
                    data: function(d) {
                        d.investor_id = investorId;
                    }
                },

                columns: [{
                        data: 'DT_RowIndex',
                        name: 'id'
                    },
                    {
                        data: 'action',
                        name: 'action',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'company_name',
                        name: 'company.company_name'
                    },
                    {
                        data: 'investment_code',
                        name: 'investment_code'
                    },
                    {
                        data: 'investment_amount',
                        name: 'investment_amount'
                    },
                    {
                        data: 'investment_date',
                        name: 'investment_date'
                    },
                    {
                        data: 'profit_interval',
                        name: 'profitInterval.profit_interval_name'
                    },
                    {
                        data: 'investment_term_type',
                        name: 'investment_term_type'
                    },
                    {
                        data: 'profit_perc',
                        name: 'profit_perc'
                    },
                    {
                        data: 'profit_amount',
                        name: 'profit_amount'
                    },
                    {
                        data: 'invested_company_name',
                        name: 'investedCompany.company_name'
                    },
                    {
                        data: 'maturity_date',
                        name: 'maturity_date'
                    },
                    {
                        data: 'total_profit_released',
                        name: 'total_profit_released'
                    },
                    {
                        data: 'current_month_released',
                        name: 'current_month_released'
                    },
                    {
                        data: 'outstanding_profit',
                        name: 'outstanding_profit'
                    },
                    {
                        data: 'grace_period',
                        name: 'grace_period'
                    },
                    {
                        data: 'batch_name',
                        name: 'payoutBatch.batch_name'
                    },
                    {
                        data: 'nominee_details',
                        name: 'nominee_name'
                    }
                ],

                order: [
                    [0, 'desc']
                ],

                dom: 'Bflrtip',

                buttons: [{
                    extend: 'excelHtml5',
                    text: 'Export Excel',
                    title: 'Investments Data',

                    action: function(e, dt, node, config) {

                        const searchValue = dt.search();

                        const form = $('<form>', {
                            action: @json(route('tanantReceivables.export')),
                            method: 'POST'
                        });

                        form.append($('<input>', {
                            type: 'hidden',
                            name: '_token',
                            value: @json(csrf_token())
                        }));

                        form.append($('<input>', {
                            type: 'hidden',
                            name: 'search',
                            value: searchValue
                        }));

                        form.append($('<input>', {
                            type: 'hidden',
                            name: 'investor_id',
                            value: investorId
                        }));

                        form.appendTo('body').trigger('submit');
                    }
                }]
            });

            // Load the breakdown when the Investment tab becomes visible.
            $(document).on(
                'shown.bs.tab',
                'a[data-toggle="tab"][href="#investment"], ' +
                'a[data-bs-toggle="tab"][href="#investment"], ' +
                'button[data-bs-toggle="tab"][data-bs-target="#investment"]',
                function() {
                    loadInvestmentBreakdown();
                    table.columns.adjust();
                }
            );

            // If the Investment tab is already open on page load.
            if ($('#investment').hasClass('active')) {
                loadInvestmentBreakdown();
            }

        });
        // let table = '';
        // $(function() {
        //     table = $('#investmentsTable').DataTable({
        //         processing: true,
        //         serverSide: true,
        //         responsive: true,
        //         pageLength: 10,
        //         ajax: {
        //             url: "{{ route('investment.list') }}",
        //             data: function(d) {
        //                 console.log({{ $investor->id }});
        //                 d.investor_id = "{{ $investor->id }}";
        //                 // You can add filters here if needed
        //             },
        //         },
        //         columns: [{
        //                 data: 'DT_RowIndex',
        //                 name: 'id'
        //             },
        //             {
        //                 data: 'action',
        //                 name: 'action',
        //                 orderable: false,
        //                 searchable: false
        //             },
        //             {
        //                 data: 'company_name',
        //                 name: 'company.company_name'
        //             },
        //             {
        //                 data: 'investment_code',
        //                 name: 'investment_code'
        //             },
        //             {
        //                 data: 'investment_amount',
        //                 name: 'investment_amount'
        //             },
        //             {
        //                 data: 'investment_date',
        //                 name: 'investment_date'
        //             },
        //             {
        //                 data: 'profit_interval',
        //                 name: 'profitInterval.profit_interval_name'
        //             },
        //             {
        //                 data: 'investment_term_type',
        //                 name: 'investment_term_type'
        //             },
        //             {
        //                 data: 'profit_perc',
        //                 name: 'profit_perc'
        //             },
        //             {
        //                 data: 'profit_amount',
        //                 name: 'profit_amount'
        //             },
        //             {
        //                 data: 'invested_company_name',
        //                 name: 'investedCompany.company_name'
        //             },
        //             {
        //                 data: 'maturity_date',
        //                 name: 'maturity_date'
        //             },
        //             {
        //                 data: 'total_profit_released',
        //                 name: 'total_profit_released'
        //             },
        //             {
        //                 data: 'current_month_released',
        //                 name: 'current_month_released'
        //             },
        //             {
        //                 data: 'outstanding_profit',
        //                 name: 'outstanding_profit'
        //             },
        //             {
        //                 data: 'grace_period',
        //                 name: 'grace_period'
        //             },
        //             {
        //                 data: 'batch_name',
        //                 name: 'payoutBatch.batch_name'
        //             },
        //             {
        //                 data: 'nominee_details',
        //                 name: 'nominee_name'
        //             },

        //         ],

        //         order: [
        //             [0, 'desc']
        //         ],
        //         dom: 'Bflrtip',
        //         buttons: [{
        //             extend: 'excelHtml5',
        //             text: 'Export Excel',
        //             title: 'Investments Data',
        //             action: function(e, dt, node, config) {
        //                 let searchValue = dt.search();
        //                 let form = $('<form>', {
        //                     action: "{{ route('tanantReceivables.export') }}",
        //                     method: 'POST'
        //                 });
        //                 form.append($('<input>', {
        //                     type: 'hidden',
        //                     name: '_token',
        //                     value: '{{ csrf_token() }}'
        //                 }));
        //                 form.append($('<input>', {
        //                     type: 'hidden',
        //                     name: 'search',
        //                     value: searchValue
        //                 }));
        //                 form.appendTo('body').submit();
        //             }
        //         }],

        //     });

        // });
    </script>
    <script>
        let documentstable = '';
        $(function() {
            documentstable = $('#investmentContractsTable').DataTable({
                // processing: true,
                // serverSide: true,
                responsive: true,
                lengthMenu: [
                    [10, 25, 50, -1],
                    [10, 25, 50, 'All']
                ],
                columnDefs: [{
                    targets: [6, 7],
                    searchable: false
                }],



                order: [
                    [0, 'desc']
                ],
                // dom: 'Bfrtip',
                // buttons: [{
                //     extend: 'excelHtml5',
                //     text: 'Export Excel',
                //     title: 'Investments Data',
                //     action: function(e, dt, node, config) {
                //         let searchValue = dt.search();
                //         let url = "{{ route('investment.export') }}" + "?search=" +
                //             encodeURIComponent(searchValue);
                //         window.location.href = url;
                //     }
                // }]


            });
            $('input[name="agreementFilter"]').on('change', function() {
                let filter = $(this).val();

                if (filter === 'all') {
                    documentstable.column(3).search('').draw();
                } else if (filter === '1') {
                    documentstable.column(3).search('^Pending$', true, false).draw();
                } else if (filter === '2') {
                    documentstable.column(3).search('^Investor Signed$', true, false).draw();
                } else if (filter === '3') {
                    documentstable.column(3).search('^Both Signed$', true, false).draw();
                }
            });

        });
    </script>
@endsection
