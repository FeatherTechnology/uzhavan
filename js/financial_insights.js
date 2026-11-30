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
                await getNetBenefitDetails('today', '', '', '');
                await ProfitCalculations('today', '', '', '');
                await OpeningOutStandingCalculations('today', '', '', '');
                await ClosingOutStandingCalculations('today', '', '', '');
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
                await getNetBenefitDetails('day', from_date, to_date, '');
                await ProfitCalculations('day', from_date, to_date, '');
                await OpeningOutStandingCalculations(
                    'day',
                    from_date,
                    to_date,
                    '',
                );
                await ClosingOutStandingCalculations(
                    'day',
                    from_date,
                    to_date,
                    '',
                );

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
                await getNetBenefitDetails('month', '', '', for_month);
                await ProfitCalculations('month', '', '', for_month);
                await OpeningOutStandingCalculations(
                    'month',
                    '',
                    '',
                    for_month,
                );
                await ClosingOutStandingCalculations(
                    'month',
                    '',
                    '',
                    for_month,
                );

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

async function ProfitCalculations(type, from_date, to_date, month) {
    try {
        var user_id = $('#by_user').val();
        var args = {};

        if (type == 'today') {
            args = {
                type: 'today',
                user_id: user_id,
            };
        } else if (type == 'day') {
            args = {
                type: 'day',
                from_date: from_date,
                to_date: to_date,
                user_id: user_id,
            };
        } else if (type == 'month') {
            args = {
                type: 'month',
                month: month,
                user_id: user_id,
            };
        }

        // Wait until AJAX request is completed
        const response = await $.post(
            'api/accounts_files/balance_sheet_files/getProfitAmount.php',
            args,
            null,
            'json',
        );

        // Update Profit Table
        $('#profit_table tbody tr:nth-child(2) td:nth-child(2)').text(
            moneyFormatIndia(response['split_interest']),
        );

        // Calculate profit total after updating the table
        getProfitTotal();
    } catch (error) {
        console.error('Profit Calculations Error:', error);
        throw error;
    }
}

async function OpeningOutStandingCalculations(type, from_date, to_date, month) {
    try {
        var user_id = $('#by_user').val();
        var args = {};

        if (type == 'today') {
            args = {
                type: 'today',
                user_id: user_id,
            };
        } else if (type == 'day') {
            args = {
                type: 'day',
                from_date: from_date,
                to_date: to_date,
                user_id: user_id,
            };
        } else if (type == 'month') {
            args = {
                type: 'month',
                month: month,
                user_id: user_id,
            };
        }

        // Wait until AJAX request is completed
        const response = await $.post(
            'api/accounts_files/balance_sheet_files/getOpeningOutstandingAmount.php',
            args,
            null,
            'json',
        );

        // Update Benefit Check Table
        $('#benefit_check_table tbody tr:first td:nth-child(2)').text(
            moneyFormatIndia(response['opening_outstanding']),
        );
    } catch (error) {
        console.error('Opening Outstanding Calculations Error:', error);
        throw error;
    }
}

async function ClosingOutStandingCalculations(type, from_date, to_date, month) {
    try {
        var user_id = $('#by_user').val();
        var args = {};

        if (type == 'today') {
            args = {
                type: 'today',
                user_id: user_id,
            };
        } else if (type == 'day') {
            args = {
                type: 'day',
                from_date: from_date,
                to_date: to_date,
                user_id: user_id,
            };
        } else if (type == 'month') {
            args = {
                type: 'month',
                month: month,
                user_id: user_id,
            };
        }

        // Wait until AJAX request is completed
        const response = await $.post(
            'api/accounts_files/balance_sheet_files/getclosingOutstandingAmount.php',
            args,
            null,
            'json',
        );

        // Update Benefit Check Table
        $('#benefit_check_table tbody tr:nth-child(10) td:nth-child(3)').text(
            moneyFormatIndia(response['closing_outstanding'] || 0),
        );

        // Calculate Benefit Check Total
        getBenefitCheckTotal();
    } catch (error) {
        console.error('Closing Outstanding Calculations Error:', error);
        throw error;
    }
}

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
            };
        } else if (type == 'day') {
            args = {
                type: 'day',
                from_date: from_date,
                to_date: to_date,
                user_id: user_id,
            };
        } else if (type == 'month') {
            args = {
                type: 'month',
                month: month,
                user_id: user_id,
            };
        }

        const response = await $.post(
            'api/accounts_files/balance_sheet_files/bs_opening_bal.php',
            args,
            null,
            'json',
        );

        if (response.length > 0) {
            $('#balance_sheet_table tbody tr:first td:nth-child(2)').text(
                moneyFormatIndia(response[0]['opening_balance']),
            );

            $(
                '#balance_sheet_table tbody tr:nth-child(17) td:nth-child(2)',
            ).text(
                moneyFormatIndia(
                    -(
                        parseFloat(response[0]['previous_uncleared_credit']) ||
                        0
                    ),
                ),
            );

            $(
                '#balance_sheet_table tbody tr:nth-child(17) td:nth-child(3)',
            ).text(
                moneyFormatIndia(
                    -(parseFloat(response[0]['previous_uncleared_debit']) || 0),
                ),
            );

            // Benefit Check

            $(
                '#benefit_check_table tbody tr:nth-child(2) td:nth-child(2)',
            ).text(moneyFormatIndia(response[0]['opening_balance']));

            $(
                '#benefit_check_table tbody tr:nth-child(8) td:nth-child(2)',
            ).text(
                moneyFormatIndia(
                    -(
                        parseFloat(response[0]['previous_uncleared_credit']) ||
                        0
                    ),
                ),
            );

            $(
                '#benefit_check_table tbody tr:nth-child(8) td:nth-child(3)',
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
            };
        } else if (type == 'day') {
            args = {
                type: 'day',
                from_date: from_date,
                to_date: to_date,
                user_id: user_id,
            };
        } else if (type == 'month') {
            args = {
                type: 'month',
                month: month,
                user_id: user_id,
            };
        }

        const response = await $.post(
            'api/accounts_files/balance_sheet_files/balance_sheet_details.php',
            args,
            null,
            'json',
        );

        if (response.length > 0) {
            $(
                '#balance_sheet_table tbody tr:nth-child(3) td:nth-child(2)',
            ).text(moneyFormatIndia(response[0]['due']));

            $(
                '#balance_sheet_table tbody tr:nth-child(4) td:nth-child(2)',
            ).text(moneyFormatIndia(response[0]['waiver']));

            $(
                '#balance_sheet_table tbody tr:nth-child(5) td:nth-child(2)',
            ).text(moneyFormatIndia(response[0]['penalty']));

            $(
                '#balance_sheet_table tbody tr:nth-child(6) td:nth-child(2)',
            ).text(moneyFormatIndia(response[0]['fine']));

            $(
                '#balance_sheet_table tbody tr:nth-child(8) td:nth-child(2)',
            ).text(moneyFormatIndia(response[0]['invcr']));

            $(
                '#balance_sheet_table tbody tr:nth-child(9) td:nth-child(2)',
            ).text(moneyFormatIndia(response[0]['depcr']));

            $(
                '#balance_sheet_table tbody tr:nth-child(10) td:nth-child(2)',
            ).text(moneyFormatIndia(response[0]['elcr']));

            $(
                '#balance_sheet_table tbody tr:nth-child(11) td:nth-child(2)',
            ).text(moneyFormatIndia(response[0]['exccr']));

            $(
                '#balance_sheet_table tbody tr:nth-child(12) td:nth-child(2)',
            ).text(moneyFormatIndia(response[0]['contracr']));

            $(
                '#balance_sheet_table tbody tr:nth-child(13) td:nth-child(2)',
            ).text(moneyFormatIndia(response[0]['oicr']));

            $(
                '#balance_sheet_table tbody tr:nth-child(8) td:nth-child(3)',
            ).text(moneyFormatIndia(response[0]['invdr']));

            $(
                '#balance_sheet_table tbody tr:nth-child(9) td:nth-child(3)',
            ).text(moneyFormatIndia(response[0]['depdr']));

            $(
                '#balance_sheet_table tbody tr:nth-child(10) td:nth-child(3)',
            ).text(moneyFormatIndia(response[0]['eldr']));

            $(
                '#balance_sheet_table tbody tr:nth-child(11) td:nth-child(3)',
            ).text(moneyFormatIndia(response[0]['excdr']));

            $(
                '#balance_sheet_table tbody tr:nth-child(12) td:nth-child(3)',
            ).text(moneyFormatIndia(response[0]['contradr']));

            $(
                '#balance_sheet_table tbody tr:nth-child(15) td:nth-child(3)',
            ).text(moneyFormatIndia(response[0]['advdr']));

            $(
                '#balance_sheet_table tbody tr:nth-child(16) td:nth-child(3)',
            ).text(moneyFormatIndia(response[0]['expdr']));

            $(
                '#balance_sheet_table tbody tr:nth-child(18) td:nth-child(2)',
            ).text(moneyFormatIndia(response[0]['current_uncleared_credit']));

            $(
                '#balance_sheet_table tbody tr:nth-child(18) td:nth-child(3)',
            ).text(
                moneyFormatIndia(response[0]['current_uncleared_debit'] || 0),
            );

            $(
                '#balance_sheet_table tbody tr:nth-child(19) td:nth-child(3)',
            ).text(moneyFormatIndia(response[0]['circular_total_debit'] || 0));

            $(
                '#balance_sheet_table tbody tr:nth-child(20) td:nth-child(3)',
            ).text(moneyFormatIndia(response[0]['circular_total_waiver'] || 0));

            // Benefit Check

            $(
                '#benefit_check_table tbody tr:nth-child(3) td:nth-child(2)',
            ).text(moneyFormatIndia(response[0]['invcr']));

            $(
                '#benefit_check_table tbody tr:nth-child(4) td:nth-child(2)',
            ).text(moneyFormatIndia(response[0]['depcr']));

            $(
                '#benefit_check_table tbody tr:nth-child(5) td:nth-child(2)',
            ).text(moneyFormatIndia(response[0]['elcr']));

            $(
                '#benefit_check_table tbody tr:nth-child(6) td:nth-child(2)',
            ).text(moneyFormatIndia(response[0]['exccr']));

            $(
                '#benefit_check_table tbody tr:nth-child(7) td:nth-child(2)',
            ).text(moneyFormatIndia(response[0]['contracr']));

            $(
                '#benefit_check_table tbody tr:nth-child(3) td:nth-child(3)',
            ).text(moneyFormatIndia(response[0]['invdr']));

            $(
                '#benefit_check_table tbody tr:nth-child(4) td:nth-child(3)',
            ).text(moneyFormatIndia(response[0]['depdr']));

            $(
                '#benefit_check_table tbody tr:nth-child(5) td:nth-child(3)',
            ).text(moneyFormatIndia(response[0]['eldr']));

            $(
                '#benefit_check_table tbody tr:nth-child(6) td:nth-child(3)',
            ).text(moneyFormatIndia(response[0]['excdr']));

            $(
                '#benefit_check_table tbody tr:nth-child(7) td:nth-child(3)',
            ).text(moneyFormatIndia(response[0]['contradr']));

            $(
                '#benefit_check_table tbody tr:nth-child(9) td:nth-child(2)',
            ).text(moneyFormatIndia(response[0]['current_uncleared_credit']));

            $(
                '#benefit_check_table tbody tr:nth-child(9) td:nth-child(3)',
            ).text(
                moneyFormatIndia(response[0]['current_uncleared_debit'] || 0),
            );

            $(
                '#benefit_check_table tbody tr:nth-child(11) td:nth-child(3)',
            ).text(moneyFormatIndia(response[0]['circular_total_debit'] || 0));

            $(
                '#benefit_check_table tbody tr:nth-child(12) td:nth-child(3)',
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
    $('#balance_sheet_table tbody tr')
        .not('tr:nth-child(23)')
        .each(function () {
            var credit = $(this)
                .find('td:nth-child(2)')
                .text()
                .replace(/,/g, ''); // credit amount
            var debit = $(this)
                .find('td:nth-child(3)')
                .text()
                .replace(/,/g, ''); // debit amount
            credit_total += parseFloat(credit) || 0;
            debit_total += parseFloat(debit) || 0;
        });

    let close = credit_total - debit_total;
    debit_total = debit_total + close;
    credit_total = moneyFormatIndia(credit_total.toFixed(2));
    debit_total = moneyFormatIndia(debit_total.toFixed(2));

    $('#balance_sheet_table tbody tr:nth-child(21) td:nth-child(3)').text(
        moneyFormatIndia(close.toFixed(2)),
    );
    $('#benefit_check_table tbody tr:nth-child(13) td:nth-child(3)').text(
        moneyFormatIndia(close.toFixed(2)),
    );

    $('#balance_sheet_table tbody tr:nth-child(23) td:nth-child(2)')
        .text(credit_total)
        .css('font-weight', 'bold');
    $('#balance_sheet_table tbody tr:nth-child(23) td:nth-child(3)')
        .text(debit_total)
        .css('font-weight', 'bold');
}

async function getNetBenefitDetails(type, from_date, to_date, month) {
    try {
        var user_id = $('#by_user').val();
        var args = {};

        if (type == 'today') {
            args = {
                type: 'today',
                user_id: user_id,
            };
        } else if (type == 'day') {
            args = {
                type: 'day',
                from_date: from_date,
                to_date: to_date,
                user_id: user_id,
            };
        } else if (type == 'month') {
            args = {
                type: 'month',
                month: month,
                user_id: user_id,
            };
        }

        // Wait until AJAX request is completed
        const response = await $.post(
            'api/accounts_files/balance_sheet_files/net_benefit_details.php',
            args,
            null,
            'json',
        );

        // Net Benefit Table
        $('#net_benefit_table tbody tr:nth-child(2) td:nth-child(2)').text(
            moneyFormatIndia(response[0]['benefit']),
        );

        $('#net_benefit_table tbody tr:nth-child(3) td:nth-child(2)').text(
            moneyFormatIndia(response[0]['doc_charges']),
        );

        $('#net_benefit_table tbody tr:nth-child(4) td:nth-child(2)').text(
            moneyFormatIndia(response[0]['proc_charges']),
        );

        $('#net_benefit_table tbody tr:nth-child(5) td:nth-child(2)').text(
            moneyFormatIndia(response[0]['penalty']),
        );

        $('#net_benefit_table tbody tr:nth-child(6) td:nth-child(2)').text(
            moneyFormatIndia(response[0]['fine']),
        );

        $('#net_benefit_table tbody tr:nth-child(7) td:nth-child(2)').text(
            moneyFormatIndia(response[0]['oicr']),
        );

        $('#net_benefit_table tbody tr:nth-child(9) td:nth-child(3)').text(
            moneyFormatIndia(response[0]['expdr']),
        );

        // Profit Table
        $('#profit_table tbody tr:nth-child(3) td:nth-child(2)').text(
            moneyFormatIndia(response[0]['doc_charges']),
        );

        $('#profit_table tbody tr:nth-child(4) td:nth-child(2)').text(
            moneyFormatIndia(response[0]['proc_charges']),
        );

        $('#profit_table tbody tr:nth-child(5) td:nth-child(2)').text(
            moneyFormatIndia(response[0]['penalty']),
        );

        $('#profit_table tbody tr:nth-child(6) td:nth-child(2)').text(
            moneyFormatIndia(response[0]['fine']),
        );

        $('#profit_table tbody tr:nth-child(7) td:nth-child(2)').text(
            moneyFormatIndia(response[0]['oicr']),
        );

        $('#profit_table tbody tr:nth-child(9) td:nth-child(3)').text(
            moneyFormatIndia(response[0]['expdr']),
        );

        // Calculate totals after updating the tables
        getNetBenefitTotal();
    } catch (error) {
        console.error('Net Benefit Details Error:', error);
        throw error;
    }
}

function getNetBenefitTotal() {
    let credit_total = 0;
    let debit_total = 0;
    $('#net_benefit_table tbody tr').each(function () {
        let credit = $(this).find('td:nth-child(2)').text().replace(/,/g, ''); // credit amount
        let debit = $(this).find('td:nth-child(3)').text().replace(/,/g, ''); // debit amount
        credit_total += parseInt(credit) || 0;
        debit_total += parseInt(debit) || 0;
    });

    let benefit = credit_total - debit_total;
    credit_total = moneyFormatIndia(credit_total);
    debit_total = moneyFormatIndia(debit_total);
    benefit_total = moneyFormatIndia(benefit);

    $('#net_benefit_table tbody tr:nth-child(11) td:nth-child(2)')
        .text(credit_total)
        .css('font-weight', 'bold');
    $('#net_benefit_table tbody tr:nth-child(11) td:nth-child(3)')
        .text(debit_total)
        .css('font-weight', 'bold');
    $('#net_benefit_table tbody tr:nth-child(12) td:nth-child(2)')
        .text(benefit_total)
        .css('font-weight', 'bold');
}

function getProfitTotal() {
    let credit_total = 0;
    let debit_total = 0;
    $('#profit_table tbody tr').each(function () {
        let credit = $(this).find('td:nth-child(2)').text().replace(/,/g, ''); // credit amount
        let debit = $(this).find('td:nth-child(3)').text().replace(/,/g, ''); // debit amount
        credit_total += parseInt(credit) || 0;
        debit_total += parseInt(debit) || 0;
    });

    let benefit = credit_total - debit_total;
    credit_total = moneyFormatIndia(credit_total);
    debit_total = moneyFormatIndia(debit_total);
    benefit_total = moneyFormatIndia(benefit);

    $('#profit_table tbody tr:nth-child(11) td:nth-child(2)')
        .text(credit_total)
        .css('font-weight', 'bold');
    $('#profit_table tbody tr:nth-child(11) td:nth-child(3)')
        .text(debit_total)
        .css('font-weight', 'bold');
    $('#profit_table tbody tr:nth-child(12) td:nth-child(2)')
        .text(benefit_total)
        .css('font-weight', 'bold');
}

function getBenefitCheckTotal() {
    let credit_total = 0;
    let debit_total = 0;
    $('#benefit_check_table tbody tr').each(function () {
        let credit = $(this).find('td:nth-child(2)').text().replace(/,/g, ''); // credit amount
        let debit = $(this).find('td:nth-child(3)').text().replace(/,/g, ''); // debit amount
        credit_total += parseInt(credit) || 0;
        debit_total += parseInt(debit) || 0;
    });

    let benefit = credit_total - debit_total;
    credit_total = moneyFormatIndia(credit_total);
    debit_total = moneyFormatIndia(debit_total);
    Difference = moneyFormatIndia(benefit);

    $('#benefit_check_table tbody tr:nth-child(15) td:nth-child(2)')
        .text(credit_total)
        .css('font-weight', 'bold');
    $('#benefit_check_table tbody tr:nth-child(15) td:nth-child(3)')
        .text(debit_total)
        .css('font-weight', 'bold');
    $('#benefit_check_table tbody tr:nth-child(16) td:nth-child(2)')
        .text(Difference)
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
    $('#net_benefit_table')
        .find('tbody tr')
        .each(function () {
            $(this).find('td:nth-child(2)').text('');
            $(this).find('td:nth-child(3)').text('');
        });
    $('#benefit_check_table')
        .find('tbody tr')
        .each(function () {
            $(this).find('td:nth-child(2)').text('');
            $(this).find('td:nth-child(3)').text('');
        });
}
