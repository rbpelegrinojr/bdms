<?php
include 'header.php'; // db + layout, uses $con

// ======================
// SMS FUNCTION (same style as your working OTP)
// ======================
if (!function_exists('sendSMS')) {
    function sendSMS($apiKey, $number, $message, &$error_msg = '') {
        $sms_api = "https://rrksystems.capsupont.com";

        $data = http_build_query(array(
            'api_key' => $apiKey,
            'num'     => $number,
            'msg'     => $message
        ));

        $opts = array(
            'http' => array(
                'method'  => 'POST',
                'header'  => "Content-Type: application/x-www-form-urlencoded\r\n",
                'content' => $data,
                'timeout' => 10
            )
        );

        $context  = stream_context_create($opts);
        $response = @file_get_contents($sms_api, false, $context);

        // HTTP status (if available)
        $http_status = isset($http_response_header[0]) ? $http_response_header[0] : '';

        if ($response === FALSE) {
            $error_msg = 'HTTP error: ' . $http_status;
            return false;
        }

        return true; // success
    }
}

// ✅ Your actual API key
$SMS_API_KEY = 'Baho_ka_buli';

// ======================
// HANDLE ASSIGN HOSPITAL FORM SUBMIT
// ======================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_hospital'])) {

    $donor_id      = intval($_POST['donor_id']);
    $hospital_id   = intval($_POST['hospital_id']);
    $schedule_date = isset($_POST['schedule_date']) ? trim($_POST['schedule_date']) : '';
    $schedule_time = isset($_POST['schedule_time']) ? trim($_POST['schedule_time']) : '';
    $note          = isset($_POST['note']) ? trim($_POST['note']) : '';

    if ($donor_id > 0 && $hospital_id > 0 && $schedule_date != '') {

        // Get donor info + contact
        $donor_q = mysqli_query($con, "SELECT fname, mname, lname, suffix FROM donors WHERE donor_id = '$donor_id' LIMIT 1");
        $donor   = mysqli_fetch_assoc($donor_q);

        $fullname = 'Donor';
        if ($donor) {
            $fullname = trim($donor['fname'].' '.$donor['mname'].' '.$donor['lname'].' '.$donor['suffix']);
        }

        $contact_q = mysqli_query($con, "SELECT phone_number FROM contacts WHERE donor_id = '$donor_id' LIMIT 1");
        $contact   = mysqli_fetch_assoc($contact_q);
        $phone     = ($contact && !empty($contact['phone_number'])) ? $contact['phone_number'] : '';

        // Get hospital info
        $hosp_q = mysqli_query($con, "SELECT hospital_name FROM hospitals WHERE hospital_id = '$hospital_id' LIMIT 1");
        $hosp   = mysqli_fetch_assoc($hosp_q);
        $hospital_name = $hosp ? $hosp['hospital_name'] : 'Assigned Hospital';

        // Insert into donation_requests table
        $schedule_date_esc = mysqli_real_escape_string($con, $schedule_date);
        $schedule_time_esc = mysqli_real_escape_string($con, $schedule_time);
        $note_esc          = mysqli_real_escape_string($con, $note);

        $status     = 'Assigned';
        $sms_status = 'Not Sent';

        $sql_req = "
            INSERT INTO donation_requests
            (donor_id, hospital_id, schedule_date, schedule_time, note, status, sms_status, created_at)
            VALUES
            ('$donor_id', '$hospital_id', '$schedule_date_esc', '$schedule_time_esc', '$note_esc', '$status', '$sms_status', NOW())
        ";

        if (mysqli_query($con, $sql_req)) {
            $request_id = mysqli_insert_id($con);

            // Try to send SMS if phone is available
            if ($phone != '') {
                $dt_str = $schedule_date;
                if ($schedule_time != '') {
                    $dt_str .= ' ' . $schedule_time;
                }

                $sms_message = "Hi $fullname, you are scheduled to donate blood at $hospital_name on $dt_str. - Blood Donor Management System";

                $error_msg = '';
                $ok = sendSMS($SMS_API_KEY, $phone, $sms_message, $error_msg);

                if ($ok) {
                    $sms_status = 'Sent';
                } else {
                    $sms_status = 'Failed';
                }

                // Update SMS status in DB
                mysqli_query($con, "
                    UPDATE donation_requests 
                    SET sms_status = '".mysqli_real_escape_string($con, $sms_status)."'
                    WHERE request_id = '$request_id'
                ");
            }

            // Build alert message
            $alert_extra = '';
            if ($phone == '') {
                $alert_extra = "\\nNote: No phone number found; SMS not sent.";
            } else {
                if ($sms_status == 'Sent') {
                    $alert_extra = " SMS notification sent.";
                } else {
                    $alert_extra = "\\nNote: SMS sending failed. Please check API key / number / SMS server.";
                }
            }

            echo "<script>alert('Hospital assigned successfully!".$alert_extra."'); window.location='donors_view.php';</script>";
            exit();
        } else {
            $err = mysqli_error($con);
            echo "<script>alert('Error saving assignment: ".addslashes($err)."');</script>";
        }

    } else {
        echo "<script>alert('Please select a hospital and schedule date.');</script>";
    }
}

// ======================
// PRELOAD HOSPITALS FOR DROPDOWN
// ======================
$hospitals = array();
$h_res = mysqli_query($con, "SELECT hospital_id, hospital_name, hospital_type FROM hospitals ORDER BY hospital_name ASC");
while ($h = mysqli_fetch_assoc($h_res)) {
    $hospitals[] = $h;
}

// ======================
// FILTERS: GENDER & BLOOD TYPE
// ======================
$filter_gender     = isset($_GET['gender']) ? trim($_GET['gender']) : '';
$filter_blood_type = isset($_GET['blood_type']) ? trim($_GET['blood_type']) : '';

// Get distinct gender options
$gender_options = array();
$g_res = mysqli_query($con, "
  SELECT DISTINCT gender 
  FROM donors 
  WHERE approval_status = 'Approved'
    AND gender IS NOT NULL AND gender <> ''
  ORDER BY gender ASC
");

while ($g = mysqli_fetch_assoc($g_res)) {
    $gender_options[] = $g['gender'];
}

// Get distinct blood type options
$blood_options = array();
$b_res = mysqli_query($con, "
  SELECT DISTINCT blood_type 
  FROM donors 
  WHERE approval_status = 'Approved'
    AND blood_type IS NOT NULL AND blood_type <> ''
  ORDER BY blood_type ASC
");
while ($b = mysqli_fetch_assoc($b_res)) {
    $blood_options[] = $b['blood_type'];
}
?>

<div class="col-lg-12 grid-margin stretch-card">
  <div class="card">
    <div class="card-body">
      <h4 class="card-title">Donors</h4>
      <a href="donor_add.php" class="btn btn-success mb-3">+ Add Donor</a>

      <!-- FILTERS -->
      <form method="get" class="row mb-3">
        <div class="col-md-4 mb-2">
          <label for="gender_filter" class="form-label">Filter by Gender</label>
          <select name="gender" id="gender_filter" class="form-control">
            <option value="">All Genders</option>
            <?php foreach ($gender_options as $g_val): ?>
              <option value="<?php echo htmlspecialchars($g_val); ?>"
                <?php if ($filter_gender === $g_val) echo 'selected'; ?>>
                <?php echo htmlspecialchars($g_val); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-4 mb-2">
          <label for="blood_filter" class="form-label">Filter by Blood Type</label>
          <select name="blood_type" id="blood_filter" class="form-control">
            <option value="">All Blood Types</option>
            <?php foreach ($blood_options as $b_val): ?>
              <option value="<?php echo htmlspecialchars($b_val); ?>"
                <?php if ($filter_blood_type === $b_val) echo 'selected'; ?>>
                <?php echo htmlspecialchars($b_val); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-4 mb-2 d-flex align-items-end">
          <button type="submit" class="btn btn-primary me-2">Apply Filter</button>
          <a href="donors_view.php" class="btn btn-secondary">Reset</a>
        </div>
      </form>

      <div class="table-responsive">
        <table class="table table-hover">
          <thead class="text-center">
            <tr>
              <th>Name</th>
              <th>RHU</th>
              <th>Gender</th>
              <th>Blood Type</th>
              <th>Last Donation</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php
            $whereClauses = array();

            // Always show only Approved donors
            $whereClauses[] = "d.approval_status = 'Approved'";

            if ($filter_gender !== '') {
                $gender_esc = mysqli_real_escape_string($con, $filter_gender);
                $whereClauses[] = "d.gender = '$gender_esc'";
            }

            if ($filter_blood_type !== '') {
                $bt_esc = mysqli_real_escape_string($con, $filter_blood_type);
                $whereClauses[] = "d.blood_type = '$bt_esc'";
            }

            $sql_donors = "
                SELECT d.*, r.center_name AS rhu_name, r.city AS rhu_city, r.province AS rhu_province
                FROM donors d
                LEFT JOIN rhu_users r ON d.rhu_id = r.rhu_id
                WHERE " . implode(" AND ", $whereClauses) . "
                ORDER BY d.lname ASC, d.fname ASC
            ";

            $query = mysqli_query($con, $sql_donors);
            while ($row = mysqli_fetch_assoc($query)) {
                $donor_id = $row['donor_id'];
                $fullname = trim($row['fname'] . " " . $row['mname'] . " " . $row['lname'] . " " . $row['suffix']);
                $rhu_name = !empty($row['rhu_name']) ? $row['rhu_name'] : 'N/A';
            ?>
              <tr class="text-center">
                <td><?php echo htmlspecialchars($fullname); ?></td>
                <td><?php echo htmlspecialchars($rhu_name); ?></td>
                <td><?php echo htmlspecialchars($row['gender']); ?></td>
                <td><?php echo htmlspecialchars($row['blood_type']); ?></td>
                <td><?php echo !empty($row['last_donation_date']) ? htmlspecialchars($row['last_donation_date']) : 'N/A'; ?></td>
                <td>
                  <button type="button" class="btn btn-sm btn-primary open-modal" data-target="donorModal<?php echo $donor_id; ?>">
                    View Info
                  </button>
                  <button type="button" class="btn btn-sm btn-success open-modal" data-target="assignModal<?php echo $donor_id; ?>">
                    Assign Hospital
                  </button>
                </td>
              </tr>
              
              <!-- Donor Info Modal -->
              <div id="donorModal<?php echo $donor_id; ?>" class="custom-modal">
                <div class="custom-modal-content">
                  <span class="close" data-target="donorModal<?php echo $donor_id; ?>">&times;</span>
                  <h5>Donor Information - <?php echo htmlspecialchars($fullname); ?></h5>
                  <hr>
                  <?php
                    $contact_q = mysqli_query($con, "SELECT * FROM contacts WHERE donor_id='$donor_id' LIMIT 1");
                    $contact = mysqli_fetch_assoc($contact_q);

                    $location_q = mysqli_query($con, "SELECT * FROM locations WHERE donor_id='$donor_id' LIMIT 1");
                    $location = mysqli_fetch_assoc($location_q);
                  ?>
                  <p><strong>RHU:</strong> <?php echo htmlspecialchars($rhu_name); ?></p>
                  <p><strong>RHU Address:</strong> 
                    <?php
                      $rhu_address_parts = array();
                      if (!empty($row['rhu_city'])) $rhu_address_parts[] = $row['rhu_city'];
                      if (!empty($row['rhu_province'])) $rhu_address_parts[] = $row['rhu_province'];
                      echo !empty($rhu_address_parts) ? htmlspecialchars(implode(', ', $rhu_address_parts)) : 'N/A';
                    ?>
                  </p>
                  <hr>
                  <p><strong>Phone:</strong> <?php echo isset($contact['phone_number']) ? htmlspecialchars($contact['phone_number']) : 'N/A'; ?></p>
                  <p><strong>Email:</strong> <?php echo isset($contact['email']) ? htmlspecialchars($contact['email']) : 'N/A'; ?></p>
                  <p><strong>Preferred Contact:</strong> <?php echo isset($contact['preferred_contact']) ? htmlspecialchars($contact['preferred_contact']) : 'N/A'; ?></p>
                  <hr>
                  <p><strong>Address:</strong> 
                    <?php 
                      if (isset($location['address']) || isset($location['city'])) {
                          echo htmlspecialchars(isset($location['address']) ? $location['address'] : '');
                          if (isset($location['city']) && $location['city'] != '') echo ", " . htmlspecialchars($location['city']);
                      } else {
                          echo "N/A";
                      }
                    ?>
                  </p>
                  <p><strong>Preferred Donation Place:</strong> 
                    <?php echo isset($location['preferred_donation_place']) ? htmlspecialchars($location['preferred_donation_place']) : 'N/A'; ?>
                  </p>
                  <?php if (!empty($location['latitude']) && !empty($location['longitude'])) { ?>
                    <p>
                      <a href="https://www.google.com/maps?q=<?php echo $location['latitude']; ?>,<?php echo $location['longitude']; ?>" target="_blank" class="btn btn-sm btn-success">
                        View on Map
                      </a>
                    </p>
                  <?php } ?>
                </div>
              </div>

              <!-- Assign Hospital Modal -->
              <div id="assignModal<?php echo $donor_id; ?>" class="custom-modal">
                <div class="custom-modal-content">
                  <span class="close" data-target="assignModal<?php echo $donor_id; ?>">&times;</span>
                  <h5>Assign Hospital - <?php echo htmlspecialchars($fullname); ?></h5>
                  <hr>
                  <form method="POST" action="">
                    <input type="hidden" name="assign_hospital" value="1" />
                    <input type="hidden" name="donor_id" value="<?php echo $donor_id; ?>" />

                    <div class="form-group">
                      <label>Current RHU</label>
                      <input type="text" class="form-control" value="<?php echo htmlspecialchars($rhu_name); ?>" readonly>
                    </div>

                    <div class="form-group">
                      <label>Select Hospital <span style="color:red">*</span></label>
                      <select name="hospital_id" class="form-control" required>
                        <option value="">-- Select Hospital --</option>
                        <?php foreach ($hospitals as $h) { ?>
                          <option value="<?php echo $h['hospital_id']; ?>">
                            <?php echo htmlspecialchars($h['hospital_name'] . ' (' . $h['hospital_type'] . ')'); ?>
                          </option>
                        <?php } ?>
                      </select>
                    </div>

                    <div class="form-group">
                      <label>Schedule Date <span style="color:red">*</span></label>
                      <input type="date" name="schedule_date" class="form-control" required>
                    </div>

                    <div class="form-group">
                      <label>Schedule Time</label>
                      <input type="time" name="schedule_time" class="form-control">
                    </div>

                    <div class="form-group">
                      <label>Note / Message (optional)</label>
                      <textarea name="note" class="form-control" rows="3" placeholder="Optional note about this donation request"></textarea>
                    </div>

                    <div class="text-right">
                      <button type="button" class="btn btn-secondary close" data-target="assignModal<?php echo $donor_id; ?>">Cancel</button>
                      <button type="submit" class="btn btn-primary">Save &amp; Send SMS</button>
                    </div>
                  </form>
                </div>
              </div>

            <?php } ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Custom Modal CSS -->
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
  max-width: 700px;
  box-shadow: 0 5px 15px rgba(0,0,0,0.3);
}

.close {
  float: right;
  font-size: 24px;
  cursor: pointer;
}
</style>

<!-- Custom Modal JS -->
<script>
document.addEventListener("DOMContentLoaded", function() {
  // Open modal
  document.querySelectorAll(".open-modal").forEach(function(btn) {
    btn.addEventListener("click", function() {
      var target = this.getAttribute("data-target");
      var modal = document.getElementById(target);
      if (modal) {
        modal.style.display = "block";
      }
    });
  });

  // Close modal
  document.querySelectorAll(".close").forEach(function(btn) {
    btn.addEventListener("click", function(e) {
      e.preventDefault();
      var target = this.getAttribute("data-target");
      var modal = document.getElementById(target);
      if (modal) {
        modal.style.display = "none";
      }
    });
  });

  // Close modal when clicking outside
  window.addEventListener("click", function(e) {
    if (e.target.classList && e.target.classList.contains("custom-modal")) {
      e.target.style.display = "none";
    }
  });
});
</script>

<?php include 'footer.php'; ?>