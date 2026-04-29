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
 * 1) Fetch ASSIGNMENT HISTORY (admin assigns hospital) from donation_requests
 */
$sql_req = "
SELECT dr.request_id, dr.schedule_date, dr.schedule_time, dr.note, dr.status, dr.sms_status, dr.created_at,
       h.hospital_name, h.hospital_type
FROM donation_requests dr
LEFT JOIN hospitals h ON h.hospital_id = dr.hospital_id
WHERE dr.donor_id = '$donor_id'
ORDER BY dr.schedule_date DESC, dr.request_id DESC
";
$res_req = mysqli_query($con, $sql_req);

/**
 * 2) Fetch DONATION HISTORY (completed/deferred/cancelled) from donation_history (your original)
 */
$sql_hist = "
SELECT dh.history_id, dh.donation_date, dh.donation_time, dh.donation_type, dh.units_ml, dh.status, dh.remarks,
       h.hospital_name
FROM donation_history dh
LEFT JOIN hospitals h ON h.hospital_id = dh.hospital_id
WHERE dh.donor_id = '$donor_id'
ORDER BY dh.donation_date DESC, dh.history_id DESC
";
$res_hist = mysqli_query($con, $sql_hist);
?>

<div class="row">
  <div class="col-lg-11 mx-auto grid-margin stretch-card">
    <div class="card">
      <div class="card-body">


        <!-- ==========================
             ASSIGNMENT / SCHEDULE HISTORY
        =========================== -->

        <!-- ==========================
             DONATION HISTORY (COMPLETED/ETC)
        =========================== -->
        <h5 class="mt-4">Donation History</h5>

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

<?php include 'footer_donor.php'; ?>
