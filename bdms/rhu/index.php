<?php include 'header_rhu.php'; ?>

<div class="row">
  <div class="col-md-4 grid-margin stretch-card">
    <div class="card">
      <div class="card-body">
        <p class="mb-2">Total Donors</p>
        <h2 class="mb-0">
          <?php
          $donor_count = mysqli_num_rows(mysqli_query($con, "SELECT * FROM donors WHERE approval_status = 'Approved' AND rhu_id = '$rhu_id'"));
          echo $donor_count;
          ?>
        </h2>
      </div>
    </div>
  </div>

  <div class="col-md-4 grid-margin stretch-card">
    <div class="card">
      <div class="card-body">
        <p class="mb-2">Total Hospitals</p>
        <h2 class="mb-0">
          <?php
          $hosp_count = mysqli_num_rows(mysqli_query($con, "SELECT * FROM hospitals"));
          echo $hosp_count;
          ?>
        </h2>
      </div>
    </div>
  </div>

  <div class="col-md-4 grid-margin stretch-card">
    <div class="card">
      <div class="card-body">
        <p class="mb-2">Logged in as</p>
        <h4 class="mb-0"><?php echo htmlspecialchars($rhu_username); ?></h4>
        <small class="text-muted"><?php echo htmlspecialchars($rhu_center); ?></small>
      </div>
    </div>
  </div>
</div>

<div class="row mt-4">
  <div class="col-md-12">
    <div class="card">
      <div class="card-body">
        <h4 class="card-title">Quick Access</h4>
        <p>Use the Blood Pin Geotagging page to view donors on the map.</p>
        <a href="donor_map.php" class="btn btn-danger">Open Donor Map</a>
      </div>
    </div>
  </div>
</div>

<?php include 'footer_rhu.php'; ?>
