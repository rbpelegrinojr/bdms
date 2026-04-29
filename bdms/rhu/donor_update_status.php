<?php
include '../include/db.php';
session_start();

if (empty($_SESSION['rhu_id']) || empty($_SESSION['rhu_username'])) {
    header('Location: login_view.php');
    exit;
}

$rhu_id = (int) $_SESSION['rhu_id'];

$donor_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$action   = isset($_GET['action']) ? $_GET['action'] : '';

if ($donor_id <= 0 || !in_array($action, ['approve','reject'])) {
    header('Location: donors_pending.php?msg=' . urlencode('Invalid request.'));
    exit;
}

$new_status = ($action === 'approve') ? 'Approved' : 'Rejected';

/* =========================
   SMS FUNCTION
========================= */
function sendSMS($apiKey, $number, $message) {
    $sms_api = "https://rrksystems.capsupont.com";

    $data = http_build_query(array(
        'api_key' => $apiKey,
        'num' => $number,
        'msg' => $message
    ));

    $opts = array(
        'http' => array(
            'method'  => 'POST',
            'header'  => "Content-Type: application/x-www-form-urlencoded\r\n",
            'content' => $data,
            'timeout' => 10
        )
    );

    $context = stream_context_create($opts);
    $response = @file_get_contents($sms_api, false, $context);

    if ($response === FALSE) {
        return false;
    }
    return true;
}

/* ==========================================
   1) CHECK donor belongs to this RHU + get info
   - get phone from contacts.phone_number (preferred)
   - fallback to donor_users.phone
========================================== */
$sql = "
    SELECT
        d.donor_id,
        d.fname,
        d.lname,
        COALESCE(
            -- Prefer contacts phone number (and prioritize preferred_contact='phone' if present)
            (SELECT c.phone_number
             FROM contacts c
             WHERE c.donor_id = d.donor_id
             ORDER BY (c.preferred_contact = 'phone') DESC, c.contact_id DESC
             LIMIT 1),
            -- Fallback to donor_users.phone
            (SELECT du.phone
             FROM donor_users du
             WHERE du.donor_id = d.donor_id
             ORDER BY du.donor_user_id DESC
             LIMIT 1)
        ) AS sms_number
    FROM donors d
    WHERE d.donor_id = ?
      AND d.rhu_id = ?
    LIMIT 1
";

$stmt = mysqli_prepare($con, $sql);
if (!$stmt) {
    header('Location: donors_pending.php?msg=' . urlencode('DB error: ' . mysqli_error($con)));
    exit;
}

mysqli_stmt_bind_param($stmt, "ii", $donor_id, $rhu_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

if (!$res || mysqli_num_rows($res) == 0) {
    header('Location: donors_pending.php?msg=' . urlencode('Donor not found or not assigned to your RHU.'));
    exit;
}

$donor = mysqli_fetch_assoc($res);

$donor_contact = isset($donor['sms_number']) ? trim($donor['sms_number']) : '';
$donor_name = trim($donor['fname'] . ' ' . $donor['lname']);

/* =========================
   2) UPDATE donor status
========================= */
$upd_sql = "UPDATE donors SET approval_status = ? WHERE donor_id = ? AND rhu_id = ?";
$upd_stmt = mysqli_prepare($con, $upd_sql);

if (!$upd_stmt) {
    header('Location: donors_pending.php?msg=' . urlencode('DB error: ' . mysqli_error($con)));
    exit;
}

mysqli_stmt_bind_param($upd_stmt, "sii", $new_status, $donor_id, $rhu_id);
$ok = mysqli_stmt_execute($upd_stmt);

$msg_parts = array();

if ($ok) {
    $msg_parts[] = "Donor status updated to $new_status.";

    /* =========================
       3) SEND SMS if REJECTED
    ========================= */
    if ($new_status === 'Rejected') {
        $apiKey = "Baho_ka_buli";

        $sms_message = "Hi $donor_name, your donor registration was REJECTED by RHU.";

        if (!empty($donor_contact)) {
            $sms_ok = sendSMS($apiKey, $donor_contact, $sms_message);
            if ($sms_ok) {
                $msg_parts[] = "Rejection SMS sent.";
            } else {
                $msg_parts[] = "Status updated, but SMS failed to send.";
            }
        } else {
            $msg_parts[] = "Status updated, but donor phone number not found (contacts/donor_users).";
        }
    }

} else {
    $msg_parts[] = "Error updating donor status: " . mysqli_error($con);
}

header('Location: donors_pending.php?msg=' . urlencode(implode(' ', $msg_parts)));
exit;