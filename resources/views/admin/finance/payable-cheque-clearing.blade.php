@extends('admin.layout.admin_master')

@section('custom_css')
    <!-- daterange picker -->
    <link rel="stylesheet" href="{{ asset('assets/daterangepicker/daterangepicker.css') }}">
    <!-- Tempusdominus Bootstrap 4 -->
    <link rel="stylesheet" href="{{ asset('assets/tempusdominus-bootstrap-4/css/tempusdominus-bootstrap-4.min.css') }}">
    <!-- iCheck for checkboxes and radio inputs -->
    <link rel="stylesheet" href="{{ asset('assets/icheck-bootstrap/icheck-bootstrap.min.css') }}">
    <!-- Select2 -->
    <link rel="stylesheet" href="{{ asset('assets/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">
    <!-- DataTables -->
    <link rel="stylesheet" href="{{ asset('assets/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/datatables-responsive/css/responsive.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/datatables-buttons/css/buttons.bootstrap4.min.css') }}">
@endsection

@section('content')
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <section class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1>Payable Clearing</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="../dashboard.php">Home</a></li>
                            <li class="breadcrumb-item active">Payable Clearing</li>
                        </ol>
                    </div>
                </div>
            </div><!-- /.container-fluid -->
        </section>

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <!-- /.card-header -->
                            <div class="card-body">

                                <div class="card card-info">
                                    <!-- /.card-header -->
                                    <!-- form start -->
                                    <form class="form-horizontal" id="filterForm">
                                        <div class="form-group row m-4">
                                            <div class="col-md-2">
                                                <label for="exampleInputEmail1">From</label>
                                                <div class="input-group date" id="dateFrom" data-target-input="nearest">
                                                    <input type="text" class="form-control datetimepicker-input"
                                                        data-target="#dateFrom" id="date_From" placeholder="dd-mm-YYYY" />
                                                    <div class="input-group-append" data-target="#dateFrom"
                                                        data-toggle="datetimepicker">
                                                        <div class="input-group-text"><i class="fa fa-calendar"></i></div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-2">
                                                <label for="exampleInputEmail1">To</label>
                                                <div class="input-group date" id="dateTo" data-target-input="nearest">
                                                    <input type="text" class="form-control datetimepicker-input"
                                                        data-target="#dateTo" id="date_To" placeholder="dd-mm-YYYY" />
                                                    <div class="input-group-append" data-target="#dateTo"
                                                        data-toggle="datetimepicker">
                                                        <div class="input-group-text"><i class="fa fa-calendar"></i></div>
                                                    </div>
                                                </div>
                                            </div>

                                            {{-- <div class="col-md-2 vendorselect">
                                                <label for="inputPassword3">Company</label>
                                                <select class="form-control select2" name="area_id">
                                                    <option value="">Select Company</option>
                                                    <option value="1">Company 1</option>
                                                </select>
                                            </div> --}}

                                            <!-- Company -->
                                            <div class="form-group col-md-2">
                                                <label for="companySelect">Company</label>
                                                <select class="form-control select2" id="companySelectReceivable"
                                                    name="company_id">
                                                    <option value="">Select Company</option>

                                                    @foreach ($companies as $company)
                                                        @if (auth()->user()->hasAnyPermission(['finance.payable_cheque_clearing'], $company->id))
                                                            <option value="{{ $company->id }}">
                                                                {{ $company->company_name }}
                                                            </option>
                                                        @endif
                                                    @endforeach
                                                </select>
                                            </div>

                                            <!-- Project -->
                                            <div class="form-group col-md-2">
                                                <label for="projectSelect">Project</label>
                                                <select class="form-control select2" id="projectSelect" name="project_id">
                                                    <option value="">Select Project</option>
                                                </select>
                                            </div>

                                            <div class="col-md-2 vendorselect">
                                                <label for="inputPassword3">Vendor</label>
                                                <select class="form-control select2" id="vendor_id">
                                                    <option value="">Select Vendor</option>
                                                    @foreach ($vendors as $vendor)
                                                        <option value="{{ $vendor->id }}">{{ $vendor->vendor_name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <div class="col-md-2 propertyselect">
                                                <label for="inputPassword3">Property</label>
                                                <select class="form-control select2" id="property_id">
                                                    <option value="">Select Property</option>
                                                    @foreach ($properties as $property)
                                                        <option value="{{ $property->id }}">{{ $property->property_name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <div class="col-md-2 propertyselect">
                                                <label for="inputPassword3">Payment mode</label>
                                                <select class="form-control select2" id="payment_mode">
                                                    <option value="">Select Payment mode</option>
                                                    @foreach ($paymentmodes as $paymentmode)
                                                        <option value="{{ $paymentmode->id }}">
                                                            {{ $paymentmode->payment_mode_name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>


                                            <div class="col-md-1">
                                                <button type="button" class="btn btn-info searchbtnchq">Search</button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                                <!-- /.card -->

                                <div class="card searchCheque">
                                    <!-- /.card-header -->
                                    <div class="card-header">
                                        <button type="button" class="btn btn-success float-right bulktriggerbtn"
                                            data-toggle="modal" data-target="#modal-clear-payable"
                                            data-clear-type="bulk">Clear All</button>

                                        <button class="btn btn-danger float-right mr-1" title="return"
                                            data-toggle="modal" data-target="#modal-return-cheque"
                                            id="returnBtn">Returns</button>

                                        <a href="{{ route('cleared.list') }}"
                                            class="btn btn-outline-maroon float-right mr-1"><i class="fas fa-book"></i>
                                            View
                                            Report</a>
                                        @if (count(getUserPermittedCompanyIds(auth()->id(), 'finance.payable_discount_revert')) > 0)
                                            <a href="{{ route('payable.discount.list') }}" class="btn btn-warning float-right mr-1">
                                                <i class="fas fa-percent"></i> Discount List
                                            </a>
                                        @endif
                                    </div>
                                    <div class="card-body">
                                        {{-- <div class="d-flex justify-content-center">
                                            <div class="mb-2" id="statusFilters">

                                                <button class="btn btn-info filter-btn" add-class="btn-info"
                                                    data-filter="">All</button>
                                                @foreach ($companies as $company)
                                                    <button class="btn btn-outline-info filter-btn companyFilterBtn"
                                                        add-class="btn-info" data-companyid = "{{ $company->id }}"
                                                        data-filter="{{ $company->company_name }}">{{ $company->company_short_code }}</button>
                                                @endforeach
                                            </div>
                                        </div> --}}
                                        <div class="table-responsive">
                                            <table id="PayableList" class="table table-striped projects">
                                                <thead>
                                                    <tr>
                                                        <th>
                                                            <div class="icheck-primary d-inline">
                                                                <input type="checkbox" name="selectall" id="selectAll"
                                                                    value="1" onclick="toggleAllCheckboxes()">
                                                                <label for="selectAll">All
                                                                </label>
                                                            </div>
                                                        </th>
                                                        <th>Project</th>
                                                        <th>Company Name</th>
                                                        <th>Vendor</th>
                                                        <th>Building</th>
                                                        <th>Due Date</th>
                                                        <th>Payment Mode</th>
                                                        {{-- <th>Ch.No</th> --}}
                                                        <th>Amount</th>
                                                        <th>Composition</th>
                                                        <th>Returned</th>
                                                        <th>Action</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    {{-- <tr>
                                                    <td>
                                                        <div class="icheck-primary d-inline">
                                                            <input type="checkbox" id="ichek1" class="groupCheckbox"
                                                                name="installment_id[]">
                                                            <label for="ichek1">
                                                            </label>
                                                        </div>
                                                    </td>
                                                    <td>PRJ00001</td>
                                                    <td>Vendor 1</td>
                                                    <td>Building name</td>
                                                    <td>01/08/2025</td>
                                                    <td>1234</td>
                                                    <td>100000.00</td>
                                                    <td>RENT 1/4</td>
                                                    <td>
                                                        <a class="btn btn-success  btn-sm" title="Clear cheque"
                                                            data-toggle="modal" data-target="#modal-clear-payable"
                                                            data-clear-type="single">Clear</a>
                                                        <a class="btn btn-danger btn-sm" title="return"
                                                            data-toggle="modal"
                                                            data-target="#modal-return-cheque">Return</a>
                                                    </td>
                                                </tr> --}}

                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!-- /.card-body -->
                        </div>
                        <!-- /.card -->
                    </div>
                    <!-- /.col -->
                </div>
                <!-- /.row -->
            </div>

            {{-- <div class="modal fade" id="modal-clear-payable">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h4 class="modal-title">You Are Going To Pass This Cheque!</h4>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <form action="" id="ContractImportForm" method="POST" enctype="multipart/form-data">
                            <div class="modal-body">
                                <div class="card-body">
                                    <div class="form-group row">
                                        <label for="exampleInputEmail1">Clearing Date</label>
                                        <div class="input-group date" id="clearingdate" data-target-input="nearest">
                                            <input type="text" class="form-control datetimepicker-input"
                                                data-target="#clearingdate" placeholder="dd-mm-YYYY" />
                                            <div class="input-group-append" data-target="#clearingdate"
                                                data-toggle="datetimepicker">
                                                <div class="input-group-text"><i class="fa fa-calendar"></i></div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="form-group row">
                                        <div class="icheck-primary d-inline">
                                            <input type="checkbox" id="bankBulk" class=""
                                                value="{{ $paymentmodes->where('id', 2)->first()->id ?? '' }}"
                                                name="payment_mode_id">
                                            <label
                                                for="bankBulk">{{ $paymentmodes->where('id', 2)->first()->payment_mode_name ?? '' }}
                                            </label>
                                        </div>
                                    </div>
                                    <div class="form-group bank">
                                        <label for="exampleInputEmail1">Bank Name</label>
                                        <select class="form-control select2 bank_name" name="bank_id" id="bank_name"
                                            required>
                                            <option value="">Select Bank</option>
                                            @foreach ($banks as $bank)
                                                <option value="{{ $bank->id }}">{{ $bank->bank_name }} </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <!-- /.card-body -->
                            </div>
                            <div class="modal-footer justify-content-between">
                                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                                <button type="button" id="clearBtn" class="btn btn-info">Clear</button>
                            </div>
                        </form>
                    </div>
                    <!-- /.modal-content -->
                </div>
                <!-- /.modal-dialog -->
            </div> --}}

            <div class="modal fade" id="modal-clear-payable">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header bg-info">
                            <h4 class="modal-title">Payable Payments</h4>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <form action="" id="PaymentSubmitForm" method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="method" id="method">
                            <input type="hidden" name="detId" id="detId">
                            <div class="modal-body">
                                <div class="card-body">
                                    <div class="form-group row">
                                        <label for="exampleInputEmail1" class="asterisk">Clearing Date</label>
                                        <div class="input-group date" id="clearingdate" data-target-input="nearest">
                                            <input type="text" class="form-control datetimepicker-input"
                                                name="paid_date" data-target="#clearingdate" placeholder="dd-mm-YYYY"
                                                required />
                                            <div class="input-group-append" data-target="#clearingdate"
                                                data-toggle="datetimepicker">
                                                <div class="input-group-text"><i class="fa fa-calendar"></i></div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="form-group row clrngamnt">
                                        <label for="exampleInputEmail1" class="asterisk">Clearing Amount</label>
                                        <input type="number" class="form-control" name="paid_amount" id="paid_amount"
                                            placeholder="Clearing Amount" required min="0" step="1">
                                        {{-- can't be more than what is pending --}}
                                        <span id="amountPending" class="text-danger text-sm"></span>
                                    </div>
                                    <div class="form-group d-flex align-items-center flex-wrap" style="gap:25px;">
                                        <div class="icheck-primary cash">
                                            <input type="checkbox" id="cash" class="singleClear"
                                                value="{{ $paymentmodes->where('id', 1)->first()->id ?? '' }}"
                                                name="paid_mode">
                                            <label
                                                for="cash">{{ $paymentmodes->where('id', 1)->first()->payment_mode_name ?? '' }}
                                            </label>
                                        </div>

                                        <div class="icheck-primary bank">
                                            <input type="checkbox" id="bankcheque" class="singleClear"
                                                value="{{ $paymentmodes->where('id', 2)->first()->id ?? '' }}"
                                                name="paid_mode">
                                            <label
                                                for="bankcheque">{{ $paymentmodes->where('id', 2)->first()->payment_mode_name ?? '' }}
                                            </label>
                                        </div>

                                        <div class="icheck-primary chq">
                                            <input type="checkbox" id="radioPrimary2" class="singleClear"
                                                value="{{ $paymentmodes->where('id', 3)->first()->id ?? '' }}"
                                                name="paid_mode">
                                            <label
                                                for="radioPrimary2">{{ $paymentmodes->where('id', 3)->first()->payment_mode_name ?? '' }}
                                            </label>
                                        </div>
                                    </div>
                                    <div class="form-group companyTerminate">
                                        <label for="exampleInputEmail1" class="asterisk">Company Name</label>
                                        <select class="form-control select2" name="company_id" id="paid_company"
                                            required>
                                            <option value="">Select Company</option>
                                            @foreach ($companies as $company)
                                                <option value="{{ $company->id }}">{{ $company->company_name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-group banksingle">
                                        <label for="exampleInputEmail1" class="asterisk">Bank Name</label>
                                        <select class="form-control select2 bank_name" name="paid_bank" id="bank_name"
                                            required>
                                            <option value="">Select Bank</option>
                                            {{-- @foreach ($banks as $bank)
                                                <option value="{{ $bank->id }}">{{ $bank->bank_name }} </option>
                                            @endforeach --}}
                                        </select>
                                    </div>
                                    <div class="form-group row cheque">
                                        <label for="exampleInputEmail1" class="asterisk">Cheque No</label>
                                        <input type="text" class="form-control cheque_no" id="cheque_no"
                                            name="paid_cheque_number" placeholder="Cheque No" required>
                                    </div>
                                    <div class="form-group  bankref">
                                        <label class="asterisk">Bank Reference</label>
                                        <input type="text" class="form-control" name="bank_reference"
                                            id="bank_reference" placeholder="Bank Reference" required>
                                    </div>
                                    <div class="form-group row modechange">
                                        <label for="exampleInputEmail1">Remarks</label>
                                        <textarea name="payment_remarks" id="" cols="10" rows="5" class="form-control"></textarea>
                                    </div>
                                </div>
                                <!-- /.card-body -->
                            </div>
                            <div class="modal-footer justify-content-between">
                                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                                <button type="button" id="submitBtn" class="btn btn-info">submit</button>
                            </div>
                        </form>
                    </div>
                    <!-- /.modal-content -->
                </div>
                <!-- /.modal-dialog -->
            </div>

            <div class="modal fade" id="modal-return-cheque">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h4 class="modal-title">You Are Going To Return This Cheque!</h4>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <form action="" id="ReturnForm" method="POST" enctype="multipart/form-data">
                            <div class="modal-body">
                                <div class="card-body">
                                    <div class="form-group row">
                                        <label for="exampleInputEmail1">Returning Date</label>
                                        <div class="input-group date" id="returndate" data-target-input="nearest">
                                            <input type="text" class="form-control datetimepicker-input"
                                                name="returned_date" data-target="#returndate"
                                                placeholder="dd-mm-YYYY" />
                                            <div class="input-group-append" data-target="#returndate"
                                                data-toggle="datetimepicker">
                                                <div class="input-group-text"><i class="fa fa-calendar"></i></div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="form-group row">
                                        <label for="exampleInputEmail1">Return Reason</label>
                                        <textarea name="returned_reason" id="" cols="10" rows="5" class="form-control"></textarea>
                                    </div>
                                </div>
                                <!-- /.card-body -->
                            </div>
                            <div class="modal-footer justify-content-between">
                                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                                <button type="button" id="clearBtn" class="btn btn-info"
                                    onclick="returnedCheques()">Return</button>
                            </div>
                        </form>
                    </div>
                    <!-- /.modal-content -->
                </div>
                <!-- /.modal-dialog -->
            </div>
            <!-- /.modal -->

            <div class="modal fade" id="reasonsModal">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h4 class="modal-title">Returned Reason</h4>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body" style="max-height:400px; overflow-y:auto;">
                            <ul id="reason" class="list-group"></ul>

                        </div>
                        <div class="modal-footer justify-content-between">
                            <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                        </div>
                    </div>
                    <!-- /.modal-content -->
                </div>
                <!-- /.modal-dialog -->
            </div>
            <div class="modal fade" id="modal-loss-discount">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Discount</h5>
                            <button type="button" class="close" data-dismiss="modal">
                                <span>&times;</span>
                            </button>
                        </div>

                        <form id="lossDiscountForm">
                            <div class="modal-body">
                                <input type="hidden" name="id" id="loss_discount_id">



                                <div class="form-group">
                                    <label class="asterisk">Date</label>
                                    <div class="input-group date" id="lossDiscountDate" data-target-input="nearest">
                                        <input type="text" name="loss_discount_date"
                                            class="form-control datetimepicker-input" id="loss_discount_date"
                                            data-target="#lossDiscountDate" placeholder="dd-mm-YYYY" required>

                                        <div class="input-group-append" data-target="#lossDiscountDate"
                                            data-toggle="datetimepicker">
                                            <span class="input-group-text">
                                                <i class="fa fa-calendar"></i>
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label>Amount</label>
                                    <input type="number" name="loss_discount_amount" id="loss_discount_amount"
                                        class="form-control" step="0.0001" min="0" value="0"
                                        oninput="if (this.value < 0) this.value = 0;">
                                </div>

                                <div class="form-group">
                                    <label>Balance Amount</label>
                                    <input type="number" name="balance_amount" id="balance_amount" class="form-control"
                                        readonly>
                                </div>


                                <div class="form-group">
                                    <label>Reason</label>
                                    <textarea name="loss_discount_remarks" id="loss_discount_remarks" class="form-control" rows="3"
                                        placeholder="Enter reason"></textarea>
                                </div>
                            </div>

                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-dismiss="modal">
                                    Cancel
                                </button>

                                <button type="submit" class="btn btn-primary">
                                    Save
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <!-- /.modal -->
        </section>
    </div>
@endsection


@section('custom_js')
    <script src="{{ asset('assets/select2/js/select2.full.min.js') }}"></script>
    <script src="{{ asset('assets/moment/moment.min.js') }}"></script>
    <script src="{{ asset('assets/tempusdominus-bootstrap-4/js/tempusdominus-bootstrap-4.min.js') }}"></script>
    <script src="{{ asset('assets/daterangepicker/daterangepicker.js') }}"></script>
    <script src="{{ asset('assets/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('assets/datatables-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('assets/datatables-responsive/js/dataTables.responsive.min.js') }}"></script>
    <script src="{{ asset('assets/datatables-responsive/js/responsive.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('assets/datatables-buttons/js/dataTables.buttons.min.js') }}"></script>
    <script src="{{ asset('assets/datatables-buttons/js/buttons.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('assets/jszip/jszip.min.js') }}"></script>
    <script src="{{ asset('assets/pdfmake/pdfmake.min.js') }}"></script>
    <script src="{{ asset('assets/datatables-buttons/js/buttons.html5.min.js') }}"></script>
    <script src="{{ asset('assets/datatables-buttons/js/buttons.print.min.js') }}"></script>
    <script src="{{ asset('assets/datatables-buttons/js/buttons.colVis.min.js') }}"></script>

    <script>
        $('#dateFrom').datetimepicker({
            format: 'DD-MM-YYYY'
        });

        $('#dateTo').datetimepicker({
            format: 'DD-MM-YYYY'
        });
        $('#lossDiscountDate').datetimepicker({
            format: 'DD-MM-YYYY',
        });

        $(document).ready(function() {
            // $('#PayableList').DataTable();
            hidelemnetsonload();
        });

        function hidelemnetsonload() {
            $('.banksingle, .cheque, .modechange, .companyTerminate').hide();
        }

        function applyPaymentMode(modeId) {
            modeId = parseInt(modeId) || 0;
            hidelemnetsonload();
            if (!modeId) return;

            $('.modechange').show();
            if (modeId === 1) {
                $('.bankref').hide();
            } else {
                $('.companyTerminate, .banksingle, .bankref').show();
                if (modeId === 3) $('.cheque').show();
            }
        }

        $('.singleClear').on('change', function() {
            $('.singleClear').not(this).prop('checked', false);
            applyPaymentMode($(this).prop('checked') ? $(this).val() : 0);
        });

        let allBanks = @json($banks);

        $(document).on('change', '#paid_company', function() {
            CompanyChange($(this));
        });

        function CompanyChange(ele) {
            const companyId = $(ele).val();
            let options = '<option value="">Select Bank</option>';
            allBanks
                .filter(b => b.company_id == companyId)
                .forEach(b => {
                    options += `<option value="${b.id}">${b.bank_name}</option>`;
                });
            $('#bank_name').html(options).trigger('change');
        }
        let lossDiscountBalance = 0;

        $(document).on('input', '#loss_discount_amount', function() {
            let amt = parseFloat(this.value) || 0;

            if (amt > lossDiscountBalance) {
                amt = lossDiscountBalance;
                this.value = lossDiscountBalance;
            }

            $('#balance_amount').val((lossDiscountBalance - amt).toFixed(2));
        });

        $(document).on('click', '.lossDiscountBtn', function(e) {
            e.preventDefault();

            $('.modal.show').not('#modal-loss-discount').modal('hide');

            $('#lossDiscountForm')[0].reset();
            $('#lossDiscountForm').find('input, textarea').removeClass('is-invalid is-valid');

            lossDiscountBalance = parseFloat($(this).data('amount')) || 0;

            $('#loss_discount_id').val($(this).data('det-id'));
            $('#loss_discount_amount').val(0).attr('max', lossDiscountBalance);
            $('#balance_amount').val(lossDiscountBalance.toFixed(2));

            const dueDate = $(this).attr('data-due-date');
            const m = moment(dueDate, ['DD-MM-YYYY', 'YYYY-MM-DD']);
            if (dueDate && m.isValid()) {
                $('#loss_discount_date').val(m.format('DD-MM-YYYY'));
                $('#lossDiscountDate').datetimepicker('date', m);
            }

            $('#modal-loss-discount').modal('show');
        });
        $('#lossDiscountForm').on('submit', function(e) {
            e.preventDefault();

            const fdata = new FormData(this);
            fdata.append('_token', $('meta[name="csrf-token"]').attr('content'));

            showLoader();
            $.ajax({
                type: 'POST',
                url: "{{ route('payable.discount') }}",
                data: fdata,
                dataType: 'json',
                processData: false,
                contentType: false,
                success: function(response) {
                    hideLoader();
                    $('#modal-loss-discount').modal('hide');
                    $('#PayableList').DataTable().ajax.reload();
                    toastr.success(response.message);
                },
                error: function(xhr) {
                    hideLoader();
                    const errs = xhr.responseJSON?.errors;
                    toastr.error(errs ? Object.values(errs)[0][0] : (xhr.responseJSON?.message ||
                        'Something went wrong'));
                }
            });
        });
        $('#modal-clear-payable').on('show.bs.modal', function(event) {
            var button = $(event.relatedTarget);
            var clearType = button.data('clear-type');

            if (clearType === 'bulk' && $('.groupCheckbox:checked').length === 0) {
                toastr.error('Please select one or more items to continue.');
                event.preventDefault();
                return;
            }

            resetPaymentModal();
            $('#method').val(clearType);

            if (clearType === 'bulk') {
                $('.clrngamnt').hide();
                $('.chq').hide();
            } else {
                $('#detId').val(button.data('det-id'));

                let totalAmount = parseFloat(button.data('amount')) || 0;
                $('#paid_amount').val(totalAmount).attr('max', totalAmount);

                $('#paid_amount').off('input').on('input', function() {
                    let paid = parseFloat(this.value) || 0;
                    if (paid > totalAmount) {
                        paid = totalAmount;
                        this.value = totalAmount;
                    }
                    $('#amountPending').text('Remaining Amount: ' + (totalAmount - paid));
                });
                $('#amountPending').text('Remaining Amount: 0');

                $('.clrngamnt').show();
                $('.chq').show();

                const modeId = button.attr('data-mode-id');
                const companyId = button.attr('data-company-id');
                const bankId = button.attr('data-bank-id');
                const chequeNo = button.attr('data-cheque-no');

                if (modeId) {
                    $('.singleClear[value="' + modeId + '"]').prop('checked', true);
                    applyPaymentMode(modeId);
                }

                if (companyId) {
                    $('#paid_company').val(companyId).trigger('change').prop('disabled', true);
                }
                if (bankId) {
                    $('#bank_name').val(bankId).trigger('change');
                }
                $('#cheque_no').val(chequeNo || '');

            }
        });

        $('#modal-return-cheque').on('show.bs.modal', function(event) {
            if ($('.groupCheckbox:checked').length === 0) {
                toastr.error('Please select one or more items to continue.');
                event.preventDefault();
            }
        });

        function toggleAllCheckboxes() {
            document.getElementById('selectAll').addEventListener('change', function() {
                const itemCheckboxes = document.querySelectorAll('.groupCheckbox');
                itemCheckboxes.forEach(checkbox => {
                    checkbox.checked = this
                        .checked;
                });
            });
        }

        $('#clearingdate').datetimepicker({
            format: 'DD-MM-YYYY'
        });

        $('#returndate').datetimepicker({
            format: 'DD-MM-YYYY'
        });

        // $('.singleClear').on('change', function() {
        //     $('.singleClear').not(this).prop('checked', false);

        //     if ($(this).prop('checked')) {

        //         if ($(this).val() != 1) {
        //             $('.banksingle').show();
        //             $('.companyTerminate').show();
        //             $('.modechange').show();
        //             if ($(this).val() == 2) {
        //                 $('.cheque').hide();
        //             } else {
        //                 $('.cheque').show();
        //             }
        //         }
        //     } else {
        //         $('.banksingle').hide();
        //         $('.companyTerminate').hide();
        //         $('.cheque').hide();
        //         $('.modechange').hide();
        //     }
        // });

        // $('#bankBulk').click(function() {
        //     if ($(this).prop('checked')) {
        //         $('.banksingle').show();
        //         $('.companyTerminate').show();
        //     } else {
        //         $('.banksingle').hide();
        //         $('.companyTerminate').hide();
        //     }
        // });

        // let allBanks = @json($banks);

        // $(document).on('change', '#paid_company', function() {
        //     CompanyChange($(this));
        // });

        // function CompanyChange(ele) {
        //     console.log('company');
        //     const companyId = $(ele).val();
        //     const companyName = $(ele).find('option:selected').text().trim();

        //     let options = '<option value="">Select Bank</option>';
        //     allBanks
        //         .filter(b => b.company_id == companyId)
        //         .forEach(b => {
        //             // const selected = (b.id == bendorVal) ? 'selected' : '';
        //             options +=
        //                 `<option value="${b.id}">${b.bank_name}</option>`;
        //         });
        //     $('#bank_name').html(options).trigger('change');
        // }

        $('.bulktriggerbtn').click(function(e) {
            e.preventDefault();
            if ($('.groupCheckbox:checked').length === 0) {
                toastr.error('Please select one or more items to continue.');
                return false;
            } else {
                $('#modal-clear-payable').show();
            }
        });


        // $('#modal-clear-payable').on('show.bs.modal', function(event) {
        //     var button = $(event.relatedTarget); // Button that triggered the modal
        //     var clearType = button.data('clear-type'); // Extract info from data-* attributes
        //     // $('#PaymentSubmitForm')[0].reset();
        //     resetPaymentModal();

        //     // $(this).find('input, select, textarea').removeClass('is-invalid is-valid');

        //     $('#method').val(clearType);

        //     // $('.modechange').hide();
        //     if (clearType === 'bulk') {

        //         $('.clrngamnt').hide();
        //         $('.chq').hide().css('display', 'none', 'important');
        //     } else {
        //         $('#detId').val(button.data('det-id'));

        //         let totalAmount = button.data('amount');
        //         $('#paid_amount').val(totalAmount);

        //         document.getElementById('paid_amount').addEventListener('input', function() {
        //             let paid = parseFloat(this.value) || 0;
        //             // Prevent entering more than total amount
        //             if (paid > totalAmount) {
        //                 paid = totalAmount;
        //                 this.value = totalAmount;
        //             }

        //             let remaining = totalAmount - paid;

        //             document.getElementById('amountPending').innerText =
        //                 'Remaining Amount: ' + remaining;
        //         });
        //         $('#amountPending').text('Remaining Amount: ' + (totalAmount - button.data('amount')));

        //         $('.clrngamnt').show();
        //         $('.chq').show();
        //     }
        // });
    </script>

    <script>
        $(function() {
            let table = $('#PayableList').DataTable({
                processing: true,
                serverSide: true,
                responsive: true,
                pageLength: 25,

                ajax: {
                    url: "{{ route('payable.list') }}",
                    data: function(d) {
                        d.date_from = $('#date_From').val();
                        d.date_to = $('#date_To').val();
                        d.vendor_id = $('#vendor_id').val();
                        d.property_id = $('#property_id').val();
                        d.payment_mode = $('#payment_mode').val();
                        // d.company_id = $('#statusFilters .btn.btn-info').attr(
                        //     'data-companyid');
                        d.contract_company_id = $('#companySelectReceivable').val() || null;
                        d.contract_id = $('#projectSelect').val();
                    }
                },
                columns: [{
                        data: 'checkbox',
                        name: 'checkbox',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'project_number',
                        name: 'contract.project_number',
                    },
                    // {
                    //     data: 'contract_type',
                    //     name: 'contract_types.contract_type',
                    // },
                    {
                        data: 'company_name',
                        name: 'contract.company.company_name',
                    },
                    {
                        data: 'vendor_name',
                        name: 'contract.vendor.vendor_name',
                    },
                    {
                        data: 'property_name',
                        name: 'contract.property.property_name',
                    },
                    {
                        data: 'payment_date',
                        name: 'payment_date',
                    },
                    {
                        data: 'payment_mode',
                        name: 'payment_mode',
                    },
                    // {
                    //     data: 'cheque_no',
                    //     name: 'contract_payment_details.cheque_no',
                    // },
                    {
                        data: 'payment_amount',
                        name: 'payment_amount',
                    },
                    {
                        data: 'composition',
                        name: 'composition',
                    },
                    {
                        data: 'has_returned',
                        name: 'has_returned',
                        render: function(data, type, row) {
                            if (data == 1) {
                                return '<span class="badge bg-danger text-white">Returned</span><i class="far fa-comments loadReason pl-1" onclick="loadReason(this)" data-reason="' +
                                    row.returned_reason + '"></i>';



                            }
                            return '-';

                        },
                    },

                    {
                        data: 'action',
                        name: 'action',
                        orderable: false,
                        searchable: false
                    },
                ],
                rowCallback: function(row, data, index) {
                    // Example: Highlight pending payments
                    console.log(data.has_returned);
                    if (data.has_returned === 1) {
                        console.log(data.has_returned);
                        $(row).css('background-color', '#ffe1e1'); // light red
                    }

                },
                order: [
                    [0, 'desc']
                ],
                dom: 'Bfrtip',
                buttons: [{
                    extend: 'excelHtml5',
                    text: 'Export Excel',
                    title: 'Contract Data',
                    action: function(e, dt, node, config) {
                        let searchValue = dt.search();
                        let form = $('<form>', {
                            action: "{{ route('payables.pending.export') }}",
                            method: 'POST'
                        });

                        // let searchValue = dt.search();
                        // let form = $('<form>', {
                        //     action: "{{ route('tanantReceivables.export') }}",
                        //     method: 'POST'
                        // });

                        // CSRF token
                        form.append($('<input>', {
                            type: 'hidden',
                            name: '_token',
                            value: '{{ csrf_token() }}'
                        }));

                        form.append($('<input>', {
                            type: 'hidden',
                            name: 'search',
                            value: searchValue
                        }));

                        // Add all filters

                        form.append($('<input>', {
                            type: 'hidden',
                            name: 'date_from',
                            value: $('#dateFrom input').val()
                        }));
                        form.append($('<input>', {
                            type: 'hidden',
                            name: 'date_to',
                            value: $('#dateTo input').val()
                        }));
                        form.append($('<input>', {
                            type: 'hidden',
                            name: 'vendor_id',
                            value: $('#vendor_id').val()
                        }));
                        form.append($('<input>', {
                            type: 'hidden',
                            name: 'property_id',
                            value: $('#property_id').val()
                        }));
                        form.append($('<input>', {
                            type: 'hidden',
                            name: 'payment_mode',
                            value: $('#payment_mode').val()
                        }));
                        form.append($('<input>', {
                            type: 'hidden',
                            name: 'company_id',
                            value: $('#statusFilters .btn.btn-info').attr(
                                'data-companyid')
                        }));
                        form.append($('<input>', {
                            type: 'hidden',
                            name: 'contract_company_id',
                            value: $('#companySelectReceivable')
                                .val() || ''
                        }));
                        form.append($('<input>', {
                            type: 'hidden',
                            name: 'contract_id',
                            value: $('#projectSelect').val() || ''
                        }));

                        // Append to body and submit
                        form.appendTo('body').submit();
                    }
                }]
            });

            // Filter buttons
            $('.filter-btn').on('click', function() {
                let filterValue = $(this).data('filter');

                // Reset ALL buttons
                $('.filter-btn').each(function() {
                    let solidClass = $(this).attr('add-class'); // btn-warning
                    let outlineClass = solidClass ? 'btn-outline-' + solidClass.replace('btn-',
                        '') : '';

                    if (solidClass) {
                        $(this).removeClass(solidClass).addClass(outlineClass);
                    }
                });

                // Apply ACTIVE state to clicked button
                let solidClass = $(this).attr('add-class'); // e.g. btn-warning
                let outlineClass = solidClass ? 'btn-outline-' + solidClass.replace('btn-', '') : '';


                if (solidClass) {
                    $(this).removeClass(outlineClass).addClass(solidClass);
                }
                // console.log(filterValue);
                // Apply DataTable search column filter (status = column index 1)
                // table.column(2).search(filterValue).draw();
                table.ajax.reload();
            });

            $('.searchbtnchq').on('click', function(e) {
                e.preventDefault();
                table.ajax.reload();
            });

        });
    </script>


    <script>
        $('#submitBtn').click(function(e) {
            e.preventDefault();

            let isValid = true;
            $(".error-text").remove();

            $("#PaymentSubmitForm").find("[required]:visible").each(function() {
                const value = $(this).val()?.trim();

                if (!value) {
                    isValid = false;
                    setInvalid(this, "This field is required");
                } else {
                    setValid(this);
                }
            });
            const paidAmountInput = $('#paid_amount');
            if ($('#method').val() === 'single' && paidAmountInput.is(':visible')) {
                const paid = parseFloat(paidAmountInput.val()) || 0;
                const pendingMax = parseFloat(paidAmountInput.attr('max'));
                if (!isNaN(pendingMax) && paid > pendingMax) {
                    paidAmountInput.val(pendingMax);
                    setInvalid(paidAmountInput[0], 'Amount cannot be more than pending');
                    isValid = false;
                }
            }

            $("#PaymentSubmitForm").find('select.select2[required]').each(function() {
                const container = $(this).next('.select2-container');

                if (!container.is(':visible')) {
                    container.removeClass('is-invalid is-valid');
                    return;
                }

                if (!$(this).val() && !$(this).prop('disabled')) {
                    container.addClass('is-invalid').removeClass('is-valid');
                    isValid = false;
                } else {
                    container.addClass('is-valid').removeClass('is-invalid');
                }
            });
            // $("#PaymentSubmitForm").find('[required]select.select2').each(function() {
            //     const value = $(this).val();
            //     const container = $(this).next('.select2-container');

            //     // Skip validation if hidden (either the select or its container)
            //     if (!$(this).is(':visible') || container.css('display') === 'none') {
            //         container.removeClass('is-invalid is-valid');
            //         return; // skip hidden selects
            //     }


            //     if (!value || value.length === 0) {
            //         container.addClass('is-invalid').removeClass('is-valid');
            //         isValid = false;
            //     } else {
            //         container.addClass('is-valid').removeClass('is-invalid');
            //     }
            // });



            if (!isValid) return;

            submitForm();


        });

        // helper: invalid
        function setInvalid(input, message) {
            $(input).addClass("is-invalid").removeClass("is-valid");

            // // append error message
            // if ($(input).parent().next(".invalid-feedback").length === 0) {
            //     $(input).parent().after(
            //         `<div class="invalid-feedback" style="display:block;">${message}</div>`
            //     );
            // }
        }

        // helper: valid
        function setValid(input) {
            $(input).addClass("is-valid").removeClass("is-invalid");
        }

        function showError(input, message) {
            $(input).addClass("is-invalid").removeClass("is-valid");

            // append error message
            $(input).after(
                `<div class="invalid-feedback" style="display:block;">${message}</div>`
            );
        }

        function submitForm() {
            var form = document.getElementById('PaymentSubmitForm');
            var fdata = new FormData(form);
            fdata.set('company_id', $('#paid_company').val() || '');

            fdata.append('_token', $('meta[name="csrf-token"]').attr('content'));

            var selectedValues = [];
            $('.groupCheckbox:checked').each(function() {
                selectedValues.push($(this).val());
            });

            if ($('#method').val() == 'single') {
                selectedValues.push($('#detId').val());
            }

            fdata.append('payment_detail_ids', selectedValues);

            showLoader();

            $.ajax({
                type: "POST",
                url: "{{ route('payable.save') }}",
                data: fdata,
                dataType: "json",
                processData: false,
                contentType: false,
                success: function(response) {
                    // console.log(response);
                    $('#modal-clear-payable').modal('hide');
                    $('#PayableList').DataTable().ajax.reload();
                    resetPaymentModal();
                    hideLoader();
                    toastr.success(response.message);
                    // window.location.reload();
                    // window.location.href = "{{ route('finance.payable.clearing') }}";
                },
                error: function(errors) {
                    hideLoader();
                    toastr.error(errors.responseJSON.message);
                }
            });
        }

        function resetPaymentModal() {
            $('#paid_company').prop('disabled', false);
            var form = document.getElementById('PaymentSubmitForm');
            form.reset();

            // Reset Select2 dropdowns (plain .reset() doesn't update Select2's UI)
            $('#PaymentSubmitForm').find('select.select2').val(null).trigger('change');

            // Clear validation state classes
            $('#PaymentSubmitForm').find('input, select, textarea').removeClass('is-invalid is-valid');
            $('#PaymentSubmitForm').find('.select2-container').removeClass('is-invalid is-valid');

            // Remove any leftover inline error messages
            $('#PaymentSubmitForm').find('.invalid-feedback').remove();

            // Clear the remaining-amount hint text
            $('#amountPending').text('');
            $('#paid_amount').removeAttr('max');

            // Reset hidden fields
            $('#method').val('');
            $('#detId').val('');

            // Re-hide conditional sections back to their default state
            hidelemnetsonload();
        }
    </script>


    <script>
        $('#returnBtn').click(function(e) {
            e.preventDefault();
            if ($('.groupCheckbox:checked').length === 0) {
                toastr.error('Please select one or more items to continue.');
                return false;
            } else {
                $('#modal-return-cheque').show();
            }
        });

        function returnedCheques() {
            var form = document.getElementById('ReturnForm');
            var fdata = new FormData(form);

            fdata.append('_token', $('meta[name="csrf-token"]').attr('content'));

            var selectedValues = [];
            $('.groupCheckbox:checked').each(function() {
                selectedValues.push($(this).val());
            });

            if ($('#method').val() == 'single') {
                selectedValues.push($('#detId').val());
            }

            fdata.append('payment_detail_ids', selectedValues);

            $.ajax({
                type: "POST",
                url: "{{ route('return.save') }}",
                data: fdata,
                dataType: "json",
                processData: false,
                contentType: false,
                success: function(response) {
                    // console.log(response);
                    toastr.success(response.message);
                    window.location.href = "{{ route('finance.payable.clearing') }}";
                },
                error: function(errors) {
                    toastr.error(errors.responseJSON.message);
                }
            });
        }



        function loadReason(ele) {
            let reason = $(ele).data('reason');

            $('#reason').html(
                '<li class="list-group-item">Loading...</li>');

            $('#reason').empty();

            if (reason === '') {
                $('#reason').append(
                    '<li class="list-group-item">No Reason found.</li>'
                );
            } else {
                $('#reason').append(`
                                        <li class="list-group-item">
                                            <div class="post clearfix" style="width: 100%">
                                                <p>
                                                    ${ reason }
                                                </p>
                                            </div>
                                        </li>
                                    `);
            }

            $('#reasonsModal').modal('show');
        }

        // function loadReason() {
        //     let reason = $(this).data('reason');
        //     $('#reason').html(
        //         '<li class="list-group-item">Loading...</li>');

        //     $('#reason').empty();

        //     if (reason === '') {
        //         $('#reason').append(
        //             '<li class="list-group-item">No comments found.</li>'
        //         );
        //     } else {
        //         $('#reason').append(`
    //                                     <li class="list-group-item">
    //                                         <div class="post clearfix" style="width: 100%">
    //                                             <p>
    //                                                 ${ reason }
    //                                             </p>
    //                                         </div>
    //                                     </li>
    //                                 `);
        //     }

        //     $('#commentsModal').modal('show');
        // }
    </script>
    <script>
        const contracts = @json($contracts);

        $(document).on('change', '#companySelectReceivable', function() {
            let companyId = $(this).val();
            let projectSelect = $('#projectSelect');

            projectSelect.empty().append('<option value="">Select Project</option>');

            if (companyId) {
                let filteredContracts = contracts
                    .filter(function(contract) {
                        return contract.company_id == companyId;
                    })
                    .sort(function(a, b) {
                        return String(a.project_number || '').localeCompare(
                            String(b.project_number || ''),
                            undefined, {
                                numeric: true,
                                sensitivity: 'base'
                            }
                        );
                    });

                filteredContracts.forEach(function(contract) {
                    projectSelect.append(
                        $('<option>', {
                            value: contract.id,
                            text: contract.project_number
                        })
                    );
                });
            }

            projectSelect.val('').trigger('change');
        });
    </script>
@endsection
