<?php
session_start();
include("include/db.php");

if (isset($_REQUEST['login'])) {
    $username = mysqli_real_escape_string($con, $_POST['username']);
    $password = mysqli_real_escape_string($con, $_POST['password']);

    $query = "SELECT * FROM admin_tbl WHERE username='$username' LIMIT 1";
    $result = mysqli_query($con, $query);

    if (mysqli_num_rows($result) == 1) {
        $row = mysqli_fetch_assoc($result);

        list($salt, $storedHash) = explode("f245", $row['password']);
        $checkHash = sha1($salt . $password);

        if ($checkHash === $storedHash) {
            $_SESSION['admin_id']   = $row['admin_id'];
            $_SESSION['username']  = $row['username'];

            header("Location: index.php");
            exit();
        } else {
            header("Location: login_view.php?error=Invalid password");
            exit();
        }
    } else {
        header("Location: login_view.php?error=No account found");
        exit();
    }
}
?>
