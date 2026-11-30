<div class="text-right" style="margin-right: 25px;">
	<button class="btn btn-primary" id='close_btn' style="display: none;">&times;&nbsp;&nbsp;Cancel</button>
</div><br><br>
<!-- Page header end -->

<!-- Main container start -->
<div class="main-container">
	<!--form start-->
	<form id="loan_track" name="loan_track" method="post" enctype="multipart/form-data">

		<!-- Row start -->
		<div class="row gutters">

			<div class="col-md-12" id='search_card'>
				<div class="card">
					<div class="card-header">
						<div class="card-title">Search Customer</div>
					</div>
					<div class="card-body">
						<div class="row">
							<div class="col-xl-4 col-lg-4 col-md-4 col-sm-4 col-12">
								<div class="form-group">
									<label for="aadhar_number">Aadhaar Number</label>
									<input type="text" class="form-control" id="aadhar_number" name="aadhar_number" placeholder="Enter Aadhaar Number" maxlength="14">
								</div>
							</div>
							<div class="col-xl-4 col-lg-4 col-md-4 col-sm-4 col-12">
								<div class="form-group">
									<label for="autogen_cus_id">Customer ID</label>
									<input type="number" class="form-control" id="autogen_cus_id" name="autogen_cus_id" placeholder="Enter Customer ID">
								</div>
							</div>
							<div class="col-xl-4 col-lg-4 col-md-4 col-sm-4 col-12">
								<div class="form-group">
									<label for="cus_name">Customer Name</label>
									<input type="text" class="form-control" id="cus_name" name="cus_name" placeholder="Enter Customer Name">
								</div>
							</div>
							<div class="col-xl-4 col-lg-4 col-md-4 col-sm-4 col-12">
								<div class="form-group">
									<label for="mobile">Mobile Number</label>
									<input type="text" class="form-control" id="mobile" name="mobile" placeholder="Enter Mobile Number">
								</div>
							</div>
							<div class="col-xl-4 col-lg-4 col-md-4 col-sm-4 col-12">
								<div class="form-group">
									<label for="loan_id">Loan ID</label>
									<input type="text" class="form-control" id="loan_id" name="loan_id" placeholder="Enter Loan ID">
								</div>
							</div>
							<div class="col-xl-4 col-lg-4 col-md-4 col-sm-4 col-12" style="text-align:center">
								<div class="form-group">
									<button class="" id='search_cus' name='search_cus' style="float: left;" onclick="event.preventDefault();">Search&nbsp;<i class="fa fa-search"></i></button>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>

			<!-- Customer List Start -->
			<div class="col-xl-12 col-lg-12 col-md-12 col-sm-12 col-12" id='customer_list_card'>
				<div class="card">
					<div class="card-header">
						<div class="card-title">Customer List</div>
					</div>
					<div class="card-body">
						<div class="row ">
							<div class="col-md-12 ">
								<div class="row">
									<div class="col-xl-12 col-lg-12 col-md-12 col-sm-12 col-12">
										<div class="form-group table-responsive" id='customer_list'>
											<table class="table custom-table" id="custListTable">
												<thead>
													<tr>
														<th>S.No</th>
														<th>Aadhaar Number</th>
														<th>Customer ID</th>
														<th>Customer Name</th>
														<th>Area</th>
														<th>Branch</th>
														<th>Line</th>
														<th>Mobile 1</th>
														<th>Mobile 2</th>
														<th>Action</th>
													</tr>
												</thead>
												<tbody>
													<tr>
														<td colspan='12'>No Records available</td>
													</tr>
												</tbody>
											</table>
										</div>
									</div>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
			<!-- Customer List END -->

			<!-- Loan List Start -->
			<div class="col-xl-12 col-lg-12 col-md-12 col-sm-12 col-12 loanlist_card" style="display: none;">
			    <div class="card">
			        <div class="card-header">
			            <div class="card-title">Loan List</div>
			        </div>
			        <div class="card-body">
			            <div class="row">
			                <div class="col-md-12">
			                    <div class="form-group" id="loanListTableDiv">
			                        <table class="table table-bordered" id="loan_list_table">
			                            <thead>
			                                <tr>
			                                    <th width="10%">S.No</th>
			                                    <th>Date</th>
			                                    <th>Loan ID</th>
			                                    <th>Loan Category</th>
			                                    <th>Loan Amount</th>
			                                    <th>Charts</th>
			                                    <th>Track Loan</th>
			                                </tr>
			                            </thead>
			                            <tbody></tbody>
			                        </table>
			                    </div>
			                </div>
			            </div>
			        </div>
			    </div>
			</div>
			<!-- Loan List End -->
			<!-- Loan Track Start -->
			<div class="col-xl-12 col-lg-12 col-md-12 col-sm-12 col-12 loanlist_card" style="display: none;">
				<div class="card">
					<div class="card-header">
						<div class="card-title" id="loan_track_title">Loan Track</div>
					</div>
					<div class="card-body">
						<div class="row ">
							<!--Fields -->
							<div class="col-md-12 ">
								<div class="row">
									<div class="col-xl-12 col-lg-12 col-md-12 col-sm-12 col-12">
										<div class="form-group" id='loanTrackDiv'>
											<table class="table table-bordered">
												<thead>
													<th width="10%">S.No</th>
													<th>Loan Stage</th>
													<th>Date</th>
													<th>User Type</th>
													<th>User Name</th>
													<th>Branch</th>
													<th>Details</th>
												</thead>
											</table>
										</div>
									</div>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
			<!-- Loan Track End -->
		</div>
	</form>
	<!-- Form End -->
</div>

<div id="printcollection" style="display: none"></div>

<!---------------------------------------------------------------------- Due Chart Modal Start --------------------------------------------------------------------->

<div class="modal fade bd-example-modal-lg" id="due_chart_model" tabindex="-1" role="dialog" aria-labelledby="myLargeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg " role="document" style="max-width: 70% !important">
        <div class="modal-content" style="background-color: white">
            <div class="modal-header">
                <h5 class="modal-title" id="dueChartTitle">Due Chart</h5>
                <button type="button" class="close" data-dismiss="modal" onclick="closeChartsModal()" tabindex="1" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="container-fluid" id="due_chart_table_div">
                    <table class="table custom-table">
                        <thead>
                            <th>Due No.</th>
                            <th>Due Month</th>
                            <th>Month</th>
                            <th>Due Amount</th>
                            <th>Pending</th>
                            <th>Payable</th>
                            <th>Collection Date</th>
                            <th>Collection Amount</th>
                            <th>Balance Amount</th>
                            <th>Pre Closure</th>
                            <th>Role</th>
                            <th>User ID</th>
                            <th>Collection Method</th>
                            <th>Action</th>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>

            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" data-dismiss="modal" onclick="closeChartsModal()" tabindex="4">Close</button>
            </div>
        </div>
    </div>
</div>

<!---------------------------------------------------------------------- Due Chart Modal END ----------------------------------------------------------------------->

<!----------------------------------------------------------------------- Penalty Chart Modal Start ----------------------------------------------------------------->

<div class="modal fade" id="penalty_model" tabindex="-1" role="dialog" aria-labelledby="exampleModalCenterTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg " role="document">
        <div class="modal-content" style="background-color: white">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLongTitle">Penalty Chart</h5>
                <button type="button" class="close" data-dismiss="modal" onclick="closeChartsModal()" tabindex="1" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="container-fluid" id="penalty_chart_table_div">
                    <div class="row">
                        <table class="table custom-table">
                            <thead>
                                <th>S No.</th>
                                <th>Penalty Date</th>
                                <th>Penalty</th>
                                <th>Paid Date</th>
                                <th>Paid Amount</th>
                                <th>Balance Amount</th>
                                <th>Waiver Amount</th>
                            </thead>
                        </table>
                    </div>
                </div>

            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" data-dismiss="modal" onclick="closeChartsModal()" tabindex="4">Close</button>
            </div>
        </div>
    </div>
</div>

<!---------------------------------------------------------------------- Penalty Chart Modal END ---------------------------------------------------------------------->

<!---------------------------------------------------------------------- Fine Chart Modal Start ----------------------------------------------------------------------->

<div class="modal fade" id="fine_model" tabindex="-1" role="dialog" aria-labelledby="exampleModalCenterTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg " role="document">
        <div class="modal-content" style="background-color: white">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLongTitle">Fine Chart</h5>
                <button type="button" class="close" data-dismiss="modal" onclick="closeChartsModal()" tabindex="1" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" style="overflow-x: auto;">
                <div class="container-fluid" id="fine_chart_table_div">
                    <div class="row">
                        <table class="table custom-table">
                            <thead>
                                <th>S No.</th>
                                <th>Date</th>
                                <th>Fine</th>
                                <th>Purpose</th>
                                <th>Paid Date</th>
                                <th>Paid Amount</th>
                                <th>Balance Amount</th>
                                <th>Waiver Amount</th>
                            </thead>
                        </table>
                    </div>
                </div>

            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" data-dismiss="modal" onclick="closeChartsModal()" tabindex="4">Close</button>
            </div>
        </div>
    </div>
</div>

<!----------------------------------------------------------------------- Fine Chart Modal END ------------------------------------------------------------------------>

<!--------------------------------------------------------------------- Commitment Chart Modal Start ------------------------------------------------------------------>

<div class="modal fade" id="commitment_model" tabindex="-1" role="dialog" aria-labelledby="exampleModalCenterTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg " role="document">
        <div class="modal-content" style="background-color: white">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLongTitle">Commitment Chart</h5>
                <button type="button" class="close" data-dismiss="modal" tabindex="1" aria-label="Close" onclick="closeChartsModal()">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body overflow-x-cls">
                <table class="table custom-table" id="commitment_chart_table">
                    <thead>
                        <th>S No.</th>
                        <th>Date</th>
                        <th>Follow Type</th>
                        <th>Followup Status </th>
                        <th>Person Type</th>
                        <th>Person Name</th>
                        <th>Relationship</th>
                        <th>Remark</th>
                        <th>Commitment Date</th>
                        <th>User Type</th>
                        <th>User Name</th>
                        <th>Hint</th>
                        <th>Communication Status</th>
                    </thead>
                </table>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" data-dismiss="modal" onclick="closeChartsModal()" tabindex="4">Close</button>
            </div>
        </div>
    </div>
</div>

<!--------------------------------------------------------------------- Commitment Chart Modal end ------------------------------------------------------------------>

<!------------------------------------------------------------------ Stage Details Modal Start ----------------------------------------------------------------------->

<!-- Modal for Details based on stages - just view table   -->
<div class="modal fade" id="stageDetails" tabindex="-1" role="dialog" aria-labelledby="exampleModalCenterTitle" aria-hidden="true">
	<div class="modal-dialog modal-lg " role="document">
		<div class="modal-content" style="background-color: white">
			<div class="modal-header">
				<h5 class="modal-title" id="exampleModalLongTitle">Stage Details</h5>
				<button type="button" class="close" data-dismiss="modal" tabindex="1" aria-label="Close">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<div class="modal-body">
				<div class="container-fluid">

					<div id='stageDetailsDiv'></div>
				</div>
			</div>
			<div class="modal-footer">
				<button class="btn btn-secondary" data-dismiss="modal" tabindex="2">Close</button>
			</div>
		</div>
	</div>
</div>

<!--------------------------------------------------------------------- Stage Details Modal END ----------------------------------------------------------------------->

<style>
    .dropdown {
        position: relative;
        display: inline-block;
    }

    .dropdown-content {
        color: #000 !important;
        background-color: #fff;
        min-width: 180px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        border-radius: 5px;
        z-index: 9999;
    }

    .dropdown-content a {
        display: block;
        padding: 10px 15px;
        color: #333 !important;
        text-decoration: none;
        cursor: pointer;
        white-space: nowrap;
    }

    .dropdown-content a span {
        color: #333 !important;
    }

    .dropdown-content a:hover {
        background-color: #f1f1f1;
        color: #000 !important;
    }

    .img-show {
        height: 150px;
        width: 150px;
        border-radius: 50%;
        object-fit: cover;
        background-color: white;
    }
</style>
