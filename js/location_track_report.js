$(document).ready(function () {
    getUserNames();

    $('#from_date').change(function () {
        const fromDate = $(this).val();
        const toDate = $('#to_date').val();
        $('#to_date').attr('min', fromDate);

        // Check if from_date is greater than to_date
        if (toDate && fromDate > toDate) {
            $('#to_date').val(''); // Clear the invalid value
        }
    });

    $('#reset_btn').click(function () {
        const fromDate = $('#from_date').val();
        const toDate = $('#to_date').val();

        if (fromDate !== '' && toDate !== '' && $('#by_user').val() !== '') {
            locationTrackReportTable();
        } else {
            Swal.fire({
                icon: 'warning',
                title: 'Warning',
                text: 'All fields are required to generate the report.',
                confirmButtonColor: '#333c61',
            });
        }
    });
});

function locationTrackReportTable() {
    let selected_user = $('#by_user').val();

    $('#location_track_report_table').DataTable().destroy();
    // Declare table variable to store the DataTable instance
    var location_track_report_table = $(
        '#location_track_report_table',
    ).DataTable({
        ...getStateSaveConfig('location_track_report_table'),
        order: [[0, 'asc']],
        processing: true,
        serverSide: true,
        infoCallback: customDataTableInfo,
        serverMethod: 'post',
        ajax: {
            url: 'api/report_files/getLocationTrackReport.php',
            beforeSend: function () {
                showOverlay();
            },

            complete: function () {
                hideOverlay();
            },
            data: function (data) {
                var search = $('input[type=search]').val();
                data.search = search;
                data.user_id = selected_user;
                data.from_date = $('#from_date').val();
                data.to_date = $('#to_date').val();
            },
        },
        dom: 'lBfrtip',
        buttons: [
            {
                extend: 'excelHtml5',
                title: 'Location Track Report',
                action: function (e, dt, button, config) {
                    let excelTitle = 'Location Track Report';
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

            // Remove formatting to get integer data for summation
            var intVal = function (i) {
                return typeof i === 'string'
                    ? i.replace(/[\$,]/g, '') * 1
                    : typeof i === 'number'
                      ? i
                      : 0;
            };
        },
        drawCallback: function () {
            searchFunction('location_track_report_table');
            paginationFunction('location_track_report_table');
        },
    });

    // Pass the table variable to the initColVisFeatures function
    initColVisFeatures(
        location_track_report_table,
        'location_track_report_table',
    );
}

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
