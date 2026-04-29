<?php
include '../include/db.php';
session_start();

if (empty($_SESSION['donor_user_id']) || empty($_SESSION['donor_username'])) {
    header('Location: login_view.php');
    exit;
}

$donor_user_id = (int) $_SESSION['donor_user_id'];
$donor_rhu_id   = (int) $_SESSION['donor_rhu_id'];

// Collect data
$fname   = mysqli_real_escape_string($con, $_POST['fname']);
$mname   = mysqli_real_escape_string($con, $_POST['mname']);
$lname   = mysqli_real_escape_string($con, $_POST['lname']);
$suffix  = mysqli_real_escape_string($con, $_POST['suffix']);
$gender  = mysqli_real_escape_string($con, $_POST['gender']);
$dob     = mysqli_real_escape_string($con, $_POST['date_of_birth']);
$blood   = mysqli_real_escape_string($con, $_POST['blood_type']);
$last_donation = !empty($_POST['last_donation_date']) ? mysqli_real_escape_string($con, $_POST['last_donation_date']) : NULL;
$medical = mysqli_real_escape_string($con, $_POST['medical_conditions']);
$avail   = mysqli_real_escape_string($con, $_POST['availability']);
$em_will = isset($_POST['emergency_willingness']) ? 1 : 0;

// Contact
$phone   = mysqli_real_escape_string($con, $_POST['phone_number']);
$email   = mysqli_real_escape_string($con, $_POST['email']);
$pref_ct = mysqli_real_escape_string($con, $_POST['preferred_contact']);

// Location
$address = mysqli_real_escape_string($con, $_POST['address']);
$city    = mysqli_real_escape_string($con, $_POST['city']);
$lat     = mysqli_real_escape_string($con, $_POST['latitude']);
$lng     = mysqli_real_escape_string($con, $_POST['longitude']);
$pref_place = mysqli_real_escape_string($con, $_POST['preferred_donation_place']);

// Insert into donors
$last_donation_sql = ($last_donation && $last_donation !== '') ? "'$last_donation'" : "NULL";

$sql_donor = "
  INSERT INTO donors
  (rhu_id, fname, mname, lname, suffix, gender, date_of_birth, blood_type,
   last_donation_date, medical_conditions, availability, emergency_willingness,
   approval_status, created_at)
  VALUES (
    '$donor_rhu_id',
    '$fname', '$mname', '$lname', '$suffix',
    '$gender', '$dob', '$blood',
    $last_donation_sql, '$medical', '$avail', '$em_will',
    'Pending', NOW()
  )
";

if (mysqli_query($con, $sql_donor)) {
    $donor_id = mysqli_insert_id($con);

    // Link this donor record to donor_users
    mysqli_query($con, "UPDATE donor_users SET donor_id='$donor_id' WHERE donor_user_id='$donor_user_id'");
    $_SESSION['donor_linked_donor_id'] = $donor_id;

    // Insert into contacts
    mysqli_query($con, "
      INSERT INTO contacts (donor_id, phone_number, email, preferred_contact)
      VALUES ('$donor_id', '$phone', '$email', '$pref_ct')
    ");

    // Insert into locations
    $lat_val = ($lat === '') ? "NULL" : "'$lat'";
    $lng_val = ($lng === '') ? "NULL" : "'$lng'";

    mysqli_query($con, "
      INSERT INTO locations (donor_id, address, city, latitude, longitude, preferred_donation_place)
      VALUES ('$donor_id', '$address', '$city', $lat_val, $lng_val, '$pref_place')
    ");

    header("Location: how_to_donate.php?msg=" . urlencode("Your donor profile has been submitted for review. Please follow the procedure below on how to donate."));
    exit;
} else {
    $err = mysqli_error($con);
    header("Location: approval_form.php?msg=" . urlencode("Error saving donor profile: $err"));
    exit;
}
