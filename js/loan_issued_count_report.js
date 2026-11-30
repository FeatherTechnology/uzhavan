const line_name = new Choices('#line_name', {
    removeItemButton: true,
    noChoicesText: 'Select Sector',
    allowHTML: true,
});

const loanCategory = new Choices('#loan_category', {
    removeItemButton: true,
    noChoicesText: 'Select Category',
    allowHTML: true,
});

$('#line_name, #loan_category').closest('.choices').hide();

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
        $('#line_name, #loan_category').closest('.choices').hide();
        line_name.clearStore();
        loanCategory.clearStore();

        if ($.fn.DataTable.isDataTable('#issue_count_table')) {
            $('#issue_count_table').DataTable().clear().destroy();

            $('#issue_count_table tbody').empty(); // Remove old rows
            $('#issue_count_table tfoot').empty(); // Remove old footer
        }

        if (type == '1') {
            $('#by_user')
                .empty()
                .append("<option value=''>Select User</option>")
                .show();
            getUserNames();
        } else if (type == '2') {
            // line
            $('#line_name, #loan_category').closest('.choices').show();
            getLineNames();
            getUserLoanCategories(); //to get Loan Category list.
        }
    });

    // 🔹 Reset / Show Button Click
    $('#reset_btn').click(function () {
        let from_date = $('#from_date').val();
        let to_date = $('#to_date').val();
        let selectedType = $('#type').val();
        let selected_user = $('#by_user').val();

        let selectedVal = '1';
        let loanCatVal = '1';

        if (selectedType == '2') {
            selectedVal = $('#line_name').val();
            loanCatVal = $('#loan_category').val();
        }

        if (!from_date || !to_date || !selectedType) {
            swalError('Warning', 'From Date, To Date, and Type are required.');
            return;
        }

        if (selectedType === '1' && !selected_user) {
            swalError('Warning', 'User Type and User are required.');
            return;
        }

        if (selectedType == '2' && (!selectedVal || !loanCatVal)) {
            swalError('Warning', 'Line and Loan Category are required.');
            return;
        }

        requestIssuedReportCount(
            from_date,
            to_date,
            selectedType,
            selected_user,
            selectedVal,
            loanCatVal,
        );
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
            line_name.clearChoices();

            // Populate the existing Choices.js instance
            line_name.setChoices(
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

function getUserLoanCategories() {
    $.ajax({
        url: 'api/customer_status_report_files/getLoanCategories.php',
        type: 'POST',
        dataType: 'json',

        success: function (response) {
            // Clear existing Choices.js options
            loanCategory.clearChoices();

            // Populate loan categories
            loanCategory.setChoices(
                response.map(function (val) {
                    return {
                        value: String(val.id),
                        label: val.loan_category,
                    };
                }),
                'value',
                'label',
                true,
            );
        },

        error: function (xhr, status, error) {
            console.error('Failed to load loan categories:', error);
            console.error(xhr.responseText);
        },
    });
}

function requestIssuedReportCount(
    from_date,
    to_date,
    selectedType,
    user_id,
    selectedVal,
    loanCatVal,
) {
    $.ajax({
        url: 'api/report_files/getLoanIssuedCountReport.php',
        type: 'POST',
        data: {
            from_date,
            to_date,
            selectedType,
            user_id,
            selectedVal,
            loanCatVal,
        },
        dataType: 'json',

        beforeSend: function () {
            showOverlay();
        },
        success: function (res) {
            // Clear old footer before processing new response
            $('#issue_count_table tfoot').empty();

            // Handle empty response
            if (!res.data || res.data.length === 0) {
                if ($.fn.DataTable.isDataTable('#issue_count_table')) {
                    $('#issue_count_table').DataTable().clear().draw();
                }
                return;
            }

            // Destroy existing table if it exists
            if ($.fn.DataTable.isDataTable('#issue_count_table')) {
                $('#issue_count_table').DataTable().destroy();
            }

            // Last row is total
            const totalRow = res.data[res.data.length - 1];
            const tableData = res.data.slice(0, -1);

            const columns = [
                { data: 'sno' },
                {
                    data: 'fullname',
                    title: selectedType == '2' ? 'Sector Name' : 'User Name',
                },
                { data: 'loan_category' },
                { data: 'agent_name' },
                { data: 'new' },
                { data: 'additional' },
                { data: 'renewal' },
                { data: 'existing' },
                { data: 'total_count', render: (d) => `<b>${d}</b>` },
                { data: 'current' },
                { data: 'pending' },
                { data: 'od' },
                { data: 'error' },
                { data: 'legal' },
                { data: 'status_total', render: (d) => `<b>${d}</b>` },
            ];

            const issue_count_table = $('#issue_count_table').DataTable({
                ...getStateSaveConfig('issue_count_table'),
                data: tableData,
                columns: columns,
                dom: 'lBfrtip',
                buttons: [
                    {
                        extend: 'excelHtml5',
                        title: 'Loan Issued Count Report',
                        action: function (e, dt, button, config) {
                            let excelTitle = 'Loan Issued Count Report';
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
                pageLength: 10,
                drawCallback: function () {
                    searchFunction('issue_count_table');
                    paginationFunction('issue_count_table');
                },
            });
            // Column visibility helper
            initColVisFeatures(issue_count_table, 'issue_count_table');

            // Footer totals
            $('#issue_count_table tfoot').html(`
                <tr>
                    <td colspan="4"><b>Total</b></td>
                    <td>${totalRow.new}</td>
                    <td>${totalRow.additional}</td>
                    <td>${totalRow.renewal}</td>
                    <td>${totalRow.existing}</td>
                    <td><b>${totalRow.total_count}</b></td>
                    <td>${totalRow.current}</td>
                    <td>${totalRow.pending}</td>
                    <td>${totalRow.od}</td>
                    <td>${totalRow.error}</td>
                    <td>${totalRow.legal}</td>
                    <td><b>${totalRow.status_total}</b></td>
                </tr>
            `);
        },

        complete: function () {
            hideOverlay();
        },
    });
}
