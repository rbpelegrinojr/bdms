<?php
include '../include/db.php';
session_start();

if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($con, $_POST['username']);
    $password = $_POST['password'];

    $q = mysqli_query($con, "SELECT * FROM rhu_users WHERE username='$username' LIMIT 1");
    if ($q && mysqli_num_rows($q) == 1) {
        $user = mysqli_fetch_assoc($q);

        if ($user['status'] !== 'Approved') {
            header("Location: login_view.php?error=" . urlencode("Your account is not yet approved."));
            exit;
        }

        if (password_verify($password, $user['password'])) {
            // Set RHU session vars (separate from admin)
            $_SESSION['rhu_id']        = $user['rhu_id'];
            $_SESSION['rhu_username']  = $user['username'];
            $_SESSION['rhu_center']    = $user['center_name'];

            header("Location: index.php");
            exit;
        } else {
            header("Location: login_view.php?error=" . urlencode("Invalid username or password."));
            exit;
        }
    } else {
        header("Location: login_view.php?error=" . urlencode("Invalid username or password."));
        exit;
    }
} else {
    header("Location: login_view.php");
    exit;
}
