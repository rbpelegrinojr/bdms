<?php
include 'include/db.php';

// =============================
// HANDLE ACTIONS BEFORE OUTPUT
// (DO NOT include header.php yet)
// =============================

// -----------------------------
// ADD NEW RHU USER (ADMIN FORM)
// -----------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_rhu_user'])) {

    // Basic sanitize
    $center_name    = mysqli_real_escape_string($con, isset($_POST['center_name']) ? $_POST['center_name'] : '');
    $address        = mysqli_real_escape_string($con, isset($_POST['address']) ? $_POST['address'] : '');
    $city           = mysqli_real_escape_string($con, isset($_POST['city']) ? $_POST['city'] : '');
    $province       = mysqli_real_escape_string($con, isset($_POST['province']) ? $_POST['province'] : '');
    $contact_person = mysqli_real_escape_string($con, isset($_POST['contact_person']) ? $_POST['contact_person'] : '');
    $phone          = mysqli_real_escape_string($con, isset($_POST['phone']) ? $_POST['phone'] : '');
    $email          = mysqli_real_escape_string($con, isset($_POST['email']) ? $_POST['email'] : '');
    $username       = mysqli_real_escape_string($con, isset($_POST['username']) ? $_POST['username'] : '');
    $status         = mysqli_real_escape_string($con, isset($_POST['status']) ? $_POST['status'] : '');

    $password_raw   = isset($_POST['password']) ? $_POST['password'] : '';

    // Optional geo
    $lat = isset($_POST['latitude']) ? trim($_POST['latitude']) : '';
    $lng = isset($_POST['longitude']) ? trim($_POST['longitude']) : '';

    // Validation (minimal)
    if ($center_name === '' || $contact_person === '' || $email === '' || $username === '' || $password_raw === '') {
        header("Location: rhu_users_view.php?err=" . urlencode("Please fill out all required fields."));
        exit;
    }

    // Validate status
    $allowedStatus = array('Approved', 'Pending', 'Rejected');
    if (!in_array($status, $allowedStatus)) {
        $status = 'Pending';
    }

    // Check duplicates (username OR email)
    $dup_q = mysqli_query($con, "SELECT rhu_id FROM rhu_users WHERE username='$username' OR email='$email' LIMIT 1");
    if ($dup_q && mysqli_num_rows($dup_q) > 0) {
        header("Location: rhu_users_view.php?err=" . urlencode("Username or Email already exists."));
        exit;
    }

    // Hash password
    $password_hash = password_hash($password_raw, PASSWORD_BCRYPT);

    $lat_val = ($lat === '') ? 'NULL' : "'" . mysqli_real_escape_string($con, $lat) . "'";
    $lng_val = ($lng === '') ? 'NULL' : "'" . mysqli_real_escape_string($con, $lng) . "'";

    $sql = "
        INSERT INTO rhu_users
        (center_name, contact_person, email, phone, address, city, province,
         latitude, longitude, username, password, status, created_at)
        VALUES (
          '$center_name',
          '$contact_person',
          '$email',
          '$phone',
          '$address',
          '$city',
          '$province',
          $lat_val,
          $lng_val,
          '$username',
          '$password_hash',
          '$status',
          NOW()
        )
    ";

    if (mysqli_query($con, $sql)) {
        header("Location: rhu_users_view.php?msg=" . urlencode("New RHU user added successfully."));
        exit;
    } else {
        header("Location: rhu_users_view.php?err=" . urlencode("Error adding RHU user: " . mysqli_error($con)));
        exit;
    }
}

// -----------------------------
// APPROVE / REJECT (EXISTING)
// -----------------------------
if (isset($_GET['action']) && isset($_GET['id'])) {
    $rhu_id = (int) $_GET['id'];

    if ($_GET['action'] === 'approve') {
        mysqli_query($con, "UPDATE rhu_users SET status='Approved' WHERE rhu_id='$rhu_id'");
        header("Location: rhu_users_view.php?msg=" . urlencode("RHU account approved."));
        exit;
    } elseif ($_GET['action'] === 'reject') {
        mysqli_query($con, "UPDATE rhu_users SET status='Rejected' WHERE rhu_id='$rhu_id'");
        header("Location: rhu_users_view.php?msg=" . urlencode("RHU account rejected."));
        exit;
    } else {
        header("Location: rhu_users_view.php");
        exit;
    }
}

// =============================
// NOW we can output HTML safely
// =============================
include 'header.php';

// Fetch all RHU users
$rhu_q = mysqli_query($con, "SELECT * FROM rhu_users ORDER BY created_at DESC");
?>

<div class="col-lg-12 grid-margin stretch-card">
  <div class="card">
    <div class="card-body">

      <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
        <div>
          <h4 class="card-title" style="margin-bottom:4px;">RHU / Health Center Users</h4>
          <p class="card-description" style="margin-bottom:0;">
            Approve or reject RHU accounts submitted via registration form.
          </p>
        </div>

        <!-- ADD BUTTON -->
        <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#addRhuModal">
          + Add RHU User
        </button>
      </div>

      <!-- Alerts -->
      <?php if (isset($_GET['msg'])): ?>
        <div class="alert alert-success mt-3">
          <?php echo htmlspecialchars($_GET['msg']); ?>
        </div>
      <?php endif; ?>
      <?php if (isset($_GET['err'])): ?>
        <div class="alert alert-danger mt-3">
          <?php echo htmlspecialchars($_GET['err']); ?>
        </div>
      <?php endif; ?>

      <div class="table-responsive mt-3">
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
              <!-- <th>Action</th> -->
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
                  if (!empty($row['city'])) $addr .= ', ' . $row['city'];
                  if (!empty($row['province'])) $addr .= ', ' . $row['province'];
                  echo htmlspecialchars($addr);
                  ?>
                </td>
                <td class="text-center">
                  <?php if ($status == 'Approved'): ?>
                    <span class="badge badge-success">Approved</span>
                  <?php elseif ($status == 'Pending'): ?>
                    <span class="badge badge-warning">Pending</span>
                  <?php else: ?>
                    <span class="badge badge-danger">Rejected</span>
                  <?php endif; ?>
                </td>
                <td><?php echo htmlspecialchars($row['username']); ?></td>

                <td style="display:none;" class="text-center">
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
          <?php } ?>
          </tbody>
        </table>
      </div>

    </div>
  </div>
</div>

<!-- ==========================================
     MODAL: ADD RHU USER
=========================================== -->
<div class="modal fade" id="addRhuModal" tabindex="-1" role="dialog" aria-labelledby="addRhuModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <form method="POST" action="rhu_users_view.php">
      <input type="hidden" name="add_rhu_user" value="1">

      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="addRhuModalLabel">Add RHU / Health Center User</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>

        <div class="modal-body">

          <h6 class="mb-2">Center Information</h6>
          <div class="row">
            <div class="col-md-6 form-group">
              <label>Center / RHU Name <span class="text-danger">*</span></label>
              <input type="text" name="center_name" class="form-control" required>
            </div>
            <div class="col-md-6 form-group">
              <label>Status</label>
              <select name="status" class="form-control">
                <option value="Approved" selected>Approved</option>
              </select>
            </div>

            <div class="col-md-6 form-group">
              <label>Address</label>
              <input type="text" name="address" class="form-control">
            </div>
            <div class="col-md-3 form-group">
              <label>City / Municipality</label>
              <input type="text" name="city" class="form-control">
            </div>
            <div class="col-md-3 form-group">
              <label>Province</label>
              <input type="text" name="province" class="form-control">
            </div>
          </div>

          <hr>

          <h6 class="mb-2">Contact Person</h6>
          <div class="row">
            <div class="col-md-6 form-group">
              <label>Contact Person <span class="text-danger">*</span></label>
              <input type="text" name="contact_person" class="form-control" required>
            </div>
            <div class="col-md-3 form-group">
              <label>Phone</label>
              <input type="text" name="phone" class="form-control">
            </div>
            <div class="col-md-3 form-group">
              <label>Email <span class="text-danger">*</span></label>
              <input type="email" name="email" class="form-control" required>
            </div>
          </div>

          <hr>

          <h6 class="mb-2">Account Details</h6>
          <div class="row">
            <div class="col-md-6 form-group">
              <label>Username <span class="text-danger">*</span></label>
              <input type="text" name="username" class="form-control" required>
            </div>
            <div class="col-md-6 form-group">
              <label>Password <span class="text-danger">*</span></label>
              <input type="password" name="password" class="form-control" required>
            </div>
          </div>

          <hr>

          <h6 class="mb-2">Geotag (optional)</h6>
          <div class="row">
            <div class="col-md-6 form-group">
              <label>Latitude</label>
              <input type="text" name="latitude" class="form-control" placeholder="e.g. 11.435514">
            </div>
            <div class="col-md-6 form-group">
              <label>Longitude</label>
              <input type="text" name="longitude" class="form-control" placeholder="e.g. 122.869550">
            </div>
          </div>

          <small class="text-muted">
            Note: This admin form doesn’t use the clickable map. You can type lat/lng or leave blank.
          </small>

        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Save RHU User</button>
        </div>
      </div>
    </form>
  </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>

<?php include 'footer.php'; ?>