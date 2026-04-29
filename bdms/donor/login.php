<?php
include '../include/db.php';
session_start();

if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($con, $_POST['username']);
    $password = $_POST['password'];

    $q = mysqli_query($con, "SELECT du.*, r.center_name 
                             FROM donor_users du
                             LEFT JOIN rhu_users r ON du.rhu_id = r.rhu_id
                             WHERE du.username='$username' AND du.status='Active'
                             LIMIT 1");

    if ($q && mysqli_num_rows($q) == 1) {
        $user = mysqli_fetch_assoc($q);

        if (password_verify($password, $user['password'])) {
            $_SESSION['donor_user_id'] = $user['donor_user_id'];
            $_SESSION['donor_username'] = $user['username'];
            $_SESSION['donor_rhu_id'] = $user['rhu_id'];
            $_SESSION['donor_rhu_center'] = $user['center_name'];
            $_SESSION['donor_linked_donor_id'] = $user['donor_id']; // may be NULL if profile not yet submitted

            header("Location: approval_form.php");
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
