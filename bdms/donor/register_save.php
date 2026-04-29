<?php
include '../include/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rhu_id   = (int) $_POST['rhu_id'];
    $email    = mysqli_real_escape_string($con, $_POST['email']);
    $phone    = mysqli_real_escape_string($con, $_POST['phone']);
    $username = mysqli_real_escape_string($con, $_POST['username']);
    $pass1    = $_POST['password'];
    $pass2    = $_POST['password_confirm'];

    if ($rhu_id <= 0) {
        header("Location: register_view.php?error=" . urlencode("Please select an RHU."));
        exit;
    }
    if ($pass1 !== $pass2) {
        header("Location: register_view.php?error=" . urlencode("Password and confirmation do not match."));
        exit;
    }

    // Check username uniqueness across donor_users
    $check = mysqli_query($con, "SELECT donor_user_id FROM donor_users WHERE username='$username' LIMIT 1");
    if ($check && mysqli_num_rows($check) > 0) {
        header("Location: register_view.php?error=" . urlencode("Username already taken."));
        exit;
    }

    $password_hash = password_hash($pass1, PASSWORD_BCRYPT);

    $sql = "
        INSERT INTO donor_users (donor_id, rhu_id, username, password, email, phone, status, created_at)
        VALUES (NULL, '$rhu_id', '$username', '$password_hash', '$email', '$phone', 'Active', NOW())
    ";

    if (mysqli_query($con, $sql)) {
        header("Location: login_view.php?msg=" . urlencode("Registration successful. Please login and fill out your donor profile."));
        exit;
    } else {
        header("Location: register_view.php?error=" . urlencode("Error: ".mysqli_error($con)));
        exit;
    }
} else {
    header("Location: register_view.php");
    exit;
}
