$(document).ready(function () {
    //Collection Report Table
    $('#reset_btn').click(function () {
        principalInterestReportTable();
    });
});

function principalInterestReportTable() {
    // Destroy existing DataTable safely
    if ($.fn.DataTable.isDataTable('#principal_interest_table')) {
        $('#principal_interest_table').DataTable().destroy();
    }

    var principal_interest_table = $('#principal_interest_table').DataTable({
        ...getStateSaveConfig('principal_interest_table'),

        order: [[0, 'desc']],
        processing: true,
        serverSide: true,
        infoCallback: customDataTableInfo,
        serverMethod: 'post',

        ajax: {
            url: 'api/report_files/get_principal_interest_report.php',
            type: 'POST',

            beforeSend: function () {
                showOverlay();
            },

            data: function (data) {
                var search = $('input[type=search]').val();

                data.search = search;
                data.from_date = $('#from_date').val();
            },

            complete: function () {
                hideOverlay();
            },
        },

        dom: 'lBfrtip',

        buttons: [
            {
                extend: 'excelHtml5',
                title: 'Loan Issued Count Report',
                action: function (e, dt, button, config) {
                    let excelTitle = 'Loan Issued Count Report';
                    excelExportAction(e, dt, button, config, excelTitle);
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

        footerCallback: function (row, data, start, end, display) {
            var api = this.api();

            var intVal = function (i) {
                return typeof i === 'string'
                    ? i.replace(/[\$,]/g, '') * 1
                    : typeof i === 'number'
                      ? i
                      : 0;
            };

            var columnsToSum = [14, 15, 16, 17, 18, 19];

            columnsToSum.forEach(function (colIndex) {
                var total = api
                    .column(colIndex)
                    .data()
                    .reduce(function (a, b) {
                        return intVal(a) + intVal(b);
                    }, 0);

                $(api.column(colIndex).footer()).html(
                    `<b>${total.toLocaleString()}</b>`,
                );
            });
        },

        drawCallback: function () {
            searchFunction('principal_interest_table');
            paginationFunction('principal_interest_table');
        },
    });

    initColVisFeatures(principal_interest_table, 'principal_interest_table');
}
