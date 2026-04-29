<?php
include 'include/db.php';
include 'header.php';

// Handle approve / reject
if (isset($_GET['action']) && isset($_GET['id'])) {
    $rhu_id = (int) $_GET['id'];
    if ($_GET['action'] === 'approve') {
        mysqli_query($con, "UPDATE rhu_users SET status='Approved' WHERE rhu_id='$rhu_id'");
    } elseif ($_GET['action'] === 'reject') {
        mysqli_query($con, "UPDATE rhu_users SET status='Rejected' WHERE rhu_id='$rhu_id'");
    }
    echo "<script>window.location.href='rhu_users_view.php';</script>";
    exit;
}

// Fetch all RHU users
$rhu_q = mysqli_query($con, "SELECT * FROM rhu_users ORDER BY created_at DESC");
?>

<div class="col-lg-12 grid-margin stretch-card">
  <div class="card">
    <div class="card-body">
      <h4 class="card-title">RHU / Health Center Users</h4>
      <p class="card-description">
        Approve or reject RHU accounts submitted via registration form.
      </p>
      <div class="table-responsive">
        <table class="table table-striped table-bordered">
          <thead class="text-center">
            <tr>
              <th>#</th>
              <th>Center Name</th>
              <th>Contact Person</th>
              <th>Email</th>
              <th>Phone</th>
              <th>Address</th>
              <th>Status</th>
              <th>Username</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
          <?php
          $i = 1;
          while ($row = mysqli_fetch_assoc($rhu_q)) {
              $id     = $row['rhu_id'];
              $status = $row['status'];
              ?>
              <tr>
                <td><?php echo $i++; ?></td>
                <td><?php echo htmlspecialchars($row['center_name']); ?></td>
                <td><?php echo htmlspecialchars($row['contact_person']); ?></td>
                <td><?php echo htmlspecialchars($row['email']); ?></td>
                <td><?php echo htmlspecialchars($row['phone']); ?></td>
                <td>
                  <?php
                  $addr = $row['address'];
                  if (!empty($row['city'])) {
                      $addr .= ', ' . $row['city'];
                  }
                  if (!empty($row['province'])) {
                      $addr .= ', ' . $row['province'];
                  }
                  echo htmlspecialchars($addr);
                  ?>
                </td>
                <td>
                  <?php if ($status == 'Approved'): ?>
                    <span class="badge badge-success">Approved</span>
                  <?php elseif ($status == 'Pending'): ?>
                    <span class="badge badge-warning">Pending</span>
                  <?php else: ?>
                    <span class="badge badge-danger">Rejected</span>
                  <?php endif; ?>
                </td>
                <td><?php echo htmlspecialchars($row['username']); ?></td>
                <td>
                  <?php if ($status == 'Pending'): ?>
                    <a href="rhu_users_view.php?action=approve&id=<?php echo $id; ?>"
                       class="btn btn-sm btn-success"
                       onclick="return confirm('Approve this RHU account?');">
                       Approve
                    </a>
                    <a href="rhu_users_view.php?action=reject&id=<?php echo $id; ?>"
                       class="btn btn-sm btn-danger"
                       onclick="return confirm('Reject this RHU account?');">
                       Reject
                    </a>
                  <?php elseif ($status == 'Approved'): ?>
                    <a href="rhu_users_view.php?action=reject&id=<?php echo $id; ?>"
                       class="btn btn-sm btn-outline-danger"
                       onclick="return confirm('Set this account to Rejected?');">
                       Set Rejected
                    </a>
                  <?php else: ?>
                    <a href="rhu_users_view.php?action=approve&id=<?php echo $id; ?>"
                       class="btn btn-sm btn-outline-success"
                       onclick="return confirm('Set this account to Approved?');">
                       Set Approved
                    </a>
                  <?php endif; ?>
                </td>
              </tr>
              <?php
          }
          ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php include 'footer.php'; ?>
