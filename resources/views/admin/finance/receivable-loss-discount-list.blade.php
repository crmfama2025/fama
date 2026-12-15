@extends('admin.layout.admin_master')

@section('custom_css')
    <link rel="stylesheet" href="{{ asset('assets/tempusdominus-bootstrap-4/css/tempusdominus-bootstrap-4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">
@endsection

@section('content')
<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2 align-items-center">
                <div class="col-sm-6">
                    <h1>Receivable Clearing - Loss / Discount List</h1>
                </div>
                <div class="col-sm-6">
                    <div class="float-sm-right">
                        <a href="{{ route('tenant.cheque.clearing') }}" class="btn btn-secondary">
                            <i class="fa fa-arrow-left mr-1"></i> Back
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">

            <div class="card card-danger card-outline">
                <div class="card-body">
                    <div class="form-row align-items-end">
                        <div class="form-group col-md-3">
                            <label>Company</label>
                            <select id="fCompany" class="form-control select2">
                                <option value="">All</option>
                                @foreach ($companies as $company)
                                    <option value="{{ $company->id }}">{{ $company->company_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group col-md-2">
                            <label>Type</label>
                            <select id="fType" class="form-control">
                                <option value="">All</option>
                                <option value="1">Loss</option>
                                <option value="2">Discount</option>
                            </select>
                        </div>
                        <div class="form-group col-md-2">
                            <label>From</label>
                            <div class="input-group date" id="fFromPicker" data-target-input="nearest">
                                <input type="text" id="fFrom" class="form-control datetimepicker-input"
                                    data-target="#fFromPicker" placeholder="dd-mm-YYYY">
                                <div class="input-group-append" data-target="#fFromPicker" data-toggle="datetimepicker">
                                    <div class="input-group-text"><i class="fa fa-calendar"></i></div>
                                </div>
                            </div>
                        </div>
                        <div class="form-group col-md-2">
                            <label>To</label>
                            <div class="input-group date" id="fToPicker" data-target-input="nearest">
                                <input type="text" id="fTo" class="form-control datetimepicker-input"
                                    data-target="#fToPicker" placeholder="dd-mm-YYYY">
                                <div class="input-group-append" data-target="#fToPicker" data-toggle="datetimepicker">
                                    <div class="input-group-text"><i class="fa fa-calendar"></i></div>
                                </div>
                            </div>
                        </div>
                        <div class="form-group col-md-3">
                            <button type="button" id="fSearch" class="btn btn-primary"><i class="fa fa-search"></i> Search</button>
                            <button type="button" id="fReset" class="btn btn-secondary"><i class="fa fa-undo-alt"></i> Reset</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-body table-responsive">
                    <table id="lossDiscountTable" class="table table-striped nowrap" style="width:100%">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Action</th>
                                <th>Project</th>
                                <th>Company</th>
                                <th>Tenant</th>
                                <th>Property</th>
                                <th>Unit</th>
                                <th>Due Date</th>
                                <th>Type</th>
                                <th>Amount</th>
                                <th>Date</th>
                                <th>Remarks</th>
                                <th>Added By</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

@section('custom_js')
    <script src="{{ asset('assets/select2/js/select2.full.min.js') }}"></script>
    <script src="{{ asset('assets/moment/moment.min.js') }}"></script>
    <script src="{{ asset('assets/tempusdominus-bootstrap-4/js/tempusdominus-bootstrap-4.min.js') }}"></script>
    <script src="{{ asset('assets/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('assets/datatables-bs4/js/dataTables.bootstrap4.min.js') }}"></script>

    <script>
        $('#fFromPicker, #fToPicker').datetimepicker({ format: 'DD-MM-YYYY' });
        $('.select2').select2();

        let table = $('#lossDiscountTable').DataTable({
            processing: true,
            serverSide: true,
            pageLength: 10,
            ajax: {
                url: "{{ route('receivables.loss-discount.list') }}",
                data: function (d) {
                    d.company_id = $('#fCompany').val();
                    d.type       = $('#fType').val();
                    d.date_from  = $('#fFrom').val();
                    d.date_to    = $('#fTo').val();
                }
            },
            columns: [
                { data: 'DT_RowIndex', name: 'cleared_receivables.id', searchable: false },
                { data: 'action', orderable: false, searchable: false },
                { data: 'project_number', orderable: false, searchable: false },
                { data: 'company_name', orderable: false, searchable: false },
                { data: 'tenant_name', orderable: false, searchable: false },
                { data: 'property_name', orderable: false, searchable: false },
                { data: 'unit_number', orderable: false, searchable: false },
                { data: 'due_date', orderable: false, searchable: false },
                { data: 'type', orderable: false, searchable: false },
                { data: 'amount', name: 'paid_amount', searchable: false },
                { data: 'date', name: 'paid_date', searchable: false },
                { data: 'remarks', name: 'payment_remarks' },
                { data: 'added_by', orderable: false, searchable: false },
            ],
            order: [[0, 'desc']]
        });

        $('#fSearch').on('click', () => table.ajax.reload());

        $('#fReset').on('click', function () {
            $('#fCompany').val('').trigger('change');
            $('#fType').val('');
            $('#fFrom, #fTo').val('');
            table.ajax.reload();
        });

        $(document).on('click', '.revertLossDiscountBtn', function () {
            let id = $(this).data('id');
            let clearedId = $(this).data('cleared-id');

            Swal.fire({
                title: 'Revert this Loss / Discount?',
                text: 'The entry will be removed and the receivable amount restored.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, revert',
                confirmButtonColor: '#d33'
            }).then((result) => {
                if (!result.isConfirmed) return;

                showLoader();
                $.ajax({
                    url: "{{ route('receivable.loss-discount.revert') }}",
                    type: 'POST',
                    data: { id: id, cleared_id: clearedId },
                    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                    success: function (response) {
                        toastr.success(response.message);
                        table.ajax.reload(null, false);
                    },
                    error: function (xhr) {
                        toastr.error(xhr.responseJSON?.message || 'Something went wrong.');
                    },
                    complete: function () { hideLoader(); }
                });
            });
        });
    </script>
@endsection