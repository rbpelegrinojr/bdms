<?php
include 'include/db.php';

if (isset($_POST['btnAddDonor'])) {
    // Donor table
    $fname = mysqli_real_escape_string($con, $_POST['fname']);
    $mname = mysqli_real_escape_string($con, $_POST['mname']);
    $lname = mysqli_real_escape_string($con, $_POST['lname']);
    $suffix = mysqli_real_escape_string($con, $_POST['suffix']);
    $gender = $_POST['gender'];
    $dob = $_POST['date_of_birth'];
    $blood_type = $_POST['blood_type'];
    $last_donation = $_POST['last_donation_date'];
    $medical_conditions = mysqli_real_escape_string($con, $_POST['medical_conditions']);
    $availability = mysqli_real_escape_string($con, $_POST['availability']);
    $emergency_willingness = isset($_POST['emergency_willingness']) ? 1 : 0;

    $donor_query = "INSERT INTO donors 
        (fname, mname, lname, suffix, gender, date_of_birth, blood_type, last_donation_date, medical_conditions, availability, emergency_willingness, created_at) 
        VALUES ('$fname','$mname','$lname','$suffix','$gender','$dob','$blood_type','$last_donation','$medical_conditions','$availability','$emergency_willingness',NOW())";

    if (mysqli_query($con, $donor_query)) {
        $donor_id = mysqli_insert_id($con);

        // Contact table
        $phone = mysqli_real_escape_string($con, $_POST['phone_number']);
        $email = mysqli_real_escape_string($con, $_POST['email']);
        $preferred_contact = $_POST['preferred_contact'];

        mysqli_query($con, "INSERT INTO contacts (donor_id, phone_number, email, preferred_contact) 
            VALUES ('$donor_id','$phone','$email','$preferred_contact')");

        // Location table
        $address = mysqli_real_escape_string($con, $_POST['address']);
        $city = mysqli_real_escape_string($con, $_POST['city']);
        $latitude = $_POST['latitude'];
        $longitude = $_POST['longitude'];
        $preferred_place = mysqli_real_escape_string($con, $_POST['preferred_donation_place']);

        mysqli_query($con, "INSERT INTO locations (donor_id, address, city, latitude, longitude, preferred_donation_place) 
            VALUES ('$donor_id','$address','$city','$latitude','$longitude','$preferred_place')");

        echo "<script>
                alert('Donor Added Successfully');
                window.location.href='donors_view.php';
              </script>";
    } else {
        echo "<script>
                alert('Error: " . mysqli_error($con) . "');
                window.history.back();
              </script>";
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
          <label>First Name</label>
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
            <option>Male</option>
            <option>Female</option>
          </select>

          <label>Date of Birth</label>
          <input type="date" name="date_of_birth" class="form-control" required>

          <label>Blood Type</label>
          <select name="blood_type" class="form-control" required>
            <option value="">Select Blood Type</option>
            <option>A+</option><option>A-</option>
            <option>B+</option><option>B-</option>
            <option>AB+</option><option>AB-</option>
            <option>O+</option><option>O-</option>
          </select>

          <label>Last Donation Date</label>
          <input type="date" name="last_donation_date" class="form-control">

          <label>Medical Conditions</label>
          <textarea name="medical_conditions" class="form-control"></textarea>

          <label>Availability (e.g. Weekends)</label>
          <input type="text" name="availability" class="form-control">

          <label><input type="checkbox" name="emergency_willingness"> Willing in Emergency</label>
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

          <!-- Map Container -->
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
  // Default location (e.g., Philippines)
  var defaultLat = 11.4355143;
  var defaultLng = 122.8695503;

  // Initialize map
  var map = L.map('map').setView([defaultLat, defaultLng], 11);

  // Add OpenStreetMap tiles
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap contributors'
  }).addTo(map);

  var marker;

  // Handle map clicks
  map.on('click', function(e) {
    var lat = e.latlng.lat.toFixed(6);
    var lng = e.latlng.lng.toFixed(6);

    // Update form fields
    document.getElementById('latitude').value = lat;
    document.getElementById('longitude').value = lng;

    // Add or move marker
    if (marker) {
      marker.setLatLng(e.latlng);
    } else {
      marker = L.marker(e.latlng).addTo(map);
    }
  });
});
</script>

<?php include 'footer.php'; ?>
