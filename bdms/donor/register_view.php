<?php include '../include/db.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Donor Registration - Blood Donation Management System</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <link rel="stylesheet" href="../assets/vendors/typicons/typicons.css">
  <link rel="stylesheet" href="../assets/vendors/css/vendor.bundle.base.css">
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="shortcut icon" href="../assets/images/favicon.ico" />

  <style>
    body {
      background-color: #f7f7f7;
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
    <div class="col-lg-6 col-md-8">
      <div class="card">
        <div class="card-body">
          <h3 class="mb-3 text-center">Donor Account Registration</h3>
          <p class="text-muted text-center mb-4">
            Create your donor account and select your RHU. After registration, you can log in and fill out your donor profile for approval.
          </p>

          <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-danger">
              <?php echo htmlspecialchars($_GET['error']); ?>
            </div>
          <?php endif; ?>

          <?php if (isset($_GET['msg'])): ?>
            <div class="alert alert-success">
              <?php echo htmlspecialchars($_GET['msg']); ?>
            </div>
          <?php endif; ?>

          <form action="register_save.php" method="POST">
            <div class="form-group mb-3">
              <label>Select RHU / Health Center</label>
              <select name="rhu_id" class="form-control" required>
                <option value="">-- Select RHU --</option>
                <?php
                $rhu_q = mysqli_query($con, "SELECT rhu_id, center_name, city, province 
                                             FROM rhu_users 
                                             WHERE status='Approved'
                                             ORDER BY center_name ASC");
                while ($r = mysqli_fetch_assoc($rhu_q)) {
                    $label = $r['center_name'];
                    if (!empty($r['city']))     $label .= ' - '.$r['city'];
                    if (!empty($r['province'])) $label .= ', '.$r['province'];
                    echo '<option value="'.$r['rhu_id'].'">'.htmlspecialchars($label).'</option>';
                }
                ?>
              </select>
            </div>

            <h5 class="mt-3">Account Details</h5>
            <div class="form-group mb-3">
              <label>Email</label>
              <input type="email" name="email" class="form-control" required>
            </div>
            <div class="form-group mb-3">
              <label>Phone Number</label>
              <input type="text" name="phone" class="form-control" required>
            </div>
            <div class="form-group mb-3">
              <label>Preferred Username</label>
              <input type="text" name="username" class="form-control" required>
            </div>
            <div class="form-group mb-3">
              <label>Password</label>
              <input type="password" name="password" class="form-control" required>
            </div>
            <div class="form-group mb-3">
              <label>Confirm Password</label>
              <input type="password" name="password_confirm" class="form-control" required>
            </div>

            <button type="submit" class="btn btn-danger btn-block mt-3">Register</button>
            <a href="login_view.php" class="btn btn-secondary btn-block mt-2">Back to Donor Login</a>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="../assets/vendors/js/vendor.bundle.base.js"></script>
<script src="../assets/js/off-canvas.js"></script>
<script src="../assets/js/hoverable-collapse.js"></script>
<script src="../assets/js/template.js"></script>
<script src="../assets/js/settings.js"></script>
<script src="../assets/js/todolist.js"></script>
</body>
</html>
