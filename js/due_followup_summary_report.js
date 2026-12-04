const map_name = new Choices('#map_name', {
    removeItemButton: true,
    noChoicesText: 'Select Line',
    allowHTML: true,
});

$('#map_name').closest('.choices').hide();

$(document).ready(function () {
    $('#type').change(function (e) {
        let type = $(this).val();
        $('#by_user').val('').hide();

        // Clear Line dropdown
        map_name.removeActiveItems();
        map_name.clearChoices();
        $('#map_name').closest('.choices').hide();

        $('#due_followup_customer_count_report_table').DataTable().destroy();
        $('#due_followup_customer_count_report_table tbody').empty();
        $('#due_followup_customer_count_report_table tfoot').empty();

        if (type == '1') {
            $('#by_user')
                .empty()
                .append("<option value=''>Select User</option>")
                .show();
            getUserNames();
        } else if (type == '2') {
            $('#map_name').closest('.choices').show();
            getLineNames();
        }
    });

    $('#reset_btn').click(function () {
        dueFollowUpCustomerCountReportTable();
    });
});

function getUserNames() {
    $.post(
        'api/customer_status_report_files/getAllUserList.php',
        {},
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

function dueFollowUpCustomerCountReportTable() {
    let to_date = $('#to_date').val();
    let selectedType = $('#type').val();
    let selected_user = $('#by_user').val();

    let selectedVal = '';

    if (selectedType == '1') {
        //user
        selectedVal = '1'; //dummy
    } else if (selectedType == '2') {
        //Line - Followup
        selectedVal = $('#map_name').val();
    }

    if (!to_date || !selectedVal || (selectedType == '1' && !selected_user)) {
        swalError('Warning', `All Fields are required.`);
        return;
    }

    $.ajax({
        url: 'api/report_files/dueFollowupSummaryReport.php',
        beforeSend: function () {
            showOverlay();
        },

        complete: function () {
            hideOverlay();
        },
        method: 'POST',
        data: {
            user_id: selected_user,
            to_date: to_date,
            selectedType: selectedType,
            selectedVal: selectedVal,
        },
        success: function (res) {
            const parsed = JSON.parse(res);

            if (!parsed.data || parsed.data.length === 0) {
                $('#due_followup_customer_count_report_table thead').html(
                    "<tr><th colspan='13'>No data found for the selected filters</th></tr>",
                );
                $('#due_followup_customer_count_report_table')
                    .DataTable()
                    .clear()
                    .draw();
                return;
            }

            // Extract total row (last row)
            const data = parsed.data;
            const totalRow = data[data.length - 1];
            if (totalRow.fullname === 'Total') {
                data.pop(); // Remove from table body
            }

            // Define columns
            const columns = [
                { data: 'sno' },
                {
                    data: 'fullname',
                    title: selectedType == '2' ? 'Line Name' : 'User Name',
                },
                { data: 'loan_category' },
                { data: 't_current_count' },
                { data: 'payable_zero' },
                { data: 'balance_count' },
                { data: 'paid' },
                { data: 'partially_paid' },
                { data: 'total_paid' },
                {
                    data: 'paid_percentage',
                    render: function (data) {
                        return data + ' %';
                    },
                },
                { data: 'unpaid' },
                {
                    data: 'unpaid_percentage',
                    render: function (data) {
                        return data + ' %';
                    },
                },
            ];

            // Rebuild table
            $('#due_followup_customer_count_report_table')
                .DataTable()
                .destroy();
            const due_followup_customer_count_report_table = $(
                '#due_followup_customer_count_report_table',
            ).DataTable({
                ...getStateSaveConfig(
                    'due_followup_customer_count_report_table',
                ),
                data: data,
                columns: columns,
                dom: 'lBfrtip',
                buttons: [
                    {
                        extend: 'excel',
                        title: 'Due Followup Summary',
                        action: function (e, dt, button, config) {
                            var defaultAction =
                                $.fn.dataTable.ext.buttons.excelHtml5.action;
                            var dynamic = curDateJs('Due_Followup_summary'); // or any base
                            config.title = dynamic; // for versions that use title as filename
                            config.filename = dynamic; // for html5 filename
                            defaultAction.call(this, e, dt, button, config);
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
                    searchFunction('due_followup_customer_count_report_table');
                    paginationFunction(
                        'due_followup_customer_count_report_table',
                    );
                },
            });

            // Pass the table variable to the initColVisFeatures function
            initColVisFeatures(
                due_followup_customer_count_report_table,
                'due_followup_customer_count_report_table',
            );

            // Render footer
            let footerHtml = `<tr>
                <td></td>
                <td><b>Total</b></td>
                <td></td>
                <td><b>${totalRow.t_current_count}</b></td>
                <td><b>${totalRow.payable_zero}</b></td>
                <td><b>${totalRow.balance_count}</b></td>
                <td><b>${totalRow.paid}</b></td>
                <td><b>${totalRow.partially_paid}</b></td>
                <td><b>${totalRow.total_paid}</b></td>
                <td><b>${totalRow.paid_percentage} %</b></td>
                <td><b>${totalRow.unpaid}</b></td>
                <td><b>${totalRow.unpaid_percentage} %</b></td>
            </tr>`;

            $('#due_followup_customer_count_report_table tfoot').html(
                footerHtml,
            );
        },
    });
}
