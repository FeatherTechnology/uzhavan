$(document).ready(function () {
    $('#from_date').change(function () {
        let from_date = $('#from_date').val();
        let to_date = $('#to_date').val();
        if (from_date > to_date) {
            $('#to_date').val('');
        }
        $('#to_date').attr('min', from_date);
    });

    const toggleButtons = $('.toggle-button');
    toggleButtons.removeClass('active'); //initially make all buttons unchecked

    $('.toggle-button').on('click', async function () {
        toggleButtons.removeClass('active');
        $(this).addClass('active');

        let chosenOpt = $(this).val();

        // Today Button Click
        if (chosenOpt == 'Today') {
            clearAllContents();

            try {
                await getOpeningBal('today', '', '', '');
                await getBalSheetDetails('today', '', '', '');
            } catch (error) {
                console.error('Benefit Check Error:', error);
                swalError(
                    'Something went wrong while loading Benefit Check!',
                    'error',
                );
            }
        }
    });

    // Daywise Submit
    $('#submitDaywise').click(async function (event) {
        let from_date = $('#from_date').val();
        let to_date = $('#to_date').val();

        if (from_date != '' && to_date != '') {
            clearAllContents();

            try {
                await getOpeningBal('day', from_date, to_date, '');
                await getBalSheetDetails('day', from_date, to_date, '');

                // Close modal after all functions completed
                $('.close').trigger('click');
            } catch (error) {
                console.error('Daywise Benefit Check Error:', error);
                swalError(
                    'Something went wrong while loading Benefit Check!',
                    'error',
                );
            }
        } else {
            swalError('Please Fill Dates!', 'error');
            event.preventDefault();
        }
    });

    // Monthwise Submit
    $('#submitMonthwise').click(async function (event) {
        let for_month = $('#for_month').val();

        if (for_month != '') {
            clearAllContents();

            try {
                await getOpeningBal('month', '', '', for_month);
                await getBalSheetDetails('month', '', '', for_month);

                // Close modal after all functions completed
                $('.close').trigger('click');
            } catch (error) {
                console.error('Monthwise Benefit Check Error:', error);
                swalError(
                    'Something went wrong while loading Benefit Check!',
                    'error',
                );
            }
        } else {
            swalError('Please Choose Month!', 'error');
            event.preventDefault();
        }
    });
}); ////// Document END.

$(function () {
    getUserNames();
});

function getUserNames() {
    //get user name only who has access of cash tally
    $.post(
        'api/accounts_files/accounts/user_list.php',
        function (response) {
            $('#by_user').empty();
            $('#by_user').append("<option value=''>Select User</option>");
            $.each(response, function (index, val) {
                $('#by_user').append(
                    "<option value='" +
                        val['id'] +
                        "'>" +
                        val['name'] +
                        '</option> ',
                );
            });
        },
        'json',
    );
}

async function getOpeningBal(type, from_date, to_date, month) {
    try {
        var user_id = $('#by_user').val();

        let args;

        if (type == 'today') {
            args = {
                type: 'today',
                user_id: user_id,
                screen_name: 'balance_sheet',
            };
        } else if (type == 'day') {
            args = {
                type: 'day',
                from_date: from_date,
                to_date: to_date,
                user_id: user_id,
                screen_name: 'balance_sheet',
            };
        } else if (type == 'month') {
            args = {
                type: 'month',
                month: month,
                user_id: user_id,
                screen_name: 'balance_sheet',
            };
        }

        const response = await $.post(
            'api/accounts_files/balance_sheet_files/bs_opening_bal.php',
            args,
            null,
            'json',
        );

        if (response.length > 0) {
            // Opening Balance - Row 1
            $(
                '#balance_sheet_table tbody tr:nth-child(1) td:nth-child(2)',
            ).text(moneyFormatIndia(response[0]['opening_balance']));

            // Previous Uncleared - Row 14
            $(
                '#balance_sheet_table tbody tr:nth-child(14) td:nth-child(2)',
            ).text(
                moneyFormatIndia(
                    -(
                        parseFloat(response[0]['previous_uncleared_credit']) ||
                        0
                    ),
                ),
            );

            $(
                '#balance_sheet_table tbody tr:nth-child(14) td:nth-child(3)',
            ).text(
                moneyFormatIndia(
                    -(parseFloat(response[0]['previous_uncleared_debit']) || 0),
                ),
            );
        }
    } catch (error) {
        console.error('Opening Balance Error:', error);
        throw error;
    }
}

async function getBalSheetDetails(type, from_date, to_date, month) {
    try {
        var user_id = $('#by_user').val();

        let args;

        if (type == 'today') {
            args = {
                type: 'today',
                user_id: user_id,
                screen_name: 'balance_sheet',
            };
        } else if (type == 'day') {
            args = {
                type: 'day',
                from_date: from_date,
                to_date: to_date,
                user_id: user_id,
                screen_name: 'balance_sheet',
            };
        } else if (type == 'month') {
            args = {
                type: 'month',
                month: month,
                user_id: user_id,
                screen_name: 'balance_sheet',
            };
        }

        const response = await $.post(
            'api/accounts_files/balance_sheet_files/balance_sheet_details.php',
            args,
            null,
            'json',
        );

        if (response.length > 0) {
            // Due Collection - Row 2
            $(
                '#balance_sheet_table tbody tr:nth-child(2) td:nth-child(2)',
            ).text(moneyFormatIndia(response[0]['due']));

            // Waiver - Row 3
            $(
                '#balance_sheet_table tbody tr:nth-child(3) td:nth-child(2)',
            ).text(moneyFormatIndia(response[0]['waiver']));

            // Penalty Charges - Row 4
            $(
                '#balance_sheet_table tbody tr:nth-child(4) td:nth-child(2)',
            ).text(moneyFormatIndia(response[0]['penalty']));

            // Fine - Row 5
            $(
                '#balance_sheet_table tbody tr:nth-child(5) td:nth-child(2)',
            ).text(moneyFormatIndia(response[0]['fine']));

            // Investment - Row 6
            $(
                '#balance_sheet_table tbody tr:nth-child(6) td:nth-child(2)',
            ).text(moneyFormatIndia(response[0]['invcr']));

            // Deposit - Row 7
            $(
                '#balance_sheet_table tbody tr:nth-child(7) td:nth-child(2)',
            ).text(moneyFormatIndia(response[0]['depcr']));

            // EL - Row 8
            $(
                '#balance_sheet_table tbody tr:nth-child(8) td:nth-child(2)',
            ).text(moneyFormatIndia(response[0]['elcr']));

            // Exchange - Row 9
            $(
                '#balance_sheet_table tbody tr:nth-child(9) td:nth-child(2)',
            ).text(moneyFormatIndia(response[0]['exccr']));

            // Contra - Row 10
            $(
                '#balance_sheet_table tbody tr:nth-child(10) td:nth-child(2)',
            ).text(moneyFormatIndia(response[0]['contracr']));

            // Other Income - Row 11
            $(
                '#balance_sheet_table tbody tr:nth-child(11) td:nth-child(2)',
            ).text(moneyFormatIndia(response[0]['oicr']));

            // Investment Debit - Row 6
            $(
                '#balance_sheet_table tbody tr:nth-child(6) td:nth-child(3)',
            ).text(moneyFormatIndia(response[0]['invdr']));

            // Deposit Debit - Row 7
            $(
                '#balance_sheet_table tbody tr:nth-child(7) td:nth-child(3)',
            ).text(moneyFormatIndia(response[0]['depdr']));

            // EL Debit - Row 8
            $(
                '#balance_sheet_table tbody tr:nth-child(8) td:nth-child(3)',
            ).text(moneyFormatIndia(response[0]['eldr']));

            // Exchange Debit - Row 9
            $(
                '#balance_sheet_table tbody tr:nth-child(9) td:nth-child(3)',
            ).text(moneyFormatIndia(response[0]['excdr']));

            // Contra Debit - Row 10
            $(
                '#balance_sheet_table tbody tr:nth-child(10) td:nth-child(3)',
            ).text(moneyFormatIndia(response[0]['contradr']));

            // Total Loan Amount - Row 12
            $(
                '#balance_sheet_table tbody tr:nth-child(12) td:nth-child(3)',
            ).text(moneyFormatIndia(response[0]['advdr']));

            // Total Expenses - Row 13
            $(
                '#balance_sheet_table tbody tr:nth-child(13) td:nth-child(3)',
            ).text(moneyFormatIndia(response[0]['expdr']));

            // Current Uncleared - Row 15
            $(
                '#balance_sheet_table tbody tr:nth-child(15) td:nth-child(2)',
            ).text(moneyFormatIndia(response[0]['current_uncleared_credit']));

            $(
                '#balance_sheet_table tbody tr:nth-child(15) td:nth-child(3)',
            ).text(
                moneyFormatIndia(response[0]['current_uncleared_debit'] || 0),
            );

            // Circular Collection - Row 16
            $(
                '#balance_sheet_table tbody tr:nth-child(16) td:nth-child(3)',
            ).text(moneyFormatIndia(response[0]['circular_total_debit'] || 0));

            // Circular Waiver - Row 17
            $(
                '#balance_sheet_table tbody tr:nth-child(17) td:nth-child(3)',
            ).text(moneyFormatIndia(response[0]['circular_total_waiver'] || 0));
        }

        // Calculate Balance Sheet Total
        getBalSheetTotal();
    } catch (error) {
        console.error('Balance Sheet Details Error:', error);

        throw error;
    }
}

function getBalSheetTotal() {
    var credit_total = 0;
    var debit_total = 0;

    // Exclude Total row (Row 19)
    $('#balance_sheet_table tbody tr')
        .not(':nth-child(19)')
        .each(function () {
            var credit = $(this)
                .find('td:nth-child(2)')
                .text()
                .replace(/,/g, '');

            var debit = $(this)
                .find('td:nth-child(3)')
                .text()
                .replace(/,/g, '');

            credit_total += parseFloat(credit) || 0;
            debit_total += parseFloat(debit) || 0;
        });

    // Closing Balance - Row 18
    var close = credit_total - debit_total;

    debit_total += close;

    $('#balance_sheet_table tbody tr:nth-child(18) td:nth-child(3)').text(
        moneyFormatIndia(close.toFixed(2)),
    );

    // Total - Row 19
    $('#balance_sheet_table tbody tr:nth-child(19) td:nth-child(2)')
        .text(moneyFormatIndia(credit_total.toFixed(2)))
        .css('font-weight', 'bold');

    $('#balance_sheet_table tbody tr:nth-child(19) td:nth-child(3)')
        .text(moneyFormatIndia(debit_total.toFixed(2)))
        .css('font-weight', 'bold');

    // Differnce - Row 20
    var credit =
        parseFloat(
            $('#balance_sheet_table tbody tr:nth-child(19) td:nth-child(2)')
                .text()
                .replace(/,/g, ''),
        ) || 0;

    var debit =
        parseFloat(
            $('#balance_sheet_table tbody tr:nth-child(19) td:nth-child(3)')
                .text()
                .replace(/,/g, ''),
        ) || 0;

    var difference = credit - debit;

    // Display difference in Row 20
    $('#balance_sheet_table tbody tr:nth-child(20) td:nth-child(2)')
        .text(moneyFormatIndia(difference.toFixed(0)))
        .css('font-weight', 'bold');
}

// to clear all contents
function clearAllContents() {
    $('#balance_sheet_table')
        .find('tbody tr')
        .each(function () {
            $(this).find('td:nth-child(2)').text('');
            $(this).find('td:nth-child(3)').text('');
        });
}
