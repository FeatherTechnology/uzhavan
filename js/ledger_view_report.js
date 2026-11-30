$(document).ready(function () {
    // Initialize Choices.js
    const branchChoices = new Choices('#branch_name', {
        removeItemButton: true,
        noChoicesText: 'No branches available',
        placeholder: true,
        placeholderValue: 'Select Branch',
        allowHTML: false,
    });

    const lineChoices = new Choices('#line_name', {
        removeItemButton: true,
        noChoicesText: 'No lines available',
        placeholder: true,
        placeholderValue: 'Select Line',
        allowHTML: false,
    });

    // Initially hide both dropdown containers
    $('#branch_name').closest('.choices').hide();
    $('#line_name').closest('.choices').hide();

    // Handle Branch / Line selection
    $('#type').on('change', function () {
        const type = $(this).val();

        $('#branch_name').closest('.choices').hide();
        $('#line_name').closest('.choices').hide();

        if (type === '1') {
            $('#branch_name').closest('.choices').show();
            getBranchNames();
        } else if (type === '2') {
            $('#line_name').closest('.choices').show();
            getLineNames();
        }

        // Clear previous selections
        branchChoices.removeActiveItems();
        lineChoices.removeActiveItems();

        // Clear previous report
        $('.reportDiv').empty();
    });

    // Search Report
    $('#ledger_view_report_btn').on('click', function () {
        const toDate = $('#to_date').val();
        const ledgerType = $('#ledger_type').val();
        const type = $('#type').val();

        const selectedBranches = branchChoices.getValue(true);
        const selectedLines = lineChoices.getValue(true);

        // Validate required fields
        if (!toDate || !ledgerType || !type) {
            swalError('Warning', 'Please select Date, Type and Loan Category.');

            return false;
        }

        // Validate Branch / Line selection
        if (type === '1' && selectedBranches.length === 0) {
            swalError('Warning', 'Please select at least one Branch.');

            return false;
        }

        if (type === '2' && selectedLines.length === 0) {
            swalError('Warning', 'Please select at least one Line.');

            return false;
        }

        // Determine report URL and table ID
        let url = '';
        let tableId = '';

        if (ledgerType === '1') {
            url = 'api/report_files/get_ledger_view_daily_report.php';
            tableId = 'ledger_view_dailyreport_table';
        } else if (ledgerType === '2') {
            url = 'api/report_files/get_ledger_view_weekly_report.php';
            tableId = 'ledger_view_weeklyreport_table';
        } else if (ledgerType === '3') {
            url = 'api/report_files/get_ledger_view_monthly_report.php';
            tableId = 'ledger_view_monthlyreport_table';
        }

        if (!url) {
            swalError('Warning', 'Invalid loan category.');

            return false;
        }

        // Get Download Access
        getUserAccess(function (downloadAccess) {
            $.ajax({
                type: 'POST',
                url: url,

                data: {
                    toDate: toDate,
                    type: type,
                    branch_name: selectedBranches,
                    line_name: selectedLines,
                },

                beforeSend: function () {
                    $('.reportDiv').html('<p>Loading report...</p>');
                },

                success: function (data) {
                    // Display generated report
                    $('.reportDiv').html(data);

                    // Initialize DataTable after HTML is loaded
                    initializeLedgerDataTable(
                        tableId,
                        downloadAccess,
                        ledgerType,
                    );
                },

                error: function (xhr, status, error) {
                    console.error('Report request failed:', error);
                    console.error(xhr.responseText);

                    $('.reportDiv').empty();

                    swalError(
                        'Error',
                        'Failed to load the report. Please try again.',
                    );
                },
            });
        });
    });

    // Initialize Ledger DataTable
    function initializeLedgerDataTable(tableId, downloadAccess, ledgerType) {
        const tableSelector = '#' + tableId;

        // Check whether table exists
        if (!$(tableSelector).length) {
            return;
        }

        // Destroy existing DataTable if initialized
        if ($.fn.DataTable.isDataTable(tableSelector)) {
            $(tableSelector).DataTable().destroy();
        }

        // Initialize buttons
        let buttons = [];

        // Excel download button
        if (downloadAccess == 1) {
            buttons.push({
                extend: 'excel',

                title:
                    ledgerType === '1'
                        ? 'Ledger View Daily Report'
                        : ledgerType === '2'
                          ? 'Ledger View Weekly Report'
                          : 'Ledger View Monthly Report',
            });
        }

        // Column visibility button
        buttons.push({
            extend: 'colvis',

            collectionLayout: 'fixed four-column',
        });

        // Initialize DataTable
        let table = $(tableSelector).DataTable({
            ...getStateSaveConfig(tableId),

            order: [[0, 'asc']],

            processing: false,
            serverSide: false,

            searching: true,
            paging: true,
            info: true,

            dom: 'lBfrtip',

            buttons: buttons,

            lengthMenu: [
                [10, 25, 50, -1],
                [10, 25, 50, 'All'],
            ],

            pageLength: 10,

            drawCallback: function () {
                searchFunction(tableId);

                paginationFunction(tableId);

                initColVisFeatures(table, tableId);
            },
        });
    }

    // Load Branch Names
    function getBranchNames() {
        $.ajax({
            url: 'api/common_files/getBranchNames.php',

            type: 'POST',

            dataType: 'json',

            success: function (response) {
                branchChoices.clearChoices();

                branchChoices.setChoices(
                    response.map(function (val) {
                        return {
                            value: String(val.id),

                            label: val.branch_name,
                        };
                    }),

                    'value',

                    'label',

                    true,
                );
            },

            error: function (xhr, status, error) {
                console.error('Failed to load branch names:', error);
                console.error(xhr.responseText);

                swalError('Error', 'Failed to load branch names.');
            },
        });
    }

    // Load Line Names
    function getLineNames() {
        $.ajax({
            url: 'api/customer_status_report_files/getAllLineList.php',

            type: 'POST',

            dataType: 'json',

            success: function (response) {
                lineChoices.clearChoices();

                lineChoices.setChoices(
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

                swalError('Error', 'Failed to load line names.');
            },
        });
    }
});
