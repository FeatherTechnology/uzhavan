<!-- Main container start -->
<div class="main-container">
    <!--form start-->
    <form id="principal_report_form" name="principal_report_form" action="" method="post" enctype="multipart/form-data">

        <div class="row gutters" id="principal_interest_card">
            <div class="toggle-container col-12">
                <input type="month" id="from_date" name="from_date" class="toggle-button" value="">
                <input type="button" id="reset_btn" name="reset_btn" class="toggle-button" style="background-color: #333c61; color: white" value="Reload">
            </div>

            <div class="col-xl-12 col-lg-12 col-md-12 col-sm-12 col-12" style="margin-top: 20px;">
                <div class="card">
                    <div class="card-header">Principal / Interest Report</div>
                    <div class="card-body">
                        <div id="principal_interest_div" class="table-divs" style="overflow-x: auto;">
                            <table id="principal_interest_table" class="table custom-table">
                                <thead>
                                    <th>S.No</th>
                                    <th>Line</th>
                                    <th>Branch</th>
                                    <th>Loan ID</th>
                                    <th>Loan Date</th>
                                    <th>Aadhaar Number</th>
                                    <th>Customer ID</th>
                                    <th>Customer Name</th>
                                    <th>Area</th>
                                    <th>Loan Category</th>
                                    <th>Agent</th>
                                    <th>User Type</th>
                                    <th>User</th>
                                    <th>Receipt Date</th>
                                    <th>Due Amount</th>
                                    <th>Principal Amount</th>
                                    <th>Interest Amount</th>
                                    <th>Penalty</th>
                                    <th>Fine</th>
                                    <th>Total Paid</th>
                                </thead>
                                <tbody></tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="14"></td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </form>
</div>