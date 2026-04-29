<?php
$con = mysqli_connect('s01.jdchost.com', 'capsupon_bdms', 'Sw0rdf1sh@214', 'capsupon_bdms');
date_default_timezone_set('Asia/Manila');
$db = new mysqli('s01.jdchost.com', 'capsupon_bdms', 'Sw0rdf1sh@214', 'capsupon_bdms'); 

if ($db->connect_errno) { 
    echo "Connection to database is failed: ".$db->connect_error;
    exit();
}
?>

<?php
// $con = mysqli_connect('localhost', 'root', '', 'bdms');
// date_default_timezone_set('Asia/Manila');
// $db = new mysqli('localhost', 'root', '', 'bdms'); 

// if ($db->connect_errno) { 
//     echo "Connection to database is failed: ".$db->connect_error;
//     exit();
// }
?>