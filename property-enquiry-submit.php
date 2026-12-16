<?php
session_start();
require_once __DIR__ . '/config.php';
if (empty($_SESSION['uid'])) {
    header('Location: login.php'); exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: property.php'); exit; }
$pid = filter_input(INPUT_POST, 'pid', FILTER_VALIDATE_INT);
$message = trim($_POST['message'] ?? '');
$uid = (int)$_SESSION['uid'];
if (!$pid || $pid < 1 || $message === '' || strlen($message) > 1000) {
    header('Location: propertydetail.php?pid=' . (int)$pid . '&enquiry=invalid'); exit;
}
$check = mysqli_prepare($con, "SELECT pid FROM property WHERE pid=? LIMIT 1");
mysqli_stmt_bind_param($check, 'i', $pid); mysqli_stmt_execute($check);
$found = mysqli_stmt_get_result($check); $exists = $found && mysqli_num_rows($found) === 1; mysqli_stmt_close($check);
if (!$exists) { header('Location: property.php'); exit; }
$sql = "INSERT INTO property_enquiries (property_id, user_id, message, status, created_at) VALUES (?, ?, ?, 'New', NOW())";
$stmt = mysqli_prepare($con, $sql);
if (!$stmt) { http_response_code(500); exit('Unable to process your enquiry at this time. Please try again later.'); }
mysqli_stmt_bind_param($stmt, 'iis', $pid, $uid, $message);
$ok = mysqli_stmt_execute($stmt); mysqli_stmt_close($stmt);
header('Location: propertydetail.php?pid=' . $pid . ($ok ? '&enquiry=sent' : '&enquiry=error'));
exit;
