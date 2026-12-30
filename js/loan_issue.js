const branchChoices = new Choices('#branch_search', {
    removeItemButton: true,
    noChoicesText: 'No branches available',
    allowHTML: true,
});
const lineChoices = new Choices('#line_search', {
    removeItemButton: true,
    noChoicesText: 'No line available',
    allowHTML: true,
});
//Loan Category Multi select initialization
const loan_category = new Choices('#loan_cat_search', {
    removeItemButton: true,
    noChoicesText: 'Select Loan Category',
    allowHTML: true,
});
const LOAN_ISSUE_FILTER_KEY = 'loan_issue_search_filters';

var branchLoaded = false;
var lineLoaded = false;
var loanCatLoaded = false;

$(document).ready(function () {
    $('#back_btn').click(function () {
        swapTableAndCreation();
    });

    $(document).on('click', '.edit-loan-issue', function () {
        let id = $(this).attr('value'); //Customer Profile id From List page.
        $('#customer_profile_id').val(id);
        let cusID = $(this).attr('data-id'); //Cus id From List Page.
        $('#cus_id').val(cusID);
        swapTableAndCreation();
    });

    $(document).on('click', '.loan-issue-cancel', function () {
        let cus_sts_id = $(this).attr('value');
        let cus_sts = 13;
        $('#add_info_modal').modal('show');
        $('.modal_revoke').text('Cancel');
        $('#cus_sts_id').val(cus_sts_id);
        $('#customer_status').val(cus_sts);
        $('#remark').val('');
    });

    $(document).on('click', '.loan-issue-revoke', function () {
        let cus_sts_id = $(this).attr('value');
        let cus_sts = 14;
        $('#add_info_modal').modal('show');
        $('.modal_revoke').text('Revoke');
        $('#cus_sts_id').val(cus_sts_id);
        $('#customer_status').val(cus_sts);
        $('#remark').val('');
    });

    $(document).on('click', '#submit_remark', function () {
        event.preventDefault();
        let action = $('.modal_revoke').text().toLowerCase(); // Get action (cancel or revoke)
        let cus_sts_id = $('#cus_sts_id').val();
        let cus_sts = $('#customer_status').val();
        let remark = $('#remark').val();

        if (remark === '') {
            alert('Please enter a remark.');
            return;
        }

        submitForm(action, cus_sts_id, cus_sts, remark);
    });
    ////////////////////////////////////Customer Profile start//////////////////////////////
    $(document).on('click', '#customer_profile', function () {
        event.preventDefault();
        $('#loan_entry_content').show();
        $('#back_btn').hide();
        $('#cus_back_btn').show();
        $('#loan_issue_content').hide();
        let id = $('#customer_profile_id').val();
        editCustmerProfile(id);
    });

    $('#cus_back_btn').click(function () {
        $('#back_btn').show();
        $('#cus_back_btn').hide();
        $('#loan_entry_content').hide();
        $('#loan_issue_content').show();
    });
    $('#guarantor_name').change(function () {
        var guarantorId = $(this).val();
        if (guarantorId) {
            getGrelationshipName(guarantorId);
        } else {
            $('#relationship').val('');
        }
    });

    $('#area').change(function () {
        var areaId = $(this).val();
        if (areaId) {
            getAlineName(areaId);
        }
    });

    $('#pic').change(function () {
        let pic = $('#pic')[0];
        let img = $('#imgshow');
        compressImage(this, 200);
        img.attr('src', URL.createObjectURL(pic.files[0]));
    });

    $('#gu_pic').change(function () {
        let pic = $('#gu_pic')[0];
        let img = $('#gur_imgshow');
        compressImage(this, 200);
        img.attr('src', URL.createObjectURL(pic.files[0]));
    });
    ////////////////////////////////////Customer Profile End//////////////////////////////
    // <---------------------------------------------------------------- Calculate Button Start ------------------------------------------------------------>

    $('#refresh_cal').click(function () {
        $('.int-diff').text('*');
        $('.due-diff').text('*');
        $('.doc-diff').text('*');
        $('.proc-diff').text('*');
        $('.refresh_loan_calc').val('');

        let loan_amt = $('#loan_amount_calc').val().replace(/,/g, '');
        let int_rate = $('#interest_rate_calc').val();
        let due_period = $('#due_period_calc').val();
        let doc_charge = $('#doc_charge_calc').val();
        let proc_fee = $('#processing_fees_calc').val();
        let promet_method = $('#profit_method_calc').val();

        if (
            loan_amt != '' &&
            int_rate != '' &&
            due_period != '' &&
            doc_charge != '' &&
            proc_fee != ''
        ) {
            let due_type = $('#due_type_calc').val(); //If Changes not found in profit method, calculate loan amt for monthly basis
            if (due_type == 'Interest') {
                getLoanInterest(loan_amt, int_rate, doc_charge, proc_fee);
            } else if (due_type == 'EMI') {
                getLoanAfterInterest(
                    loan_amt,
                    int_rate,
                    due_period,
                    doc_charge,
                    proc_fee,
                );
            }

            let due_method_scheme = $('#scheme_due_method_calc').val();
            if (due_method_scheme == '1') {
                //Monthly scheme as 1
                if (promet_method == 'After Benefit') {
                    getSchemeAfterBenefit(
                        loan_amt,
                        int_rate,
                        due_period,
                        doc_charge,
                        proc_fee,
                    );
                } else {
                    getLoanMonthly(
                        loan_amt,
                        int_rate,
                        due_period,
                        doc_charge,
                        proc_fee,
                    );
                }
            } else if (due_method_scheme == '2') {
                //Weekly scheme as 2
                if (promet_method == 'After Benefit') {
                    getSchemeAfterBenefit(
                        loan_amt,
                        int_rate,
                        due_period,
                        doc_charge,
                        proc_fee,
                    );
                } else {
                    getLoanWeekly(
                        loan_amt,
                        int_rate,
                        due_period,
                        doc_charge,
                        proc_fee,
                    );
                }
            } else if (due_method_scheme == '3') {
                //Daily scheme as 3
                if (promet_method == 'After Benefit') {
                    getSchemeAfterBenefit(
                        loan_amt,
                        int_rate,
                        due_period,
                        doc_charge,
                        proc_fee,
                    );
                } else {
                    getLoanDaily(
                        loan_amt,
                        int_rate,
                        due_period,
                        doc_charge,
                        proc_fee,
                    );
                }
            }
            changeInttoBen();
            checkBalance();
        }
    });

    // <---------------------------------------------------------------- Calculate Button End ------------------------------------------------------------>

    {
        // Get today's date
        var today = new Date().toISOString().split('T')[0];
        //Set loan date
        $('#issue_date').val(today);
    }

    $('#due_startdate_calc').change(function () {
        var due_start_from = $('#due_startdate_calc').val(); // get start date to calculate maturity date
        var due_period = parseInt($('#due_period_calc').val()); //get due period to calculate maturity date
        var profit_type = $('#profit_type_calc').val();
        if (profit_type == '0') {
            //Based on the profit method choose due method from input box
            var due_method = $('#due_method_calc').val();
        } else if (profit_type == '1') {
            var due_method = $('#scheme_due_method_calc').val();
        }

        if (due_period == '' || isNaN(due_period)) {
            swalError('Warning', 'Kindly Fill the Due Period field.');
            $(this).val('');
        } else {
            if (due_method == 'Monthly' || due_method == '1') {
                // if due method is monthly or 1(for scheme) then calculate maturity by month

                var maturityDate = moment(due_start_from, 'YYYY-MM-DD')
                    .add(due_period, 'months')
                    .subtract(1, 'month')
                    .format('YYYY-MM-DD'); //subract one month because by default its showing extra one month
                $('#maturity_date_calc').val(maturityDate);
            } else if (due_method == '2') {
                //if Due method is weekly then calculate maturity by week

                var due_day = parseInt($('#scheme_day_calc').val());

                var momentStartDate = moment(due_start_from, 'YYYY-MM-DD')
                    .startOf('day')
                    .isoWeekday(due_day); //Create a moment.js object from the start date and set the day of the week to the due day value

                var weeksToAdd = Math.floor(due_period - 1); //Set the weeks to be added by giving due period. subract 1 because by default it taking extra 1 week

                momentStartDate.add(weeksToAdd, 'weeks'); //Add the calculated number of weeks to the start date.

                if (momentStartDate.isBefore(due_start_from)) {
                    momentStartDate.add(1, 'week'); //If the resulting maturity date is before the start date, add another week.
                }

                var maturityDate = momentStartDate.format('YYYY-MM-DD'); //Get the final maturity date as a formatted string.

                $('#maturity_date_calc').val(maturityDate);
            } else if (due_method == '3') {
                var momentStartDate = moment(
                    due_start_from,
                    'YYYY-MM-DD',
                ).startOf('day');
                var daysToAdd = Math.floor(due_period - 1);
                momentStartDate.add(daysToAdd, 'days');
                var maturityDate = momentStartDate.format('YYYY-MM-DD');
                $('#maturity_date_calc').val(maturityDate);
            }
        }
    });

    $('#payment_type').change(function () {
        $('#payment_mode, #cash, #bank_names').css(
            'border',
            '1px solid #cecece',
        );

        $('#cash').removeAttr('readonly');
        $('.cash_issue').hide();
        $('#bank_container').hide(); // Hide bank section
        $('.balance_remark_container').hide();
        $('#balance_amount').val('');
        $('#payment_mode').val('');
    });

    // Payment Mode
    $('#payment_mode').change(function () {
        $('#payment_mode, #cash, #bank_names').css(
            'border',
            '1px solid #cecece',
        );

        var type = $(this).val();
        let paymentType = $('#payment_type').val();

        if (paymentType == '1') {
            // Split Payment (Editable)

            $('#cash').attr('readonly', false);

            if (type == '1') {
                $('.balance_remark_container').show();
                $('#cash').val('');
                $('.cash_issue').show();
                $('#bank_container').hide();
                $('#balance_amount').val('');
                $('#bankInfo').hide();
                $('#finger_hide').show();
            } else if (type == '2') {
                $('#cash').val('');
                getBankName();
                $('.cash_issue').hide();
                $('#bank_container').show();
                $('.balance_remark_container').hide();
                $('#balance_amount').val('');
                $('#bankInfo').show();
                $('#finger_hide').hide();
            } else if (type == '3') {
                $('#cash').val('');
                getBankName();
                $('.cash_issue').hide();
                $('#bank_container').show();
                $('.balance_remark_container').hide();
                $('#balance_amount').val('');
                $('#bankInfo').show();
                $('#finger_hide').hide();
            } else {
                $('.cash_issue').hide();
                $('#bank_container').hide(); //hide bank id
                $('#finger_hide').hide();
            }
        } else if (paymentType == '2') {
            // Single Payment (Read-only)

            $('#cash').attr('readonly', true);

            var netcash = $('#balance_net_cash').val();

            if (type == '1') {
                $('#cash').val(netcash);
                $('.cash_issue').show();
                $('#bank_container').hide();
                $('#bankInfo').hide();
                $('#finger_hide').show();
            } else if (type == '2') {
                $('#cash').val('');
                getBankName();
                $('.cash_issue').hide();
                $('#bank_container').show();
                $('#bankInfo').show();
                $('#finger_hide').hide();
            } else if (type == '3') {
                $('#cash').val('');
                getBankName();
                $('.cash_issue').hide();
                $('#bank_container').show();
                $('#bankInfo').show();
                $('#finger_hide').hide();
            } else {
                $('.cash_issue').hide();
                $('#bank_container').hide(); //hide bank id
                $('#finger_hide').hide();
            }
        }

        // validateLoanAdvance();
    });

    $('#cash').on('input', function () {
        // Remove commas first, then parse to float
        let settle_balance =
            parseFloat($('#balance_net_cash').val().replace(/,/g, '')) || 0; // Convert to float, default to 0 if empty
        let payment_type = $('#payment_type').val();
        let cash_amount = parseFloat($('#cash').val().replace(/,/g, '')) || 0; // Convert to float, default to 0 if empty
        if (payment_type == '1') {
            // Split Payment
            var totalAmount = cash_amount;
            calculateBalance();
            // Compare totalAmount with settle_balance
            if (totalAmount > settle_balance) {
                swalError(
                    'Warning',
                    'The entered amount exceeds the Net Cash Balance.',
                );
                $('#cash').val('');
                $('#balance_amount').val(0);
            }
        }
        // validateLoanAdvance();
    });

    // <--------------------------------------------------------------------- Bank Info Start ----------------------------------------------------------------------->

    $('#submit_bank').click(function () {
        event.preventDefault();
        //Validation
        let cus_profile_id = $('#customer_profile_id').val();
        let cus_id = $('#cus_id').val();
        let bank_name = $('#bank_name').val();
        let branch_name = $('#branch_name').val();
        let acc_holder_name = $('#acc_holder_name').val();
        let acc_number = $('#acc_number').val();
        let ifsc_code = $('#ifsc_code').val();
        let bank_id = $('#bank_id').val();

        var data = [
            'bank_name',
            'branch_name',
            'acc_holder_name',
            'acc_number',
            'ifsc_code',
        ];
        var isValid = true;
        data.forEach(function (entry) {
            var fieldIsValid = validateField($('#' + entry).val(), entry);
            if (!fieldIsValid) {
                isValid = false;
            }
        });

        if (isValid) {
            swalConfirm(
                "Are you sure?",
                "Do you want to submit this Bank Info?",
                function () {
                    $.post(
                        'api/loan_entry/submit_bank.php',
                        {
                            cus_id,
                            bank_name,
                            branch_name,
                            acc_holder_name,
                            acc_number,
                            ifsc_code,
                            bank_id,
                            cus_profile_id,
                        },
                        function (response) {
                            if (response == 1) {
                                swalSuccess('Success', 'Bank Info Added Successfully!');
                            } else {
                                swalSuccess(
                                    'Success',
                                    'Bank Info Updated Successfully!',
                                );
                            }
                            getBankTable();
                        },
                    );
                })
        }
    });

    $(document).on('click', '.bankActionBtn', function () {
        var id = $(this).attr('value'); // Get value attribute
        $.post(
            'api/loan_entry/bank_creation_data.php',
            { id: id },
            function (response) {
                $('#bank_id').val(id);
                $('#bank_name').val(response[0].bank_name);
                $('#branch_name').val(response[0].branch_name);
                $('#acc_holder_name').val(response[0].acc_holder_name);
                $('#acc_number').val(response[0].acc_number);
                $('#ifsc_code').val(response[0].ifsc_code);
            },
            'json',
        );
    });

    $(document).on('click', '.bankDeleteBtn', function () {
        var id = $(this).attr('value');
        swalConfirm(
            'Delete',
            'Do you want to Delete the Bank Details?',
            getBankDelete,
            id,
        );
        return;
    });

    $(document).on('change', '.bank_update', function () {
        let id = $(this).val(); // Get the ID of the current row
        let cusid = $('#cus_id').val();
        let issue_status = 0;

        // If the current checkbox is checked
        if ($(this).is(':checked')) {
            issue_status = 2; // Checked, set status to 2
            // Disable all other checkboxes except the current one
            $('#bank_info')
                .find('input[type="checkbox"]')
                .not(this)
                .prop('disabled', true);
        } else {
            issue_status = 1; // Unchecked, set status to 1
            // Enable all checkboxes again
            $('#bank_info')
                .find('input[type="checkbox"]')
                .prop('disabled', false);
        }

        // AJAX request to update the issue_status
        $.ajax({
            url: 'api/loan_issue_files/update_Bank_Status.php',
            type: 'POST',
            data: { cusid: cusid, id: id, issue_status: issue_status },
            dataType: 'json',
            cache: false,
            success: function (response) { },
        });
    });

    // <--------------------------------------------------------------------- Bank Info END ----------------------------------------------------------------------->

    $('#issue_person').change(function () {
        //Select Guarantor Name relationship will show in input.

        let id = $('#issue_person :selected').attr('data-val');
        if (id != '' && id != 'Customer') {
            getRelationship(id, '#issue_relationship');
        } else if (id == 'Customer') {
            $('#issue_relationship').val('Customer');
        } else {
            $('#issue_relationship').val('');
        }

        let adhaar_cus = $('#issue_person').val();
        $('#cash_guarantor').hide();
        $('#compare_finger').val('');

        $.ajax({
            url: 'api/loan_issue_files/get_finger_print.php',
            type: 'POST',
            data: { adhaar_cus: adhaar_cus },
            dataType: 'json',
            cache: false,
            success: function (result) {
                $('#compare_finger').val(result['fpTemplate']);
                if (result['hand'] == '1') {
                    $('.scanBtn').removeAttr('disabled');
                    var hand = 'Put Your Left Thumb';
                } else if (result['hand'] == '2') {
                    $('.scanBtn').removeAttr('disabled');
                    var hand = 'Put Your Right Thumb';
                } else {
                    var hand = 'Finger Print Not Registered';
                    $('.scanBtn').attr('disabled', true);
                }
                $('#hand_type').text(hand).attr('class', 'text-danger');
            },
        });
    });

    $('.scanBtn').click(function () {
        var issue_person = $('#issue_person').val();

        if (issue_person != '') {
            getMatchFingerDetails();
        } else {
            //If End
            $('#cash_guarantor').show();
        }
    });

    $('#submit_loan_issue').click(function (event) {
        event.preventDefault();
        let loanIssue = {
            cus_id: $('#cus_id').val(),
            cus_profile_id: $('#customer_profile_id').val(),
            loan_amnt: $('#loan_amount_calc').val().replace(/,/g, ''),
            interest_rate_calc: $('#interest_rate_calc').val(),
            due_period_calc: $('#due_period_calc').val(),
            doc_charge_calc: $('#doc_charge_calc').val(),
            processing_fees_calc: $('#processing_fees_calc').val(),
            principal_amnt_calc: $('#principal_amnt_calc')
                .val()
                .replace(/,/g, ''),
            interest_amnt_calc: $('#interest_amnt_calc')
                .val()
                .replace(/,/g, ''),
            total_amnt_calc: $('#total_amnt_calc').val().replace(/,/g, ''),
            due_amnt_calc: $('#due_amnt_calc').val().replace(/,/g, ''),
            doc_charge_calculate: $('#doc_charge_calculate')
                .val()
                .replace(/,/g, ''),
            processing_fees_calculate: $('#processing_fees_calculate')
                .val()
                .replace(/,/g, ''),
            net_cash_calc: $('#net_cash_calc').val().replace(/,/g, ''),
            due_startdate: $('#due_startdate_calc').val(),
            maturity_date: $('#maturity_date_calc').val(),
            bal_net_cash: $('#balance_net_cash').val().replace(/,/g, ''),
            bal_amount: $('#balance_amount').val().replace(/,/g, ''),
            payment_type: $('#payment_type').val(),
            cash: $('#cash').val().replace(/,/g, ''),
            bank_names: $('#bank_names').val(),
            payment_mode: $('#payment_mode').val(),
            issue_date: $('#issue_date').val(),
            issue_person: $('#issue_person option:selected').text(),
            issue_relationship: $('#issue_relationship').val(),
        };

        if (loanIssue.payment_mode === '2' || loanIssue.payment_mode === '3') {
            if (!isAnyCheckboxChecked()) {
                swalError('Warning', 'Please select Bank Info.');
                return; // Prevent submission
            }
        }

        if (isFormDataValid(loanIssue)) {
            swalConfirm(
                "Are you sure?",
                "Do you want to submit this Loan Issue?",
                function () {
                    $.post(
                        'api/loan_issue_files/submit_loan_issue.php',
                        loanIssue,
                        function (response) {
                            if (response == '1') {
                                swalSuccessOk('Success', 'Loan Issued Successfully');
                                swapTableAndCreation();
                                getLoanIssueTable();
                            } else {
                                swalError('Warning', 'Loan Issue Failed.');
                            }
                        },
                    );
                })
        }
    });

    $('#search_loan').click(function () {
        saveLoanIssueFilters();
        getLoanIssueTable();
    });

    $('#branch_search').on('change', function () {
        lineChoices.clearStore(); // explicitly clear old selection
        lineChoices.setChoices(
            [{ value: '', label: 'Select Line' }],
            'value',
            'label',
            true,
        );
        saveLoanIssueFilters();
        lineLoaded = true;
        getLineDropdown();
    });

    // Keep storage in sync whenever any selection changes
    $('#line_search, #loan_cat_search').on('change', function () {
        saveLoanIssueFilters();
    });

    branchChoices.passedElement.element.addEventListener(
        'showDropdown',
        function () {
            if (!branchLoaded) {
                branchLoaded = true;
                getBranchDropdown();
            }
        },
    );

    lineChoices.passedElement.element.addEventListener(
        'showDropdown',
        function () {
            if (!lineLoaded) {
                lineLoaded = true;
                getLineDropdown();
            }
        },
    );

    loan_category.passedElement.element.addEventListener(
        'showDropdown',
        function () {
            if (!loanCatLoaded) {
                loanCatLoaded = true;
                getLoanCatName();
            }
        },
    );
}); // <-------------------------------------------------------------------------- Document END ------------------------------------------------------------------------------->

// <---------------------------------------------------------------------------- Function Start ------------------------------------------------------------------------------->

//On Load function
$(function () {
    let savedLoanFilters = getSavedLoanIssueFilters();
    if (savedLoanFilters) {
        restoreLoanIssueFilters(savedLoanFilters);
    }
    getLoanIssueTable();
    mantraInitDevice();
});

function getLoanIssueTable() {
    let branch = $('#branch_search').val();
    let line = $('#line_search').val();
    let loan_cat = $('#loan_cat_search').val();

    let params = { branch: branch, line: line, loan_cat: loan_cat };
    serverSideTable(
        '#loan_issue_table',
        params,
        'api/loan_issue_files/loan_issue_list.php',
        'Loan Issue List',
    );
}

function moveToNext(cus_sts_id, cus_sts) {
    $.post(
        'api/common_files/move_to_next.php',
        { cus_sts_id, cus_sts },
        function (response) {
            if (response == '0') {
                let alertName;
                if (cus_sts == '13') {
                    alertName = 'Cancelled Successfully';
                } else if (cus_sts == '14') {
                    alertName = 'Revoked Successfully';
                }
                swalSuccessOk('Success', alertName);
                getLoanIssueTable();
            } else {
                swalError('Alert', 'Failed To Move');
            }
        },
        'json',
    );
}

function submitForm(action, cus_sts_id, cus_sts, remark) {
    $.post(
        'api/common_files/update_status.php',
        { cus_sts_id, remark, cus_sts },
        function (response) {
            if (response == '0') {
                $('#add_info_modal').modal('hide');
                moveToNext(cus_sts_id, cus_sts);
            } else {
                swalError('Alert', 'Failed to ' + action);
            }
        },
        'json',
    );
}
//////////////////////////////////////// Customer Profile//////////////////////////////////////
function getFamilyInfoTable() {
    let cus_id = $('#cus_id').val();
    $.post(
        'api/loan_entry/family_creation_list.php',
        { cus_id },
        function (response) {
            var columnMapping = [
                'sno',
                'fam_name',
                'fam_relationship',
                'remarks',
                'fam_age',
                'fam_live',
                'fam_occupation',
                'fam_aadhar',
                'fam_mobile',
            ];
            appendDataToTable('#fam_info_table', response, columnMapping);
            setdtable('#fam_info_table', 'Family List');
        },
        'json',
    );
}
function getPropertyInfoTable() {
    let cus_id = $('#cus_id').val();
    let cus_profile_id = $('#customer_profile_id').val();
    $.post(
        'api/loan_entry/property_creation_list.php',
        { cus_id, cus_profile_id },
        function (response) {
            var columnMapping = [
                'sno',
                'property',
                'property_detail',
                'property_holder',
                'fam_relationship',
            ];
            appendDataToTable('#prop_info', response, columnMapping);
            setdtable('#prop_info', 'Property List');
        },
        'json',
    );
}
function BankInfoTable() {
    let cus_id = $('#cus_id').val();
    let cus_profile_id = $('#customer_profile_id').val();
    $.post(
        'api/loan_entry/bank_creation_list.php',
        { cus_id, cus_profile_id },
        function (response) {
            var columnMapping = [
                'sno',
                'bank_name',
                'branch_name',
                'acc_holder_name',
                'acc_number',
                'ifsc_code',
            ];
            appendDataToTable('#cus_bank_info', response, columnMapping);
            setdtable('#cus_bank_info', 'Bank List');
        },
        'json',
    );
}
function getKycInfoTable() {
    let cus_id = $('#cus_id').val();
    $.post(
        'api/loan_entry/kyc_creation_list.php',
        { cus_id },
        function (response) {
            var columnMapping = [
                'sno',
                'proof_of',
                'fam_relationship',
                'proof',
                'proof_detail',
                'upload',
            ];
            appendDataToTable('#kyc_info', response, columnMapping);
            setdtable('#kyc_info', 'KYC List');
        },
        'json',
    );
}
function getFeedBackInfoTable() {
    let cus_id = $('#cus_id').val();
    let cus_profile_id = $('#customer_profile_id').val();
    $.post(
        'api/loan_entry/feedback_list.php',
        { cus_id, cus_profile_id },
        function (response) {
            var columnMapping = [
                'sno',
                'feedback_label',
                'feedback_text',
                'cus_remark',
            ];
            appendDataToTable('#feedbackListTable', response, columnMapping);
            setdtable('#feedbackListTable', 'Feedback List');
        },
        'json',
    );
}
function getAreaName() {
    return new Promise((resolve, reject) => {
        $.post(
            'api/loan_entry/get_area.php',
            function (response) {
                let appendAreaOption =
                    "<option value=''>Select Area Name</option>";
                let editArea = $('#area_edit').val();

                $.each(response, function (index, val) {
                    let selected = val.id == editArea ? 'selected' : '';
                    appendAreaOption += `<option value="${val.id}" ${selected}>${val.areaname}</option>`;
                });

                $('#area').empty().append(appendAreaOption);
                resolve(); // resolve the promise after appending
            },
            'json',
        ).fail(function (xhr, status, error) {
            console.error('Error fetching area list:', error);
            reject(error); // reject the promise on error
        });
    });
}

function getAlineName(areaId) {
    $.ajax({
        url: 'api/loan_entry/getAlineName.php',
        type: 'POST',
        data: { aline_id: areaId },
        dataType: 'json',
        cache: false,
        success: function (response) {
            if (response != '') {
                $('#line').val(response[0].linename);
                $('#line').attr('data-id', response[0].line_id);
            } else {
                $('#line').val('');
                $('#line').attr('data-id', '');
            }
        },
    });
}

function dataCheckList(aadhar_num, cus_name, cus_mble_no) {
    $.post(
        'api/loan_entry/datacheck_name.php',
        { aadhar_num },
        function (response) {
            //Name
            $('#name_check').empty();
            $('#name_check').append("<option value=''>Select Name</option>");
            $('#name_check').append(
                '<option value="' + cus_name + '">' + cus_name + '</option>',
            );
            $.each(response, function (index, val) {
                $('#name_check').append(
                    "<option value='" +
                    val.fam_name +
                    "'>" +
                    val.fam_name +
                    '</option>',
                );
            });

            //Adhar no
            $('#aadhar_check').empty();
            $('#aadhar_check').append(
                "<option value=''>Select Aadhar Number</option>",
            );
            $('#aadhar_check').append(
                '<option value="' +
                aadhar_num +
                '">' +
                aadhar_num +
                '</option>',
            );
            $.each(response, function (index, val) {
                $('#aadhar_check').append(
                    "<option value='" +
                    val.fam_aadhar +
                    "'>" +
                    val.fam_aadhar +
                    '</option>',
                );
            });

            //Mobile no
            $('#mobile_check').empty();
            $('#mobile_check').append(
                "<option value=''>Select Mobile Number</option>",
            );
            $('#mobile_check').append(
                '<option value="' +
                cus_mble_no +
                '">' +
                cus_mble_no +
                '</option>',
            );
            $.each(response, function (index, val) {
                $('#mobile_check').append(
                    "<option value='" +
                    val.fam_mobile +
                    "'>" +
                    val.fam_mobile +
                    '</option>',
                );
            });
        },
        'json',
    );
}
function getGuarantorName() {
    let cus_id = $('#cus_id').val();

    return new Promise((resolve, reject) => {
        $.post(
            'api/loan_entry/get_guarantor_name.php',
            { cus_id },
            function (response) {
                let appendGuarantorOption =
                    "<option value=''>Select Guarantor Name</option>";
                let editGId = $('#guarantor_name_edit').val();

                $.each(response, function (index, val) {
                    let selected = val.id == editGId ? 'selected' : '';
                    appendGuarantorOption += `<option value="${val.id}" ${selected}>${val.fam_name}</option>`;
                });

                $('#guarantor_name').empty().append(appendGuarantorOption);
                resolve(); // Fulfill the promise once data is populated
            },
            'json',
        ).fail(function (xhr, status, error) {
            console.error('Error fetching guarantor name:', error);
            reject(error); // Reject on error
        });
    });
}
function getGrelationshipName(guarantorId) {
    $.ajax({
        url: 'api/loan_entry/getGrelationship.php',
        type: 'POST',
        data: { guarantor_id: guarantorId },
        dataType: 'json',
        cache: false,
        success: function (response) {
            $('#relationship').val(response.relationship);
        },
        error: function (xhr, status, error) {
            console.error('AJAX error: ' + status, error);
            // Optionally handle errors here, such as displaying an error message to the user
        },
    });
}
function getLoanCount(cus_id, profile_id) {
    $.ajax({
        url: 'api/loan_entry/get_loan_count.php',
        type: 'POST',
        data: { cus_id: cus_id, profile_id: profile_id },
        dataType: 'json',
        cache: false,
        success: function (response) {
            $('#loan_count').val(response.loan_count);
            let formattedDate = response.first_loan_date;
            $('#first_loan_date').val(formattedDate);
            $('#travel_with_company').val(response.travel);
        },
    });
}
async function editCustmerProfile(id) {
    try {
        const response = await $.post(
            'api/loan_entry/customer_profile_data.php',
            { id: id },
            null,
            'json',
        );

        if (!response || response.length === 0) {
            console.error('No customer data returned.');
            return;
        }

        const data = response[0];

        $('#area_edit').val(data.area);
        $('#cust_id').val(data.cus_id);
        $('#aadhar_nums, #adhar_num').val(data.aadhar_num);
        $('#cust_name').val(data.cus_name);
        $('#cus_gender').val(data.gender);
        $('#cus_dob').val(data.dob);
        $('#cus_age').val(data.age);
        $('#cus_mobile1').val(data.mobile1);
        $('#cus_mobile2').val(data.mobile2);
        $('#whatsapp_no').val(data.whatsapp_no);
        $('#guarantor_name_edit').val(data.guarantor_name);
        $('#cus_data').val(data.cus_data);
        $('#cus_status').val(data.cus_status);
        $('#res_type').val(data.res_type);
        $('#res_detail').val(data.res_detail);
        $('#res_address').val(data.res_address);
        $('#native_address').val(data.native_address);
        $('#occupation').val(data.occupation);
        $('#occ_address').val(data.occ_address);
        $('#occ_detail').val(data.occ_detail);
        $('#occ_income').val(moneyFormatIndia(data.occ_income));
        $('#area_confirm').val(data.area_confirm);
        $('#line').val(data.line);
        $('#cus_limit').val(moneyFormatIndia(data.cus_limit));
        $('#about_cus').val(data.about_cus);
        $('#how_to_know').val(data.how_to_know);
        $('#monthly_income').val(moneyFormatIndia(data.monthly_income));
        $('#other_income').val(moneyFormatIndia(data.other_income));
        $('#support_income').val(moneyFormatIndia(data.support_income));
        $('#commitment').val(moneyFormatIndia(data.commitment));
        $('#monthly_due_capacity').val(
            moneyFormatIndia(data.monthly_due_capacity),
        );

        // Handle WhatsApp number radio selection
        if (data.whatsapp_no === data.mobile1) {
            $('#mobile1_radio').prop('checked', true);
            $('#selected_mobile_radio').val('mobile1');
        } else if (data.whatsapp_no === data.mobile2) {
            $('#mobile2_radio').prop('checked', true);
            $('#selected_mobile_radio').val('mobile2');
        }

        // Load checklist and dropdowns
        dataCheckList(
            data.cus_id,
            data.cus_name,
            data.mobile1,
            data.aadhar_num,
        );
        await getGuarantorName();
        await getAreaName();

        getFamilyInfoTable();
        getPropertyInfoTable();
        BankInfoTable();
        getKycInfoTable();
        getFeedBackInfoTable();

        $('#area').trigger('change');
        $('#guarantor_name').trigger('change');
        let cus_id = $('#cus_id').val();
        getLoanCount(cus_id, id);

        // Show/hide based on customer data
        if (data.cus_data === 'Existing') {
            $('.cus_status_div').show();
            // $('.loan_count_div').show();
        } else {
            $('.cus_status_div').hide();
            $('#data_checking_table_div').hide();
            // $('.loan_count_div').hide();
        }

        // Set customer picture
        let path = 'uploads/loan_entry/cus_pic/';
        $('#per_pic').val(data.pic);
        $('#imgshow').attr('src', path + data.pic);

        // Set guarantor picture or fallback
        let guPath = 'uploads/loan_entry/gu_pic/';
        if (data.gu_pic) {
            $('#gur_pic').val(data.gu_pic);
            $('#gur_imgshow').attr('src', guPath + data.gu_pic);
        } else {
            $('#gur_imgshow').attr('src', 'img/avatar.png');
        }

        // Disable editing
        $('.personal_info_disble').attr('disabled', true);
        $('#submit_personal_info').attr('disabled', true);
    } catch (error) {
        console.error('Error in editCustmerProfile:', error);
    }
}
function closeRemarkModal() {
    $('#add_info_modal').modal('hide');
}

function swapTableAndCreation() {
    if ($('.loanissue_table_content').is(':visible')) {
        $('.loanissue_table_content').hide();
        $('#loan_issue_content').show();
        $('#back_btn').show();
        callLoanCaculationFunctions();
    } else {
        $('.loanissue_table_content').show();
        $('#loan_issue_content').hide();
        $('#back_btn').hide();
        refreshIssueInfo();
    }
}

async function callLoanCaculationFunctions() {
    await personalInfo(); // Wait for this to complete
    getBankInfoTable(); // Independent
    await checkBalance(); // Must be after personalInfo
}

function personalInfo() {
    return new Promise((resolve, reject) => {
        let id = $('#customer_profile_id').val();

        $.post(
            'api/loan_issue_files/loan_issue_data.php',
            { id },
            function (response) {
                $('#aadhar_nums').val(response[0].aadhar_num);
                $('#cus_id').val(response[0].cus_id);
                $('#cus_name').val(response[0].cus_name);
                $('#cus_data').val(response[0].cus_data);
                $('#mobile1').val(response[0].mobile1);
                $('#cus_area').val(response[0].areaname);
                $('#loan_id_calc').val(response[0].loan_id);
                $('#loan_category_calc').val(response[0].loan_category);
                $('#category_info_calc').val(response[0].category_info);
                $('#loan_amount_calc').val(
                    moneyFormatIndia(response[0].loan_amnt),
                );
                $('#profit_type_calc').val(response[0].profit_type);
                $('#due_method_calc').val(response[0].due_method);
                $('#scheme_due_method_calc').val(response[0].scheme_due_method);
                $('#scheme_name_edit').val(response[0].scheme_name);
                $('#scheme_day_calc').val(response[0].scheme_day);
                $('#due_type_calc').val(response[0].due_type);
                $('#profit_method_calc').val(response[0].profit_method);
                $('#int_rate_upd').val(response[0].interest_rate);
                $('#due_period_upd').val(response[0].due_period);
                $('#doc_charge_upd').val(response[0].doc_charge);
                $('#proc_fees_upd').val(response[0].processing_fees);
                $('#principal_amnt_calc').val(
                    moneyFormatIndia(response[0].principal_amnt),
                );
                $('#interest_amnt_calc').val(
                    moneyFormatIndia(response[0].interest_amnt),
                );
                $('#total_amnt_calc').val(
                    moneyFormatIndia(response[0].total_amnt),
                );
                $('#due_amnt_calc').val(moneyFormatIndia(response[0].due_amnt));
                $('#doc_charge_calculate').val(
                    moneyFormatIndia(response[0].doc_charge_calculate),
                );
                $('#processing_fees_calculate').val(
                    moneyFormatIndia(response[0].processing_fees_calculate),
                );
                $('#net_cash_calc').val(moneyFormatIndia(response[0].net_cash));
                $('#loan_date_calc').val(response[0].loan_date);
                $('#due_startdate_calc').val(response[0].due_startdate);
                $('#collection_method').val(response[0].collection_method);
                $('#maturity_date_calc').val(response[0].maturity_date);
                $('#aadhar_num').val(response[0].aadhar_num);
                getIssuePerson(response[0].cus_name);
                $('#due_startdate_calc').attr('min', response[0].loan_date);
                let cus_id = response[0].cus_id; // Add this line
                getLoanCount(cus_id, id);

                // if (response[0].cus_data == 'Existing') {
                //     $('#loan_count_div').show();

                // } else {
                //     $('#loan_count_div').hide();
                // }

                let path = 'uploads/loan_entry/cus_pic/';
                $('#pers_pic').val(response[0].pic);
                var img = $('#imgshow');
                img.attr('src', path + response[0].pic);

                $('.calc_scheme_title').text(
                    response[0].profit_type == '0' ? 'Calculation' : 'Scheme',
                );
                $('#profit_type_calc_scheme').show();

                if (response[0].profit_type == '0') {
                    // Loan Calculation
                    $('.calc').show();
                    $('.scheme').hide();
                    $('.scheme_day').hide();
                    getLoanCatDetails(response[0].loan_category_id, 2);
                    $('#interest_rate_calc').prop('readonly', false);
                    $('#due_period_calc').prop('readonly', false);
                    $('.month_days_div').show();
                } else if (response[0].profit_type == '1') {
                    // Scheme
                    dueMethodScheme(
                        response[0].scheme_due_method,
                        response[0].loan_category_id,
                    );
                    $('.calc').hide();
                    $('.scheme').show();
                    schemeCalAjax(response[0].scheme_name);

                    if (response[0].scheme_due_method == '2') {
                        $('.scheme_day').show();
                    } else {
                        $('.scheme_day').hide();
                        $('.scheme_day_calc').val('');
                    }
                    if (response[0].scheme_due_method == '1') {
                        $('.month_days_div').show();
                    } else {
                        $('.month_days_div').hide();
                        $('#month_dates').val('');
                    }
                    $('#interest_rate_calc').prop('readonly', true);
                    $('#due_period_calc').prop('readonly', true);
                }
                setTimeout(function () {
                    $('#month_dates').val(response[0].month_date);
                }, 1000);
                $('#bankInfo').hide();
                resolve(); // Resolve after everything is done
            },
            'json',
        ).fail(() => reject());
    });
}

function dueMethodScheme(schemeDueMethod, loanCatId) {
    $.post(
        'api/common_files/get_due_method_scheme.php',
        { schemeDueMethod, loanCatId },
        function (response) {
            clearCalcSchemeFields('1'); //to clear fields.
            let appendSchemeNameOption = '';
            appendSchemeNameOption +=
                '<option value="">Select Scheme Name</option>';
            $.each(response, function (index, val) {
                let selected = '';
                let scheme_edit_it = $('#scheme_name_edit').val();
                if (val.id == scheme_edit_it) {
                    selected = 'selected';
                }
                appendSchemeNameOption +=
                    '<option value="' +
                    val.id +
                    '" ' +
                    selected +
                    '>' +
                    val.scheme_name +
                    '</option>';
            });
            $('#scheme_name_calc').empty().append(appendSchemeNameOption);
        },
        'json',
    );

    if (schemeDueMethod == '2') {
        $('.scheme_day').show();
    } else {
        $('.scheme_day').hide();
        $('.scheme_day_calc').val('');
    }
}

// /To Get Loan Calculation for Interest due type
function getLoanInterest(loan_amt, int_rate, doc_charge, proc_fee) {
    $('#loan_amount_calc').val(parseInt(loan_amt).toFixed(0)); //get loan amt from loan info card
    $('#principal_amnt_calc').val(parseInt(loan_amt).toFixed(0));

    $('#total_amnt_calc').val('');
    $('#due_amnt_calc').val(''); //Due period will be monthly by default so no need of due amt

    var int_amt = (parseInt(loan_amt) * (parseFloat(int_rate) / 100)).toFixed(
        0,
    ); //Calculate interest rate

    var roundedInterest = Math.ceil(int_amt / 5) * 5;
    if (roundedInterest < int_amt) {
        roundedInterest += 5;
    }
    $('.int-diff').text(
        '* (Difference: +' + parseInt(roundedInterest - int_amt) + ')',
    ); //To show the difference amount
    $('#interest_amnt_calc').val(parseInt(roundedInterest));

    var doc_charge = parseInt(loan_amt) * (parseFloat(doc_charge) / 100); //Get document charge from loan info and multiply with loan amt to get actual doc charge
    var roundeddoccharge = Math.ceil(doc_charge / 5) * 5; //to increase document charge to nearest multiple of 5
    if (roundeddoccharge < doc_charge) {
        roundeddoccharge += 5;
    }
    $('.doc-diff').text(
        '* (Difference: +' + parseInt(roundeddoccharge - doc_charge) + ')',
    ); //To show the difference amount from old to new
    $('#doc_charge_calculate').val(parseInt(roundeddoccharge));

    var proc_fee = parseInt(loan_amt) * (parseFloat(proc_fee) / 100); //Get processing fee from loan info and multiply with loan amt to get actual proc fee
    var roundeprocfee = Math.ceil(proc_fee / 5) * 5; //to increase Processing fee to nearest multiple of 5
    if (roundeprocfee < proc_fee) {
        roundeprocfee += 5;
    }
    $('.proc-diff').text(
        '* (Difference: +' + parseInt(roundeprocfee - proc_fee) + ')',
    ); //To show the difference amount from old to new
    $('#processing_fees_calculate').val(parseInt(roundeprocfee));

    var net_cash =
        parseInt(loan_amt) - parseInt(doc_charge) - parseInt(proc_fee); //Net cash will be calculated by subracting other charges
    $('#net_cash_calc').val(parseInt(net_cash).toFixed(0));
}

//To Get Loan Calculation for After Interest
function getLoanAfterInterest(
    loan_amt,
    int_rate,
    due_period,
    doc_charge,
    proc_fee,
) {
    $('#loan_amount_calc').val(moneyFormatIndia(parseInt(loan_amt).toFixed(0))); //get loan amt from loan info card
    $('#principal_amnt_calc').val(
        moneyFormatIndia(parseInt(loan_amt).toFixed(0)),
    ); // principal amt as same as loan amt for after interest

    var interest_rate = (
        parseInt(loan_amt) *
        (parseFloat(int_rate) / 100) *
        parseInt(due_period)
    ).toFixed(0); //Calculate interest rate
    $('#interest_amnt_calc').val(moneyFormatIndia(parseInt(interest_rate)));

    var tot_amt = parseInt(loan_amt) + parseFloat(interest_rate); //Calculate total amount from principal/loan amt and interest rate
    $('#total_amnt_calc').val(moneyFormatIndia(parseInt(tot_amt).toFixed(0)));

    var due_amt = parseInt(tot_amt) / parseInt(due_period); //To calculate due amt by dividing total amount and due period given on loan info
    var roundDue = Math.ceil(due_amt / 5) * 5; //to increase Due Amt to nearest multiple of 5
    if (roundDue < due_amt) {
        roundDue += 5;
    }

    $('.due-diff').text(
        '* (Difference: +' + parseInt(roundDue - due_amt) + ')',
    ); //To show the difference amount
    $('#due_amnt_calc').val(moneyFormatIndia(parseInt(roundDue).toFixed(0)));

    ////////////////////recalculation of total, principal, interest///////////////////
    var new_tot = parseInt(roundDue) * due_period;
    $('#total_amnt_calc').val(moneyFormatIndia(new_tot));

    //to get new interest rate using round due amt
    let new_int = roundDue * due_period - loan_amt;
    var roundedInterest = Math.ceil(new_int / 5) * 5;
    if (roundedInterest < new_int) {
        roundedInterest += 5;
    }

    $('.int-diff').text(
        '* (Difference: +' + parseInt(roundedInterest - interest_rate) + ')',
    ); //To show the difference amount from old to new
    $('#interest_amnt_calc').val(moneyFormatIndia(parseInt(roundedInterest)));

    var new_princ = parseInt(new_tot) - parseInt(roundedInterest);
    $('#principal_amnt_calc').val(moneyFormatIndia(new_princ));

    var doc_charge = parseInt(loan_amt) * (parseFloat(doc_charge) / 100); //Get document charge from loan info and multiply with loan amt to get actual doc charge
    var roundeddoccharge = Math.ceil(doc_charge / 5) * 5; //to increase document charge to nearest multiple of 5
    if (roundeddoccharge < doc_charge) {
        roundeddoccharge += 5;
    }

    $('.doc-diff').text(
        '* (Difference: +' + parseInt(roundeddoccharge - doc_charge) + ')',
    ); //To show the difference amount from old to new
    $('#doc_charge_calculate').val(
        moneyFormatIndia(parseInt(roundeddoccharge)),
    );

    var proc_fee = parseInt(loan_amt) * (parseFloat(proc_fee) / 100); //Get processing fee from loan info and multiply with loan amt to get actual proc fee
    var roundeprocfee = Math.ceil(proc_fee / 5) * 5; //to increase Processing fee to nearest multiple of 5
    if (roundeprocfee < proc_fee) {
        roundeprocfee += 5;
    }

    $('.proc-diff').text(
        '* (Difference: +' + parseInt(roundeprocfee - proc_fee) + ')',
    ); //To show the difference amount from old to new
    $('#processing_fees_calculate').val(
        moneyFormatIndia(parseInt(roundeprocfee)),
    );

    var net_cash =
        parseInt(loan_amt) -
        parseFloat(roundeddoccharge) -
        parseFloat(roundeprocfee); //Net cash will be calculated by subracting other charges
    $('#net_cash_calc').val(moneyFormatIndia(parseInt(net_cash).toFixed(0)));
}

function getSchemeAfterBenefit(
    loan_amt,
    int_rate,
    due_period,
    doc_charge,
    proc_fee,
) {
    $('#loan_amount_calc').val(moneyFormatIndia(parseInt(loan_amt).toFixed(0))); //get loan amt from loan info card
    $('#principal_amnt_calc').val(
        moneyFormatIndia(parseInt(loan_amt).toFixed(0)),
    ); // principal amt as same as loan amt for after interest

    var interest_rate = parseInt(loan_amt) * (parseFloat(int_rate) / 100); //Calculate interest rate
    $('#interest_amnt_calc').val(moneyFormatIndia(parseInt(interest_rate)));

    var tot_amt = parseInt(loan_amt) + parseFloat(interest_rate); //Calculate total amount from principal/loan amt and interest rate
    $('#total_amnt_calc').val(moneyFormatIndia(parseInt(tot_amt).toFixed(0)));

    var due_amt = parseInt(tot_amt) / parseInt(due_period); //To calculate due amt by dividing total amount and due period given on loan info
    var roundDue = Math.ceil(due_amt / 5) * 5; //to increase Due Amt to nearest multiple of 5
    if (roundDue < due_amt) {
        roundDue += 5;
    }

    $('.due-diff').text(
        '* (Difference: +' + parseInt(roundDue - due_amt) + ')',
    ); //To show the difference amount
    $('#due_amnt_calc').val(moneyFormatIndia(parseInt(roundDue).toFixed(0)));

    ////////////////////recalculation of total, principal, interest///////////////////
    var new_tot = parseInt(roundDue) * due_period;
    $('#total_amnt_calc').val(moneyFormatIndia(new_tot));

    //to get new interest rate using round due amt
    let new_int = roundDue * due_period - loan_amt;
    var roundedInterest = Math.ceil(new_int / 5) * 5;
    if (roundedInterest < new_int) {
        roundedInterest += 5;
    }

    $('.int-diff').text(
        '* (Difference: +' + parseInt(roundedInterest - interest_rate) + ')',
    ); //To show the difference amount from old to new
    $('#interest_amnt_calc').val(moneyFormatIndia(parseInt(roundedInterest)));

    var new_princ = parseInt(new_tot) - parseInt(roundedInterest);
    $('#principal_amnt_calc').val(moneyFormatIndia(new_princ));

    var doc_type = $('.min-max-doc').text(); //Scheme may have document charge in rupees or percentage . so getting symbol from span
    if (doc_type.includes('₹')) {
        var doc_charge = parseInt(doc_charge); //Get document charge from loan info and directly show the document charge provided because of it is in rupees
    } else if (doc_type.includes('%')) {
        var doc_charge = parseInt(loan_amt) * (parseFloat(doc_charge) / 100); //Get document charge from loan info and multiply with loan amt to get actual doc charge
    }

    var roundeddoccharge = Math.ceil(doc_charge / 5) * 5; //to increase document charge to nearest multiple of 5
    if (roundeddoccharge < doc_charge) {
        roundeddoccharge += 5;
    }

    $('.doc-diff').text(
        '* (Difference: +' + parseInt(roundeddoccharge - doc_charge) + ')',
    ); //To show the difference amount from old to new
    $('#doc_charge_calculate').val(
        moneyFormatIndia(parseInt(roundeddoccharge)),
    );

    var proc_type = $('.min-max-proc').text(); //Scheme may have Processing fee in rupees or percentage . so getting symbol from span
    if (proc_type.includes('₹')) {
        var proc_fee = parseInt(proc_fee); //Get processing fee from loan info and directly show the Processing Fee provided because of it is in rupees
    } else if (proc_type.includes('%')) {
        var proc_fee = parseInt(loan_amt) * (parseInt(proc_fee) / 100); //Get processing fee from loan info and multiply with loan amt to get actual proc fee
    }

    var roundeprocfee = Math.ceil(proc_fee / 5) * 5; //to increase Processing fee to nearest multiple of 5
    if (roundeprocfee < proc_fee) {
        roundeprocfee += 5;
    }

    $('.proc-diff').text(
        '* (Difference: +' + parseInt(roundeprocfee - proc_fee) + ')',
    ); //To show the difference amount from old to new
    $('#processing_fees_calculate').val(
        moneyFormatIndia(parseInt(roundeprocfee)),
    );

    var net_cash =
        parseInt(loan_amt) - parseInt(doc_charge) - parseInt(proc_fee); //Net cash will be calculated by subracting other charges
    $('#net_cash_calc').val(moneyFormatIndia(parseInt(net_cash).toFixed(0)));
}

//To Get Loan Calculation for Monthly Scheme method
function getLoanMonthly(loan_amt, int_rate, due_period, doc_charge, proc_fee) {
    $('#loan_amount_calc').val(moneyFormatIndia(parseInt(loan_amt).toFixed(0))); //get loan amt from loan info card

    var int_amt = (parseInt(loan_amt) * (parseFloat(int_rate) / 100)).toFixed(
        0,
    ); //Calculate interest rate
    // $('#interest_amnt_calc').val(parseInt(int_amt));

    var princ_amt = parseInt(loan_amt) - parseInt(int_amt); // Calculate principal amt by subracting interest amt from loan amt
    // $('#principal_amnt_calc').val(princ_amt);

    var tot_amt = parseInt(princ_amt) + parseFloat(int_amt); //Calculate total amount from principal/loan amt and interest rate
    // $('#total_amnt_calc').val(parseInt(tot_amt).toFixed(0));

    var due_amt = parseInt(tot_amt) / parseInt(due_period); //To calculate due amt by dividing total amount and due period given on loan info
    var roundDue = Math.ceil(due_amt / 5) * 5; //to increase Due Amt to nearest multiple of 5
    if (roundDue < due_amt) {
        roundDue += 5;
    }
    $('.due-diff').text(
        '* (Difference: +' + parseInt(roundDue - due_amt) + ')',
    ); //To show the difference amount
    $('#due_amnt_calc').val(moneyFormatIndia(parseInt(roundDue).toFixed(0)));

    ////////////////////recalculation of total, principal, interest///////////////////

    var new_tot = parseInt(roundDue) * due_period;
    $('#total_amnt_calc').val(moneyFormatIndia(new_tot));

    //to get new interest rate using round due amt
    let new_int = roundDue * due_period - princ_amt;

    var roundedInterest = Math.ceil(new_int / 5) * 5;
    if (roundedInterest < new_int) {
        roundedInterest += 5;
    }

    $('.int-diff').text(
        '* (Difference: +' + parseInt(roundedInterest - int_amt) + ')',
    ); //To show the difference amount
    $('#interest_amnt_calc').val(moneyFormatIndia(parseInt(roundedInterest)));

    var new_princ = parseInt(new_tot) - parseInt(roundedInterest);
    $('#principal_amnt_calc').val(moneyFormatIndia(new_princ));

    var doc_type = $('.min-max-doc').text(); //Scheme may have document charge in rupees or percentage . so getting symbol from span
    if (doc_type.includes('₹')) {
        var doc_charge = parseInt(doc_charge); //Get document charge from loan info and directly show the document charge provided because of it is in rupees
    } else if (doc_type.includes('%')) {
        var doc_charge = parseInt(loan_amt) * (parseFloat(doc_charge) / 100); //Get document charge from loan info and multiply with loan amt to get actual doc charge
    }

    var roundeddoccharge = Math.ceil(doc_charge / 5) * 5; //to increase document charge to nearest multiple of 5
    if (roundeddoccharge < doc_charge) {
        roundeddoccharge += 5;
    }

    $('.doc-diff').text(
        '* (Difference: +' + parseInt(roundeddoccharge - doc_charge) + ')',
    ); //To show the difference amount from old to new
    $('#doc_charge_calculate').val(
        moneyFormatIndia(parseInt(roundeddoccharge)),
    );

    var proc_type = $('.min-max-proc').text(); //Scheme may have Processing fee in rupees or percentage . so getting symbol from span
    if (proc_type.includes('₹')) {
        var proc_fee = parseInt(proc_fee); //Get processing fee from loan info and directly show the Processing Fee provided because of it is in rupees
    } else if (proc_type.includes('%')) {
        var proc_fee = parseInt(loan_amt) * (parseInt(proc_fee) / 100); //Get processing fee from loan info and multiply with loan amt to get actual proc fee
    }

    var roundeprocfee = Math.ceil(proc_fee / 5) * 5; //to increase Processing fee to nearest multiple of 5
    if (roundeprocfee < proc_fee) {
        roundeprocfee += 5;
    }

    $('.proc-diff').text(
        '* (Difference: +' + parseInt(roundeprocfee - proc_fee) + ')',
    ); //To show the difference amount from old to new
    $('#processing_fees_calculate').val(
        moneyFormatIndia(parseInt(roundeprocfee)),
    );

    var net_cash =
        parseInt(princ_amt) - parseInt(doc_charge) - parseInt(proc_fee); //Net cash will be calculated by subracting other charges
    $('#net_cash_calc').val(moneyFormatIndia(parseInt(net_cash).toFixed(0)));
}

//To Get Loan Calculation for Weekly Scheme method
function getLoanWeekly(loan_amt, int_rate, due_period, doc_charge, proc_fee) {
    $('#loan_amount_calc').val(moneyFormatIndia(parseInt(loan_amt).toFixed(0))); //get loan amt from loan info card

    var int_amt = (parseInt(loan_amt) * (parseFloat(int_rate) / 100)).toFixed(
        0,
    ); //Calculate interest rate

    var princ_amt = parseInt(loan_amt) - parseInt(int_amt); // Calculate principal amt by subracting interest amt from loan amt
    $('#principal_amnt_calc').val(
        moneyFormatIndia(parseInt(princ_amt).toFixed(0)),
    );

    var tot_amt = parseInt(princ_amt) + parseFloat(int_amt); //Calculate total amount from principal/loan amt and interest rate
    $('#total_amnt_calc').val(moneyFormatIndia(parseInt(tot_amt).toFixed(0)));

    var due_amt = parseInt(tot_amt) / parseInt(due_period); //To calculate due amt by dividing total amount and due period given on loan info
    var roundDue = Math.ceil(due_amt / 5) * 5; //to increase Due Amt to nearest multiple of 5
    if (roundDue < due_amt) {
        roundDue += 5;
    }
    $('.due-diff').text(
        '* (Difference: +' + parseInt(roundDue - due_amt) + ')',
    ); //To show the difference amount
    $('#due_amnt_calc').val(moneyFormatIndia(parseInt(roundDue).toFixed(0)));

    ////////////////////recalculation of total, principal, interest///////////////////

    var new_tot = parseInt(roundDue) * due_period;
    $('#total_amnt_calc').val(moneyFormatIndia(new_tot));

    //to get new interest rate using round due amt
    let new_int = roundDue * due_period - princ_amt;

    var roundedInterest = Math.ceil(new_int / 5) * 5;
    if (roundedInterest < new_int) {
        roundedInterest += 5;
    }

    $('.int-diff').text(
        '* (Difference: +' + parseInt(roundedInterest - int_amt) + ')',
    ); //To show the difference amount
    $('#interest_amnt_calc').val(moneyFormatIndia(parseInt(roundedInterest)));

    var new_princ = parseInt(new_tot) - parseInt(roundedInterest);
    $('#principal_amnt_calc').val(moneyFormatIndia(new_princ));

    var doc_type = $('.min-max-doc').text(); //Scheme may have document charge in rupees or percentage . so getting symbol from span
    if (doc_type.includes('₹')) {
        var doc_charge = parseInt(doc_charge); //Get document charge from loan info and directly show the document charge provided because of it is in rupees
    } else if (doc_type.includes('%')) {
        var doc_charge = parseInt(loan_amt) * (parseFloat(doc_charge) / 100); //Get document charge from loan info and multiply with loan amt to get actual doc charge
    }

    var roundeddoccharge = Math.ceil(doc_charge / 5) * 5; //to increase document charge to nearest multiple of 5
    if (roundeddoccharge < doc_charge) {
        roundeddoccharge += 5;
    }

    $('.doc-diff').text(
        '* (Difference: +' + parseInt(roundeddoccharge - doc_charge) + ')',
    ); //To show the difference amount from old to new
    $('#doc_charge_calculate').val(
        moneyFormatIndia(parseInt(roundeddoccharge)),
    );

    var proc_type = $('.min-max-proc').text(); //Scheme may have Processing fee in rupees or percentage . so getting symbol from span
    if (proc_type.includes('₹')) {
        var proc_fee = parseInt(proc_fee); //Get processing fee from loan info and directly show the Processing Fee provided because of it is in rupees
    } else if (proc_type.includes('%')) {
        var proc_fee = parseInt(loan_amt) * (parseInt(proc_fee) / 100); //Get processing fee from loan info and multiply with loan amt to get actual proc fee
    }

    var roundeprocfee = Math.ceil(proc_fee / 5) * 5; //to increase Processing fee to nearest multiple of 5
    if (roundeprocfee < proc_fee) {
        roundeprocfee += 5;
    }

    $('.proc-diff').text(
        '* (Difference: +' + parseInt(roundeprocfee - proc_fee) + ')',
    ); //To show the difference amount from old to new
    $('#processing_fees_calculate').val(
        moneyFormatIndia(parseInt(roundeprocfee)),
    );

    var net_cash =
        parseInt(princ_amt) - parseInt(doc_charge) - parseInt(proc_fee); //Net cash will be calculated by subracting other charges
    $('#net_cash_calc').val(moneyFormatIndia(parseInt(net_cash).toFixed(0)));
}

//To Get Loan Calculation for Daily Scheme method
function getLoanDaily(loan_amt, int_rate, due_period, doc_charge, proc_fee) {
    $('#loan_amount_calc').val(moneyFormatIndia(parseInt(loan_amt).toFixed(0))); //get loan amt from loan info card

    var int_amt = (parseInt(loan_amt) * (parseFloat(int_rate) / 100)).toFixed(
        0,
    ); //Calculate interest rate
    $('#interest_amnt_calc').val(moneyFormatIndia(parseInt(int_amt)));

    var princ_amt = parseInt(loan_amt) - parseInt(int_amt); // Calculate principal amt by subracting interest amt from loan amt
    $('#principal_amnt_calc').val(
        moneyFormatIndia(parseInt(princ_amt).toFixed(0)),
    );

    var tot_amt = parseInt(princ_amt) + parseFloat(int_amt); //Calculate total amount from principal/loan amt and interest rate
    $('#total_amnt_calc').val(moneyFormatIndia(parseInt(tot_amt).toFixed(0)));

    var due_amt = parseInt(tot_amt) / parseInt(due_period); //To calculate due amt by dividing total amount and due period given on loan info
    var roundDue = Math.ceil(due_amt / 5) * 5; //to increase Due Amt to nearest multiple of 5
    if (roundDue < due_amt) {
        roundDue += 5;
    }
    $('.due-diff').text(
        '* (Difference: +' + parseInt(roundDue - due_amt) + ')',
    ); //To show the difference amount
    $('#due_amnt_calc').val(moneyFormatIndia(parseInt(roundDue).toFixed(0)));

    ////////////////////recalculation of total, principal, interest///////////////////

    var new_tot = parseInt(roundDue) * due_period;
    $('#total_amnt_calc').val(moneyFormatIndia(new_tot));

    //to get new interest rate using round due amt
    let new_int = roundDue * due_period - princ_amt;

    var roundedInterest = Math.ceil(new_int / 5) * 5;
    if (roundedInterest < new_int) {
        roundedInterest += 5;
    }

    $('.int-diff').text(
        '* (Difference: +' + parseInt(roundedInterest - int_amt) + ')',
    ); //To show the difference amount
    $('#interest_amnt_calc').val(moneyFormatIndia(parseInt(roundedInterest)));

    var new_princ = parseInt(new_tot) - parseInt(roundedInterest);
    $('#principal_amnt_calc').val(moneyFormatIndia(new_princ));

    var doc_type = $('.min-max-doc').text(); //Scheme may have document charge in rupees or percentage . so getting symbol from span
    if (doc_type.includes('₹')) {
        var doc_charge = parseInt(doc_charge); //Get document charge from loan info and directly show the document charge provided because of it is in rupees
    } else if (doc_type.includes('%')) {
        var doc_charge = parseInt(loan_amt) * (parseFloat(doc_charge) / 100); //Get document charge from loan info and multiply with loan amt to get actual doc charge
    }

    var roundeddoccharge = Math.ceil(doc_charge / 5) * 5; //to increase document charge to nearest multiple of 5
    if (roundeddoccharge < doc_charge) {
        roundeddoccharge += 5;
    }

    $('.doc-diff').text(
        '* (Difference: +' + parseInt(roundeddoccharge - doc_charge) + ')',
    ); //To show the difference amount from old to new
    $('#doc_charge_calculate').val(
        moneyFormatIndia(parseInt(roundeddoccharge)),
    );

    var proc_type = $('.min-max-proc').text(); //Scheme may have Processing fee in rupees or percentage . so getting symbol from span
    if (proc_type.includes('₹')) {
        var proc_fee = parseInt(proc_fee); //Get processing fee from loan info and directly show the Processing Fee provided because of it is in rupees
    } else if (proc_type.includes('%')) {
        var proc_fee = parseInt(loan_amt) * (parseInt(proc_fee) / 100); //Get processing fee from loan info and multiply with loan amt to get actual proc fee
    }

    var roundeprocfee = Math.ceil(proc_fee / 5) * 5; //to increase Processing fee to nearest multiple of 5
    if (roundeprocfee < proc_fee) {
        roundeprocfee += 5;
    }

    $('.proc-diff').text(
        '* (Difference: +' + parseInt(roundeprocfee - proc_fee) + ')',
    ); //To show the difference amount from old to new
    $('#processing_fees_calculate').val(
        moneyFormatIndia(parseInt(roundeprocfee)),
    );

    var net_cash =
        parseInt(princ_amt) - parseInt(doc_charge) - parseInt(proc_fee); //Net cash will be calculated by subracting other charges
    $('#net_cash_calc').val(moneyFormatIndia(parseInt(net_cash).toFixed(0)));
}

function changeInttoBen() {
    let dueType = document.getElementById('due_type_calc');
    let intLabel = document.querySelector('label[for="interest_amnt_calc"]');
    if (dueType.value == 'Interest') {
        intLabel.textContent = 'Benefit Amount';
    } else {
        intLabel.textContent = 'Interest Amount';
    }
}

function getLoanCatDetails(id, edittype) {
    $.post(
        'api/loan_entry/loan_calculation/getLoanCatDetails.php',
        { id },
        function (response) {
            $('#due_method_calc').val(response[0].due_method);

            if (response[0].due_type === 'EMI') {
                $('#due_type_calc').val('EMI');
            } else if (response[0].due_type === 'interest') {
                $('#due_type_calc').val('Interest');
            }

            var int_rate_upd = $('#int_rate_upd').val()
                ? $('#int_rate_upd').val()
                : '';
            var due_period_upd = $('#due_period_upd').val()
                ? $('#due_period_upd').val()
                : '';
            var doc_charge_upd = $('#doc_charge_upd').val()
                ? $('#doc_charge_upd').val()
                : '';
            var proc_fee_upd = $('#proc_fees_upd').val()
                ? $('#proc_fees_upd').val()
                : '';

            //To set min and maximum
            $('.min-max-int').text(
                '* (' +
                response[0].interest_rate_min +
                '% - ' +
                response[0].interest_rate_max +
                '%) ',
            );
            $('#interest_rate_calc').attr(
                'onChange',
                `if( parseFloat($(this).val()) > '` +
                response[0].interest_rate_max +
                `' ){ alert("Enter Lesser Value"); $(this).val(""); }else if( parseFloat($(this).val()) < '` +
                response[0].interest_rate_min +
                `' && parseFloat($(this).val()) != '' ){ alert("Enter Higher Value"); $(this).val(""); } `,
            );

            //To check value between range
            $('#interest_rate_calc').val(int_rate_upd);
            $('.min-max-due').text(
                '* (' +
                response[0].due_period_min +
                ' - ' +
                response[0].due_period_max +
                ') ',
            );
            $('#due_period_calc').attr(
                'onChange',
                `if( parseInt($(this).val()) > '` +
                response[0].due_period_max +
                `' ){ alert("Enter Lesser Value"); $(this).val(""); }else if( parseInt($(this).val()) < '` +
                response[0].due_period_min +
                `' && parseInt($(this).val()) != '' ){ alert("Enter Higher Value"); $(this).val(""); } `,
            );

            //To check value between range
            $('#due_period_calc').val(due_period_upd);

            $('.min-max-doc').text(
                '* (' +
                response[0].doc_charge_min +
                '% - ' +
                response[0].doc_charge_max +
                '%) ',
            );
            $('#doc_charge_calc').attr(
                'onChange',
                `if( parseFloat($(this).val()) > '` +
                response[0].doc_charge_max +
                `' ){ alert("Enter Lesser Value"); $(this).val(""); }else if( parseFloat($(this).val()) < '` +
                response[0].doc_charge_min +
                `' && parseFloat($(this).val()) != '' ){ alert("Enter Higher Value"); $(this).val(""); } `,
            );

            //To check value between range
            $('#doc_charge_calc').val(doc_charge_upd);

            $('.min-max-proc').text(
                '* (' +
                response[0].processing_fee_min +
                '% - ' +
                response[0].processing_fee_max +
                '%) ',
            );
            $('#processing_fees_calc').attr(
                'onChange',
                `if( parseFloat($(this).val()) > '` +
                response[0].processing_fee_max +
                `' ){ alert("Enter Lesser Value"); $(this).val(""); }else if( parseFloat($(this).val()) < '` +
                response[0].processing_fee_min +
                `' && parseInt($(this).val()) != '' ){ alert("Enter Higher Value"); $(this).val(""); } `,
            );

            //To check value between range
            $('#processing_fees_calc').val(proc_fee_upd);

            if (edittype == 1) {
                $('#interest_rate_calc').val('');
                $('#due_period_calc').val('');
                $('#doc_charge_calc').val('');
                $('#processing_fees_calc').val('');
            }
        },
        'json',
    );
}

function schemeCalAjax(id) {
    if (id != '') {
        let doc_charge_upd = $('#doc_charge_upd').val()
            ? $('#doc_charge_upd').val()
            : '';
        let proc_fee_upd = $('#proc_fees_upd').val()
            ? $('#proc_fees_upd').val()
            : '';

        $.post(
            'api/loan_category_creation/get_scheme_data.php',
            { id },
            function (response) {
                //To set min and maximum
                $('#interest_rate_calc').val(response[0].interest_rate_percent); // setting readonly due to fixed interest
                $('#due_period_calc').val(response[0].due_period_percent); // setting readonly due to fixed due period
                $('#profit_method_calc').val(response[0].profit_method); // setting readonly due to fixed due period

                response[0].doc_charge_type == 'percent'
                    ? (type = '%')
                    : (type = '₹'); //Setting symbols

                $('.min-max-doc').text(
                    '* (' +
                    response[0].doc_charge_min +
                    ' ' +
                    type +
                    ' - ' +
                    response[0].doc_charge_max +
                    ' ' +
                    type +
                    ') ',
                );

                //setting min max values in span
                $('#doc_charge_calc').attr(
                    'onChange',
                    `if( parseInt($(this).val()) > '` +
                    response[0].doc_charge_max +
                    `' ){ alert("Enter Lesser Value"); $(this).val(""); }else
            if( parseInt($(this).val()) < '` +
                    response[0].doc_charge_min +
                    `' && parseInt($(this).val()) != '' ){ alert("Enter Higher Value"); $(this).val(""); } `,
                );

                //To check value between range
                $('#doc_charge_calc').val(doc_charge_upd);

                response[0].processing_fee_type == 'percent'
                    ? (type = '%')
                    : (type = '₹'); //Setting symbols

                $('.min-max-proc').text(
                    '* (' +
                    response[0].processing_fee_min +
                    ' ' +
                    type +
                    ' - ' +
                    response[0].processing_fee_max +
                    ' ' +
                    type +
                    ') ',
                );

                //setting min max values in span
                $('#processing_fees_calc').attr(
                    'onChange',
                    `if( parseInt($(this).val()) > '` +
                    response[0].processing_fee_max +
                    `' ){ alert("Enter Lesser Value"); $(this).val(""); }else
            if( parseInt($(this).val()) < '` +
                    response[0].processing_fee_min +
                    `' && parseInt($(this).val()) != '' ){ alert("Enter Higher Value"); $(this).val(""); } `,
                );

                //To check value between range
                $('#processing_fees_calc').val(proc_fee_upd);
            },
            'json',
        );
    } else {
        clearCalcSchemeFields('1');
    }
}

function clearCalcSchemeFields(type) {
    $('.to_clear').val('');
    $('.min-max-int').text('*');
    $('.min-max-due').text('*');
    $('.min-max-doc').text('*');
    $('.min-max-proc').text('*');

    if (type == '1') {
        //Scheme
        $('#interest_rate_calc').prop('readonly', true);
        $('#due_period_calc').prop('readonly', true);
    } else {
        $('#interest_rate_calc').prop('readonly', false);
        $('#due_period_calc').prop('readonly', false);
    }
}

function getIssuePerson(cus_name) {
    let cus_id = $('#cus_id').val();
    let aadhar_nums = $('#aadhar_nums').val();
    $.post(
        'api/loan_entry/get_guarantor_name.php',
        { cus_id },
        function (response) {
            let appendOption = '';
            appendOption +=
                "<option value='' data-val=''>Select Issue Person</option>";
            appendOption +=
                "<option value='" +
                aadhar_nums +
                "' data-val='Customer'>" +
                cus_name +
                '</option>';
            $.each(response, function (index, val) {
                appendOption +=
                    "<option value='" +
                    val.fam_aadhar +
                    "' data-val='" +
                    val.id +
                    "'>" +
                    val.fam_name +
                    '</option>';
            });
            $('#issue_person').empty().append(appendOption);
        },
        'json',
    );
}

function getRelationship(id, selector) {
    $.post(
        'api/loan_entry/family_creation_data.php',
        { id },
        function (response) {
            $(selector).val(response[0].fam_relationship);
        },
        'json',
    );
}

function refreshIssueInfo() {
    $('#payment_mode').val('');
    $('#payment_type').val('');
    $('#issue_person').val('');
    $('#issue_relationship').val('');
    $('.cash_issue').hide();
    $('.balance_remark_container').hide();
    $('#bank_container').hide(); //hide bank id
    resetFieldBorders(['payment_mode', 'payment_type', 'cash', 'issue_person']);
}

function resetFieldBorders(fields) {
    fields.forEach((field) => {
        document.getElementById(field).style.border = '1px solid #cecece';
    });
}

// Function to check if all values in an object are not empty
function isFormDataValid(formData) {
    let isValid = true;

    // Reset border styles for all fields
    $('#payment_mode, #cash, #bank_names').css('border', '1px solid #cecece');

    // Validate required fields
    if (!validateField(formData['payment_type'], 'payment_type')) {
        isValid = false;
    }

    if (!validateField(formData['payment_mode'], 'payment_mode')) {
        isValid = false;
    }
    if (!validateField(formData['issue_person'], 'issue_person')) {
        isValid = false;
    }
    if (!validateField(formData['issue_relationship'], 'issue_relationship')) {
        isValid = false;
    }
    // Check if payment_type is "1" (Split Payment)
    if (formData['payment_type'] === '1') {
        // Validate payment_mode again
        if (!validateField(formData['payment_mode'], 'payment_mode')) {
            isValid = false;
        }

        // Validate specific fields based on payment_mode
        if (formData['payment_mode'] === '1') {
            // Cash
            if (!validateField(formData['cash'], 'cash')) {
                isValid = false;
            }
        } else if (formData['payment_mode'] === '2') {
            // Cheque
            if (!validateField(formData['bank_names'], 'bank_names')) {
                isValid = false;
            }
        } else if (formData['payment_mode'] === '3') {
            // Transaction
            if (!validateField(formData['bank_names'], 'bank_names')) {
                isValid = false;
            }
        }

        // Ensure that at least one payment method is filled
        if (formData['payment_mode'] === '1') {
            let isCashFilled = parseFloat(formData['cash']) > 0;
            if (!isCashFilled) {
                isValid = false;
                $('#cash').css('border', '1px solid #ff0000');
            } else {
                resetFieldBorders(['cash']);
            }
        }
    } else if (formData['payment_type'] == '2') {
        // Single Payment
        if (!validateField(formData['payment_mode'], 'payment_mode')) {
            isValid = false;
        }

        if (formData['payment_mode'] == '1') {
            // Cash
            if (!validateField(formData['cash'], 'cash')) {
                isValid = false;
            }
        } else if (formData['payment_mode'] == '2') {
            // Cheque
            if (!validateField(formData['bank_names'], 'bank_names')) {
                isValid = false;
            }
        } else if (formData['payment_mode'] == '3') {
            // Transaction
            if (!validateField(formData['bank_names'], 'bank_names')) {
                isValid = false;
            }
        }
    }

    // Check other mandatory fields not related to payment_mode
    for (let key in formData) {
        if (
            key !== 'payment_mode' &&
            key !== 'payment_type' &&
            key !== 'cash' &&
            key !== 'bank_names' &&
            key !== 'bal_amount' &&
            key !== 'issue_relationship' &&
            key !== 'issue_person'
        ) {
            if (!validateField(formData[key], key)) {
                return false;
            }
        }
    }

    return isValid;
}

function isAnyCheckboxChecked() {
    return $('#bank_info').find('input[type="checkbox"]:checked').length > 0;
}

function checkBalance() {
    return new Promise((resolve, reject) => {
        let cus_profile_id = $('#customer_profile_id').val();
        $.ajax({
            url: 'api/loan_issue_files/get_loan_balance.php',
            type: 'POST',
            data: { cus_profile_id: cus_profile_id },
            dataType: 'json',
            success: function (response) {
                let rowCnt = parseInt(response['rowCnt']);
                let balanceAmount = parseFloat(response['balance_amount']);

                if (rowCnt > 0) {
                    $('#balance_net_cash').val(moneyFormatIndia(balanceAmount));

                    if (balanceAmount > 0) {
                        $('#interest_rate_calc').attr('readonly', true);
                        $('#due_period_calc').attr('readonly', true);
                        $('#doc_charge_calc').attr('readonly', true);
                        $('#processing_fees_calc').attr('readonly', true);
                        $('#due_startdate_calc').attr('readonly', true);
                        $('#refresh_cal').hide();
                    } else if (balanceAmount === 0) {
                        $('#interest_rate_calc').attr('readonly', true);
                        $('#due_period_calc').attr('readonly', true);
                        $('#doc_charge_calc').attr('readonly', true);
                        $('#processing_fees_calc').attr('readonly', true);
                        $('#issued_mode').attr('disabled', true);
                        $('#due_startdate_calc').attr('disabled', true);
                        $('#issue_person').attr('disabled', true);
                        $('#submit_loan_issue').hide();
                    }
                } else {
                    let netcashamnt = parseFloat(
                        $('#net_cash_calc').val().replace(/,/g, ''),
                    );
                    $('#balance_net_cash').val(moneyFormatIndia(netcashamnt));
                    $('#doc_charge_calc').attr('readonly', false);
                    $('#processing_fees_calc').attr('readonly', false);
                    $('#due_startdate_calc').attr('readonly', false);
                    $('#refresh_cal').show();
                }

                resolve();
            },
            error: reject,
        });
    });
}

function calculateBalance() {
    // Get the settlement balance and remove commas, then parse it as a float
    let settlementBalance =
        parseFloat($('#balance_net_cash').val().replace(/,/g, '')) || 0;
    let cashVal = parseFloat($('#cash').val()) || 0;
    // Calculate the remaining balance
    let remainingBalance = settlementBalance - cashVal;

    // Format the remaining balance using the moneyFormatIndia function
    $('#balance_amount').val(moneyFormatIndia(remainingBalance));
}

function getBankName() {
    $.post(
        'api/accounts_files/bank_clearance_files/getUserBasedbank.php',
        function (response) {
            let appendBankOption = "<option value=''>Select Bank Name</option>";
            $.each(response, function (index, val) {
                let selected = '';
                let editGId = $('#bank_name_edit').val(); // Existing guarantor ID (if any)
                if (val.id == editGId) {
                    selected = 'selected';
                }
                appendBankOption +=
                    "<option value='" +
                    val.id +
                    "' " +
                    selected +
                    '>' +
                    val.bank_name +
                    '</option>';
            });
            $('#bank_names').empty().append(appendBankOption);
        },
        'json',
    );
}

function getBankTable() {
    let cus_id = $('#cus_id').val();
    let cus_profile_id = $('#customer_profile_id').val();
    $.post(
        'api/loan_entry/bank_creation_list.php',
        { cus_id, cus_profile_id },
        function (response) {
            var columnMapping = [
                'sno',
                'bank_name',
                'branch_name',
                'acc_holder_name',
                'acc_number',
                'ifsc_code',
                'action',
            ];
            appendDataToTable('#bank_creation_table', response, columnMapping);
            setdtable('#bank_creation_table', 'Bank List');
            $('#bank_form input').val('');
            $('#bank_form input').css('border', '1px solid #cecece');
        },
        'json',
    );
}

function getBankInfoTable() {
    let cus_id = $('#cus_id').val();
    let cus_profile_id = $('#customer_profile_id').val();
    $.post(
        'api/loan_issue_files/bank_creation_list.php',
        { cus_id, cus_profile_id },
        function (response) {
            var columnMapping = [
                'sno',
                'bank_name',
                'branch_name',
                'acc_holder_name',
                'acc_number',
                'ifsc_code',
                'action',
            ];
            appendDataToTable('#bank_info', response, columnMapping);
            setdtable('#bank_info', 'Bank Creation List');
        },
        'json',
    );
}

function getBankDelete(id) {
    $.post(
        'api/loan_entry/delete_bank_creation.php',
        { id },
        function (response) {
            if (response == '1') {
                swalSuccess('Success', 'Bank Info Deleted Successfully!');
                getBankTable();
            } else {
                swalError('Error', 'Failed to Delete Bank: ' + response);
            }
        },
        'json',
    );
}

//////////////////////////////////////////////////////////////////////// Loan Issue END ////////////////////////////////////////////////////////////////////////////////
function getBranchDropdown() {
    let currentlySelected = ($('#branch_search').val() || []).map(String); // preserve restored selection

    $.post(
        'api/common_files/user_mapped_branches.php',
        {},
        function (response) {
            branchChoices.clearStore();
            let items = [];
            $.each(response, function (index, val) {
                items.push({
                    value: val.id,
                    label: val.branch_name,
                    selected: currentlySelected.includes(String(val.id)),
                });
            });
            branchChoices.setChoices(items, 'value', 'label', true);
        },
        'json',
    );
}

function getLineDropdown() {
    let currentlySelected = ($('#line_search').val() || []).map(String);
    let selectedBranch = $('#branch_search').val() || [];

    lineChoices.clearStore();
    $.ajax({
        url: 'api/due_followup/get_line_dropdown.php',
        type: 'POST',
        data: { branch: selectedBranch },
        dataType: 'json',
        success: function (response) {
            let items = [];
            $.each(response, function (index, val) {
                items.push({
                    value: val.id,
                    label: val.linename,
                    selected: currentlySelected.includes(String(val.id)),
                });
            });
            lineChoices.setChoices(items, 'value', 'label', true);
        },
    });
}

function getLoanCatName() {
    let currentlySelected = ($('#loan_cat_search').val() || []).map(String);

    $.post(
        'api/common_files/get_loan_category_creation.php',
        function (response) {
            loan_category.clearStore();
            let items = [];
            $.each(response, function (index, val) {
                items.push({
                    value: val.id,
                    label: val.loan_category,
                    selected: currentlySelected.includes(String(val.id)),
                });
            });
            loan_category.setChoices(items, 'value', 'label', true);
        },
        'json',
    );
}

// Save value + label for each selected item, so restore doesn't need an AJAX call
function saveLoanIssueFilters() {
    let filters = {
        branch: branchChoices
            .getValue()
            .map((item) => ({ value: item.value, label: item.label })),
        line: lineChoices
            .getValue()
            .map((item) => ({ value: item.value, label: item.label })),
        loan_cat: loan_category
            .getValue()
            .map((item) => ({ value: item.value, label: item.label })),
    };
    sessionStorage.setItem(LOAN_ISSUE_FILTER_KEY, JSON.stringify(filters));
}

function getSavedLoanIssueFilters() {
    let saved = sessionStorage.getItem(LOAN_ISSUE_FILTER_KEY);
    if (!saved) return null;
    try {
        return JSON.parse(saved);
    } catch (e) {
        return null;
    }
}

// Restores selected chips directly from saved {value, label} pairs — no AJAX needed
function restoreLoanIssueFilters(filters) {
    let hasBranch = filters.branch && filters.branch.length;
    let hasLine = filters.line && filters.line.length;
    let hasLoanCat = filters.loan_cat && filters.loan_cat.length;

    if (hasBranch) {
        let items = filters.branch.map((f) => ({
            value: f.value,
            label: f.label,
            selected: true,
        }));
        branchChoices.setChoices(items, 'value', 'label', true);
    }

    if (hasLine) {
        let items = filters.line.map((f) => ({
            value: f.value,
            label: f.label,
            selected: true,
        }));
        lineChoices.setChoices(items, 'value', 'label', true);
    }

    if (hasLoanCat) {
        let items = filters.loan_cat.map((f) => ({
            value: f.value,
            label: f.label,
            selected: true,
        }));
        loan_category.setChoices(items, 'value', 'label', true);
    }
}

// function validateLoanAdvance() {
//     let paymentMode = $('#payment_mode').val();

//     let issueAmount = parseFloat($('#cash').val().replace(/,/g, '')) || 0;

//     $.post(
//         'api/loan_issue_files/get_balance_amount.php',
//         { payment_mode: paymentMode },
//         function (response) {
//             let balance = parseFloat(response.balance) || 0;
//             let alertMessage = response.alert_message;

//             if (issueAmount > balance) {
//                 let formattedMessage = `${alertMessage}\n\nAvailable Balance: ${balance}`;

//                 swalError('Warning', formattedMessage);

//                 $('#submit_loan_issue').attr('disabled', true);
//             } else {
//                 $('#submit_loan_issue').attr('disabled', false);
//             }
//         },
//         'json',
//     );
// }
