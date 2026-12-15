 <div class="modal fade" id="modal-add-bank">
     <div class="modal-dialog">
         <div class="modal-content">
             <div class="modal-header">
                 <h4 class="modal-title">Investor Bank Details</h4>
                 <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                     <span aria-hidden="true">&times;</span>
                 </button>
             </div>
             <form action="" id="addInvestorBank" method="POST" enctype="multipart/form-data">
                 <input type="hidden" name="investor_id" id="investor_id">
                 <input type="hidden" name="investor_bank_id" id="investor_bank_id">
                 <div class="modal-body">
                     <div class="card-body">
                         <div class="form-group row">
                             <label for="inputEmail3" class="asterisk">Benenficiary
                                 Name</label>
                             <input type="text" name="investor_beneficiary" id="investor_beneficiary"
                                 class="form-control" placeholder="Benenficiary Name" required>
                         </div>
                         <div class="form-group row">
                             <label for="inputEmail3" class="asterisk">Benenficiary
                                 Name Arabic</label>
                             <input type="text" name="investor_beneficiary_arabic" id="investor_beneficiary_arabic"
                                 class="form-control arabic-input" placeholder="Benenficiary Name Arabic" required>

                         </div>
                         <div class="form-group row">
                             <label for="inputEmail3" class="asterisk">Banking Region</label>
                             <select class="form-control " name="banking_region" id="banking_region" required>
                                 <option value="">Select Region</option>
                                 <option value="1">
                                     Local</option>
                                 <option value="2">
                                     International</option>
                             </select>
                         </div>

                         <div class="form-group row">

                             <div class="col-md-12 mt-2">
                                 <label for="inputEmail3" class=" asterisk">Bank
                                     Name</label>
                                 {{-- <input type="text" name="investor_bank_name" id="investor_bank_name"
                                 class="form-control" placeholder="Bank Name" required> --}}
                                 <select class=" form-control select2" name="investor_bank_name" id="investor_bank_name"
                                     required>
                                     <option value="">Select Bank</option>
                                 </select>
                             </div>
                         </div>
                         {{-- <div class="form-group row">
                             <div class="col-md-12 mt-2">
                                 <label for="inputEmail3" class="asterisk">Bank
                                     Name Arabic</label>
                                
                                 <select class=" form-control select2" name="investor_bank_name_arabic"
                                     id="investor_bank_name_arabic" required>
                                     <option value="">اختر البنك</option>
                                 </select>
                             </div>
                         </div> --}}
                         <div class="form-group row">
                            <div class="col-md-12 mt-2">
                                <label class="asterisk">Bank Name Arabic</label>
                                <input type="text" name="investor_bank_name_arabic" id="investor_bank_name_arabic"
                                    class="form-control arabic-input" placeholder="Bank Name Arabic" readonly required>
                            </div>
                        </div>


                         <div class="form-group row">
                             <label for="inputEmail3" class="asterisk">IBAN</label>
                             <input type="text" name="investor_iban" id="investor_iban" class="form-control"
                                 id="inputEmail3" placeholder="IBAN" required>
                         </div>

                         <input type="hidden" name="is_primary" id="is_primary" value="0">
                     </div>
                     <!-- /.card-body -->
                 </div>
                 <div class="modal-footer justify-content-between">
                     <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                     <button type="button" id="submitBank" class="btn btn-info">Submit</button>
                 </div>
             </form>
         </div>
         <!-- /.modal-content -->
     </div>
     <!-- /.modal-dialog -->
 </div>

 <script>
     $('#submitBank').click(function(e) {
         e.preventDefault();


         let isValid = true;
         $(".error-text").remove(); // clear old errors


         // ✅ Then check after validation has set is-invalid classes
         //  if (!checkFormValidity('addInvestorBank', 'submitBank')) {
         //      return;
         //  }
         if ($("#addInvestorBank").find('.is-invalid').length > 0) {
             //  $('#submitBank').prop('disabled', true).addClass('disabled');
             toastr.error('Please fill all required fields before submitting.');
             return;
         }
         //  else {
         //      $('#submitBank').prop('disabled', false).removeClass('disabled');
         //  }
         // validate ALL required fields
         $("#addInvestorBank").find("[required]:visible").each(function() {
             const value = $(this).val()?.trim();

             if (!value) {
                 isValid = false;
                 setInvalid(this, "This field is required");
             } else {
                 setValid(this);
             }

         });

         if (!isValid) return;



         submitBankForm(); // everything passed
     });


     // helper: invalid
     function setInvalid(input, message) {
         $(input).addClass("is-invalid").removeClass("is-valid");
     }

     // helper: valid
     function setValid(input) {
         $(input).addClass("is-valid").removeClass("is-invalid");
     }

     function submitBankForm(e) {
         let id = $('#investor_bank_id').val();

         let url = "{{ route('investor.bank.save') }}";

         let method = 'POST';

         // Disable submit button
         let submitBtn = $('#submitBank');
         submitBtn.prop('disabled', true);


         var form = document.getElementById('addInvestorBank');
         var fdata = new FormData(form);

         fdata.append('_token', $('meta[name="csrf-token"]').attr('content'));
         fdata.append('_method', method);
         showLoader();

         $.ajax({
             type: "POST",
             url: url,
             data: fdata,
             dataType: "json",
             processData: false,
             contentType: false,
             success: function(response) {
                 // console.log(response);
                 hideLoader();
                 toastr.success(response.message);

                 // Close modal
                 $('#addInvestorBankModal').modal('hide');
                 let redirectUrl = "{{ route('investor.show', ':id') }}";
                 redirectUrl = redirectUrl.replace(':id', $('#investor_id').val());

                 window.location.href = redirectUrl;
                 //  window.location.href = "/investor/" + $('#investor_id').val();
             },
             error: function(errors) {
                 hideLoader();
                 submitBtn.prop('disabled', false);
                 toastr.error(errors.responseJSON.message);
             }
         });
     }


    //  $('#modal-add-bank').on('show.bs.modal', function(event) {
    //      var button = event.relatedTarget;

    //      // values from button
    //      var investor_id = button.getAttribute('data-investor-id');
    //      var id = button.getAttribute('data-id');

    //      // set to modal fields
    //      $('#investor_id').val(investor_id);
    //      $('#investor_bank_id').val(id);
    //      $('#approval_token').val($('meta[name="csrf-token"]').attr('content'));
    //      $('#approval_status').val(4);

    //      if (id) {
    //          let url = "{{ route('investor.bank', ':id') }}";
    //          url = url.replace(':id', id);
    //          $.ajax({
    //              //  url: '/investor/get-investor-bank/' + id, // Replace with your Laravel route
    //              url: url,
    //              type: 'GET', // or 'POST' if needed
    //              data: {
    //                  investor_id: investor_id,
    //                  id: id,
    //                  _token: $('meta[name="csrf-token"]').attr('content') // Only for POST
    //              },
    //              success: function(response) {
    //                  console.log(response);
    //                  $('#investor_beneficiary').val(response.investor_beneficiary);
    //                  $('#investor_bank_name').val(response.investor_bank_name);
    //                  $('#investor_iban').val(response.investor_iban);
    //                  $('#is_primary').val(response.is_primary);
    //                  $('#investor_beneficiary_arabic').val(response.investor_beneficiary_arabic);
    //                  $('#investor_bank_name_arabic').val(response.investor_bank_name_arabic);
    //                  $('#banking_region').val(response.banking_region).trigger('change.select2');
    //                  bankingRegionOnchange(response.banking_region);

    //                  $('#investor_bank_name').val(response.investor_bank_name).trigger(
    //                      'change.select2');
    //                  $('#investor_bank_name_arabic').val(response.investor_bank_name_arabic).trigger(
    //                      'change.select2');
    //              },
    //              error: function(xhr) {
    //                  console.error('AJAX error:', xhr.responseText);
    //                  alert('Failed to fetch bank details.');
    //              }
    //          });
    //      }
    //  });
    // ---- load banks of a region from the master table ----
    function loadBanksByRegion(region, selectedId = null) {
        const $bank = $('#investor_bank_name');
        $bank.empty().append('<option value="">Select Bank</option>');
        $('#investor_bank_name_arabic').val('');

        if (!region) {
            $bank.trigger('change');
            return $.Deferred().resolve().promise();
        }

        let url = "{{ route('investor_bank_master.by_region', ':region') }}".replace(':region', region);

        return $.getJSON(url)
            .done(function(banks) {
                banks.forEach(function(b) {
                    $bank.append(
                        $('<option>', { value: b.id, text: b.investor_bank_name })
                        .attr('data-arabic', b.investor_bank_name_arabic)
                    );
                });

                if (selectedId) {
                    $bank.val(String(selectedId));
                }
                $bank.trigger('change'); // fills the Arabic name
            })
            .fail(function() {
                toastr.error('Failed to load banks.');
            });
    }

    // region changed -> reload bank list
    $('#banking_region').on('change', function() {
        loadBanksByRegion($(this).val());
    });

    // bank changed -> show its Arabic name
    $('#investor_bank_name').on('change', function() {
        const arabic = $(this).find(':selected').attr('data-arabic') || '';
        $('#investor_bank_name_arabic').val(arabic);
    });

    $('#modal-add-bank').on('show.bs.modal', function(event) {
        var button = event.relatedTarget;

        var investor_id = button.getAttribute('data-investor-id');
        var id = button.getAttribute('data-id');

        $('#investor_id').val(investor_id);
        $('#investor_bank_id').val(id);
        $('#approval_token').val($('meta[name="csrf-token"]').attr('content'));
        $('#approval_status').val(4);

        if (id) {
            let url = "{{ route('investor.bank', ':id') }}".replace(':id', id);
            $.ajax({
                url: url,
                type: 'GET',
                data: {
                    investor_id: investor_id,
                    id: id,
                    _token: $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    $('#investor_beneficiary').val(response.investor_beneficiary);
                    $('#investor_beneficiary_arabic').val(response.investor_beneficiary_arabic);
                    $('#investor_iban').val(response.investor_iban);
                    $('#is_primary').val(response.is_primary);

                    // set the region first, then load its banks and select the saved one
                    // (response.investor_bank_name now holds the master id)
                    $('#banking_region').val(response.banking_region);
                    loadBanksByRegion(response.banking_region, response.investor_bank_name);
                },
                error: function(xhr) {
                    console.error('AJAX error:', xhr.responseText);
                    alert('Failed to fetch bank details.');
                }
            });
        } else {
            // adding a new bank: clear the fields (not the hidden investor_id)
            $('#investor_beneficiary, #investor_beneficiary_arabic, #investor_iban, #investor_bank_name_arabic').val('');
            $('#is_primary').val(0);
            $('#banking_region').val('');
            loadBanksByRegion('');
        }
    });
 </script>
 @include('admin.investment.investor-banks-js')
