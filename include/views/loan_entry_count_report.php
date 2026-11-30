<style>
	/* Force borders for grouped headers */
/* Ensure borders are visible */
#loan_entry_count_table {
    border-collapse: collapse !important;
}

#loan_entry_count_table thead th {
    border: 1px solid #ffffff;
}

/* ===== GROUP HEADER BORDER ===== */
#loan_entry_count_table thead th.group-border {
    border-right: 1px solid #ffffff !important;
}
</style>

<!-- Main container start -->
<div class="main-container">
	<!--form start-->
	<form name="loan_entry_count_report_form" action="" method="post" enctype="multipart/form-data">

		<div class="row gutters">

			<div class="toggle-container col-12 reports_filter_card">
				<input type="date" id='from_date' name='from_date' class="toggle-button" value=''>
				<input type="date" id='to_date' name='to_date' class="toggle-button" value=''>

				<select class="toggle-button" name='type' id='type'>
					<option value=''>Select Type</option>
					<option value='1'>User</option>
					<option value='2'>Line</option>
				</select>

				<select class="toggle-button hidefield" id='by_user' name='by_user'>
					<option value=''>Select User</option>
				</select>

				<select class="form-control hidefield" id="line_name" name="line_name" multiple>
					<option value="">Select Line</option>
				</select> &nbsp;&nbsp;

				<select class="form-control hidefield" id="loan_category" name="loan_category" multiple>
					<option value="">Select Loan Category</option>
				</select>

				<input type="button" id='reset_btn' name='reset_btn' class="toggle-button" style="background-color: #333c61;color:white" value='Search'>
			</div>

			<div class="col-xl-12 col-lg-12 col-md-12 col-sm-12 col-12" style="margin-top: 20px;">
				<div class="card">
					<div class="card-header">Loan Entry Count Report</div>
					<div class="card-body">
						<div id="loan_entry_count_report_table_div" class="table-divs" style="overflow-x: auto;">
							<table id="loan_entry_count_table" class="table custom-table" style="width:100%">
								<thead>
									<!-- GROUP HEADER -->
									<tr>
										<th rowspan="2">S.No</th>
										<th rowspan="2">User Name</th>
										<th rowspan="2">Loan Category</th>
										<th colspan="5" class="group-border">Previous In Process</th>
										<th colspan="5" class="group-border">Loan Entry</th>
										<th colspan="5" class="group-border">Cancel</th>
										<th colspan="5" class="group-border">Revoke</th>
										<th colspan="5" class="group-border">In Process</th>
										<th colspan="5" class="group-border">Issued</th>
										<th colspan="6" class="group-border">Status</th>
									</tr>

									<!-- SUB HEADERS -->
									<tr>
										<!-- Previous In Process -->
										<th>New</th>
										<th>Renewal</th>
										<th>Additional</th>
                                        <th>Existing</th>
										<th>Total</th>
                                        
										<!-- loan_entry -->
										<th>New</th>
										<th>Renewal</th>
										<th>Additional</th>
                                        <th>Existing</th>
										<th>Total</th>

										<!-- Cancel -->
										<th>New</th>
										<th>Renewal</th>
										<th>Additional</th>
                                        <th>Existing</th>
										<th>Total</th>

										<!-- Revoke -->
										<th>New</th>
										<th>Renewal</th>
										<th>Additional</th>
                                        <th>Existing</th>
										<th>Total</th>

										<!-- Process -->
										<th>New</th>
										<th>Renewal</th>
										<th>Additional</th>
                                        <th>Existing</th>
										<th>Total</th>

										<!-- Issued -->
										<th>New</th>
										<th>Renewal</th>
										<th>Additional</th>
                                        <th>Existing</th>
										<th>Total</th>

										<!-- Status -->
										<th>Current</th>
										<th>Pending</th>
										<th>OD</th>
										<th>Error</th>
										<th>Legal</th>
										<th>Total</th>
									</tr>
								</thead>

								<tbody></tbody>
								<tfoot></tfoot>
							</table>
						</div>
					</div>
				</div>
			</div>

		</div>

	</form>
</div>