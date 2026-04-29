<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>RHU Login - Blood Donation Management System</title>

  <link rel="stylesheet" href="../assets/vendors/typicons/typicons.css">
  <link rel="stylesheet" href="../assets/vendors/css/vendor.bundle.base.css">
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="shortcut icon" href="../assets/images/favicon.ico" />

  <style>
    body {
      position: relative;
      min-height: 100vh;
      font-family: "Poppins", sans-serif;
      overflow: hidden;
    }
    body::before {
      content: "";
      position: fixed;
      top: 0; left: 0;
      width: 100%; height: 100%;
      background: url('../assets/cover.jpg') no-repeat center center fixed;
      background-size: cover;
      opacity: 0.6;
      z-index: -2;
    }
    body::after {
      content: "";
      position: fixed;
      top: 0; left: 0;
      width: 100%; height: 100%;
      background-color: rgba(0,0,0,0.4);
      z-index: -1;
    }
    .auth-form-light {
      background: rgba(255,255,255,0.93);
      backdrop-filter: blur(8px);
      border-radius: 16px;
      box-shadow: 0 8px 20px rgba(0,0,0,0.25);
    }
    .brand-logo img {
      height: 120px;
    }
    .system-title {
      text-align: center;
      font-size: 1.5rem;
      font-weight: 700;
      color: #b71c1c;
      margin-bottom: 8px;
    }
    .sub-title {
      text-align: center;
      font-size: 0.95rem;
      color: #555;
      margin-bottom: 20px;
    }
    .container-scroller,
    .page-body-wrapper,
    .full-page-wrapper,
    .content-wrapper {
      background: transparent !important;
    }
  </style>
</head>
<body>
<div class="container-scroller">
  <div class="container-fluid page-body-wrapper full-page-wrapper">
    <div class="content-wrapper d-flex align-items-center auth px-0">
      <div class="row w-100 mx-0 justify-content-center">
        <div class="col-lg-4 col-md-6 col-sm-10">
          <div class="auth-form-light py-5 px-4 px-sm-5">
            <div class="brand-logo text-center mb-2">
              <img src="../assets/bg.png" alt="Logo">
            </div>
            <div class="system-title">Blood Donation Management System</div>
            <div class="sub-title">RHU / Health Center Portal</div>

            <?php if (isset($_GET['error'])): ?>
              <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($_GET['error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
              </div>
            <?php endif; ?>

            <?php if (isset($_GET['msg'])): ?>
              <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($_GET['msg']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
              </div>
            <?php endif; ?>

            <h6 class="fw-light text-center mb-3">Sign in to access RHU dashboard</h6>

            <form class="pt-3" action="login.php" method="POST">
              <div class="form-group mb-3">
                <input type="text" class="form-control form-control-lg" name="username" required placeholder="Username">
              </div>
              <div class="form-group mb-4">
                <input type="password" class="form-control form-control-lg" name="password" required placeholder="Password">
              </div>
              <div class="mt-3 d-grid gap-2">
                <button class="btn btn-block btn-danger btn-lg fw-medium auth-form-btn" name="login">SIGN IN</button>
              </div>
            </form>

            <hr>
            <!-- <p class="text-center mb-0">
              No account yet?
              <a href="register_view.php">Register RHU / Health Center</a>
            </p> -->

          </div>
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
