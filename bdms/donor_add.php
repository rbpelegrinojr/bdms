<?php
include 'include/db.php';

/* =========================
   LOAD RHU LIST
========================= */
$rhu_list = array();
$rhu_sql = "SELECT rhu_id, center_name, city, province 
            FROM rhu_users 
            WHERE status = 'Approved'
            ORDER BY center_name ASC";
$rhu_res = mysqli_query($con, $rhu_sql);

if ($rhu_res) {
    while ($row = mysqli_fetch_assoc($rhu_res)) {
        $rhu_list[] = $row;
    }
}

/* =========================
   SAVE DONOR
========================= */
if (isset($_POST['btnAddDonor'])) {

    mysqli_autocommit($con, false);

    $has_error = false;
    $error_message = '';

    // RHU assignment
    $rhu_id = isset($_POST['rhu_id']) ? (int)$_POST['rhu_id'] : 0;

    // Donor table
    $fname = mysqli_real_escape_string($con, $_POST['fname']);
    $mname = mysqli_real_escape_string($con, $_POST['mname']);
    $lname = mysqli_real_escape_string($con, $_POST['lname']);
    $suffix = mysqli_real_escape_string($con, $_POST['suffix']);
    $gender = mysqli_real_escape_string($con, $_POST['gender']);
    $dob = mysqli_real_escape_string($con, $_POST['date_of_birth']);
    $blood_type = mysqli_real_escape_string($con, $_POST['blood_type']);
    $last_donation = !empty($_POST['last_donation_date']) 
        ? "'" . mysqli_real_escape_string($con, $_POST['last_donation_date']) . "'" 
        : "NULL";
    $medical_conditions = mysqli_real_escape_string($con, $_POST['medical_conditions']);
    $availability = mysqli_real_escape_string($con, $_POST['availability']);
    $emergency_willingness = isset($_POST['emergency_willingness']) ? 1 : 0;

    // Since admin is creating the donor, auto-approve
    $approval_status = 'Approved';

    // Validate RHU
    if ($rhu_id <= 0) {
        $has_error = true;
        $error_message = "Please select an RHU.";
    } else {
        $check_rhu = mysqli_query($con, "SELECT rhu_id FROM rhu_users WHERE rhu_id = '$rhu_id' LIMIT 1");
        if (!$check_rhu || mysqli_num_rows($check_rhu) == 0) {
            $has_error = true;
            $error_message = "Invalid RHU selected.";
        }
    }

    if (!$has_error) {
        $donor_query = "INSERT INTO donors 
            (rhu_id, fname, mname, lname, suffix, gender, date_of_birth, blood_type, last_donation_date, medical_conditions, availability, emergency_willingness, approval_status, created_at) 
            VALUES 
            ('$rhu_id', '$fname', '$mname', '$lname', '$suffix', '$gender', '$dob', '$blood_type', $last_donation, '$medical_conditions', '$availability', '$emergency_willingness', '$approval_status', NOW())";

        if (mysqli_query($con, $donor_query)) {
            $donor_id = mysqli_insert_id($con);

            // Contact table
            $phone = mysqli_real_escape_string($con, $_POST['phone_number']);
            $email = mysqli_real_escape_string($con, $_POST['email']);
            $preferred_contact = mysqli_real_escape_string($con, $_POST['preferred_contact']);

            $contact_query = "INSERT INTO contacts (donor_id, phone_number, email, preferred_contact) 
                              VALUES ('$donor_id', '$phone', '$email', '$preferred_contact')";

            if (!mysqli_query($con, $contact_query)) {
                $has_error = true;
                $error_message = mysqli_error($con);
            }

            // Location table
            if (!$has_error) {
                $address = mysqli_real_escape_string($con, $_POST['address']);
                $city = mysqli_real_escape_string($con, $_POST['city']);
                $latitude = !empty($_POST['latitude']) ? "'" . mysqli_real_escape_string($con, $_POST['latitude']) . "'" : "NULL";
                $longitude = !empty($_POST['longitude']) ? "'" . mysqli_real_escape_string($con, $_POST['longitude']) . "'" : "NULL";
                $preferred_place = mysqli_real_escape_string($con, $_POST['preferred_donation_place']);

                $location_query = "INSERT INTO locations (donor_id, address, city, latitude, longitude, preferred_donation_place) 
                                   VALUES ('$donor_id', '$address', '$city', $latitude, $longitude, '$preferred_place')";

                if (!mysqli_query($con, $location_query)) {
                    $has_error = true;
                    $error_message = mysqli_error($con);
                }
            }
        } else {
            $has_error = true;
            $error_message = mysqli_error($con);
        }
    }

    if ($has_error) {
        mysqli_rollback($con);
        echo "<script>
                alert('Error: " . addslashes($error_message) . "');
                window.history.back();
              </script>";
        exit();
    } else {
        mysqli_commit($con);
        echo "<script>
                alert('Donor Added Successfully and Automatically Approved');
                window.location.href='donors_view.php';
              </script>";
        exit();
    }
}
?>

<?php include 'header.php'; ?>
<div class="col-lg-12 grid-margin stretch-card">
  <div class="card">
    <div class="card-body">
      <h4 class="card-title">Add Donor</h4>
      <form method="POST">
        
        <h5>Donor Information</h5>
        <div class="form-group">

          <label>Assign RHU</label>
          <select name="rhu_id" class="form-control" required>
            <option value="">Select RHU</option>
            <?php foreach ($rhu_list as $rhu): ?>
              <option value="<?php echo $rhu['rhu_id']; ?>">
                <?php 
                  echo htmlspecialchars($rhu['center_name']);
                  if (!empty($rhu['city']) || !empty($rhu['province'])) {
                      echo ' - ' . htmlspecialchars($rhu['city'] . ', ' . $rhu['province']);
                  }
                ?>
              </option>
            <?php endforeach; ?>
          </select>

          <label class="mt-3">First Name</label>
          <input type="text" name="fname" class="form-control" required>

          <label>Middle Name</label>
          <input type="text" name="mname" class="form-control">

          <label>Last Name</label>
          <input type="text" name="lname" class="form-control" required>

          <label>Suffix</label>
          <input type="text" name="suffix" class="form-control">

          <label>Gender</label>
          <select name="gender" class="form-control" required>
            <option value="">Select Gender</option>
            <option value="Male">Male</option>
            <option value="Female">Female</option>
            <option value="Other">Other</option>
          </select>

          <label>Date of Birth</label>
          <input type="date" name="date_of_birth" class="form-control" required>

          <label>Blood Type</label>
          <select name="blood_type" class="form-control" required>
            <option value="">Select Blood Type</option>
            <option value="A+">A+</option>
            <option value="A-">A-</option>
            <option value="B+">B+</option>
            <option value="B-">B-</option>
            <option value="AB+">AB+</option>
            <option value="AB-">AB-</option>
            <option value="O+">O+</option>
            <option value="O-">O-</option>
          </select>

          <label>Last Donation Date</label>
          <input type="date" name="last_donation_date" class="form-control">

          <label>Medical Conditions</label>
          <textarea name="medical_conditions" class="form-control"></textarea>

          <label>Availability (e.g. Weekends)</label>
          <input type="text" name="availability" class="form-control">

          <label style="margin-top:10px;">
            <input type="checkbox" name="emergency_willingness"> Willing in Emergency
          </label>
        </div>

        <h5>Contact Information</h5>
        <div class="form-group">
          <label>Phone Number</label>
          <input type="text" name="phone_number" class="form-control" required>

          <label>Email</label>
          <input type="email" name="email" class="form-control">

          <label>Preferred Contact</label>
          <select name="preferred_contact" class="form-control">
            <option value="Phone">Phone</option>
            <option value="SMS">SMS</option>
            <option value="Email">Email</option>
            <option value="WhatsApp">WhatsApp</option>
          </select>
        </div>

        <h5>Location</h5>
        <div class="form-group">
          <label>Address</label>
          <input type="text" name="address" class="form-control">

          <label>City</label>
          <input type="text" name="city" class="form-control">

          <label>Pin Location on Map</label>
          <div id="map" style="height: 400px; border-radius: 10px; margin-bottom: 15px;"></div>

          <label>Latitude</label>
          <input type="text" id="latitude" name="latitude" class="form-control" readonly>

          <label>Longitude</label>
          <input type="text" id="longitude" name="longitude" class="form-control" readonly>

          <label>Preferred Donation Place</label>
          <input type="text" name="preferred_donation_place" class="form-control">
        </div>

        <button type="submit" name="btnAddDonor" class="btn btn-primary">Save Donor</button>
        <a href="donors_view.php" class="btn btn-secondary">Cancel</a>
      </form>
    </div>
  </div>
</div>

<!-- Leaflet CSS & JS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
document.addEventListener("DOMContentLoaded", function() {
  var defaultLat = 11.4355143;
  var defaultLng = 122.8695503;

  var map = L.map('map').setView([defaultLat, defaultLng], 11);

  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap contributors'
  }).addTo(map);

  var marker;

  map.on('click', function(e) {
    var lat = e.latlng.lat.toFixed(6);
    var lng = e.latlng.lng.toFixed(6);

    document.getElementById('latitude').value = lat;
    document.getElementById('longitude').value = lng;

    if (marker) {
      marker.setLatLng(e.latlng);
    } else {
      marker = L.marker(e.latlng).addTo(map);
    }
  });
});
</script>

<?php include 'footer.php'; ?>