<?php
session_start();
require_once 'config.php';
if (!isset($_SESSION['auser'])) { header('Location: index.php'); exit; }
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enquiry_id'], $_POST['status'])) {
    $id = (int)$_POST['enquiry_id'];
    $allowed = ['New', 'Contacted', 'Viewing arranged', 'Interested', 'Closed'];
    $status = trim($_POST['status']);
    if ($id > 0 && in_array($status, $allowed, true)) {
        $st = mysqli_prepare($con, 'UPDATE property_enquiries SET status=? WHERE enquiry_id=?');
        mysqli_stmt_bind_param($st, 'si', $status, $id); mysqli_stmt_execute($st); mysqli_stmt_close($st);
    }
    header('Location: property-enquiries.php'); exit;
}
$result = mysqli_query($con, "SELECT e.*, p.title AS property_title, p.location, p.price, u.uname, u.uemail, u.uphone FROM property_enquiries e JOIN property p ON p.pid=e.property_id JOIN user u ON u.uid=e.user_id ORDER BY e.created_at DESC");
?>
<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Property Enquiries - GOInvest</title><link rel="stylesheet" href="assets/css/bootstrap.min.css"><link rel="stylesheet" href="assets/css/feathericon.min.css"><link rel="stylesheet" href="assets/css/style.css"></head><body>
<div class="main-wrapper">
<?php include 'header.php'; ?>
<div class="page-wrapper"><div class="content container-fluid"><div class="page-header"><h3 class="page-title">Property Enquiries</h3><p>Review customer enquiries and update their follow-up status.</p></div>
<div class="card"><div class="card-body"><div class="table-responsive"><table class="table table-hover"><thead><tr><th>Customer</th><th>Contact</th><th>Property</th><th>Message</th><th>Date</th><th>Status</th><th>Update</th></tr></thead><tbody>
<?php if ($result && mysqli_num_rows($result)): while ($r=mysqli_fetch_assoc($result)): ?><tr><td><?php echo htmlspecialchars($r['uname']); ?></td><td><?php echo htmlspecialchars($r['uphone'].' / '.$r['uemail']); ?></td><td><?php echo htmlspecialchars($r['property_title'].' - '.$r['location']); ?><br>KSh <?php echo number_format((float)$r['price']); ?></td><td><?php echo nl2br(htmlspecialchars($r['message'])); ?></td><td><?php echo htmlspecialchars($r['created_at']); ?></td><td><?php echo htmlspecialchars($r['status']); ?></td><td><form method="post"><input type="hidden" name="enquiry_id" value="<?php echo (int)$r['enquiry_id']; ?>"><select class="form-control mb-2" name="status"><?php foreach (['New','Contacted','Viewing arranged','Interested','Closed'] as $v): ?><option <?php echo $r['status']===$v?'selected':''; ?>><?php echo htmlspecialchars($v); ?></option><?php endforeach; ?></select><button class="btn btn-sm btn-primary" type="submit">Save</button></form></td></tr><?php endwhile; else: ?><tr><td colspan="7">No property enquiries have been received yet.</td></tr><?php endif; ?>
</tbody></table></div></div></div></div></div></div><script src="assets/js/jquery-3.2.1.min.js"></script><script src="assets/js/bootstrap.min.js"></script></body></html>
