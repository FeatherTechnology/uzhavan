const map_name = new Choices('#map_name', {
    removeItemButton: true,
    noChoicesText: 'Select',
    allowHTML: true,
});

$('#map_name').closest('.choices').hide();

$(document).ready(function () {
    // 🔹 Date validation
    $('#from_date').change(function () {
        const fromDate = $(this).val();
        const toDate = $('#to_date').val();
        $('#to_date').attr('min', fromDate);

        if (toDate && fromDate > toDate) {
            $('#to_date').val('');
        }
    });

    $('#type').change(function (e) {
        let type = $(this).val();

        $('#by_user').val('').hide();

        $('#unpaid_btn').hide();

        // Clear Line dropdown
        map_name.removeActiveItems();
        map_name.clearChoices();
        $('#map_name').closest('.choices').hide();

        $('#back_office_count_table').DataTable().destroy();
        $('#back_office_count_table tbody').empty();
        $('#back_office_count_table tfoot').empty();
        $('#unpaid_btn').hide();

        if (type == '2') {
            // line
            $('#map_name').closest('.choices').show();
            getLineNames();
        } else if (type == '1') {
            $('#by_user')
                .empty()
                .append("<option value=''>Select User</option>")
                .show();
            getUserNames();
        }
    });

    // 🔹 Reset / Show Button Click
    $('#reset_btn').click(function () {
        let from_date = $('#from_date').val();
        let to_date = $('#to_date').val();
        let selectedType = $('#type').val();
        let selected_user = $('#by_user').val();
        let selectedVal = '';

        if (selectedType == '1') {
            //user
            selectedVal = '1'; //dummy
        } else if (selectedType == '2') {
            //Zone - Followup
            selectedVal = $('#map_name').val();
        }

        if (
            !from_date ||
            !to_date ||
            !selectedVal ||
            (selectedType == '1' && !selected_user)
        ) {
            swalError('Warning', `All Fields are required.`);
            return;
        }

        resetAllTables();
        $('#unpaid_btn').hide();

        backOfficeCount(
            from_date,
            to_date,
            selectedType,
            selected_user,
            selectedVal,
        );
    });

    $('#unpaid_btn')
        .off('click')
        .on('click', function () {
            let from_date = $('#from_date').val();
            let to_date = $('#to_date').val();
            let cus_profile_ids = $(this).data('cus_profile_ids');

            if (!cus_profile_ids || cus_profile_ids.length === 0) {
                alert('No unpaid data');
                return;
            }

            unPaidInfo(cus_profile_ids, from_date, to_date);
        });
});

function getUserNames() {
    $.post(
        'api/customer_status_report_files/getAllUserList.php',
        {
            screen_name: 'Collection Status',
        },
        function (response) {
            $('#by_user')
                .empty()
                .append("<option value=''>Select User</option>");

            $.each(response, function (index, val) {
                $('#by_user').append(
                    $('<option>', {
                        value: val.id,
                        text: val.name,
                    }),
                );
            });
        },
        'json',
    );
}

function getLineNames() {
    $.ajax({
        url: 'api/customer_status_report_files/getAllLineList.php',
        type: 'POST',
        dataType: 'json',

        success: function (response) {
            // Clear existing options from Choices.js
            map_name.clearChoices();

            // Populate the existing Choices.js instance
            map_name.setChoices(
                response.map(function (val) {
                    return {
                        value: String(val.id),
                        label: val.linename,
                    };
                }),
                'value',
                'label',
                true,
            );
        },

        error: function (xhr, status, error) {
            console.error('Failed to load line names:', error);
            console.error(xhr.responseText);
        },
    });
}

// Back Office Count
function backOfficeCount(
    from_date,
    to_date,
    selectedType,
    user_id,
    selectedVal,
) {
    if (selectedType == '2') {
        url_link =
            'api/report_files/back_office_count_files/getBackOfficeCountLineReport.php';
    } else {
        url_link =
            'api/report_files/back_office_count_files/getBackOfficeCountUserReport.php';
    }

    $.ajax({
        url: url_link,
        type: 'POST',
        data: {
            from_date,
            to_date,
            selectedType,
            user_id,
            selectedVal,
        },
        dataType: 'json',

        beforeSend: function () {
            showOverlay();
        },

        success: function (res) {
            if (!res.data || res.data.length === 0) {
                if ($.fn.DataTable.isDataTable('#back_office_count_table')) {
                    $('#back_office_count_table').DataTable().clear().draw();
                }
                $('#unpaid_btn').hide();
                return;
            }
            // Grand Total Row
            const totalRow = res.data[res.data.length - 1];
            const tableData =
                selectedType == '2'
                    ? res.data // Keep Total row for type 2 (show footer)
                    : res.data.filter((row) => row.sno != 'Total'); // Remove Total row for others (no footer)
            // Exclude Total row for unpaid calculation
            const dataRows = res.data.filter((row) => row.sno != 'Total');
            // Collect all unpaid cus_profile_ids
            let all_cus_profile_ids = [];
            dataRows.forEach((row) => {
                if (Array.isArray(row.to_follow_unpaid_cus_profile_ids)) {
                    all_cus_profile_ids = all_cus_profile_ids.concat(
                        row.to_follow_unpaid_cus_profile_ids,
                    );
                }
                if (Array.isArray(row.followed_unpaid_cus_profile_ids)) {
                    all_cus_profile_ids = all_cus_profile_ids.concat(
                        row.followed_unpaid_cus_profile_ids,
                    );
                }
            });
            // Remove duplicate req ids
            all_cus_profile_ids = [...new Set(all_cus_profile_ids)];
            // Show / Hide unpaid button
            if (all_cus_profile_ids.length > 0) {
                $('#unpaid_btn').show();
                $('#unpaid_btn').data('cus_profile_ids', all_cus_profile_ids);
            } else {
                $('#unpaid_btn').hide();
            }
            // Destroy existing table
            if ($.fn.DataTable.isDataTable('#back_office_count_table')) {
                $('#back_office_count_table').DataTable().destroy();
            }
            const columns = [
                { data: 'sno', title: 'S.No' },
                {
                    data: 'fullname',
                    title: selectedType == '2' ? 'Line Name' : 'User Name',
                },

                { data: 'total_count', title: 'Total Count' },
                { data: 'payable_zero', title: 'Payable Zero' },
                { data: 'balance_count', title: 'Balance Count' },
                { data: 'to_follow_paid', title: 'Paid' },
                { data: 'to_follow_unpaid', title: 'Unpaid' },
                { data: 'followed_paid', title: 'Paid' },
                { data: 'followed_unpaid', title: 'Unpaid' },
                { data: 'mobile_commitment_paid', title: 'Paid' },
                { data: 'mobile_commitment_unpaid', title: 'Unpaid' },
                { data: 'mobile_unavailable_paid', title: 'Paid' },
                { data: 'mobile_unavailable_unpaid', title: 'Unpaid' },
                { data: 'mobile_paid', title: 'Paid' },
                { data: 'mobile_total', title: ' Total' },
                { data: 'direct_commitment_paid', title: 'Paid' },
                { data: 'direct_commitment_unpaid', title: 'Unpaid' },
                { data: 'direct_unavailable_paid', title: 'Paid' },
                { data: 'direct_unavailable_unpaid', title: 'Unpaid' },
                { data: 'direct_paid', title: 'Paid' },
                { data: 'direct_total', title: 'Total' },
            ];
            const back_office_count_table = $(
                '#back_office_count_table',
            ).DataTable({
                ...getStateSaveConfig('back_office_count_table'),
                data: tableData,
                columns: columns,
                ordering: false, // <-- add this
                createdRow: function (row, data) {
                    if (selectedType == '2') {
                        if (data.sno == 'Total') {
                            $(row).css({
                                'font-weight': 'bold',
                                'background-color': '#f5f5f5',
                            });
                        }
                    }
                },

                dom: 'lBfrtip',

                buttons: [
                    {
                        extend: 'excelHtml5',
                        title: 'Back Office Count Report',
                        action: function (e, dt, button, config) {
                            let excelTitle = 'Back Office Count Report';
                            excelExportAction(
                                e,
                                dt,
                                button,
                                config,
                                excelTitle,
                            );
                        },
                    },
                    {
                        extend: 'colvis',
                        collectionLayout: 'fixed four-column',
                    },
                ],

                lengthMenu: [
                    [10, 25, 50, -1],
                    [10, 25, 50, 'All'],
                ],

                drawCallback: function () {
                    searchFunction('back_office_count_table');
                    paginationFunction('back_office_count_table');
                },
            });

            initColVisFeatures(
                back_office_count_table,
                'back_office_count_table',
            );
        },

        error: function (xhr, status, error) {
            console.error('Back Office Count Error:', error);
        },

        complete: function () {
            hideOverlay();
        },
    });
}

function unPaidInfo(cus_profile_ids, from_date, to_date) {
    if (!cus_profile_ids || cus_profile_ids.length === 0) {
        alert('No unpaid records found!');
        return;
    }

    $.ajax({
        url: 'api/report_files/back_office_count_files/unpaid_info.php',
        type: 'POST',
        dataType: 'json',
        data: {
            unpaid_cus_profile_ids: cus_profile_ids.join(','),
            from_date: from_date,
            to_date: to_date,
        },
        cache: false,

        success: function (response) {
            var columnMapping = [
                'sno',
                'aadhar_num',
                'cus_id',
                'loan_id',
                'cus_name',
                'last_paid_date',
                'status',
            ];

            appendDataToTable('#unPaiddatatable', response, columnMapping);

            setdtable('#unPaiddatatable', 'Unpaid Info Report');

            $('.unpaidModal').modal('show');
        },

        error: function (xhr) {
            console.error(xhr.responseText);
            alert('Error loading unpaid info');
        },
    });
}

function closeModal() {
    $('.unpaidModal').modal('hide');
}

function resetAllTables() {
    $('#back_office_count_table thead').show();
    $('#back_office_count_table tbody').show();
    $('#back_office_count_table tfoot').show();

    $('th, td').show(); // reset any hidden columns
}
