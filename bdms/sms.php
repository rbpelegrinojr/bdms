<?php
header('Content-Type: application/json');

// =========================
// CONFIG
// =========================
$sms_api = "https://rrksystems.capsupont.com";
$apiKey  = "Baho_ka_buli"; // <-- replace with your real api_key
$timeout = 20;

// =========================
// VALIDATE INPUT
// =========================
if (!isset($_POST['contact_number']) || trim($_POST['contact_number']) === '') {
    echo json_encode(array('success' => false, 'message' => 'Contact number is required'));
    exit;
}

if (!isset($_POST['message']) || trim($_POST['message']) === '') {
    echo json_encode(array('success' => false, 'message' => 'Message is required'));
    exit;
}

$rawNumber = trim($_POST['contact_number']);
$message   = trim($_POST['message']);

// =========================
// CLEAN NUMBER (digits only)
// =========================
$number = preg_replace('/\D+/', '', $rawNumber);

// Optional PH normalize:
// 09xxxxxxxxx -> 63xxxxxxxxxx
if (strlen($number) == 11 && substr($number, 0, 2) === "09") {
    $number = "63" . substr($number, 1);
}
// 9xxxxxxxxx -> 63xxxxxxxxxx
if (strlen($number) == 10 && substr($number, 0, 1) === "9") {
    $number = "63" . $number;
}

if ($number === "" || strlen($number) < 11) {
    echo json_encode(array('success' => false, 'message' => 'Invalid contact number format'));
    exit;
}

// =========================
// SEND SMS (POST)
// =========================
$data = http_build_query(array(
    'api_key' => $apiKey,
    'num'     => $number,
    'msg'     => $message
));

$opts = array(
    'http' => array(
        'method'  => 'POST',
        'header'  => "Content-Type: application/x-www-form-urlencoded\r\n",
        'content' => $data,
        'timeout' => $timeout
    )
);

$context = stream_context_create($opts);
$response = @file_get_contents($sms_api, false, $context);

// HTTP status line
$statusLine = isset($http_response_header[0]) ? $http_response_header[0] : "";

if ($response === false) {
    $err = error_get_last();
    echo json_encode(array(
        'success' => false,
        'message' => 'Request failed (file_get_contents)',
        'contact' => $number,
        'http_status' => $statusLine,
        'error' => $err ? $err['message'] : 'Unknown error'
    ));
    exit;
}

// Success
echo json_encode(array(
    'success' => true,
    'message' => 'Request sent to SMS gateway',
    'contact' => $number,
    'http_status' => $statusLine,
    'gateway_response' => $response
));
exit;