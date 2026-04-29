<?php
// header.php already includes db.php and handles session/login
include 'header.php';

// ======================
// HANDLE ADD HOSPITAL FORM SUBMIT
// ======================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_hospital'])) {

    // Use $con from include/db.php
    $hospital_name = mysqli_real_escape_string($con, trim($_POST['hospital_name']));
    $hospital_type = mysqli_real_escape_string($con, trim($_POST['hospital_type']));
    $address       = mysqli_real_escape_string($con, trim($_POST['address']));
    $city          = mysqli_real_escape_string($con, trim($_POST['city']));
    $province      = mysqli_real_escape_string($con, trim($_POST['province']));
    $contact_no    = mysqli_real_escape_string($con, trim($_POST['contact_no']));
    $email         = mysqli_real_escape_string($con, trim($_POST['email']));
    $latitude      = mysqli_real_escape_string($con, trim($_POST['latitude']));
    $longitude     = mysqli_real_escape_string($con, trim($_POST['longitude']));

    if ($hospital_name != '' && $address != '' && $latitude != '' && $longitude != '') {
        $sql = "
  INSERT INTO hospitals
  (hospital_name, hospital_type, address, city, province, contact_no, email, latitude, longitude, username, password, status)
  VALUES
  ('$hospital_name', '$hospital_type', '$address', '$city', '$province', '$contact_no', '$email', '$latitude', '$longitude', '', '', 'Active')
";

        if (mysqli_query($con, $sql)) {
            // Use JS redirect to avoid headers already sent issues
            echo "<script>alert('Hospital added successfully!'); window.location='hospitals_view.php';</script>";
            exit();
        } else {
            $err = mysqli_error($con);
            echo "<script>alert('Error saving hospital: ".addslashes($err)."');</script>";
        }
    } else {
        echo "<script>alert('Please complete required fields and select a location on the map.');</script>";
    }
}
?>

<!-- MAIN CONTENT -->
<div class="col-lg-12 grid-margin stretch-card">
  <div class="card">
    <div class="card-body">
      <h4 class="card-title">Hospitals</h4>
      <!-- Button to open Add Hospital modal -->
      <button type="button" class="btn btn-success mb-3 open-modal" data-target="hospitalAddModal">
        + Add Hospital
      </button>

      <div class="table-responsive">
        <table class="table table-hover">
          <thead class="text-center">
            <tr>
              <th>Hospital Name</th>
              <th>Type</th>
              <th>Address</th>
              <th>Contact</th>
              <th>Geo Tag</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php
            $query = mysqli_query($con, "SELECT * FROM hospitals ORDER BY hospital_name ASC");
            while ($row = mysqli_fetch_assoc($query)) {
                $hospital_id   = $row['hospital_id'];
                $hospital_name = $row['hospital_name'];

                $full_address = $row['address'];
                if (!empty($row['city'])) {
                    $full_address .= ', ' . $row['city'];
                }
                if (!empty($row['province'])) {
                    $full_address .= ', ' . $row['province'];
                }

                $contact_parts = array();
                if (!empty($row['contact_no'])) {
                    $contact_parts[] = $row['contact_no'];
                }
                if (!empty($row['email'])) {
                    $contact_parts[] = $row['email'];
                }
                $contact_display = !empty($contact_parts) ? implode(' / ', $contact_parts) : 'N/A';
            ?>
              <tr class="text-center">
                <td><?php echo htmlspecialchars($hospital_name); ?></td>
                <td><?php echo htmlspecialchars($row['hospital_type']); ?></td>
                <td><?php echo htmlspecialchars($full_address); ?></td>
                <td><?php echo htmlspecialchars($contact_display); ?></td>
                <td>
                  <?php if (!empty($row['latitude']) && !empty($row['longitude'])) { ?>
                    <a href="https://www.google.com/maps?q=<?php echo $row['latitude']; ?>,<?php echo $row['longitude']; ?>" 
                       target="_blank" class="btn btn-sm btn-outline-success">
                      View on Map
                    </a>
                  <?php } else { ?>
                    N/A
                  <?php } ?>
                </td>
                <td>
                  <button type="button" 
                          class="btn btn-sm btn-primary open-modal" 
                          data-target="hospitalInfoModal<?php echo $hospital_id; ?>">
                    View Info
                  </button>
                  <!-- You can later add Edit/Delete here -->
                </td>
              </tr>

              <!-- Hospital Info Modal -->
              <div id="hospitalInfoModal<?php echo $hospital_id; ?>" class="custom-modal">
                <div class="custom-modal-content">
                  <span class="close" data-target="hospitalInfoModal<?php echo $hospital_id; ?>">&times;</span>
                  <h5>Hospital Information - <?php echo htmlspecialchars($hospital_name); ?></h5>
                  <hr>
                  <p><strong>Type:</strong> <?php echo htmlspecialchars($row['hospital_type']); ?></p>
                  <p><strong>Address:</strong> <?php echo htmlspecialchars($full_address); ?></p>
                  <p><strong>Contact No.:</strong> <?php echo !empty($row['contact_no']) ? htmlspecialchars($row['contact_no']) : 'N/A'; ?></p>
                  <p><strong>Email:</strong> <?php echo !empty($row['email']) ? htmlspecialchars($row['email']) : 'N/A'; ?></p>
                  <p><strong>Status:</strong> <?php echo htmlspecialchars($row['status']); ?></p>
                  <?php if (!empty($row['latitude']) && !empty($row['longitude'])) { ?>
                    <p>
                      <a href="https://www.google.com/maps?q=<?php echo $row['latitude']; ?>,<?php echo $row['longitude']; ?>" 
                         target="_blank" class="btn btn-sm btn-success">
                        View on Google Maps
                      </a>
                    </p>
                  <?php } ?>
                </div>
              </div>

            <?php } ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- ADD HOSPITAL MODAL -->
<div id="hospitalAddModal" class="custom-modal">
  <div class="custom-modal-content" style="max-width: 900px; width: 90%;">
    <span class="close" data-target="hospitalAddModal">&times;</span>
    <h5>Add Hospital</h5>
    <hr>
    <form method="POST" action="">
      <div class="row">
        <!-- Left column: Hospital info -->
        <div class="col-md-5">
          <div class="form-group">
            <label>Hospital Name <span style="color:red">*</span></label>
            <input type="text" name="hospital_name" class="form-control" required>
          </div>

          <div class="form-group">
            <label>Hospital Type <span style="color:red">*</span></label>
            <select name="hospital_type" class="form-control" required>
              <option value="Public">Public</option>
              <option value="Private">Private</option>
            </select>
          </div>

          <div class="form-group">
            <label>Address <span style="color:red">*</span></label>
            <textarea name="address" class="form-control" rows="2" required></textarea>
          </div>

          <div class="form-group">
            <label>City / Municipality</label>
            <input type="text" name="city" class="form-control">
          </div>

          <div class="form-group">
            <label>Province</label>
            <input type="text" name="province" class="form-control" value="Capiz">
          </div>

          <div class="form-group">
            <label>Contact No.</label>
            <input type="text" name="contact_no" class="form-control">
          </div>

          <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" class="form-control">
          </div>

          <div class="form-group">
            <label>Latitude <span style="color:red">*</span></label>
            <input type="text" id="latitude" name="latitude" class="form-control" readonly required>
          </div>

          <div class="form-group">
            <label>Longitude <span style="color:red">*</span></label>
            <input type="text" id="longitude" name="longitude" class="form-control" readonly required>
          </div>
        </div>

        <!-- Right column: Map -->
        <div class="col-md-7">
          <p><strong>Step 1:</strong> Use the search box to find the hospital.</p>
          <p><strong>Step 2:</strong> Click on the map to set the exact pin location.</p>
          <p><strong>Note:</strong> Location must be inside the red polygon (Province of Capiz).</p>
          <div id="hospitalMap" style="width: 100%; height: 400px; border-radius: 8px; border: 1px solid #ccc;"></div>
        </div>
      </div>

      <div class="mt-3 text-right">
        <button type="button" class="btn btn-secondary close" data-target="hospitalAddModal">Cancel</button>
        <button type="submit" name="add_hospital" class="btn btn-primary">Save Hospital</button>
      </div>
    </form>
  </div>
</div>

<!-- Custom Modal CSS (same style pattern as donor modal) -->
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
  max-width: 900px;
  box-shadow: 0 5px 15px rgba(0,0,0,0.3);
}

.custom-modal .close {
  float: right;
  font-size: 24px;
  cursor: pointer;
}
</style>

<!-- Leaflet & Geocoder CDN -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
  integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
  integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

<link rel="stylesheet" href="https://unpkg.com/leaflet-control-geocoder/dist/Control.Geocoder.css" />
<script src="https://unpkg.com/leaflet-control-geocoder/dist/Control.Geocoder.js"></script>

<!-- Custom Modal + Map JS with Capiz Polygon Geofencing -->
<script>
// ======== CAPIZ PROVINCE POLYGON (simplified, from official boundary data) ========
// Stored as [lat, lng] for Leaflet
var CAPIZ_POLYGON = [
  [11.52846, 123.08557],
  [11.39398, 123.0319],
  [11.33435, 122.94519],
  [11.27017, 122.88679],
  [11.19306, 122.8624],
  [11.21596, 122.78241],
  [11.23611, 122.58666],
  [11.18624, 122.52155],
  [11.19234, 122.443],
  [11.20154, 122.28817],
  [11.22676, 122.19144],
  [11.3206, 122.21779],
  [11.44524, 122.37623],
  [11.4715, 122.52123],
  [11.53206, 122.57829],
  [11.53181, 122.5975],
  [11.52607, 122.65447],
  [11.56875, 122.66041],
  [11.55532, 122.6941],
  [11.6013, 122.73341],
  [11.61229, 122.79396],
  [11.54792, 122.87485],
  [11.46564, 122.87582],
  [11.48078, 122.9817]
];

// Ray-casting point-in-polygon check
// lat, lng are the clicked point
function isInsideCapiz(lat, lng) {
  var inside = false;
  for (var i = 0, j = CAPIZ_POLYGON.length - 1; i < CAPIZ_POLYGON.length; j = i++) {
    var yi = CAPIZ_POLYGON[i][0]; // lat
    var xi = CAPIZ_POLYGON[i][1]; // lng
    var yj = CAPIZ_POLYGON[j][0];
    var xj = CAPIZ_POLYGON[j][1];

    var intersect = ((yi > lat) !== (yj > lat)) &&
                    (lng < (xj - xi) * (lat - yi) / (yj - yi + 0.0000001) + xi);
    if (intersect) inside = !inside;
  }
  return inside;
}

// Globals
var hospitalMap = null;
var hospitalMarker = null;
var lastValidLat = null;
var lastValidLng = null;

function setHospitalMarker(lat, lng) {
  if (!hospitalMap) return;

  // Geofence check using polygon
  if (!isInsideCapiz(lat, lng)) {
    alert('Selected location is OUTSIDE the Province of Capiz. Please pick a point inside Capiz (red polygon).');
    return;
  }

  if (hospitalMarker) {
    hospitalMarker.setLatLng([lat, lng]);
  } else {
    hospitalMarker = L.marker([lat, lng], { draggable: true }).addTo(hospitalMap);

    hospitalMarker.on('dragend', function(e) {
      var pos = e.target.getLatLng();
      if (!isInsideCapiz(pos.lat, pos.lng)) {
        alert('Marker was moved OUTSIDE the Province of Capiz. Reverting to last valid position.');
        if (lastValidLat !== null && lastValidLng !== null) {
          hospitalMarker.setLatLng([lastValidLat, lastValidLng]);
        }
        return;
      }
      lastValidLat = pos.lat;
      lastValidLng = pos.lng;
      document.getElementById('latitude').value = pos.lat.toFixed(6);
      document.getElementById('longitude').value = pos.lng.toFixed(6);
    });
  }

  // Store last valid position
  lastValidLat = lat;
  lastValidLng = lng;

  document.getElementById('latitude').value = lat.toFixed(6);
  document.getElementById('longitude').value = lng.toFixed(6);
}

function initHospitalMap() {
  if (hospitalMap) {
    // Fix map rendering when opening modal
    setTimeout(function() {
      hospitalMap.invalidateSize();
    }, 200);
    return;
  }

  // Center roughly around Capiz
  hospitalMap = L.map('hospitalMap').setView([11.45, 122.8], 9);

  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; OpenStreetMap contributors'
  }).addTo(hospitalMap);

  // Draw Capiz polygon for visual geofence
  var capizPolygonLayer = L.polygon(CAPIZ_POLYGON, {
    color: 'red',
    weight: 2,
    fill: false
  }).addTo(hospitalMap);

  // Fit map to polygon bounds
  hospitalMap.fitBounds(capizPolygonLayer.getBounds());

  // Geocoder (search box)
  var geocoder = L.Control.geocoder({
    defaultMarkGeocode: false
  })
  .on('markgeocode', function(e) {
    var center = e.geocode.center;
    var lat = center.lat;
    var lng = center.lng;

    if (!isInsideCapiz(lat, lng)) {
      alert('Search result is OUTSIDE the Province of Capiz. Please search/select a location inside Capiz.');
      return;
    }

    hospitalMap.setView(center, 16);
    setHospitalMarker(lat, lng);
  })
  .addTo(hospitalMap);

  // Click on map to set marker
  hospitalMap.on('click', function(e) {
    var lat = e.latlng.lat;
    var lng = e.latlng.lng;
    setHospitalMarker(lat, lng);
  });
}

document.addEventListener("DOMContentLoaded", function() {
  // Open modal
  var openButtons = document.querySelectorAll(".open-modal");
  for (var i = 0; i < openButtons.length; i++) {
    openButtons[i].addEventListener("click", function() {
      var target = this.getAttribute("data-target");
      var modal = document.getElementById(target);
      if (modal) {
        modal.style.display = "block";
        if (target === "hospitalAddModal") {
          initHospitalMap();
        }
      }
    });
  }

  // Close modal (X and Cancel)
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

  // Close modal when clicking outside
  window.addEventListener("click", function(e) {
    if (e.target.className && typeof e.target.className === 'string' && e.target.className.indexOf("custom-modal") !== -1) {
      e.target.style.display = "none";
    }
  });
});
</script>

<?php include 'footer.php'; ?>
