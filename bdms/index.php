<?php include 'header.php'; ?>
<div class="row">
    <div class="col-md-4 grid-margin stretch-card">
      <div class="card">
        <div class="card-body">
          <div class="d-flex align-items-center justify-content-between justify-content-md-center justify-content-xl-between flex-wrap mb-4">
            <div>
              <p class="mb-2 text-md-center text-lg-left">Total Donors</p>
              <h1 class="mb-0">
                <?php
                $resTotalDonors = mysqli_query($con, "SELECT COUNT(*) AS cnt FROM donors WHERE approval_status = 'Approved'");
                $rowTotalDonors = mysqli_fetch_assoc($resTotalDonors);
                echo (int)$rowTotalDonors['cnt'];
                ?>
              </h1>

            </div>
            <i class="fa fa-people-arrows icon-xl text-secondary"></i>
          </div>
          <canvas id="expense-chart" height="59" width="223"></canvas>
        </div>
      </div>
    </div>

    <div class="col-md-4 grid-margin stretch-card">
      <div class="card">
        <div class="card-body">
          <div class="d-flex align-items-center justify-content-between justify-content-md-center justify-content-xl-between flex-wrap mb-4">
            <div>
              <p class="mb-2 text-md-center text-lg-left"> Blood Donation Hospital</p>
              <h1 class="mb-0">
                <?php echo mysqli_num_rows(mysqli_query($con, "SELECT * FROM hospitals")); ?>
              </h1>
            </div>
            <i class="fa fa-hospital icon-xl text-secondary"></i>
          </div>
          <canvas id="budget-chart" height="59" width="223"></canvas>
        </div>
      </div>
    </div>

    <div class="col-md-4 grid-margin stretch-card">
      <div class="card">
        <div class="card-body">
          <div class="d-flex align-items-center justify-content-between justify-content-md-center justify-content-xl-between flex-wrap mb-4">
            <div>
              <p class="mb-2 text-md-center text-lg-left">Total RHU Users</p>
              <h1 class="mb-0"><?php echo mysqli_num_rows(mysqli_query($con, "SELECT * FROM rhu_users")); ?></h1>
            </div>
            <i class="fa fa-users icon-xl text-secondary"></i>
          </div>
          <canvas id="balance-chart" height="59" width="223"></canvas>
        </div>
      </div>
    </div>
</div>

<!-- Leaflet Map Section -->
<div class="row mt-4">
  <div class="col-md-12 grid-margin stretch-card">
    <div class="card">
      <div class="card-body">
        <h4 class="card-title">Hospital Geotags</h4>
        <div id="hospitalMap" style="height: 500px; border-radius: 10px;"></div>

        <!-- Coordinates list -->
        <h5 class="mt-4">Hospital Coordinates</h5>
        <div class="table-responsive">
          <table class="table table-sm table-bordered">
            <thead class="text-center">
              <tr>
                <th>Hospital Name</th>
                <th>Type</th>
                <th>Address</th>
                <th>Latitude</th>
                <th>Longitude</th>
              </tr>
            </thead>
            <tbody>
              <?php
              $hosp_table_q = mysqli_query($con, "SELECT * FROM hospitals ORDER BY hospital_name ASC");
              while ($h = mysqli_fetch_assoc($hosp_table_q)) {
                  $name     = $h['hospital_name'];
                  $type     = $h['hospital_type'];
                  $lat      = $h['latitude'];
                  $lon      = $h['longitude'];

                  $full_addr = $h['address'];
                  if (!empty($h['city'])) {
                      $full_addr .= ', ' . $h['city'];
                  }
                  if (!empty($h['province'])) {
                      $full_addr .= ', ' . $h['province'];
                  }
              ?>
              <tr>
                <td><?php echo htmlspecialchars($name); ?></td>
                <td><?php echo htmlspecialchars($type); ?></td>
                <td><?php echo htmlspecialchars($full_addr); ?></td>
                <td><?php echo htmlspecialchars($lat != '' ? $lat : 'N/A'); ?></td>
                <td><?php echo htmlspecialchars($lon != '' ? $lon : 'N/A'); ?></td>
              </tr>
              <?php } ?>
            </tbody>
          </table>
        </div>

      </div>
    </div>
  </div>
</div>

<!-- Leaflet.js CSS & JS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>

<script>
  // Initialize map (center on Capiz/Panay; adjust as you like)
  var map = L.map('hospitalMap').setView([11.4664237, 122.8730038], 10);

  // Add OpenStreetMap tiles
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 18,
    attribution: '© OpenStreetMap'
  }).addTo(map);

  // Custom hospital icon
  // You can replace iconUrl with your own local icon file if you prefer
  var hospitalIcon = L.icon({
    iconUrl: 'https://cdn-icons-png.flaticon.com/512/2966/2966327.png', // hospital icon PNG
    iconSize:     [32, 32], // size of the icon
    iconAnchor:   [16, 32], // point of the icon which will correspond to marker's location
    popupAnchor:  [0, -28]  // point from which the popup should open relative to the iconAnchor
  });

  <?php
    // Add hospital markers with type tooltip/popup
    $loc_query = mysqli_query($con, "
      SELECT hospital_name, hospital_type, address, city, province, latitude, longitude
      FROM hospitals
      WHERE latitude IS NOT NULL AND latitude <> '' AND longitude IS NOT NULL AND longitude <> ''
    ");
    while ($row = mysqli_fetch_assoc($loc_query)) {
        $lat   = $row['latitude'];
        $lon   = $row['longitude'];
        $name  = addslashes($row['hospital_name']);
        $type  = addslashes($row['hospital_type']);

        $full_addr = $row['address'];
        if (!empty($row['city'])) {
            $full_addr .= ', ' . $row['city'];
        }
        if (!empty($row['province'])) {
            $full_addr .= ', ' . $row['province'];
        }
        $full_addr_js = addslashes($full_addr);

        echo "
          (function() {
            var marker = L.marker([$lat, $lon], { icon: hospitalIcon }).addTo(map);
            var popupHtml = '<b>{$name}</b><br>Type: {$type}<br>{$full_addr_js}';
            marker.bindPopup(popupHtml); // opens on click
            marker.bindTooltip('{$name} ({$type} Hospital)', {direction: 'top'}); // hover tooltip with name + type
          })();
        ";
    }
  ?>
</script>

<?php include 'footer.php'; ?>
