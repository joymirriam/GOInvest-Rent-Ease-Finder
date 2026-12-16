<?php
session_start();
require_once __DIR__ . '/config.php';
if (empty($_SESSION['auser'])) { header('Location: admin/index.php'); exit; }
function eh($v){ return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8'); }
$msg=''; $err='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
  $id=(int)($_POST['neighbourhood_id']??0);
  $name=trim($_POST['neighbourhood_name']??''); $county=trim($_POST['county']??''); $work=trim($_POST['workplace_location']??'');
  $fare=(float)($_POST['bus_fare']??0); $time=(int)($_POST['travel_time_minutes']??0);
  $shop=$_POST['shopping_option']??'Both'; $dist=(float)($_POST['bus_station_distance_km']??0);
  $mat=(int)($_POST['matatu_discipline_rating']??1); $road=$_POST['access_road']??'Graded';
  $security=(int)($_POST['security_rating']??1); $desc=trim($_POST['description']??'');
  if($name===''||$county===''||$work===''||$fare<0||$time<0||$dist<0||$mat<1||$mat>5||$security<1||$security>5||
    !in_array($shop,array('Malls','Local shops','Both'),true)||!in_array($road,array('Graded','Cabro','Tarmac'),true)) $err='Please complete the required fields with valid values.';
  else if($id>0){
    $st=mysqli_prepare($con,"UPDATE neighbourhoods SET neighbourhood_name=?,county=?,workplace_location=?,bus_fare=?,travel_time_minutes=?,shopping_option=?,bus_station_distance_km=?,matatu_discipline_rating=?,access_road=?,security_rating=?,description=? WHERE neighbourhood_id=?");
    mysqli_stmt_bind_param($st,'sssdisdisisi',$name,$county,$work,$fare,$time,$shop,$dist,$mat,$road,$security,$desc,$id);
    $ok=mysqli_stmt_execute($st); mysqli_stmt_close($st); $msg=$ok?'Neighbourhood updated.':''; if(!$ok)$err='Update failed.';
  } else {
    $st=mysqli_prepare($con,"INSERT INTO neighbourhoods (neighbourhood_name,county,workplace_location,bus_fare,travel_time_minutes,shopping_option,bus_station_distance_km,matatu_discipline_rating,access_road,security_rating,description) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
    mysqli_stmt_bind_param($st,'sssdisdisis',$name,$county,$work,$fare,$time,$shop,$dist,$mat,$road,$security,$desc);
    $ok=mysqli_stmt_execute($st); mysqli_stmt_close($st); $msg=$ok?'Neighbourhood added.':''; if(!$ok)$err='Could not add the neighbourhood.';
  }
}
if(isset($_GET['delete'])&&ctype_digit((string)$_GET['delete'])){$id=(int)$_GET['delete'];$st=mysqli_prepare($con,"UPDATE neighbourhoods SET is_active=0 WHERE neighbourhood_id=?");mysqli_stmt_bind_param($st,'i',$id);mysqli_stmt_execute($st);mysqli_stmt_close($st);$msg='Neighbourhood deactivated.';}
$edit=null;
if(isset($_GET['edit'])&&ctype_digit((string)$_GET['edit'])){$id=(int)$_GET['edit'];$st=mysqli_prepare($con,"SELECT * FROM neighbourhoods WHERE neighbourhood_id=?");mysqli_stmt_bind_param($st,'i',$id);mysqli_stmt_execute($st);$edit=mysqli_fetch_assoc(mysqli_stmt_get_result($st));mysqli_stmt_close($st);}
$rows=mysqli_query($con,"SELECT * FROM neighbourhoods WHERE is_active=1 ORDER BY county,workplace_location,neighbourhood_name");
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Manage Neighbourhood Data</title><link rel="stylesheet" href="css/bootstrap.min.css"><style>body{background:#f5f7f8}.wrap{max-width:1150px;margin:30px auto;background:white;padding:25px;border-radius:10px}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:14px}</style></head><body><main class="wrap"><div class="d-flex justify-content-between"><h2>Manage neighbourhood data</h2><a href="admin/dashboard.php">Admin dashboard</a></div><p>Enter verified local data. The matching page uses these records to calculate recommendations.</p>
<?php if($msg):?><div class="alert alert-success"><?php echo eh($msg);?></div><?php endif;?><?php if($err):?><div class="alert alert-danger"><?php echo eh($err);?></div><?php endif;?>
<form method="post"><input type="hidden" name="neighbourhood_id" value="<?php echo (int)($edit['neighbourhood_id']??0);?>"><div class="grid">
<div><label>Neighbourhood name *</label><input class="form-control" name="neighbourhood_name" required value="<?php echo eh($edit['neighbourhood_name']??'');?>"></div>
<div><label>County *</label><select class="form-control" name="county" required><option value="">Select county</option><?php foreach(array('Nairobi County','Mombasa County','Kilifi County') as $c):?><option <?php echo (($edit['county']??'')===$c?'selected':'');?>><?php echo eh($c);?></option><?php endforeach;?></select></div>
<div><label>Workplace location *</label><input class="form-control" name="workplace_location" required placeholder="e.g. Westlands" value="<?php echo eh($edit['workplace_location']??'');?>"></div>
<div><label>Average bus fare (KSh)</label><input class="form-control" type="number" min="0" step="1" name="bus_fare" required value="<?php echo eh($edit['bus_fare']??'');?>"></div>
<div><label>Travel time (minutes)</label><input class="form-control" type="number" min="0" name="travel_time_minutes" required value="<?php echo eh($edit['travel_time_minutes']??'');?>"></div>
<div><label>Shopping option</label><select class="form-control" name="shopping_option"><?php foreach(array('Malls','Local shops','Both') as $v):?><option <?php echo (($edit['shopping_option']??'Both')===$v?'selected':'');?>><?php echo eh($v);?></option><?php endforeach;?></select></div>
<div><label>Bus station distance (km)</label><input class="form-control" type="number" min="0" step="0.1" name="bus_station_distance_km" required value="<?php echo eh($edit['bus_station_distance_km']??'');?>"></div>
<div><label>Matatu discipline (1–5)</label><select class="form-control" name="matatu_discipline_rating"><?php for($i=1;$i<=5;$i++):?><option value="<?php echo $i;?>" <?php echo ((int)($edit['matatu_discipline_rating']??3)===$i?'selected':'');?>><?php echo $i;?></option><?php endfor;?></select></div>
<div><label>Access road</label><select class="form-control" name="access_road"><?php foreach(array('Graded','Cabro','Tarmac') as $v):?><option <?php echo (($edit['access_road']??'Graded')===$v?'selected':'');?>><?php echo eh($v);?></option><?php endforeach;?></select></div>
<div><label>Security rating (1–5)</label><select class="form-control" name="security_rating"><?php for($i=1;$i<=5;$i++):?><option value="<?php echo $i;?>" <?php echo ((int)($edit['security_rating']??3)===$i?'selected':'');?>><?php echo $i;?></option><?php endfor;?></select></div>
<div style="grid-column:1/-1"><label>Notes / description</label><textarea class="form-control" name="description"><?php echo eh($edit['description']??'');?></textarea></div>
</div><button class="btn btn-success mt-3" type="submit"><?php echo $edit?'Update neighbourhood':'Add neighbourhood';?></button> <?php if($edit):?><a class="btn btn-secondary mt-3" href="neighbourhood_manage.php">Cancel edit</a><?php endif;?></form>
<hr><h3>Existing neighbourhood records</h3><div class="table-responsive"><table class="table table-bordered table-sm"><thead><tr><th>Neighbourhood</th><th>County</th><th>Workplace</th><th>Fare</th><th>Time</th><th>Shopping</th><th>Station km</th><th>Matatu</th><th>Road</th><th>Security</th><th>Actions</th></tr></thead><tbody><?php while($r=mysqli_fetch_assoc($rows)):?><tr><td><?php echo eh($r['neighbourhood_name']);?></td><td><?php echo eh($r['county']);?></td><td><?php echo eh($r['workplace_location']);?></td><td><?php echo eh($r['bus_fare']);?></td><td><?php echo (int)$r['travel_time_minutes'];?></td><td><?php echo eh($r['shopping_option']);?></td><td><?php echo eh($r['bus_station_distance_km']);?></td><td><?php echo (int)$r['matatu_discipline_rating'];?></td><td><?php echo eh($r['access_road']);?></td><td><?php echo (int)$r['security_rating'];?></td><td><a href="?edit=<?php echo (int)$r['neighbourhood_id'];?>">Edit</a> | <a href="?delete=<?php echo (int)$r['neighbourhood_id'];?>" onclick="return confirm('Deactivate this record?')">Deactivate</a></td></tr><?php endwhile;?></tbody></table></div><p><a href="neighbourhood_match.php">Open neighbourhood matching</a></p></main></body></html>
