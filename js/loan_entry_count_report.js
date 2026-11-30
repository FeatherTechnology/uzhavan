const line_name = new Choices('#line_name', {
    removeItemButton: true,
    noChoicesText: 'Select Line',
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

        if ($.fn.DataTable.isDataTable('#loan_entry_count_table')) {
            $('#loan_entry_count_table').DataTable().clear().destroy();

            $('#loan_entry_count_table tbody').empty(); // Remove old rows
            $('#loan_entry_count_table tfoot').empty(); // Remove old footer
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
            swalError('Warning', 'User are required.');
            return;
        }

        if (selectedType == '2' && (!selectedVal || !loanCatVal)) {
            swalError('Warning', 'Line and Loan Category are required.');
            return;
        }

        loanEntryToIssuedReportCount(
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

function loanEntryToIssuedReportCount(
    from_date,
    to_date,
    selectedType,
    user_id,
    selectedVal,
    loanCatVal,
) {
    $.ajax({
        url: 'api/report_files/get_loan_entry_count_report.php',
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
            let title = 'User Name';

            if (selectedType == '2') {
                title = 'Line Name';
            }

            // Clear old footer before processing new response
            $('#loan_entry_count_table tfoot').empty();

            // Handle empty response
            if (!res.data || res.data.length === 0) {
                if ($.fn.DataTable.isDataTable('#loan_entry_count_table')) {
                    $('#loan_entry_count_table').DataTable().clear().draw();
                }
                return;
            }

            const totalRow = res.data[res.data.length - 1];
            const tableData = res.data.slice(0, -1);

            // Destroy existing table once
            if ($.fn.DataTable.isDataTable('#loan_entry_count_table')) {
                $('#loan_entry_count_table').DataTable().destroy();
            }

            const columns = [
                /* BASIC */
                { data: 'sno' },
                {
                    data: 'fullname',
                    title: title,
                },

                { data: 'loan_category' },
                /* PREVIOUS IN PROCESS */
                { data: 'previous.new' },
                { data: 'previous.renewal' },
                { data: 'previous.additional' },
                { data: 'previous.existing' },
                { data: 'previous.total', render: (d) => `<b>${d}</b>` },

                /* LOAN ENTRY */
                { data: 'loan_entry.new' },
                { data: 'loan_entry.renewal' },
                { data: 'loan_entry.additional' },
                { data: 'loan_entry.existing' },
                { data: 'loan_entry.total', render: (d) => `<b>${d}</b>` },

                /* CANCEL */
                { data: 'cancel.new' },
                { data: 'cancel.renewal' },
                { data: 'cancel.additional' },
                { data: 'cancel.existing' },
                { data: 'cancel.total', render: (d) => `<b>${d}</b>` },

                /* REVOKE */
                { data: 'revoke.new' },
                { data: 'revoke.renewal' },
                { data: 'revoke.additional' },
                { data: 'revoke.existing' },
                { data: 'revoke.total', render: (d) => `<b>${d}</b>` },

                /* PROCESS */
                { data: 'process.new' },
                { data: 'process.renewal' },
                { data: 'process.additional' },
                { data: 'process.existing' },
                { data: 'process.total', render: (d) => `<b>${d}</b>` },

                /* ISSUED */
                { data: 'issued.new' },
                { data: 'issued.renewal' },
                { data: 'issued.additional' },
                { data: 'issued.existing' },
                { data: 'issued.total', render: (d) => `<b>${d}</b>` },
                /* STATUS */
                { data: 'status.current' },
                { data: 'status.pending' },
                { data: 'status.od' },
                { data: 'status.error' },
                { data: 'status.legal' },
                { data: 'status.total', render: (d) => `<b>${d}</b>` },
            ];

            const loan_entry_count_table = $(
                '#loan_entry_count_table',
            ).DataTable({
                ...getStateSaveConfig('loan_entry_count_table'),
                data: tableData,
                columns: columns,
                dom: 'lBfrtip',
                buttons: [
                    {
                        extend: 'excelHtml5',
                        title: 'Loan Entry Count Report',
                        action: function (e, dt, button, config) {
                            let excelTitle = 'Loan Entry Count Report';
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
                    searchFunction('loan_entry_count_table');
                    paginationFunction('loan_entry_count_table');
                },
            });

            // Column visibility helper
            initColVisFeatures(
                loan_entry_count_table,
                'loan_entry_count_table',
            );

            // Footer totals
            $('#loan_entry_count_table tfoot').html(`
                <tr>
                    <td colspan="3"><b>Total</b></td>
                    <td>${totalRow.previous.new}</td>
                    <td>${totalRow.previous.renewal}</td>
                    <td>${totalRow.previous.additional}</td>
                    <td>${totalRow.previous.existing}</td>
                    <td><b>${totalRow.previous.total}</b></td>

                    <td>${totalRow.loan_entry.new}</td>
                    <td>${totalRow.loan_entry.renewal}</td>
                    <td>${totalRow.loan_entry.additional}</td>
                    <td>${totalRow.loan_entry.existing}</td>
                    <td><b>${totalRow.loan_entry.total}</b></td>

                    <td>${totalRow.cancel.new}</td>
                    <td>${totalRow.cancel.renewal}</td>
                    <td>${totalRow.cancel.additional}</td>
                    <td>${totalRow.cancel.existing}</td>
                    <td><b>${totalRow.cancel.total}</b></td>

                    <td>${totalRow.revoke.new}</td>
                    <td>${totalRow.revoke.renewal}</td>
                    <td>${totalRow.revoke.additional}</td>
                    <td>${totalRow.revoke.existing}</td>
                    <td><b>${totalRow.revoke.total}</b></td>

                    <td>${totalRow.process.new}</td>
                    <td>${totalRow.process.renewal}</td>
                    <td>${totalRow.process.additional}</td>
                    <td>${totalRow.process.existing}</td>
                    <td><b>${totalRow.process.total}</b></td>

                    <td>${totalRow.issued.new}</td>
                    <td>${totalRow.issued.renewal}</td>
                    <td>${totalRow.issued.additional}</td>
                    <td>${totalRow.issued.existing}</td>
                    <td><b>${totalRow.issued.total}</b></td>

                    <td>${totalRow.status.current}</td>
                    <td>${totalRow.status.pending}</td>
                    <td>${totalRow.status.od}</td>
                    <td>${totalRow.status.error}</td>
                    <td>${totalRow.status.legal}</td>
                    <td><b>${totalRow.status.total}</b></td>
                </tr>
            `);
        },

        complete: function () {
            hideOverlay();
        },
    });
}
