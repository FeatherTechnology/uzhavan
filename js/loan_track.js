$(document).ready(function () {
    $('#aadhar_number').keyup(function () {
        var value = $(this).val();
        value = value
            .replace(/\D/g, '')
            .split(/(?:([\d]{4}))/g)
            .filter((s) => s.length > 0)
            .join(' ');
        $(this).val(value);
    });

    // Search Button
    $('#search_cus').click(function (event) {
        event.preventDefault();

        let aadhar_num = $('#aadhar_number').val().replace(/\s/g, '');
        let cus_id = $('#autogen_cus_id').val();
        let cus_name = $('#cus_name').val();
        let mobile = $('#mobile').val();
        let loan_id = $('#loan_id').val();

        if (validate()) {
            $.ajax({
                url: 'api/search_files/search_customer.php',
                type: 'POST',
                dataType: 'JSON',
                data: {
                    aadhar_num,
                    cus_id,
                    cus_name,
                    mobile,
                    loan_id,
                },
                success: function (data) {
                    $('#custListTable tbody').empty();

                    getSearchTable(data);
                },
            });
        } else {
            alert('Please fill any one field to search!');
            $('#custListTable tbody').empty();
        }
    });

    // Close Button
    $('#close_btn').click(function () {
        $('.loanlist_card, #close_btn').hide();
        $('#loanTrackDiv table tbody').empty();
        $('#loan_track_title').text('Loan Track');
        $('#customer_list_card, #search_card').show();
    });

    // Customer List View Button
    $(document).on('click', '.view_customer', function (event) {
        event.preventDefault();

        let cus_id = $(this).closest('tr').find('td:nth-child(3)').text();

        $('.loanlist_card').show();
        $('#close_btn').show();
        $('#customer_list_card, #search_card').hide();

        getLoanTable(cus_id);
    });

    // Due Chart
    $(document).on('click', '.due-chart', function () {
        $('#due_chart_model').modal('show');
        let cp_id = $(this).attr('value');
        let cus_id = $(this).data('cusid');
        dueChartList(cp_id, cus_id); // To show Due Chart List.
        setTimeout(() => {
            $('.print_due_coll').click(function () {
                var id = $(this).attr('value');
                Swal.fire({
                    title: 'Print',
                    text: 'Do you want to print this collection?',
                    imageUrl: 'img/printer.png',
                    imageWidth: 300,
                    imageHeight: 210,
                    imageAlt: 'Custom image',
                    showCancelButton: true,
                    confirmButtonColor: '#333c61',
                    cancelButtonColor: '#d33',
                    cancelButtonText: 'No',
                    confirmButtonText: 'Yes',
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: 'api/collection_files/print_collection.php',
                            data: { coll_id: id },
                            type: 'post',
                            cache: false,
                            success: function (html) {
                                $('#printcollection').html(html);
                                // Get the content of the div element
                                var content = $('#printcollection').html();
                            },
                        });
                    }
                });
            });
        }, 1000);
    });

    // Penalty Chart
    $(document).on('click', '.penalty-chart', function () {
        $('#penalty_model').modal('show');
        let cp_id = $(this).attr('value');
        let cus_id = $(this).data('cusid');
        $.ajax({
            //to insert penalty by on click
            url: 'api/collection_files/collection_loan_details.php',
            data: { cp_id: cp_id },
            dataType: 'json',
            type: 'post',
            cache: false,
            success: function (response) {
                penaltyChartList(cp_id, cus_id); //To show Penalty List.
            },
        });
    });

    // Fine Chart
    $(document).on('click', '.fine-chart', function () {
        $('#fine_model').modal('show');
        let cp_id = $(this).attr('value');
        fineChartList(cp_id); //To Show Fine Chart List
    });

    // Commitment Chart
    $(document).on('click', '.commitment-chart', function () {
        $('#commitment_model').modal('show');
        let cp_id = $(this).attr('value');
        commitmentChartList(cp_id); //To Show commitment Chart List
    });

    // Track Button
    $(document).on('click', '.track-btn', function () {
        let cp_id = $(this).attr('data-cus_profile_id');
        let loan_id = $(this).attr('data-loan_id');
        $('#loan_track_title').text('Loan Track');
        $.post(
            'api/loan_track_files/getTrackDetails.php',
            { cp_id: cp_id, loan_id: loan_id },
            function (response) {
                $('#loanTrackDiv').empty().html(response);
                $('#loan_track_title').append(' - Loan Id : ' + loan_id);
            },
        );
    });

    // View Stage Details
    $(document).on('click', '.stage-detail', function () {
        let cp_id = $(this).attr('data-cus_profile_id');
        let stage = $(this).attr('data-stage');
        $.post(
            'api/loan_track_files/getStageDetails.php',
            { cp_id: cp_id, stage: stage },
            function (res) {
                $('#stageDetailsDiv').empty().html(res);
            },
        );
    });
});

// Search Table
function getSearchTable(data) {
    if (data.customer_data && data.customer_data.length > 0) {
        let columnMapping = [
            'sno',
            'aadhar_num',
            'cus_id',
            'cus_name',
            'area',
            'branch_name',
            'linename',
            'mobile1',
            'mobile2',
            'action',
        ];

        appendDataToTable('#custListTable', data.customer_data, columnMapping);

        setdtable('#custListTable', 'Search List');

        // Initialize action dropdown
        setDropdownScripts();
    } else {
        appendDataToTable('#custListTable', [], []);

        $('#custListTable tbody').html(`
            <tr>
                <td colspan="10" class="text-center">
                    No Records available
                </td>
            </tr>
        `);

        setdtable('#custListTable', 'Search List');
    }
}

// Validation
function validate() {
    let aadhar_number = $('#aadhar_number').val();
    aadhar_number = aadhar_number.replace(/\s+/g, ''); //removes spaces in adhar number
    let autogen_cus_id = $('#autogen_cus_id').val();
    let cus_name = $('#cus_name').val();
    let mobile = $('#mobile').val();
    let loan_id = $('#loan_id').val();
    let response = true;
    let pattern = /\d{3,}$/; // '\d' matches any digit, '{3,}' matches at least 3 digits

    if (
        aadhar_number == '' &&
        autogen_cus_id == '' &&
        cus_name == '' &&
        mobile == '' &&
        loan_id == ''
    ) {
        response = false;
    } else if (aadhar_number != '' && aadhar_number.length != 12) {
        response = false;
    } else if (mobile != '' && mobile.length != 10) {
        response = false;
    } else if (loan_id != '' && !loan_id.match(pattern)) {
        response = false;
    }

    return response;
}

// Loan List Table
function getLoanTable(cus_id) {
    $.post(
        'api/loan_track_files/getCustomerLoanList.php',
        {
            cus_id: cus_id,
        },
        function (response) {
            var columnMapping = [
                'sno',
                'loan_date',
                'loan_id',
                'loan_category',
                'loan_amount',
                'charts',
                'action',
            ];

            appendDataToTable('#loan_list_table', response, columnMapping);
            setdtable('#loan_list_table', 'Loan List');
            setDropdownScripts();
        },
        'json',
    );
}

// Due Chart List
function dueChartList(cp_id, cus_id) {
    $.ajax({
        url: 'api/collection_files/get_due_chart_list.php',
        data: { cp_id: cp_id, cus_id: cus_id },
        type: 'post',
        cache: false,
        success: function (response) {
            $('#due_chart_table_div').empty();
            $('#due_chart_table_div').html(response);
        },
    }).then(function () {
        $.post(
            'api/collection_files/get_due_method_name.php',
            { cp_id },
            function (response) {
                $('#dueChartTitle').text(
                    'Due Chart ( ' +
                        response['due_method'] +
                        ' - ' +
                        response['loan_type'] +
                        ' )',
                );
            },
            'json',
        );
    });
}

// Penalty Chart List
function penaltyChartList(cp_id, cus_id) {
    $.ajax({
        url: 'api/collection_files/get_penalty_chart_list.php',
        data: { cp_id: cp_id, cus_id: cus_id },
        type: 'post',
        cache: false,
        success: function (response) {
            $('#penalty_chart_table_div').empty();
            $('#penalty_chart_table_div').html(response);
        },
    }); //Ajax End.
}

// Fine Chart List
function fineChartList(cp_id) {
    $.ajax({
        url: 'api/collection_files/get_fine_chart_list.php',
        data: { cp_id: cp_id },
        type: 'post',
        cache: false,
        success: function (response) {
            $('#fine_chart_table_div').empty();
            $('#fine_chart_table_div').html(response);
        },
    }); //Ajax End.
}

// Commitment Chart List
function commitmentChartList(cp_id) {
    $.post(
        'api/collection_files/get_commitment_chart_list.php',
        { cp_id },
        function (response) {
            let commitmentColumns = [
                'sno',
                'follow_up_date',
                'follow_type',
                'follow_status',
                'follow_person_name',
                'person_name',
                'relationship',
                'remark',
                'commitment_date',
                'user_type',
                'user_name',
                'hint',
                'comm_err',
            ];

            appendDataToTable(
                '#commitment_chart_table',
                response,
                commitmentColumns,
            );
            setdtable('#commitment_chart_table', 'Commitment Chart List');
        },
        'json',
    );
}

// Close Charts Model
function closeChartsModal() {
    $('#due_chart_model').modal('hide');
    $('#penalty_model').modal('hide');
    $('#fine_model').modal('hide');
    $('#commitment_model').modal('hide');
}
