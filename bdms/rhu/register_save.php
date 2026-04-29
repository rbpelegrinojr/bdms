<?php
include '../include/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $center_name   = mysqli_real_escape_string($con, $_POST['center_name']);
    $address       = mysqli_real_escape_string($con, $_POST['address']);
    $city          = mysqli_real_escape_string($con, $_POST['city']);
    $province      = mysqli_real_escape_string($con, $_POST['province']);
    $contact_person= mysqli_real_escape_string($con, $_POST['contact_person']);
    $phone         = mysqli_real_escape_string($con, $_POST['phone']);
    $email         = mysqli_real_escape_string($con, $_POST['email']);
    $username      = mysqli_real_escape_string($con, $_POST['username']);
    $password_raw  = $_POST['password'];
    $lat           = !empty($_POST['latitude']) ? $_POST['latitude'] : null;
    $lng           = !empty($_POST['longitude']) ? $_POST['longitude'] : null;

    // Hash password (PHP 5.6 supports password_hash)
    $password_hash = password_hash($password_raw, PASSWORD_BCRYPT);

    // Check if username already exists
    $check_q = mysqli_query($con, "SELECT rhu_id FROM rhu_users WHERE username='$username' LIMIT 1");
    if (mysqli_num_rows($check_q) > 0) {
        echo "<script>
            alert('Username already taken. Please choose another one.');
            window.history.back();
        </script>";
        exit;
    }

    $lat_val = ($lat === null || $lat === '') ? 'NULL' : "'" . mysqli_real_escape_string($con, $lat) . "'";
    $lng_val = ($lng === null || $lng === '') ? 'NULL' : "'" . mysqli_real_escape_string($con, $lng) . "'";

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
          'Pending',
          NOW()
        )
    ";

    if (mysqli_query($con, $sql)) {
        header("Location: register_view.php?msg=" . urlencode("Registration submitted. Please wait for admin approval."));
        exit;
    } else {
        echo "<script>
            alert('Error saving registration: ".mysqli_error($con)."');
            window.history.back();
        </script>";
        exit;
    }
} else {
    header('Location: register_view.php');
    exit;
}
