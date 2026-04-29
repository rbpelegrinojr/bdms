<?php include '../include/db.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>RHU Registration - Blood Donation Management System</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <link rel="stylesheet" href="../assets/vendors/typicons/typicons.css">
  <link rel="stylesheet" href="../assets/vendors/css/vendor.bundle.base.css">
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="shortcut icon" href="../assets/images/favicon.ico" />

  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

  <style>
    body {
      background-color: #f5f5f5;
      font-family: "Poppins", sans-serif;
    }
    .card {
      margin-top: 40px;
    }
  </style>
</head>
<body>
<div class="container">
  <div class="row justify-content-center">
    <div class="col-lg-8 col-md-10">
      <div class="card">
        <div class="card-body">
          <h3 class="mb-3 text-center">RHU / Health Center Account Registration</h3>
          <p class="text-muted text-center mb-4">
            Fill out the form below. Your account must be approved by the system administrator before you can log in.
          </p>

          <?php if (isset($_GET['msg'])): ?>
            <div class="alert alert-success">
              <?php echo htmlspecialchars($_GET['msg']); ?>
            </div>
          <?php endif; ?>

          <form action="register_save.php" method="POST">
            <h5>Center Information</h5>
            <div class="form-group">
              <label>Center / RHU Name</label>
              <input type="text" name="center_name" class="form-control" required>
            </div>
            <div class="form-group">
              <label>Address</label>
              <input type="text" name="address" class="form-control">
            </div>
            <div class="form-group">
              <label>City / Municipality</label>
              <input type="text" name="city" class="form-control">
            </div>
            <div class="form-group">
              <label>Province</label>
              <input type="text" name="province" class="form-control">
            </div>

            <h5 class="mt-4">Contact Person</h5>
            <div class="form-group">
              <label>Contact Person Name</label>
              <input type="text" name="contact_person" class="form-control" required>
            </div>
            <div class="form-group">
              <label>Phone</label>
              <input type="text" name="phone" class="form-control">
            </div>
            <div class="form-group">
              <label>Email (will be used for system notifications)</label>
              <input type="email" name="email" class="form-control" required>
            </div>

            <h5 class="mt-4">Account Details</h5>
            <div class="form-group">
              <label>Preferred Username</label>
              <input type="text" name="username" class="form-control" required>
            </div>
            <div class="form-group">
              <label>Password</label>
              <input type="password" name="password" class="form-control" required>
            </div>

            <h5 class="mt-4">RHU Geotag (optional)</h5>
            <p class="text-muted">Click on the map to pin your RHU location (optional, can be set later).</p>
            <div id="map" style="height: 350px; border-radius: 10px; margin-bottom: 10px;"></div>

            <div class="form-group">
              <label>Latitude</label>
              <input type="text" id="latitude" name="latitude" class="form-control" readonly>
            </div>
            <div class="form-group">
              <label>Longitude</label>
              <input type="text" id="longitude" name="longitude" class="form-control" readonly>
            </div>

            <button type="submit" class="btn btn-danger btn-block mt-3">Submit Registration</button>
            <a href="login_view.php" class="btn btn-secondary btn-block mt-2">Back to RHU Login</a>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
  var defaultLat = 11.4355143;
  var defaultLng = 122.8695503;

  var map = L.map('map').setView([defaultLat, defaultLng], 10);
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
</body>
</html>
