<?php
include 'header_donor.php';

// ==============================
// CONFIG: Logo Path (EDIT THIS)
// ==============================
$logoPath = "../assets/bg.png"; // <- change if your logo is elsewhere

// If this donor already has a linked donors record, we may load it for display
$linked_donor_id = isset($_SESSION['donor_linked_donor_id']) ? (int)$_SESSION['donor_linked_donor_id'] : 0;
$existing = null;

if ($linked_donor_id > 0) {
    $dq = mysqli_query($con, "SELECT * FROM donors WHERE donor_id='$linked_donor_id' LIMIT 1");
    if ($dq && mysqli_num_rows($dq) == 1) {
        $existing = mysqli_fetch_assoc($dq);
    }
}
?>

<style>
  .form-logo-wrap{
    display:flex;
    align-items:center;
    justify-content:center;
    margin-bottom: 14px;
  }
  .form-logo{
    width: 90px;
    height: 90px;
    object-fit: contain;
    border-radius: 12px;
    box-shadow: 0 6px 16px rgba(0,0,0,.12);
    background: #fff;
    padding: 8px;
  }
  .form-title-wrap{
    text-align:center;
    margin-bottom: 18px;
  }
  .form-title-wrap h4{
    margin-bottom: 6px;
    font-weight: 700;
  }
  .form-title-wrap p{
    margin-bottom: 0;
  }
</style>

<div class="row">
  <div class="col-lg-12 grid-margin stretch-card">
    <div class="card">
      <div class="card-body">

        <!-- =========================
             LOGO + FORM HEADER
        ========================== -->
        <div class="form-logo-wrap">
          <?php if (!empty($logoPath) && file_exists($logoPath)): ?>
            <img src="<?php echo htmlspecialchars($logoPath); ?>" class="form-logo" alt="Logo">
          <?php else: ?>
            <!-- Fallback if logo is missing -->
            <div class="form-logo d-flex align-items-center justify-content-center" style="font-weight:700;">
              LOGO
            </div>
          <?php endif; ?>
        </div>

        <div class="form-title-wrap">
          <h4 class="card-title">Donor Profile / Approval Form</h4>
          <p class="card-description">
            Please fill out your full donor information. This will be reviewed by your RHU / admin.
          </p>
        </div>

        <?php if (isset($_GET['msg'])): ?>
          <div class="alert alert-success">
            <?php echo htmlspecialchars($_GET['msg']); ?>
          </div>
        <?php endif; ?>

        <form method="POST" action="approval_form_save.php">

          <h5>Personal Information</h5>
          <div class="form-group">
            <label>First Name</label>
            <input type="text" name="fname" class="form-control" required
                   value="<?php echo $existing ? htmlspecialchars($existing['fname']) : ''; ?>">

            <label class="mt-2">Middle Name</label>
            <input type="text" name="mname" class="form-control"
                   value="<?php echo $existing ? htmlspecialchars($existing['mname']) : ''; ?>">

            <label class="mt-2">Last Name</label>
            <input type="text" name="lname" class="form-control" required
                   value="<?php echo $existing ? htmlspecialchars($existing['lname']) : ''; ?>">

            <label class="mt-2">Suffix</label>
            <input type="text" name="suffix" class="form-control"
                   value="<?php echo $existing ? htmlspecialchars($existing['suffix']) : ''; ?>">

            <label class="mt-2">Gender</label>
            <select name="gender" class="form-control" required>
              <option value="">Select Gender</option>
              <?php
              $genders = ['Male','Female','Other'];
              $sel_gender = $existing ? $existing['gender'] : '';
              foreach ($genders as $g) {
                  $sel = ($sel_gender == $g) ? 'selected' : '';
                  echo "<option value=\"$g\" $sel>$g</option>";
              }
              ?>
            </select>

            <label class="mt-2">Date of Birth</label>
            <input type="date" name="date_of_birth" class="form-control" required
                   value="<?php echo $existing ? htmlspecialchars($existing['date_of_birth']) : ''; ?>">

            <label class="mt-2">Blood Type</label>
            <select name="blood_type" class="form-control" required>
              <option value="">Select Blood Type</option>
              <?php
              $blood_types = ['A+','A-','B+','B-','AB+','AB-','O+','O-'];
              $sel_bt = $existing ? $existing['blood_type'] : '';
              foreach ($blood_types as $bt) {
                  $sel = ($sel_bt == $bt) ? 'selected' : '';
                  echo "<option value=\"$bt\" $sel>$bt</option>";
              }
              ?>
            </select>

            <label class="mt-2">Last Donation Date</label>
            <input type="date" name="last_donation_date" class="form-control"
                   value="<?php echo $existing ? htmlspecialchars($existing['last_donation_date']) : ''; ?>">

            <label class="mt-2">Medical Conditions (if any)</label>
            <textarea name="medical_conditions" class="form-control"><?php
              echo $existing ? htmlspecialchars($existing['medical_conditions']) : '';
            ?></textarea>

            <label class="mt-2">Availability (e.g. Weekends)</label>
            <input type="text" name="availability" class="form-control"
                   value="<?php echo $existing ? htmlspecialchars($existing['availability']) : ''; ?>">

            <div class="mt-2">
              <?php
                // keep it checked by default if no existing record
                $chk = ($existing) ? (!empty($existing['emergency_willingness']) ? 'checked' : '') : 'checked';
              ?>
              <label>
                <input type="checkbox" name="emergency_willingness" value="1" <?php echo $chk; ?>>
                I am willing to donate in case of emergency.
              </label>
            </div>
          </div>

          <h5 class="mt-4">Contact Information</h5>
          <div class="form-group">
            <label>Phone Number</label>
            <input type="text" name="phone_number" class="form-control" required>

            <label class="mt-2">Email</label>
            <input type="email" name="email" class="form-control">

            <label class="mt-2">Preferred Contact Method</label>
            <select name="preferred_contact" class="form-control">
              <option value="Phone">Phone</option>
              <option value="SMS">SMS</option>
              <option value="Email">Email</option>
              <option value="WhatsApp">WhatsApp</option>
            </select>
          </div>

          <h5 class="mt-4">Location (Blood Pin Geotagging)</h5>
          <div class="form-group">
            <label>Address</label>
            <input type="text" name="address" class="form-control">

            <label class="mt-2">City / Municipality</label>
            <input type="text" name="city" class="form-control">

            <label class="mt-2">Pin Location on Map</label>
            <div id="map" style="height: 400px; border-radius: 10px; margin-bottom: 15px;"></div>

            <label>Latitude</label>
            <input type="text" id="latitude" name="latitude" class="form-control" readonly>

            <label class="mt-2">Longitude</label>
            <input type="text" id="longitude" name="longitude" class="form-control" readonly>

            <label class="mt-2">Preferred Donation Place</label>
            <input type="text" name="preferred_donation_place" class="form-control">
          </div>

          <button type="submit" class="btn btn-danger mt-3">Submit / Update Donor Profile</button>
        </form>

      </div>
    </div>
  </div>
</div>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
document.addEventListener("DOMContentLoaded", function() {
  var defaultLat = 11.4355143;
  var defaultLng = 122.8695503;

  var map = L.map('map').setView([defaultLat, defaultLng], 11);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap contributors'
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

<?php include 'footer_donor.php'; ?>