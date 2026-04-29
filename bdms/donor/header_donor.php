<?php
include '../include/db.php';
session_start();

if (empty($_SESSION['donor_user_id']) || empty($_SESSION['donor_username'])) {
    header('Location: login_view.php');
    exit;
}

$donor_user_id = $_SESSION['donor_user_id'];
$donor_username = $_SESSION['donor_username'];
$donor_rhu_center = isset($_SESSION['donor_rhu_center']) ? $_SESSION['donor_rhu_center'] : 'RHU';

$check = mysqli_query($con, "SELECT donor_user_id FROM donor_users WHERE donor_user_id='$donor_user_id' AND status='Active' LIMIT 1");
if (!$check || mysqli_num_rows($check) == 0) {
    session_destroy();
    header('Location: login_view.php?error=' . urlencode('Account not found or inactive.'));
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Donor Portal - Blood Donation Management System</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <link rel="stylesheet" href="../assets/vendors/typicons/typicons.css">
  <link rel="stylesheet" href="../assets/vendors/css/vendor.bundle.base.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="shortcut icon" href="../assets/images/favicon.ico" />

  <style>
    .navbar .navbar-brand-wrapper{
      background: #aa3737;
    }
    .navbar {
      border-bottom: 4px solid #32a98f;
    }
    .navbar .navbar-menu-wrapper{
      background: #aa3737;
    }
  </style>

  <script>
    function updateDateTime() {
      const now = new Date();
      const options = {
        weekday: 'long',
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit'
      };
      var el = document.getElementById("datetime");
      if (el) {
        el.textContent = now.toLocaleDateString("en-US", options);
      }
    }
    setInterval(updateDateTime, 1000);
    document.addEventListener("DOMContentLoaded", updateDateTime);
  </script>
</head>
<body>
<div class="container-scroller">
  <nav class="navbar col-lg-12 col-12 p-0 fixed-top d-flex flex-row">
    <div class="navbar-brand-wrapper d-flex justify-content-center"  style="background-color: #32a98f;">
      <div class="navbar-brand-inner-wrapper d-flex justify-content-between align-items-center w-100">
        <a class="navbar-brand brand-logo" href="approval_form.php">
          <img src="../assets/bg.png" alt="logo" style="height: 70px; width: 70px;"/>
        </a>
        <a class="navbar-brand brand-logo-mini" href="approval_form.php">
          <img src="../assets/images/logo-mini.svg" alt="logo"/>
        </a>
        <button class="navbar-toggler navbar-toggler align-self-center" type="button" data-toggle="minimize">
          <span class="fa fa-bars"></span>
        </button>
      </div>
    </div>
    <div class="navbar-menu-wrapper d-flex align-items-center justify-content-end" style="background-color: #32a98f;">
      <h4 style="color: white;" class="nav-profile-name">
        Donor Portal – <?php echo htmlspecialchars($donor_rhu_center); ?>
      </h4>
      <ul class="navbar-nav navbar-nav-right">
        <li class="nav-item nav-date dropdown">
          <a class="nav-link d-flex justify-content-center align-items-center" href="javascript:;">
            <h6 class="date mb-0" style="color: white;" id="datetime"></h6>
            <i class="fa fa-calendar" style="color: white;"></i>
          </a>
        </li>
        <li class="nav-item dropdown me-0">
          <a class="nav-link count-indicator dropdown-toggle d-flex align-items-center justify-content-center"
             id="notificationDropdown" href="#" data-bs-toggle="dropdown">
            <i class="fa fa-user mx-0" style="color: white;"></i>
          </a>
          <div class="dropdown-menu dropdown-menu-right navbar-dropdown preview-list" aria-labelledby="notificationDropdown">
            <a class="dropdown-item preview-item">
              <div class="preview-thumbnail">
                <div class="preview-icon bg-info">
                  <i class="fa fa-arrow-right-from-bracket mx-0"></i>
                </div>
              </div>
              <div class="preview-item-content" onclick="window.location.href='logout.php'">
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

  <div class="container-fluid page-body-wrapper">
    <nav class="sidebar sidebar-offcanvas" id="sidebar">
      <ul class="nav">
        <li class="nav-item">
          <a class="nav-link" href="donation_history.php">
            <i class="fa fa-clock-rotate-left menu-icon"></i>
            <span class="menu-title">Donation History</span>
          </a>
        </li>

        <li class="nav-item">
          <a class="nav-link" href="approval_form.php">
            <i class="fa fa-id-card menu-icon"></i>
            <span class="menu-title">Donor Profile / Approval Form</span>
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="how_to_donate.php">
            <i class="fa fa-hand-holding-heart menu-icon"></i>
            <span class="menu-title">How to Donate</span>
          </a>
        </li>
      </ul>
    </nav>

    <div class="main-panel">
      <div class="content-wrapper">
