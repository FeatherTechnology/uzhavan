<style>
	#issue_count_table thead th {
		border: 1px solid #ffffff;
	}
</style>

<!-- Main container start -->
<div class="main-container">
	<!--form start-->
	<form name="loan_issued_count_report_form" action="" method="post" enctype="multipart/form-data">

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
					<div class="card-header">Loan Issued Count Report</div>
					<div class="card-body">
						<div id="loan_issued_count_report_table_div" class="table-divs" style="overflow-x: auto;">

							<table id="issue_count_table" class="table custom-table">
								<thead>
									<tr>
										<th rowspan="2">S.No</th>
										<th rowspan="2">User Name</th>
										<th rowspan="2">Loan Category</th>
										<th rowspan="2">Agent Name</th>
										<th colspan="5">Issued</th>
										<th colspan="6">Status</th>

									</tr>
									<tr>
										<th>New</th>
										<th>Additional</th>
										<th>Renewal</th>
										<th>Existing</th>
										<th>Total</th>
										<th>Current</th>
										<th>Pending</th>
										<th>OD</th>
										<th>Error</th>
										<th>Legal</th>
										<th>Status Total</th>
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