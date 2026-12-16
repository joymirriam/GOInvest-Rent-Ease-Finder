<?php
session_start();
require_once 'config.php';
if (!isset($_SESSION['auser'])) { header('location:index.php'); exit; }

// Create the table on first use as a safeguard for installations that have not run the SQL file.
mysqli_query($con, "CREATE TABLE IF NOT EXISTS property_enquiries (
    enquiry_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT NOT NULL,
    property_id INT NOT NULL,
    message TEXT NOT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'Pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (enquiry_id), KEY idx_enquiry_user (user_id),
    KEY idx_enquiry_property (property_id), KEY idx_enquiry_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

// Allow administrators to update an enquiry's workflow status.
$allowedStatuses = ['Pending', 'Approved', 'Contacted', 'Closed'];
$notice = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $enquiryId = filter_input(INPUT_POST, 'enquiry_id', FILTER_VALIDATE_INT);
    $newStatus = $_POST['status'] ?? '';
    if (!$enquiryId || !in_array($newStatus, $allowedStatuses, true)) {
        $notice = '<div class="alert alert-danger">Invalid enquiry or status selection.</div>';
    } else {
        $update = mysqli_prepare($con, 'UPDATE property_enquiries SET status = ? WHERE enquiry_id = ?');
        if ($update) {
            mysqli_stmt_bind_param($update, 'si', $newStatus, $enquiryId);
            $saved = mysqli_stmt_execute($update);
            mysqli_stmt_close($update);
            $notice = $saved
                ? '<div class="alert alert-success">Enquiry status updated successfully.</div>'
                : '<div class="alert alert-danger">Unable to update the enquiry status.</div>';
        } else {
            $notice = '<div class="alert alert-danger">Unable to prepare the status update.</div>';
        }
    }
}

$sql = "SELECT e.enquiry_id, e.message, e.status, e.created_at,
               u.uname, u.uemail, u.uphone, p.pid, p.title, p.location, p.city
        FROM property_enquiries e
        LEFT JOIN user u ON e.user_id = u.uid
        LEFT JOIN property p ON e.property_id = p.pid
        ORDER BY e.created_at DESC, e.enquiry_id DESC";
$result = mysqli_query($con, $sql);
$error = $result ? '' : 'The enquiries could not be loaded. Check that the property_enquiries table exists and the database is available.';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>GOInvest - Property Enquiries</title>
<link rel="shortcut icon" type="image/x-icon" href="assets/img/LOGO.png">
<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/font-awesome.min.css">
<link rel="stylesheet" href="assets/css/feathericon.min.css">
<link rel="stylesheet" href="assets/plugins/datatables/dataTables.bootstrap4.min.css">
<link rel="stylesheet" href="assets/plugins/datatables/responsive.bootstrap4.min.css">
<link rel="stylesheet" href="assets/css/style.css">
<style>.enquiry-message{white-space:pre-wrap;min-width:220px;max-width:380px;overflow-wrap:anywhere}</style>
</head>
<body>
<?php include 'header.php'; ?>
<div class="page-wrapper"><div class="content container-fluid">
    <div class="page-header"><div class="row"><div class="col-sm-12">
        <h3 class="page-title">Property Enquiries</h3>
        <ul class="breadcrumb"><li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li><li class="breadcrumb-item active">Property Enquiries</li></ul>
    </div></div></div>
    <div class="row"><div class="col-12"><div class="card"><div class="card-body">
        <h4 class="header-title mt-0 mb-4">Enquiries Submitted by Registered Users</h4>
        <p class="text-muted">Review each enquiry and update its progress. Pending = awaiting review; Approved = accepted for follow-up; Contacted = user contacted; Closed = completed.</p>
        <?php echo $notice; ?>
        <?php if ($error) { ?><div class="alert alert-danger"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div><?php } else { ?>
        <div class="table-responsive"><table id="enquiries-table" class="table table-striped table-bordered dt-responsive nowrap">
            <thead><tr><th>Enquiry #</th><th>Property</th><th>User</th><th>Email</th><th>Phone</th><th>Message</th><th>Date Submitted</th><th>Status</th><th>Update Status</th></tr></thead>
            <tbody>
            <?php while ($e = mysqli_fetch_assoc($result)) { ?>
                <tr>
                    <td><?php echo (int)$e['enquiry_id']; ?></td>
                    <td><?php if (!empty($e['pid'])) { ?><a target="_blank" rel="noopener" href="../propertydetail.php?pid=<?php echo (int)$e['pid']; ?>"><?php echo htmlspecialchars($e['title'] ?? 'Property', ENT_QUOTES, 'UTF-8'); ?></a><br><small><?php echo htmlspecialchars(trim(($e['location'] ?? '') . ', ' . ($e['city'] ?? ''), ', '), ENT_QUOTES, 'UTF-8'); ?></small><?php } else { echo 'Property no longer available'; } ?></td>
                    <td><?php echo htmlspecialchars($e['uname'] ?? 'User record unavailable', ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars($e['uemail'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars($e['uphone'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                    <td class="enquiry-message"><?php echo nl2br(htmlspecialchars($e['message'], ENT_QUOTES, 'UTF-8')); ?></td>
                    <td><?php echo htmlspecialchars($e['created_at'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><span class="badge <?php echo ($e['status'] === 'Approved' ? 'badge-success' : ($e['status'] === 'Contacted' ? 'badge-info' : ($e['status'] === 'Closed' ? 'badge-secondary' : 'badge-warning'))); ?>"><?php echo htmlspecialchars($e['status'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                    <td><form method="post" action="enquiries.php" class="d-flex align-items-center" style="gap:6px;min-width:190px">
                        <input type="hidden" name="enquiry_id" value="<?php echo (int)$e['enquiry_id']; ?>">
                        <select name="status" class="form-control form-control-sm" aria-label="Change enquiry status">
                            <?php foreach ($allowedStatuses as $statusOption) { ?><option value="<?php echo htmlspecialchars($statusOption, ENT_QUOTES, 'UTF-8'); ?>" <?php echo ($e['status'] === $statusOption ? 'selected' : ''); ?>><?php echo htmlspecialchars($statusOption, ENT_QUOTES, 'UTF-8'); ?></option><?php } ?>
                        </select>
                        <button type="submit" name="update_status" value="1" class="btn btn-sm btn-primary">Save</button>
                    </form></td>
                </tr>
            <?php } ?>
            </tbody>
        </table></div>
        <?php } ?>
    </div></div></div></div>
</div></div>
<script src="assets/js/jquery-3.2.1.min.js"></script>
<script src="assets/js/popper.min.js"></script>
<script src="assets/js/bootstrap.min.js"></script>
<script src="assets/plugins/slimscroll/jquery.slimscroll.min.js"></script>
<script src="assets/plugins/datatables/jquery.dataTables.min.js"></script>
<script src="assets/plugins/datatables/dataTables.bootstrap4.min.js"></script>
<script src="assets/plugins/datatables/dataTables.responsive.min.js"></script>
<script src="assets/plugins/datatables/responsive.bootstrap4.min.js"></script>
<script src="assets/js/script.js"></script>
<script>jQuery(function($){if($('#enquiries-table').length){$('#enquiries-table').DataTable({order:[[6,'desc']],pageLength:10,responsive:true,columnDefs:[{orderable:false,targets:8}]});}});</script>
</body></html>
