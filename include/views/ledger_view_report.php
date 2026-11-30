<style>
    .choices__inner {
        margin-top: 0px !important;
    }

    .choices__input {
        width: 200px !important;
    }

    .hidefield {
        display: none;
    }

    .reports_filter_card .choices {
        margin-bottom: 0px !important;
    }

    .reports_filter_card .choices__input {
        width: 200px !important;
    }
</style>

<div class="row gutters">
    <div class="col-12">
        <div class="toggle-container col-12 reports_filter_card">
            <input type="date" id='to_date' name='to_date' class="toggle-button" value=''>
            <select class="toggle-button" name='type' id='type'>
                <option value=''>Select Type</option>
                <option value='1'>Branch</option>
                <option value='2'>Line</option>
            </select>

            <select class="form-control hidefield" id="branch_name" name="branch_name" multiple>
                <option value="">Select Branch Name</option>
            </select>

            <select class="form-control hidefield" id="line_name" name="line_name" multiple>
                <option value="">Select Line Name</option>
            </select>

            <select class="toggle-button" name='ledger_type' id='ledger_type'>
                <option value=''>Select Loan Category</option>
                <option value='1'>Daily</option>
                <option value='2'>Weekly</option>
                <option value='3'>Monthly</option>
            </select>
            <input type="button" id='ledger_view_report_btn' name='ledger_view_report_btn' class="toggle-button" style="background-color: #333c61;color:white" value='Search'>
        </div> <br />
        <!-- Balance report Start -->
        <div class="card">
            <div class="card-body overflow-x-cls">
                <div class="col-12 reportDiv">

                </div>
            </div>
        </div>
        <!--Balance report End-->
    </div>
</div>