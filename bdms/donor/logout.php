<?php
session_start();
session_destroy();
header("Location: login_view.php?msg=" . urlencode("You have been logged out."));
exit;
