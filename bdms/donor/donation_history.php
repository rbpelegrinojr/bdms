<?php
include 'header_donor.php';

/**
 * Get donor_id for this logged-in donor_user
 */
$donor_id = 0;
$q = mysqli_query($con, "SELECT donor_id FROM donor_users WHERE donor_user_id='".mysqli_real_escape_string($con,$donor_user_id)."' LIMIT 1");
if ($q && mysqli_num_rows($q) > 0) {
    $row = mysqli_fetch_assoc($q);
    $donor_id = (int)$row['donor_id'];
}

if ($donor_id <= 0) {
    echo '<div class="alert alert-danger">Donor profile is not linked to this account.</div>';
    include 'footer_donor.php';
    exit;
}

/**
 * Get donor name
 */
$donor_name = '';

$q_name = mysqli_query($con,"
    SELECT fname, mname, lname, suffix
    FROM donors
    WHERE donor_id='$donor_id'
    LIMIT 1
");

if($q_name && mysqli_num_rows($q_name)>0){
    $n = mysqli_fetch_assoc($q_name);
    $donor_name = trim($n['fname'].' '.$n['mname'].' '.$n['lname'].' '.$n['suffix']);
}

/**
 * FILTER VALUES
 */
$filter_hospital_id = isset($_GET['hospital_id']) ? (int)$_GET['hospital_id'] : 0;
$filter_month       = isset($_GET['month']) ? (int)$_GET['month'] : 0;
$filter_week        = isset($_GET['week']) ? (int)$_GET['week'] : 0;
$filter_year        = isset($_GET['year']) ? (int)$_GET['year'] : 0;

/**
 * LOAD HOSPITAL FILTER OPTIONS
 */
$hospital_list = array();
$q_hospitals = mysqli_query($con, "SELECT hospital_id, hospital_name FROM hospitals ORDER BY hospital_name ASC");
if ($q_hospitals) {
    while ($h = mysqli_fetch_assoc($q_hospitals)) {
        $hospital_list[] = $h;
    }
}

/**
 * LOAD YEAR OPTIONS FROM DONATION HISTORY
 */
$year_list = array();
$q_years = mysqli_query($con, "
    SELECT DISTINCT YEAR(donation_date) AS yr
    FROM donation_history
    WHERE donor_id = '$donor_id'
      AND donation_date IS NOT NULL
    ORDER BY yr DESC
");
if ($q_years) {
    while ($y = mysqli_fetch_assoc($q_years)) {
        if (!empty($y['yr'])) {
            $year_list[] = (int)$y['yr'];
        }
    }
}

/**
 * BUILD FILTERED QUERY
 */
$where = array();
$where[] = "dh.donor_id = '$donor_id'";

if ($filter_hospital_id > 0) {
    $where[] = "dh.hospital_id = '".mysqli_real_escape_string($con, $filter_hospital_id)."'";
}

if ($filter_month > 0) {
    $where[] = "MONTH(dh.donation_date) = '".mysqli_real_escape_string($con, $filter_month)."'";
}

if ($filter_week > 0) {
    $where[] = "WEEK(dh.donation_date, 1) = '".mysqli_real_escape_string($con, $filter_week)."'";
}

if ($filter_year > 0) {
    $where[] = "YEAR(dh.donation_date) = '".mysqli_real_escape_string($con, $filter_year)."'";
}

/**
 * FETCH DONATION HISTORY
 */
$sql_hist = "
SELECT dh.history_id, dh.donation_date, dh.donation_time, dh.donation_type, dh.units_ml, dh.status, dh.remarks,
       h.hospital_name
FROM donation_history dh
LEFT JOIN hospitals h ON h.hospital_id = dh.hospital_id
WHERE " . implode(' AND ', $where) . "
ORDER BY dh.donation_date DESC, dh.history_id DESC
";
$res_hist = mysqli_query($con, $sql_hist);
?>

<link rel="stylesheet" href="https://printjs-4de6.kxcdn.com/print.min.css">
<script src="https://printjs-4de6.kxcdn.com/print.min.js"></script>

<style>
.print-header{
  display:none;
  text-align:center;
  margin-bottom:20px;
}

.print-header h2{
  margin:0;
  font-weight:bold;
}

.print-header h4{
  margin:5px 0;
}

.print-header p{
  margin:0;
  font-size:13px;
}
</style>

<div class="row">
  <div class="col-lg-11 mx-auto grid-margin stretch-card">
    <div class="card">
      <div class="card-body">

        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
          <h5 class="mb-2 mb-md-0">Donation History</h5>

          <button class="btn btn-primary" onclick="printDonationHistory()">
            Print Donation History
          </button>
        </div>

        <!-- FILTER FORM -->
        <form method="GET" class="row mb-4">
          <div class="col-md-4 mb-3">
            <label>Hospital</label>
            <select name="hospital_id" class="form-control">
              <option value="0">All Hospitals</option>
              <?php foreach ($hospital_list as $hospital): ?>
                <option value="<?php echo (int)$hospital['hospital_id']; ?>" <?php if ($filter_hospital_id == $hospital['hospital_id']) echo 'selected'; ?>>
                  <?php echo htmlspecialchars($hospital['hospital_name']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-md-3 mb-3">
            <label>Month</label>
            <select name="month" class="form-control">
              <option value="0">All Months</option>
              <?php
              $months = array(
                1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
                5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
                9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
              );
              foreach ($months as $num => $label):
              ?>
                <option value="<?php echo $num; ?>" <?php if ($filter_month == $num) echo 'selected'; ?>>
                  <?php echo $label; ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-md-2 mb-3">
            <label>Week</label>
            <select name="week" class="form-control">
              <option value="0">All Weeks</option>
              <?php for ($w = 1; $w <= 53; $w++): ?>
                <option value="<?php echo $w; ?>" <?php if ($filter_week == $w) echo 'selected'; ?>>
                  Week <?php echo $w; ?>
                </option>
              <?php endfor; ?>
            </select>
          </div>

          <div class="col-md-3 mb-3">
            <label>Year</label>
            <select name="year" class="form-control">
              <option value="0">All Years</option>
              <?php foreach ($year_list as $yr): ?>
                <option value="<?php echo (int)$yr; ?>" <?php if ($filter_year == $yr) echo 'selected'; ?>>
                  <?php echo (int)$yr; ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-md-12 d-flex gap-2">
            <button type="submit" class="btn btn-success">Apply Filter</button>
            <a href="donation_history.php" class="btn btn-secondary">Reset</a>
          </div>
        </form>

        <div id="printDonationHistory">

          <div class="print-header">
            <h2>Blood Donor Management System</h2>
            <h4>Donation History</h4>
            <p><strong>Donor:</strong> <?php echo htmlspecialchars($donor_name); ?></p>
            <p><strong>Date Printed:</strong> <?php echo date('F d, Y h:i A'); ?></p>
            <hr>
          </div>

          <div class="table-responsive">
            <table class="table table-bordered table-striped">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Date</th>
                  <th>Time</th>
                  <th>Hospital</th>
                  <th>Type</th>
                  <th>Units (mL)</th>
                  <th>Status</th>
                  <th>Remarks</th>
                </tr>
              </thead>

              <tbody>
                <?php if ($res_hist && mysqli_num_rows($res_hist) > 0): ?>
                  <?php $j=1; while($h = mysqli_fetch_assoc($res_hist)): ?>
                    <tr>
                      <td><?php echo $j++; ?></td>
                      <td><?php echo htmlspecialchars($h['donation_date']); ?></td>
                      <td><?php echo !empty($h['donation_time']) ? htmlspecialchars($h['donation_time']) : '-'; ?></td>
                      <td><?php echo !empty($h['hospital_name']) ? htmlspecialchars($h['hospital_name']) : '—'; ?></td>
                      <td><?php echo htmlspecialchars($h['donation_type']); ?></td>
                      <td><?php echo !empty($h['units_ml']) ? (int)$h['units_ml'] : '-'; ?></td>
                      <td>
                        <?php
                        $st = $h['status'];
                        if ($st == 'Completed') echo '<span class="badge badge-success">Completed</span>';
                        elseif ($st == 'Deferred') echo '<span class="badge badge-warning">Deferred</span>';
                        else echo '<span class="badge badge-danger">Cancelled</span>';
                        ?>
                      </td>
                      <td><?php echo !empty($h['remarks']) ? htmlspecialchars($h['remarks']) : '-'; ?></td>
                    </tr>
                  <?php endwhile; ?>
                <?php else: ?>
                  <tr>
                    <td colspan="8" class="text-center">No donation history found.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>

        </div>

      </div>
    </div>
  </div>
</div>

<script>
function printDonationHistory(){
  document.querySelector('.print-header').style.display='block';

  printJS({
    printable:'printDonationHistory',
    type:'html',
    targetStyles:['*'],
    documentTitle:'Blood Donor Management System - Donation History'
  });

  setTimeout(function(){
    document.querySelector('.print-header').style.display='none';
  }, 1000);
}
</script>

<?php include 'footer_donor.php'; ?>