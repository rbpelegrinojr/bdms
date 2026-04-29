<?php
include 'header.php'; // db + layout, uses $con

// ======================
// HANDLE UPDATE STATUS + CREATE DONATION HISTORY (COMPLETED)
// ======================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_request_status'])) {

    $request_id = intval($_POST['request_id']);
    $status     = isset($_POST['status']) ? trim($_POST['status']) : '';

    $donation_type = isset($_POST['donation_type']) ? trim($_POST['donation_type']) : 'Whole Blood';
    $units_ml      = isset($_POST['units_ml']) ? intval($_POST['units_ml']) : 0;
    $remarks       = isset($_POST['remarks']) ? trim($_POST['remarks']) : '';

    if ($request_id > 0 && $status != '') {

        $rq = mysqli_query($con, "
            SELECT donor_id, hospital_id, schedule_date, schedule_time
            FROM donation_requests
            WHERE request_id = '$request_id'
            LIMIT 1
        ");

        if ($rq && mysqli_num_rows($rq) > 0) {
            $r = mysqli_fetch_assoc($rq);

            $donor_id    = (int)$r['donor_id'];
            $hospital_id = (int)$r['hospital_id'];

            $donation_date = $r['schedule_date'];
            $donation_time = $r['schedule_time'];

            $status_esc        = mysqli_real_escape_string($con, $status);
            $donation_type_esc = mysqli_real_escape_string($con, $donation_type);
            $remarks_esc       = mysqli_real_escape_string($con, $remarks);

            $upd = "
                UPDATE donation_requests
                SET status = '$status_esc',
                    donation_type = '$donation_type_esc',
                    units_ml = ".($units_ml > 0 ? $units_ml : "NULL").",
                    remarks = '$remarks_esc',
                    updated_at = NOW()
                WHERE request_id = '$request_id'
            ";
            mysqli_query($con, $upd);

            if ($status === 'Completed') {

                $chk = mysqli_query($con, "SELECT history_id FROM donation_history WHERE request_id='$request_id' LIMIT 1");
                if (!$chk || mysqli_num_rows($chk) == 0) {

                    $ins = "
                        INSERT INTO donation_history
                        (donor_id, request_id, hospital_id, donation_date, donation_time, donation_type, units_ml, status, remarks, created_at)
                        VALUES
                        ('$donor_id', '$request_id', '$hospital_id',
                         '$donation_date', ".(!empty($donation_time) ? "'$donation_time'" : "NULL").",
                         '$donation_type_esc', ".($units_ml > 0 ? $units_ml : "NULL").",
                         'Completed', '$remarks_esc', NOW())
                    ";
                    mysqli_query($con, $ins);
                }

                mysqli_query($con, "
                    UPDATE donors
                    SET last_donation_date='".mysqli_real_escape_string($con, $donation_date)."'
                    WHERE donor_id='$donor_id'
                ");
            }

            echo "<script>alert('Request updated successfully!'); window.location='donation_requests_view.php';</script>";
            exit;

        } else {
            echo "<script>alert('Request not found.');</script>";
        }

    } else {
        echo "<script>alert('Invalid request data.');</script>";
    }
}

// ======================
// FILTER VALUES
// ======================
$filter_hospital_id = isset($_GET['hospital_id']) ? (int)$_GET['hospital_id'] : 0;
$filter_rhu_id      = isset($_GET['rhu_id']) ? (int)$_GET['rhu_id'] : 0;
$filter_month       = isset($_GET['month']) ? (int)$_GET['month'] : 0;
$filter_week        = isset($_GET['week']) ? (int)$_GET['week'] : 0;
$filter_year        = isset($_GET['year']) ? (int)$_GET['year'] : 0;
$filter_status      = isset($_GET['status_filter']) ? trim($_GET['status_filter']) : '';

// ======================
// LOAD FILTER OPTIONS
// ======================
$hospital_list = array();
$hospital_q = mysqli_query($con, "SELECT hospital_id, hospital_name FROM hospitals ORDER BY hospital_name ASC");
if ($hospital_q) {
    while ($h = mysqli_fetch_assoc($hospital_q)) {
        $hospital_list[] = $h;
    }
}

$rhu_list = array();
$rhu_q = mysqli_query($con, "SELECT rhu_id, center_name FROM rhu_users WHERE status='Approved' ORDER BY center_name ASC");
if ($rhu_q) {
    while ($r = mysqli_fetch_assoc($rhu_q)) {
        $rhu_list[] = $r;
    }
}

$year_list = array();
$year_q = mysqli_query($con, "
    SELECT DISTINCT YEAR(schedule_date) AS yr
    FROM donation_requests
    WHERE schedule_date IS NOT NULL AND schedule_date <> ''
    ORDER BY yr DESC
");
if ($year_q) {
    while ($y = mysqli_fetch_assoc($year_q)) {
        if (!empty($y['yr'])) {
            $year_list[] = (int)$y['yr'];
        }
    }
}

// ======================
// BUILD FILTERED QUERY
// ======================
$where = array();
$where[] = "1=1";

if ($filter_hospital_id > 0) {
    $where[] = "dr.hospital_id = '".mysqli_real_escape_string($con, $filter_hospital_id)."'";
}

if ($filter_rhu_id > 0) {
    $where[] = "d.rhu_id = '".mysqli_real_escape_string($con, $filter_rhu_id)."'";
}

if ($filter_month > 0) {
    $where[] = "MONTH(dr.schedule_date) = '".mysqli_real_escape_string($con, $filter_month)."'";
}

if ($filter_week > 0) {
    $where[] = "WEEK(dr.schedule_date, 1) = '".mysqli_real_escape_string($con, $filter_week)."'";
}

if ($filter_year > 0) {
    $where[] = "YEAR(dr.schedule_date) = '".mysqli_real_escape_string($con, $filter_year)."'";
}

if ($filter_status != '') {
    $where[] = "dr.status = '".mysqli_real_escape_string($con, $filter_status)."'";
}

// ======================
// FETCH DONATION REQUESTS
// ======================
$sql = "
    SELECT 
        dr.request_id,
        dr.donor_id,
        dr.hospital_id,
        dr.schedule_date,
        dr.schedule_time,
        dr.note,
        dr.donation_type,
        dr.units_ml,
        dr.remarks,
        dr.status,
        dr.sms_status,
        dr.created_at,
        dr.updated_at,

        d.fname, d.mname, d.lname, d.suffix, d.blood_type, d.rhu_id,

        r.center_name AS rhu_name,

        h.hospital_name, h.hospital_type, h.address AS hosp_address, 
        h.city AS hosp_city, h.province AS hosp_province
    FROM donation_requests dr
    LEFT JOIN donors d ON dr.donor_id = d.donor_id
    LEFT JOIN rhu_users r ON d.rhu_id = r.rhu_id
    LEFT JOIN hospitals h ON dr.hospital_id = h.hospital_id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY dr.created_at DESC
";

$req_res = mysqli_query($con, $sql);
?>

<div class="col-lg-12 grid-margin stretch-card">
  <div class="card">
    <div class="card-body">
      <h4 class="card-title">Donation Requests</h4>
      <p class="card-description">
        List of all assigned donation schedules for donors and hospitals.
      </p>

      <!-- FILTER FORM -->
      <form method="GET" class="row mb-4">
        <div class="col-md-3 mb-3">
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
          <label>RHU</label>
          <select name="rhu_id" class="form-control">
            <option value="0">All RHUs</option>
            <?php foreach ($rhu_list as $rhu): ?>
              <option value="<?php echo (int)$rhu['rhu_id']; ?>" <?php if ($filter_rhu_id == $rhu['rhu_id']) echo 'selected'; ?>>
                <?php echo htmlspecialchars($rhu['center_name']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-2 mb-3">
          <label>Status</label>
          <select name="status_filter" class="form-control">
            <option value="">All Status</option>
            <option value="Assigned" <?php if ($filter_status == 'Assigned') echo 'selected'; ?>>Assigned</option>
            <option value="Completed" <?php if ($filter_status == 'Completed') echo 'selected'; ?>>Completed</option>
            <option value="Deferred" <?php if ($filter_status == 'Deferred') echo 'selected'; ?>>Deferred</option>
            <option value="Cancelled" <?php if ($filter_status == 'Cancelled') echo 'selected'; ?>>Cancelled</option>
          </select>
        </div>

        <div class="col-md-2 mb-3">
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

        <div class="col-md-2 mb-3">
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
          <button type="submit" class="btn btn-primary">Apply Filter</button>
          <a href="donation_requests_view.php" class="btn btn-secondary">Reset</a>
        </div>
      </form>

      <div class="table-responsive">
        <table class="table table-hover table-bordered">
          <thead class="text-center">
            <tr>
              <th>#</th>
              <th>Donor Name</th>
              <th>Blood Type</th>
              <th>RHU</th>
              <th>Hospital</th>
              <th>Schedule Date</th>
              <th>Schedule Time</th>
              <th>Status</th>
              <th>SMS Status</th>
              <th>Created At</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php
            if ($req_res && mysqli_num_rows($req_res) > 0) {
                while ($row = mysqli_fetch_assoc($req_res)) {
                    $request_id = $row['request_id'];

                    $donor_name = trim(
                        (isset($row['fname']) ? $row['fname'] : '') . ' ' .
                        (isset($row['mname']) ? $row['mname'] : '') . ' ' .
                        (isset($row['lname']) ? $row['lname'] : '') . ' ' .
                        (isset($row['suffix']) ? $row['suffix'] : '')
                    );
                    if ($donor_name == '') {
                        $donor_name = 'Unknown Donor';
                    }

                    $hospital_name = isset($row['hospital_name']) ? $row['hospital_name'] : 'Unknown Hospital';
                    $rhu_name = isset($row['rhu_name']) && $row['rhu_name'] != '' ? $row['rhu_name'] : 'N/A';

                    $h_full_addr = isset($row['hosp_address']) ? $row['hosp_address'] : '';
                    if (!empty($row['hosp_city'])) {
                        $h_full_addr .= ($h_full_addr != '' ? ', ' : '') . $row['hosp_city'];
                    }
                    if (!empty($row['hosp_province'])) {
                        $h_full_addr .= ($h_full_addr != '' ? ', ' : '') . $row['hosp_province'];
                    }

                    $blood_type    = isset($row['blood_type']) ? $row['blood_type'] : 'N/A';
                    $schedule_date = $row['schedule_date'];
                    $schedule_time = $row['schedule_time'];
                    $status        = $row['status'];
                    $sms_status    = $row['sms_status'];
                    $created_at    = $row['created_at'];
            ?>
              <tr class="text-center">
                <td><?php echo htmlspecialchars($request_id); ?></td>
                <td><?php echo htmlspecialchars($donor_name); ?></td>
                <td><?php echo htmlspecialchars($blood_type); ?></td>
                <td><?php echo htmlspecialchars($rhu_name); ?></td>
                <td><?php echo htmlspecialchars($hospital_name); ?></td>
                <td><?php echo htmlspecialchars($schedule_date); ?></td>
                <td><?php echo htmlspecialchars($schedule_time); ?></td>
                <td>
                  <?php if ($status == 'Assigned') { ?>
                    <span class="badge badge-primary"><?php echo htmlspecialchars($status); ?></span>
                  <?php } elseif ($status == 'Completed') { ?>
                    <span class="badge badge-success"><?php echo htmlspecialchars($status); ?></span>
                  <?php } elseif ($status == 'Cancelled') { ?>
                    <span class="badge badge-danger"><?php echo htmlspecialchars($status); ?></span>
                  <?php } elseif ($status == 'Deferred') { ?>
                    <span class="badge badge-warning"><?php echo htmlspecialchars($status); ?></span>
                  <?php } else { ?>
                    <span class="badge badge-secondary"><?php echo htmlspecialchars($status); ?></span>
                  <?php } ?>
                </td>
                <td>
                  <?php if ($sms_status == 'Sent') { ?>
                    <span class="badge badge-success">Sent</span>
                  <?php } elseif ($sms_status == 'Failed') { ?>
                    <span class="badge badge-danger">Failed</span>
                  <?php } elseif ($sms_status == 'Not Sent') { ?>
                    <span class="badge badge-warning">Not Sent</span>
                  <?php } else { ?>
                    <span class="badge badge-secondary"><?php echo htmlspecialchars($sms_status); ?></span>
                  <?php } ?>
                </td>
                <td><?php echo htmlspecialchars($created_at); ?></td>
                <td>
                  <button type="button" 
                          class="btn btn-sm btn-primary open-modal" 
                          data-target="reqModal<?php echo $request_id; ?>">
                    View
                  </button>
                </td>
              </tr>

              <div id="reqModal<?php echo $request_id; ?>" class="custom-modal">
                <div class="custom-modal-content">
                  <span class="close" data-target="reqModal<?php echo $request_id; ?>">&times;</span>
                  <h5>Donation Request #<?php echo htmlspecialchars($request_id); ?></h5>
                  <hr>

                  <h6>Donor Information</h6>
                  <p><strong>Name:</strong> <?php echo htmlspecialchars($donor_name); ?></p>
                  <p><strong>Blood Type:</strong> <?php echo htmlspecialchars($blood_type); ?></p>
                  <p><strong>RHU:</strong> <?php echo htmlspecialchars($rhu_name); ?></p>

                  <hr>
                  <h6>Hospital Information</h6>
                  <p><strong>Hospital:</strong> <?php echo htmlspecialchars($hospital_name); ?></p>
                  <p><strong>Type:</strong> <?php echo htmlspecialchars(isset($row['hospital_type']) ? $row['hospital_type'] : 'N/A'); ?></p>
                  <p><strong>Address:</strong> <?php echo htmlspecialchars($h_full_addr != '' ? $h_full_addr : 'N/A'); ?></p>

                  <hr>
                  <h6>Schedule</h6>
                  <p><strong>Date:</strong> <?php echo htmlspecialchars($schedule_date); ?></p>
                  <p><strong>Time:</strong> <?php echo htmlspecialchars($schedule_time != '' ? $schedule_time : 'N/A'); ?></p>

                  <hr>
                  <h6>Request Details</h6>
                  <p><strong>Status:</strong> <?php echo htmlspecialchars($status); ?></p>
                  <p><strong>SMS Status:</strong> <?php echo htmlspecialchars($sms_status); ?></p>
                  <p><strong>Note:</strong><br>
                    <?php echo nl2br(htmlspecialchars($row['note'] != '' ? $row['note'] : 'No additional note.')); ?>
                  </p>

                  <hr>
                  <h6>System Info</h6>
                  <p><strong>Created At:</strong> <?php echo htmlspecialchars($created_at); ?></p>
                  <p><strong>Updated At:</strong> <?php echo htmlspecialchars($row['updated_at']); ?></p>

                  <hr>
                  <h6>Admin Actions</h6>

                  <form method="POST" action="">
                    <input type="hidden" name="update_request_status" value="1">
                    <input type="hidden" name="request_id" value="<?php echo (int)$request_id; ?>">

                    <div class="form-group">
                      <label>Status</label>
                      <select name="status" class="form-control" required>
                        <option value="Assigned"  <?php if($status=='Assigned') echo 'selected'; ?>>Assigned</option>
                        <option value="Completed" <?php if($status=='Completed') echo 'selected'; ?>>Completed</option>
                        <option value="Deferred"  <?php if($status=='Deferred') echo 'selected'; ?>>Deferred</option>
                        <option value="Cancelled" <?php if($status=='Cancelled') echo 'selected'; ?>>Cancelled</option>
                      </select>
                    </div>

                    <div class="form-group">
                      <label>Donation Type</label>
                      <select name="donation_type" class="form-control">
                        <?php $dt = !empty($row['donation_type']) ? $row['donation_type'] : 'Whole Blood'; ?>
                        <option value="Whole Blood" <?php if($dt=='Whole Blood') echo 'selected'; ?>>Whole Blood</option>
                        <option value="Platelets"   <?php if($dt=='Platelets') echo 'selected'; ?>>Platelets</option>
                        <option value="Plasma"      <?php if($dt=='Plasma') echo 'selected'; ?>>Plasma</option>
                      </select>
                    </div>

                    <div class="form-group">
                      <label>Units (mL)</label>
                      <input type="number" name="units_ml" class="form-control"
                             value="<?php echo !empty($row['units_ml']) ? (int)$row['units_ml'] : ''; ?>"
                             placeholder="e.g. 450">
                    </div>

                    <div class="form-group">
                      <label>Remarks</label>
                      <textarea name="remarks" class="form-control" rows="3"
                        placeholder="Remarks for completed/deferred/cancelled"><?php
                          echo !empty($row['remarks']) ? htmlspecialchars($row['remarks']) : '';
                        ?></textarea>
                    </div>

                    <div class="text-right">
                      <button type="submit" class="btn btn-success">Save Update</button>
                    </div>
                  </form>

                </div>
              </div>

            <?php
                }
            } else {
            ?>
              <tr>
                <td colspan="11" class="text-center">No donation requests found.</td>
              </tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<style>
.custom-modal {
  display: none;
  position: fixed;
  z-index: 1000;
  left: 0;
  top: 0;
  width: 100%;
  height: 100%;
  overflow: auto;
  background: rgba(0,0,0,0.6);
}

.custom-modal-content {
  background: #fff;
  margin: 5% auto;
  padding: 20px;
  border-radius: 8px;
  width: 70%;
  max-width: 800px;
  box-shadow: 0 5px 15px rgba(0,0,0,0.3);
}

.custom-modal .close {
  float: right;
  font-size: 24px;
  cursor: pointer;
}
</style>

<script>
document.addEventListener("DOMContentLoaded", function() {
  var openButtons = document.querySelectorAll(".open-modal");
  for (var i = 0; i < openButtons.length; i++) {
    openButtons[i].addEventListener("click", function() {
      var target = this.getAttribute("data-target");
      var modal = document.getElementById(target);
      if (modal) {
        modal.style.display = "block";
      }
    });
  }

  var closeButtons = document.querySelectorAll(".custom-modal .close");
  for (var j = 0; j < closeButtons.length; j++) {
    closeButtons[j].addEventListener("click", function(e) {
      e.preventDefault();
      var target = this.getAttribute("data-target");
      var modal = document.getElementById(target);
      if (modal) {
        modal.style.display = "none";
      }
    });
  }

  window.addEventListener("click", function(e) {
    if (e.target.classList && e.target.classList.contains("custom-modal")) {
      e.target.style.display = "none";
    }
  });
});
</script>

<?php include 'footer.php'; ?>