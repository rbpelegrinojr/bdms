<?php include 'header_rhu.php'; ?>

<div class="row">
  <div class="col-md-12 grid-margin stretch-card">
    <div class="card">
      <div class="card-body">
        <h4 class="card-title">Blood Donor Geotags</h4>
        <p class="card-description">
          Map of donors with registered coordinates (from donor registration / geotagging).
        </p>
        <div id="donorMap" style="height: 520px; border-radius: 10px;"></div>

        <h5 class="mt-4">Donor Coordinates</h5>
        <div class="table-responsive">
          <table class="table table-sm table-bordered">
            <thead class="text-center">
              <tr>
                <th>Donor Name</th>
                <th>Blood Type</th>
                <th>Address</th>
                <th>Latitude</th>
                <th>Longitude</th>
              </tr>
            </thead>
            <tbody>
              <?php
              $don_q = mysqli_query($con,"
                SELECT d.donor_id, d.fname, d.mname, d.lname, d.suffix, d.blood_type,
                       l.address, l.city, l.latitude, l.longitude
                FROM donors d
                LEFT JOIN locations l ON d.donor_id = l.donor_id
                WHERE d.rhu_id = '$rhu_id'
                  AND d.approval_status = 'Approved'
                  AND l.latitude IS NOT NULL AND l.latitude <> ''
                  AND l.longitude IS NOT NULL AND l.longitude <> ''
                ORDER BY d.lname, d.fname
              ");

              while ($d = mysqli_fetch_assoc($don_q)) {
                  $fullname = trim($d['fname'].' '.$d['mname'].' '.$d['lname'].' '.$d['suffix']);
                  $full_addr = $d['address'];
                  if (!empty($d['city'])) {
                      $full_addr .= ', '.$d['city'];
                  }
              ?>
              <tr>
                <td><?php echo htmlspecialchars($fullname); ?></td>
                <td><?php echo htmlspecialchars($d['blood_type']); ?></td>
                <td><?php echo htmlspecialchars($full_addr); ?></td>
                <td><?php echo htmlspecialchars($d['latitude']); ?></td>
                <td><?php echo htmlspecialchars($d['longitude']); ?></td>
              </tr>
              <?php } ?>
            </tbody>
          </table>
        </div>

      </div>
    </div>
  </div>
</div>

<link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>

<script>
  var map = L.map('donorMap').setView([11.4664237, 122.8730038], 10);

  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 18,
    attribution: '© OpenStreetMap'
  }).addTo(map);

  var donorIcon = L.icon({
    iconUrl: 'https://cdn-icons-png.flaticon.com/512/616/616490.png', // drop of blood icon
    iconSize: [30, 30],
    iconAnchor: [15, 30],
    popupAnchor: [0, -25]
  });

  <?php
  mysqli_data_seek($don_q, 0);
  $don_q2 = mysqli_query($con,"
    SELECT d.rhu_id, d.donor_id, d.fname, d.mname, d.lname, d.suffix, d.blood_type,
           l.address, l.city, l.latitude, l.longitude
    FROM donors d
    LEFT JOIN locations l ON d.donor_id = l.donor_id
    WHERE d.rhu_id = '$rhu_id' AND l.latitude IS NOT NULL AND l.latitude <> ''
      AND l.longitude IS NOT NULL AND l.longitude <> ''
    ORDER BY d.lname, d.fname
  ");
  while ($d = mysqli_fetch_assoc($don_q2)) {
      $fullname = addslashes(trim($d['fname'].' '.$d['mname'].' '.$d['lname'].' '.$d['suffix']));
      $blood    = addslashes($d['blood_type']);
      $addr     = $d['address'];
      if (!empty($d['city'])) {
          $addr .= ', '.$d['city'];
      }
      $addr_js  = addslashes($addr);
      $lat      = $d['latitude'];
      $lon      = $d['longitude'];

      echo "
      (function(){
        var marker = L.marker([$lat, $lon], { icon: donorIcon }).addTo(map);
        var popupHtml = '<b>{$fullname}</b><br>Blood Type: {$blood}<br>{$addr_js}';
        marker.bindPopup(popupHtml);
        marker.bindTooltip('{$fullname} ({$blood})', {direction: 'top'});
      })();
      ";
  }
  ?>
</script>

<?php include 'footer_rhu.php'; ?>
