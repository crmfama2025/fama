  <script>
    //   const bankData = @json(getBankListByRegion());

    //   $('#banking_region').on('change', function() {
    //       bankingRegionOnchange($(this).val());
    //   });

    //   function bankingRegionOnchange(region = null) {

    //       if (!region) {
    //           region = $('#banking_region').val();
    //       }

    //       let bankEn = $('#investor_bank_name');
    //       let bankAr = $('#investor_bank_name_arabic');

    //       bankEn.empty().append('<option value="">Select Bank</option>');
    //       bankAr.empty().append('<option value="">اختر البنك</option>');

    //       if (bankData[region]) {

    //           bankData[region].forEach(function(bank) {

    //               bankEn.append(
    //                   $('<option>', {
    //                       value: bank.name,
    //                       text: bank.name
    //                   })
    //               );

    //               bankAr.append(
    //                   $('<option>', {
    //                       value: bank.arabic,
    //                       text: bank.arabic
    //                   })
    //               );

    //           });
    //       }

    //       // set selected values (EDIT MODE)
    //       if (window.investorData) {
    //           if (window.investorData?.primary_bank) {

    //               bankEn.val(window.investorData.primary_bank.investor_bank_name);
    //               bankAr.val(window.investorData.primary_bank.investor_bank_name_arabic);
    //           }
    //       }


    //       bankEn.trigger('change.select2');
    //       bankAr.trigger('change.select2');
    //   }
    //   $('#investor_bank_name').on('change', function() {

    //       let selectedBank = $(this).val();

    //       let region = $('#banking_region').val();

    //       if (bankData[region]) {

    //           let matched = bankData[region].find(bank => bank.name === selectedBank);

    //           if (matched) {
    //               $('#investor_bank_name_arabic')
    //                   .val(matched.arabic)
    //                   .trigger('change.select2');
    //           }
    //       }
    //   });
    //   $('#investor_bank_name_arabic').on('change', function() {

    //       let selectedArabic = $(this).val();

    //       let region = $('#banking_region').val();

    //       if (bankData[region]) {

    //           let matched = bankData[region].find(bank => bank.arabic === selectedArabic);

    //           if (matched) {
    //               $('#investor_bank_name')
    //                   .val(matched.name)
    //                   .trigger('change.select2');
    //           }
    //       }
    //   });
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

    $('#banking_region').on('change', function() {
        loadBanksByRegion($(this).val());
    });

    $('#investor_bank_name').on('change', function() {
        const arabic = $(this).find(':selected').attr('data-arabic') || '';
        $('#investor_bank_name_arabic').val(arabic);
    });
  </script>
  <script>
      $('#investor_prefix').on('change', function() {
          let prefix = $(this).val();
          let arabicPrefix = '';

          if (prefix === 'Mr') {
              arabicPrefix = 'السيد';
          } else if (prefix === 'Ms') {
              arabicPrefix = 'السيدة';
          }

          $('#investor_prefix_arabic').val(arabicPrefix);
      });
  </script>
