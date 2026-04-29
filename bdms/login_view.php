<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>Blood Donor Management System</title>

  <!-- Base CSS -->
  <link rel="stylesheet" href="assets/vendors/typicons/typicons.css">
  <link rel="stylesheet" href="assets/vendors/css/vendor.bundle.base.css">
  <link rel="stylesheet" href="assets/css/style.css">

  <link rel="shortcut icon" href="assets/images/favicon.ico" />

  <!-- Custom Style -->
  <style>
    /* ===== Background with opacity overlay ===== */
    body {
      position: relative;
      min-height: 100vh;
      font-family: "Poppins", sans-serif;
      overflow: hidden;
    }

    /* Background image and dark overlay */
    body::before {
      content: "";
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: url('assets/cover.jpg') no-repeat center center fixed;
      background-size: cover;
      opacity: 0.6; /* Adjust the opacity here (0 = transparent, 1 = full) */
      z-index: -2;
    }

    body::after {
      content: "";
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background-color: rgba(0, 0, 0, 0.4); /* soft dark overlay */
      z-index: -1;
    }

    .auth-form-light {
      background: rgba(255, 255, 255, 0.93);
      backdrop-filter: blur(8px);
      border-radius: 16px;
      box-shadow: 0 8px 20px rgba(0, 0, 0, 0.25);
    }

    .brand-logo {
      text-align: center;
      margin-bottom: 15px;
    }

    .brand-logo img {
      height: 140px;
      width: auto;
    }

    .system-title {
      text-align: center;
      font-size: 1.5rem;
      font-weight: 700;
      color: #b71c1c;
      letter-spacing: 0.5px;
      margin-bottom: 25px;
      text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.15);
    }

    .auth-form-btn {
      border-radius: 10px;
      font-weight: 600;
      letter-spacing: 1px;
    }

    .alert-container {
      margin-bottom: 15px;
    }

    .container-scroller {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      background: transparent !important;
    }

    .content-wrapper {
      background: transparent !important;
    }

    h6.fw-light {
      text-align: center;
      color: #444;
      margin-bottom: 20px;
    }

    .form-control {
      border-radius: 8px;
      padding: 12px 15px;
    }

    .form-control:focus {
      border-color: #dc3545;
      box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25);
    }

    .btn-danger {
      background-color: #c82333;
      border-color: #c82333;
    }

    .btn-danger:hover {
      background-color: #a71d2a;
      border-color: #a71d2a;
    }

    /* Force transparent backgrounds on wrappers */
.page-body-wrapper,
.full-page-wrapper,
.content-wrapper {
  background: transparent !important;
  background-color: transparent !important;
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

              <!-- Logo -->
              <div class="brand-logo">
                <img src="assets/bg.png" alt="Logo">
              </div>

              <!-- System Title -->
              <div class="system-title">
                Blood Donor Management System
              </div>

              <?php if (isset($_GET['error'])): ?>
                <div class="alert-container">
                  <div class="alert alert-danger alert-dismissible fade show shadow" role="alert" id="autoDismiss">
                    <?php echo htmlspecialchars($_GET['error']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                  </div>
                </div>
              <?php endif; ?>

              <h6 class="fw-light">Sign in to continue</h6>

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

            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Auto-Dismiss Alert -->
  <script>
    document.addEventListener("DOMContentLoaded", function() {
      var alertBox = document.getElementById("autoDismiss");
      if (alertBox) {
        setTimeout(function() {
          var bsAlert = new bootstrap.Alert(alertBox);
          bsAlert.close();
        }, 1500);
      }
    });
  </script>

  <!-- Base JS -->
  <script src="assets/vendors/js/vendor.bundle.base.js"></script>
  <script src="assets/js/off-canvas.js"></script>
  <script src="assets/js/hoverable-collapse.js"></script>
  <script src="assets/js/template.js"></script>
  <script src="assets/js/settings.js"></script>
  <script src="assets/js/todolist.js"></script>
</body>

</html>
