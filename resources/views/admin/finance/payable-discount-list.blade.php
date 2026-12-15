@extends('admin.layout.admin_master')

@section('custom_css')
    <link rel="stylesheet" href="{{ asset('assets/tempusdominus-bootstrap-4/css/tempusdominus-bootstrap-4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/datatables-responsive/css/responsive.bootstrap4.min.css') }}">
@endsection

@section('content')
<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2 align-items-center">
                <div class="col-sm-6">
                    <h1>Payable Clearing - Discount List</h1>
                </div>
                <div class="col-sm-6">
                    <div class="float-sm-right">
                        <a href="{{ route('finance.payable.clearing') }}" class="btn btn-secondary">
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
                    <table id="DiscountList" class="table table-striped nowrap" style="width:100%">
                        <thead>
                            <tr>
                                <th>Action</th>
                                <th>Project</th>
                                <th>Company Name</th>
                                <th>Vendor</th>
                                <th>Building</th>
                                <th>Due Date</th>
                                <th>Composition</th>
                                <th>Discount Date</th>
                                <th>Discount Amount</th>
                                <th>Reason</th>
                                <th>Discounted By</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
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
    <script src="{{ asset('assets/datatables-responsive/js/dataTables.responsive.min.js') }}"></script>
    <script src="{{ asset('assets/datatables-responsive/js/responsive.bootstrap4.min.js') }}"></script>

    <script>
        $('#fFromPicker, #fToPicker').datetimepicker({ format: 'DD-MM-YYYY' });
        $('.select2').select2();

        const table = $('#DiscountList').DataTable({
            processing: true,
            serverSide: true,
            pageLength: 10,
            order: [],
            ajax: {
                url: "{{ route('payable.discount.data') }}",
                data: function (d) {
                    d.company_id = $('#fCompany').val();
                    d.date_from  = $('#fFrom').val();
                    d.date_to    = $('#fTo').val();
                }
            },
            columns: [
                { data: 'action', orderable: false, searchable: false },
                { data: 'project_number', orderable: false, searchable: false },
                { data: 'company_name', orderable: false, searchable: false },
                { data: 'vendor_name', orderable: false, searchable: false },
                { data: 'property_name', orderable: false, searchable: false },
                { data: 'due_date', orderable: false, searchable: false },
                { data: 'composition', orderable: false, searchable: false },
                { data: 'discount_date', orderable: false, searchable: false },
                { data: 'discount_amount', orderable: false, searchable: false },
                { data: 'reason', orderable: false, searchable: false },
                { data: 'discounted_by', orderable: false, searchable: false },
            ]
        });

        $('#fSearch').on('click', () => table.ajax.reload());

        $('#fReset').on('click', function () {
            $('#fCompany').val('').trigger('change');
            $('#fFrom, #fTo').val('');
            table.ajax.reload();
        });

        $(document).on('click', '.revertDiscountBtn', function (e) {
            e.preventDefault();
            const id = $(this).data('id');

            Swal.fire({
                title: 'Revert this Discount?',
                text: 'The discount will be removed and the amount will become pending again.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, revert',
                confirmButtonColor: '#d33'
            }).then((result) => {
                if (!result.isConfirmed) return;

                showLoader();
                $.ajax({
                    type: 'POST',
                    url: "{{ url('finance/payable-discount') }}/" + id + "/revert",
                    data: { _token: $('meta[name="csrf-token"]').attr('content') },
                    dataType: 'json',
                    success: function (response) {
                        table.ajax.reload(null, false);
                        toastr.success(response.message);
                    },
                    error: function (xhr) {
                        toastr.error(xhr.responseJSON?.message || 'Something went wrong');
                    },
                    complete: function () { hideLoader(); }
                });
            });
        });
    </script>
@endsection