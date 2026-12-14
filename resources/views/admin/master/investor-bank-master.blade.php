@extends('admin.layout.admin_master')

@section('custom_css')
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
        <section class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1>Investor Bank</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard.index') }}">Home</a></li>
                            <li class="breadcrumb-item active">Investor Bank</li>
                        </ol>
                    </div>
                </div>
            </div>
        </section>

        <section class="content">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            @can('investor_bank.add')
                                <div class="card-header">
                                    <span class="float-right">
                                        <button class="btn btn-info float-right m-1" data-toggle="modal"
                                            data-target="#modal-investor-bank">Add Bank</button>
                                        <button class="btn btn-secondary float-right m-1" data-toggle="modal"
                                            data-target="#modal-import">Import</button>
                                    </span>
                                </div>
                            @endcan
                            <div class="card-body table-responsive">
                                <table id="investorBankTable" class="table table-striped table-hover" style="width: 100%">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Bank Type</th>
                                            <th>Bank Name</th>
                                            <th>Bank Name In Arabic</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Add / Edit modal --}}
            <div class="modal fade" id="modal-investor-bank">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h4 class="modal-title">Investor Bank</h4>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <form id="InvestorBankForm" autocomplete="off">
                            @csrf
                            <input type="hidden" name="id" id="bank_id" value="0">
                            <div class="modal-body">
                                <div class="form-group">
                                    <label for="banking_region">Bank Type <span class="text-danger">*</span></label>
                                   
                                    <select name="banking_region" id="banking_region" class="form-control">
                                        <option value="1">Local Bank</option>
                                        <option value="2">International Bank</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="investor_bank_name">Bank Name <span class="text-danger">*</span></label>
                                    <input type="text" name="investor_bank_name" id="investor_bank_name"
                                        class="form-control">
                                </div>
                                <div class="form-group">
                                    <label for="investor_bank_name_arabic">Bank Name In Arabic <span
                                            class="text-danger">*</span></label>
                                    <input type="text" name="investor_bank_name_arabic" id="investor_bank_name_arabic"
                                        class="form-control" dir="rtl">
                                </div>
                            </div>
                            <div class="modal-footer justify-content-between">
                                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                                <button type="button" id="saveInvestorBankBtn" class="btn btn-info">Save</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Import modal --}}
            <div class="modal fade" id="modal-import">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h4 class="modal-title">Import</h4>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <form action="" id="InvestorBankImportForm" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="modal-body">
                                <div class="card-body">
                                    <div class="form-group row">
                                        <label class="col-sm-3 col-form-label">Import excel</label>
                                        <input type="file" name="file" class="col-sm-9 form-control">
                                    </div>
                                    <small class="text-muted">Columns: Region | Bank Name | Bank Name Arabic</small>
                                </div>
                            </div>
                            <div class="modal-footer justify-content-between">
                                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                                <button type="button" id="importBtn" class="btn btn-info">Import</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection

@section('custom_js')
    <script src="{{ asset('assets/select2/js/select2.full.min.js') }}"></script>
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

    <script>
        $(function() {
            $('#investorBankTable').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('investor_bank_master.list') }}",
                },
                columns: [{
                    data: 'DT_RowIndex',
                    name: 'investor_bank_masters.id',
                    orderable: true,
                    searchable: false
                },
                {
                    data: 'banking_region',
                    name: 'investor_bank_masters.banking_region',
                },
                {
                    data: 'investor_bank_name',
                    name: 'investor_bank_masters.investor_bank_name',
                },
                {
                    data: 'investor_bank_name_arabic',
                    name: 'investor_bank_masters.investor_bank_name_arabic',
                },
                {
                    data: 'action',
                    name: 'action',
                    orderable: false,
                    searchable: false
                },
            ],
            order: [
                [0, 'desc']
            ],
                dom: 'Bfrtip',
                buttons: [{
                    extend: 'excelHtml5',
                    text: 'Export Excel',
                    title: 'Investor Bank Data',
                    action: function(e, dt, node, config) {
                        let searchValue = dt.search();
                        let url = "{{ route('investor_bank_master.export') }}" + "?search=" +
                            encodeURIComponent(searchValue);
                        window.location.href = url;
                    }
                }]
            });
        });

        // Save (add / edit)
        $('#saveInvestorBankBtn').on('click', function() {
            $.ajax({
                url: "{{ route('investor_bank_master.store') }}",
                type: 'POST',
                data: $('#InvestorBankForm').serialize(),
                success: function(response) {
                    toastr.success(response.message);
                    $('#modal-investor-bank').modal('hide');
                    $('#investorBankTable').DataTable().ajax.reload(null, false);
                },
                error: function(err) {
                    toastr.error(err.responseJSON?.message ?? 'Something went wrong');
                }
            });
        });

        // Import
        $('#importBtn').on('click', function() {
            let formData = new FormData($('#InvestorBankImportForm')[0]);
            $.ajax({
                url: "{{ route('investor_bank_master.import') }}",
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    if (response.success) {
                        toastr.success(response.message);
                        window.location.reload();
                    } else {
                        toastr.warning(response.message);
                    }
                },
                error: function(err) {
                    toastr.error(err.responseJSON?.message ?? 'Import failed');
                }
            });
        });

        // Fill modal on edit, reset on add (same logic as bank page)
        $('#modal-investor-bank').on('shown.bs.modal', function(event) {
            document.activeElement.blur();
            $("#banking_region").trigger('focus');
            let rowData = $(event.relatedTarget).data('row');

            if (rowData) {
                $('#bank_id').val(rowData.id);
                $.each(rowData, function(key, value) {
                    let $el = $('#' + key);
                    if ($el.is('input, textarea')) {
                        $el.val(value);
                    } else if ($el.is('select')) {
                        $el.val(value).trigger('change');
                    }
                });
            } else {
                $(this).find('form')[0].reset();
                $('#bank_id').val(0);
            }
        });

        function deleteConf(id) {
            Swal.fire({
                title: "Are you sure?",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#3085d6",
                cancelButtonColor: "#d33",
                confirmButtonText: "Yes, delete it!"
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        type: "DELETE",
                        url: "{{ route('investor_bank_master.destroy', ':id') }}".replace(':id', id),
                        data: {
                            _token: $('meta[name="csrf-token"]').attr('content')
                        },
                        dataType: "json",
                        success: function(response) {
                            toastr.success(response.message);
                            $('#investorBankTable').DataTable().ajax.reload(null, false);
                        },
                        error: function(err) {
                            toastr.error(err.responseJSON?.message ?? 'Delete failed');
                        }
                    });
                }
            });
        }

        enableEnterNavigation('#InvestorBankForm');
    </script>
@endsection