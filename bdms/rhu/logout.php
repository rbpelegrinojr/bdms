<?php
session_start();
unset($_SESSION['rhu_id'], $_SESSION['rhu_username'], $_SESSION['rhu_center']);
session_destroy();
header("Location: login_view.php?msg=" . urlencode("You have been logged out."));
exit;
