<?php
include 'include/db.php';
session_start();
// If session is empty, redirect
if (empty($_SESSION['username'])) {
    header('location: login_view.php');
    exit();
}

$username = $_SESSION['username'];
$admin_id  = $_SESSION['admin_id'];

$checkUser = "SELECT * FROM admin_tbl WHERE admin_id = '$admin_id' AND username = '$username' LIMIT 1";
$resultUser = $db->query($checkUser);

if (!$resultUser || $resultUser->num_rows == 0) {
    session_destroy();
    header('location: login_view.php?msg=account_deleted');
    exit();
}

// Handle logout
if (isset($_REQUEST['btnLogout'])) {
    session_destroy();
    header('location: login_view.php');
    exit();
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
  <!-- Required meta tags -->
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>Blood Donor Management System</title>
  <!-- base:css -->
  <link rel="stylesheet" href="assets/vendors/typicons/typicons.css">
  <link rel="stylesheet" href="assets/vendors/css/vendor.bundle.base.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css" integrity="sha512-2SwdPD6INVrV/lHTZbO2nodKhrnDdJK9/kg2XD1r9uGqPo1cUbujc+IYdlYdEErWNu69gVcYgdxlmVmzTWnetw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
  <!-- endinject -->
  <!-- plugin css for this page -->
  <!-- End plugin css for this page -->
  <!-- inject:css -->
  <link rel="stylesheet" href="assets/css/style.css">
  <!-- endinject -->
  <link rel="shortcut icon" href="assets/images/favicon.ico" />
  <style type="text/css">
  	.navbar .navbar-brand-wrapper{
  		background: #aa3737;
  	}
  	.navbar {
  		border-bottom: 4px solid #32a98f;
  	}

  	.navbar .navbar-menu-wrapper{
  		background: #32a98f;
  	}
  </style>
  <script>
    function updateDateTime() {
      const now = new Date();
      const options = {
        weekday: 'long',   // e.g. Monday
        year: 'numeric',   // e.g. 2025
        month: 'long',     // e.g. September
        day: 'numeric',    // e.g. 13
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit'
      };
      document.getElementById("datetime").textContent = 
        now.toLocaleDateString("en-US", options);
    }

    // Update every second
    setInterval(updateDateTime, 1000);
    updateDateTime(); // Initial call
  </script>
</head>

<body>
  <div class="container-scroller">
    <!-- partial:partials/_navbar.html -->
    <nav class="navbar col-lg-12 col-12 p-0 fixed-top d-flex flex-row">
      <div class="navbar-brand-wrapper d-flex justify-content-center" style="background-color: #32a98f;">
        <div class="navbar-brand-inner-wrapper d-flex justify-content-between align-items-center w-100">
          <a class="navbar-brand brand-logo" href="index.php"><img src="assets/bg.png" alt="logo" style="height: 70px; width: 70px;"/></a>
          <a class="navbar-brand brand-logo-mini" href="index.php"><img src="assets/images/logo-mini.svg" alt="logo"/></a>
          <button class="navbar-toggler navbar-toggler align-self-center" type="button" data-toggle="minimize">
            <span class="fa fa-bars"></span>
          </button>
        </div>
      </div>
      <div class="navbar-menu-wrapper d-flex align-items-center justify-content-end">
        <h2 style="color: white;" class="nav-profile-name">Blood Donor Management System</h2>
        <ul class="navbar-nav navbar-nav-right">
          <li class="nav-item nav-date dropdown">
            <a class="nav-link d-flex justify-content-center align-items-center" href="javascript:;">
              <h6 class="date mb-0" style="color: white;" id="datetime"></h6>
              <i class="fa fa-calendar" style="color: white;"></i>
            </a>
          </li>
          <li class="nav-item dropdown me-0">
            <a class="nav-link count-indicator dropdown-toggle d-flex align-items-center justify-content-center" id="notificationDropdown" href="#" data-bs-toggle="dropdown">
              <i class="fa fa-user mx-0" style="color: white;"></i>
            </a>
            <div class="dropdown-menu dropdown-menu-right navbar-dropdown preview-list" aria-labelledby="notificationDropdown">
              <!-- <a class="dropdown-item preview-item">
                <div class="preview-thumbnail">
                  <div class="preview-icon bg-success">
                    <i class="typcn typcn-info mx-0"></i>
                  </div>
                </div>
                <div class="preview-item-content">
                  <h6 class="preview-subject fw-normal">Application Error</h6>
                  <p class="fw-light small-text mb-0 text-muted">
                    Just now
                  </p>
                </div>
              </a>
              <a class="dropdown-item preview-item">
                <div class="preview-thumbnail">
                  <div class="preview-icon bg-warning">
                    <i class="typcn typcn-cog-outline mx-0"></i>
                  </div>
                </div>
                <div class="preview-item-content">
                  <h6 class="preview-subject fw-normal">Settings</h6>
                  <p class="fw-light small-text mb-0 text-muted">
                    Private message
                  </p>
                </div>
              </a> -->
              <a class="dropdown-item preview-item">
                <div class="preview-thumbnail">
                  <div class="preview-icon bg-info">
                    <i class="fa fa-arrow-right-from-bracket mx-0"></i>
                  </div>
                </div>
                <div class="preview-item-content" onclick="window.location.href='index.php?btnLogout=1'">
                  <h6 class="preview-subject fw-normal">Logout</h6>
                </div>
              </a>
            </div>
          </li>
        </ul>
        <button class="navbar-toggler navbar-toggler-right d-lg-none align-self-center" type="button" data-toggle="offcanvas">
          <span class="typcn typcn-th-menu"></span>
        </button>
      </div>
    </nav>
    <!-- partial -->
    <div class="container-fluid page-body-wrapper">      
      <!-- partial:partials/_sidebar.html -->
      <nav class="sidebar sidebar-offcanvas" id="sidebar">
        <ul class="nav">
          <li class="nav-item">
            <a class="nav-link" href="index.php">
              <i class="fa fa-dashboard menu-icon"></i>
              <span class="menu-title">Dashboard</span>
              <!-- <div class="badge badge-danger">new</div> -->
            </a>
          </li> 
          <li class="nav-item">
            <a class="nav-link" href="donors_view.php">
              <i class="fa fa-people-arrows menu-icon"></i>
              <span class="menu-title">Donors</span>
              <!-- <div class="badge badge-danger">new</div> -->
            </a>
          </li>    
          <li class="nav-item">
            <a class="nav-link" data-bs-toggle="collapse" href="#ui-basic" aria-expanded="false" aria-controls="ui-basic">
              <i class="fa fa-users menu-icon"></i>
              <span class="menu-title">Users</span>
            </a>
            <div class="collapse" id="ui-basic">
              <ul class="nav flex-column sub-menu">
                <li class="nav-item">
                    <a class="nav-link" href="rhu_users_view.php">
                      <i class="fa fa-clinic-medical menu-icon"></i>
                      <span class="menu-title">RHU Users</span>
                    </a>
                </li>

                <li class="nav-item"> <a class="nav-link" href="hospitals_view.php">Hospitals</a></li>
              </ul>
            </div>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="graphs_view.php">
              <i class="fa fa-chart-pie menu-icon"></i>
              <span class="menu-title">Graphs</span>
              <!-- <div class="badge badge-danger">new</div> -->
            </a>
          </li>       
          <li class="nav-item">
            <a class="nav-link" href="donation_requests_view.php">
              <i class="fa fa-book menu-icon"></i>
              <span class="menu-title">Donation Requests</span>
              <!-- <div class="badge badge-danger">new</div> -->
            </a>
          </li>    
          <!-- <li class="nav-item">
            <a class="nav-link" href="#">
              <i class="fa fa-book menu-icon"></i>
              <span class="menu-title">Reports</span>
             
            </a>
          </li>    --> 
          <!-- <li class="nav-item">
            <a class="nav-link" data-bs-toggle="collapse" href="#ui-basic" aria-expanded="false" aria-controls="ui-basic">
              <i class="fa fa-book menu-icon"></i>
              <span class="menu-title">Donors</span>
            </a>
            <div class="collapse" id="ui-basic">
              <ul class="nav flex-column sub-menu">
                <li class="nav-item"> <a class="nav-link" href="pages/ui-features/buttons.html">Buttons</a></li>
                <li class="nav-item"> <a class="nav-link" href="pages/ui-features/dropdowns.html">Dropdowns</a></li>              
                <li class="nav-item"> <a class="nav-link" href="pages/ui-features/typography.html">Typography</a></li>
              </ul>
            </div>
          </li> -->
        </ul>
      </nav>
      <!-- partial -->
      <div class="main-panel">
        <div class="content-wrapper">