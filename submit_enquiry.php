<?php
session_start();
require_once __DIR__ . '/config.php';

if (empty($_SESSION['uid'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: property.php');
    exit;
}

$propertyId = filter_input(INPUT_POST, 'property_id', FILTER_VALIDATE_INT);
$message = trim($_POST['message'] ?? '');
if (!$propertyId || $message === '' || mb_strlen($message) > 2000) {
    header('Location: property.php');
    exit;
}

// Confirm that the selected property still exists before recording the enquiry.
$check = mysqli_prepare($con, 'SELECT pid FROM property WHERE pid = ? LIMIT 1');
if (!$check) { http_response_code(500); exit('Unable to process enquiry.'); }
mysqli_stmt_bind_param($check, 'i', $propertyId);
mysqli_stmt_execute($check);
$result = mysqli_stmt_get_result($check);
$exists = $result && mysqli_num_rows($result) === 1;
mysqli_stmt_close($check);
if (!$exists) {
    header('Location: property.php');
    exit;
}

$createSql = "CREATE TABLE IF NOT EXISTS property_enquiries (
    enquiry_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT NOT NULL,
    property_id INT NOT NULL,
    message TEXT NOT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'Pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (enquiry_id),
    KEY idx_enquiry_user (user_id),
    KEY idx_enquiry_property (property_id),
    KEY idx_enquiry_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
if (!mysqli_query($con, $createSql)) { http_response_code(500); exit('Unable to prepare enquiry storage.'); }

$userId = (int)$_SESSION['uid'];
$stmt = mysqli_prepare($con, 'INSERT INTO property_enquiries (user_id, property_id, message) VALUES (?, ?, ?)');
if (!$stmt) { http_response_code(500); exit('Unable to save enquiry.'); }
mysqli_stmt_bind_param($stmt, 'iis', $userId, $propertyId, $message);
$ok = mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

header('Location: propertydetail.php?pid=' . $propertyId . '&enquiry=' . ($ok ? 'success' : 'error'));
exit;
?>
