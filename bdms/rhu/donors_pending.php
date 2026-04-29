<?php include 'header_rhu.php'; ?>

<div class="row">
  <div class="col-md-12 grid-margin stretch-card">
    <div class="card">
      <div class="card-body">
        <h4 class="card-title">Pending Donors for <?php echo htmlspecialchars($rhu_center); ?></h4>
        <p class="card-description">
          These donors selected your RHU when they registered. Review and approve/reject them.
        </p>

        <?php if (isset($_GET['msg'])): ?>
          <div class="alert alert-info">
            <?php echo htmlspecialchars($_GET['msg']); ?>
          </div>
        <?php endif; ?>

        <div class="table-responsive">
          <table class="table table-bordered table-striped table-sm">
            <thead class="text-center">
              <tr>
                <th>#</th>
                <th>Donor Name</th>
                <th>Blood Type</th>
                <th>Age (approx)</th>
                <th>Availability</th>
                <th>Contact</th>
                <th>Location</th>
                <th>Status</th>
                <th style="width: 160px;">Action</th>
              </tr>
            </thead>
            <tbody>
            <?php
            // Get all pending donors for THIS RHU
            $sql = "
              SELECT d.donor_id,
                     d.fname, d.mname, d.lname, d.suffix,
                     d.blood_type, d.date_of_birth, d.availability,
                     d.approval_status,
                     c.phone_number, c.email,
                     l.address, l.city
              FROM donors d
              LEFT JOIN contacts c ON d.donor_id = c.donor_id
              LEFT JOIN locations l ON d.donor_id = l.donor_id
              WHERE d.rhu_id = '$rhu_id'
                AND d.approval_status = 'Pending'
              ORDER BY d.created_at DESC
            ";
            $res = mysqli_query($con, $sql);
            if ($res && mysqli_num_rows($res) > 0) {
              $i = 1;
              $today = new DateTime();
              while ($row = mysqli_fetch_assoc($res)) {
                $full_name = trim($row['fname'].' '.$row['mname'].' '.$row['lname'].' '.$row['suffix']);

                // Compute approximate age
                $age_str = 'N/A';
                if (!empty($row['date_of_birth']) && $row['date_of_birth'] != '0000-00-00') {
                  try {
                    $dob = new DateTime($row['date_of_birth']);
                    $age = $today->diff($dob)->y;
                    $age_str = $age . ' yrs';
                  } catch (Exception $e) {
                    $age_str = 'N/A';
                  }
                }

                $loc_str = $row['address'];
                if (!empty($row['city'])) {
                  if ($loc_str != '') $loc_str .= ', ';
                  $loc_str .= $row['city'];
                }

                $contact_str = $row['phone_number'];
                if (!empty($row['email'])) {
                  if ($contact_str != '') $contact_str .= ' / ';
                  $contact_str .= $row['email'];
                }
            ?>
              <tr>
                <td class="text-center"><?php echo $i++; ?></td>
                <td><?php echo htmlspecialchars($full_name); ?></td>
                <td class="text-center"><?php echo htmlspecialchars($row['blood_type']); ?></td>
                <td class="text-center"><?php echo htmlspecialchars($age_str); ?></td>
                <td><?php echo htmlspecialchars($row['availability']); ?></td>
                <td><?php echo htmlspecialchars($contact_str); ?></td>
                <td><?php echo htmlspecialchars($loc_str); ?></td>
                <td class="text-center">
                  <span class="badge bg-warning text-dark">
                    <?php echo htmlspecialchars($row['approval_status']); ?>
                  </span>
                </td>
                <td class="text-center">
                  <a href="donor_update_status.php?id=<?php echo $row['donor_id']; ?>&action=approve"
                     class="btn btn-success btn-sm"
                     onclick="return confirm('Approve this donor to donate under your RHU?');">
                    Approve
                  </a>
                  <a href="donor_update_status.php?id=<?php echo $row['donor_id']; ?>&action=reject"
                     class="btn btn-danger btn-sm mt-1"
                     onclick="return confirm('Reject this donor?');">
                    Reject
                  </a>
                </td>
              </tr>
            <?php
              }
            } else {
            ?>
              <tr>
                <td colspan="9" class="text-center text-muted">
                  No pending donors for your RHU at the moment.
                </td>
              </tr>
            <?php } ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include 'footer_rhu.php'; ?>
