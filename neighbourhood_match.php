<?php
session_start();
require_once __DIR__ . '/config.php';
if (!isset($_SESSION['uid'])) {
    header('Location: login.php?next=neighbourhood_match.php');
    exit;
}
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function score_lower_is_better($actual, $limit, $weight) {
    if ($limit <= 0) return $weight;
    return min($weight, max(0, ($limit / max((float)$actual, 0.01)) * $weight));
}
function score_rating($actual, $minimum, $weight) {
    if ($minimum <= 0) return $weight;
    return min($weight, max(0, ((float)$actual / $minimum) * $weight));
}
function road_level($road) {
    $levels = array('Graded'=>1, 'Cabro'=>2, 'Tarmac'=>3);
    return isset($levels[$road]) ? $levels[$road] : 0;
}
function calculate_neighbourhood_match($area, $p) {
    // Weights total 100. Workplace is a soft ranking criterion; a mismatch does not remove an area.
    $score = 0.0;
    $score += ($p['workplace_location'] === 'Any' || strcasecmp($area['workplace_location'], $p['workplace_location']) === 0) ? 7.5 : 0;
    $score += score_lower_is_better($area['bus_fare'], $p['max_bus_fare'], 12.5);
    $score += score_lower_is_better($area['travel_time_minutes'], $p['max_travel_time'], 15);
    $shopping = $p['shopping_preference'];
    $score += ($shopping === 'Any' || $area['shopping_option'] === $shopping || $area['shopping_option'] === 'Both') ? 10 : 0;
    $score += score_lower_is_better($area['bus_station_distance_km'], $p['max_station_distance_km'], 5);
    $score += score_rating($area['matatu_discipline_rating'], $p['min_matatu_rating'], 15);
    $score += (road_level($area['access_road']) >= road_level($p['minimum_road'])) ? 10 : 0;
    $score += score_rating($area['security_rating'], $p['min_security_rating'], 25);
    return round(min(100, max(0, $score)), 1);
}
$defaults = array(
 'county'=>'', 'workplace_location'=>'Any', 'max_bus_fare'=>'200', 'max_travel_time'=>'90',
 'shopping_preference'=>'Any', 'max_station_distance_km'=>'5',
 'min_matatu_rating'=>'2', 'minimum_road'=>'Graded', 'min_security_rating'=>'2',
 'max_rent'=>'', 'min_bedrooms'=>'', 'property_type'=>''
);
$p = $defaults; $results = array(); $error = ''; $notice = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($defaults as $key=>$default) {
        if (isset($_POST[$key])) $p[$key] = trim((string)$_POST[$key]);
    }
    $allowedShopping = array('Any','Malls','Local shops','Both');
    $allowedCounties = array('Nairobi County','Mombasa County','Kilifi County');
    $allowedRoad = array('Graded','Cabro','Tarmac');
    if (!in_array($p['county'], $allowedCounties, true) || $p['workplace_location'] === '' || !is_numeric($p['max_bus_fare']) || $p['max_bus_fare'] <= 0 ||
        !ctype_digit($p['max_travel_time']) || (int)$p['max_travel_time'] <= 0 ||
        !in_array($p['shopping_preference'], $allowedShopping, true) ||
        !is_numeric($p['max_station_distance_km']) || $p['max_station_distance_km'] <= 0 ||
        !in_array($p['minimum_road'], $allowedRoad, true) ||
        !ctype_digit($p['min_matatu_rating']) || (int)$p['min_matatu_rating'] < 1 || (int)$p['min_matatu_rating'] > 5 ||
        !ctype_digit($p['min_security_rating']) || (int)$p['min_security_rating'] < 1 || (int)$p['min_security_rating'] > 5) {
        $error = 'Please complete all fields using valid positive values. Ratings must be between 1 and 5.';
    } else {
        $stmt = mysqli_prepare($con, "SELECT * FROM neighbourhoods WHERE is_active=1 AND county=?");
        mysqli_stmt_bind_param($stmt, 's', $p['county']);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($res)) {
            $row['match_score'] = calculate_neighbourhood_match($row, $p);
            $results[] = $row;
        }
        mysqli_stmt_close($stmt);
        usort($results, function($a,$b){ return $b['match_score'] <=> $a['match_score']; });
        if (!$results) $notice = 'No neighbourhood records are available in this county yet. Please ask the administrator to add neighbourhood data.';
        else $notice = 'Neighbourhoods are ranked by how closely they fit your preferences. A different workplace destination lowers the score but does not remove an area from the results. Choose Any if you have no fixed commute destination.';
        if (isset($_POST['save_search'])) {
            $name = trim($_POST['search_name'] ?? '');
            if ($name === '') $name = 'My neighbourhood search';
            $uid = (int)$_SESSION['uid'];
            $fare=(float)$p['max_bus_fare']; $time=(int)$p['max_travel_time']; $distance=(float)$p['max_station_distance_km'];
            $matatu=(int)$p['min_matatu_rating']; $security=(int)$p['min_security_rating'];
            $maxRent=($p['max_rent']!=='' && is_numeric($p['max_rent']))?(int)$p['max_rent']:null;
            $minBeds=($p['min_bedrooms']!=='' && ctype_digit((string)$p['min_bedrooms']))?(int)$p['min_bedrooms']:null;
            $propertyType=$p['property_type']!==''?$p['property_type']:null;
            $save = mysqli_prepare($con, "INSERT INTO saved_neighbourhood_searches (user_id,search_name,county,workplace_location,max_bus_fare,max_travel_time,shopping_preference,max_station_distance_km,min_matatu_rating,minimum_road,min_security_rating,max_rent,min_bedrooms,property_type) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            mysqli_stmt_bind_param($save,'isssdisdisiiis', $uid, $name, $p['county'], $p['workplace_location'], $fare, $time, $p['shopping_preference'], $distance, $matatu, $p['minimum_road'], $security, $maxRent, $minBeds, $propertyType);
            if (mysqli_stmt_execute($save)) $notice = 'Your search preferences have been saved.';
            else $error = 'The search could not be saved. Please try again.';
            mysqli_stmt_close($save);
        }
    }
}
$saved = array();
$uid = (int)$_SESSION['uid'];
$sr = mysqli_prepare($con, "SELECT * FROM saved_neighbourhood_searches WHERE user_id=? ORDER BY created_at DESC");
mysqli_stmt_bind_param($sr,'i',$uid); mysqli_stmt_execute($sr); $savedRes=mysqli_stmt_get_result($sr);
while($s=mysqli_fetch_assoc($savedRes)) $saved[]=$s;
mysqli_stmt_close($sr);
if (isset($_GET['load']) && ctype_digit((string)$_GET['load'])) {
    $loadId=(int)$_GET['load'];
    $lr=mysqli_prepare($con,"SELECT * FROM saved_neighbourhood_searches WHERE saved_search_id=? AND user_id=?");
    mysqli_stmt_bind_param($lr,'ii',$loadId,$uid); mysqli_stmt_execute($lr); $loaded=mysqli_fetch_assoc(mysqli_stmt_get_result($lr)); mysqli_stmt_close($lr);
    if($loaded) { foreach($defaults as $k=>$v) if(isset($loaded[$k])) $p[$k]=$loaded[$k]; }
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Neighbourhood Match | GOInvest</title><link rel="stylesheet" href="css/bootstrap.min.css"><link rel="stylesheet" href="css/style.css"><link rel="stylesheet" href="css/goinvest-modern.css"><style>
.match-wrap{max-width:1120px;margin:35px auto;padding:0 15px}.match-panel{background:#fff;border:1px solid #e5e9ed;border-radius:12px;padding:24px;margin-bottom:22px}.match-panel h1{font-size:28px}.match-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:15px}.match-grid label{font-weight:600}.match-score{font-size:25px;font-weight:700;color:#16834a}.match-card{border:1px solid #e2e8e4;border-radius:10px;padding:18px;margin:12px 0}.muted{color:#667085}.match-btn{background:#167a45;color:#fff;border:0;border-radius:6px;padding:11px 18px}.match-btn:hover{background:#105d34;color:#fff}
</style></head><body><div id="page-wrapper"><?php include 'include/header.php'; ?><main class="match-wrap">
<div class="match-panel"><h1>Find a neighbourhood that fits your routine</h1><p class="muted">Set your commute and neighbourhood preferences. Results are ranked using a transparent 100-point score.</p>
<?php if($error): ?><div class="alert alert-danger"><?php echo h($error); ?></div><?php endif; ?><?php if($notice): ?><div class="alert alert-info"><?php echo h($notice); ?></div><?php endif; ?>
<form method="post"><div class="match-grid">
<div><label>County *</label><select class="form-control" name="county" required><option value="">Select county</option><?php foreach(array('Nairobi County','Mombasa County','Kilifi County') as $c): ?><option value="<?php echo h($c); ?>" <?php echo $p['county']===$c?'selected':''; ?>><?php echo h($c); ?></option><?php endforeach; ?></select></div>
<div><label>Workplace location *</label><select class="form-control" name="workplace_location" required><option value="Any" <?php echo $p['workplace_location']==='Any'?'selected':''; ?>>Any / Not specified</option><?php foreach(array('Nairobi CBD','Mombasa CBD','Kilifi Town') as $w): ?><option value="<?php echo h($w); ?>" <?php echo $p['workplace_location']===$w?'selected':''; ?>><?php echo h($w); ?></option><?php endforeach; ?></select></div>
<div><label>Maximum bus fare (KSh) *</label><input class="form-control" type="number" min="1" step="1" name="max_bus_fare" required value="<?php echo h($p['max_bus_fare']); ?>"></div>
<div><label>Maximum travel time (minutes) *</label><input class="form-control" type="number" min="1" name="max_travel_time" required value="<?php echo h($p['max_travel_time']); ?>"></div>
<div><label>Shopping preference *</label><select class="form-control" name="shopping_preference"><?php foreach(array('Any','Malls','Local shops','Both') as $v): ?><option <?php echo $p['shopping_preference']===$v?'selected':''; ?>><?php echo h($v); ?></option><?php endforeach; ?></select></div>
<div><label>Maximum distance to bus station (km) *</label><input class="form-control" type="number" min="0.1" step="0.1" name="max_station_distance_km" required value="<?php echo h($p['max_station_distance_km']); ?>"></div>
<div><label>Minimum matatu discipline (1–5) *</label><select class="form-control" name="min_matatu_rating"><?php for($i=1;$i<=5;$i++): ?><option value="<?php echo $i; ?>" <?php echo (int)$p['min_matatu_rating']===$i?'selected':''; ?>><?php echo $i; ?></option><?php endfor; ?></select></div>
<div><label>Minimum access-road standard *</label><select class="form-control" name="minimum_road"><?php foreach(array('Graded','Cabro','Tarmac') as $v): ?><option <?php echo $p['minimum_road']===$v?'selected':''; ?>><?php echo h($v); ?></option><?php endforeach; ?></select></div>
<div><label>Minimum security rating (1–5) *</label><select class="form-control" name="min_security_rating"><?php for($i=1;$i<=5;$i++): ?><option value="<?php echo $i; ?>" <?php echo (int)$p['min_security_rating']===$i?'selected':''; ?>><?php echo $i; ?></option><?php endfor; ?></select></div>
<div><label>Maximum monthly rent (KSh) – optional</label><input class="form-control" type="number" min="0" name="max_rent" value="<?php echo h($p['max_rent']); ?>" placeholder="e.g. 30000"></div>
<div><label>Minimum bedrooms – optional</label><select class="form-control" name="min_bedrooms"><option value="">Any</option><?php for($b=1;$b<=5;$b++): ?><option value="<?php echo $b; ?>" <?php echo (string)$p['min_bedrooms']===(string)$b?'selected':''; ?>><?php echo $b; ?> or more</option><?php endfor; ?></select></div>
<div><label>Property type – optional</label><select class="form-control" name="property_type"><option value="">Any type</option><?php foreach(array('apartment','flat','bedsitter','studio','bungalow','maisonette','townhouse','standalone house') as $t): ?><option value="<?php echo h($t); ?>" <?php echo $p['property_type']===$t?'selected':''; ?>><?php echo h(ucwords($t)); ?></option><?php endforeach; ?></select></div>
</div><div class="mt-4"><label>Save this search (optional)</label><input class="form-control" name="search_name" placeholder="e.g. My Westlands commute search"></div>
<div class="mt-3"><button class="match-btn" type="submit" name="find_matches">Find matching neighbourhoods</button> <button class="btn btn-outline-success" type="submit" name="save_search" value="1">Save preferences</button></div></form></div>
<?php if($results): ?><div class="match-panel"><h2>Ranked neighbourhood results</h2><p class="muted">Scores are calculated from the data entered by the administrator. They are indicative and depend on data accuracy.</p>
<?php foreach($results as $r): ?><article class="match-card"><div class="d-flex justify-content-between flex-wrap"><div><h3><?php echo h($r['neighbourhood_name']); ?></h3><p class="muted mb-2"><?php echo h($r['description']); ?></p></div><div class="match-score"><?php echo number_format($r['match_score'],1); ?>%</div></div>
<div class="row small"><div class="col-md-3">Bus fare: KSh <?php echo number_format($r['bus_fare'],0); ?></div><div class="col-md-3">Travel: <?php echo (int)$r['travel_time_minutes']; ?> min</div><div class="col-md-3">Shopping: <?php echo h($r['shopping_option']); ?></div><div class="col-md-3">Bus station: <?php echo h($r['bus_station_distance_km']); ?> km</div><div class="col-md-3">Matatu rating: <?php echo (int)$r['matatu_discipline_rating']; ?>/5</div><div class="col-md-3">Road: <?php echo h($r['access_road']); ?></div><div class="col-md-3">Security: <?php echo (int)$r['security_rating']; ?>/5</div><div class="col-md-3">Workplace: <?php echo h($r['workplace_location']); ?></div></div>
<?php $areaName=$r['neighbourhood_name']; $areaCounty=$r['county']; $propSql="SELECT pid,title,price,bedroom,type FROM property WHERE city=? AND stype='rent'"; $propTypes='s'; $propArgs=array($areaName); if($p['max_rent']!=='' && is_numeric($p['max_rent'])){ $propSql.=' AND price<=?'; $propTypes.='i'; $propArgs[]=(int)$p['max_rent']; } if($p['min_bedrooms']!=='' && ctype_digit((string)$p['min_bedrooms'])){ $propSql.=' AND bedroom>=?'; $propTypes.='i'; $propArgs[]=(int)$p['min_bedrooms']; } if($p['property_type']!==''){ $propSql.=' AND type=?'; $propTypes.='s'; $propArgs[]=$p['property_type']; } $propSql.=' ORDER BY price ASC LIMIT 5'; $ps=mysqli_prepare($con,$propSql); $bind=array($propTypes); foreach($propArgs as $k=>$v){$bind[]=&$propArgs[$k];} call_user_func_array(array($ps,'bind_param'),$bind); mysqli_stmt_execute($ps); $pr=mysqli_stmt_get_result($ps); $areaFallback=false; if(!$pr || mysqli_num_rows($pr)===0){ mysqli_stmt_close($ps); $areaFallback=true; $ps=mysqli_prepare($con,"SELECT pid,title,price,bedroom,type FROM property WHERE city=? AND stype='rent' ORDER BY price ASC LIMIT 5"); mysqli_stmt_bind_param($ps,'s',$areaName); mysqli_stmt_execute($ps); $pr=mysqli_stmt_get_result($ps); } ?>
<div class="mt-3"><strong><?php echo $areaFallback?'Other available listings in this area':'Available property listings in this area'; ?></strong><?php if($areaFallback): ?><p class="muted small mb-1">No exact house match was found here, so these alternatives do not meet every selected property filter.</p><?php endif; ?><?php if($pr && mysqli_num_rows($pr)>0): ?><ul class="mb-0"><?php while($prop=mysqli_fetch_assoc($pr)): ?><li><a href="propertydetail.php?pid=<?php echo (int)$prop['pid']; ?>"><?php echo h($prop['title']); ?></a> — KSh <?php echo number_format((float)$prop['price']); ?> / month, <?php echo (int)$prop['bedroom']; ?> bedroom(s)</li><?php endwhile; ?></ul><?php else: ?><p class="muted mb-0">No listings in this area match the selected rent, bedroom and property-type preferences. Try widening one of those filters.</p><?php endif; ?></div><?php mysqli_stmt_close($ps); ?></article><?php endforeach; ?></div><?php endif; ?>
<div class="match-panel"><h3>My saved searches</h3><?php if(!$saved): ?><p class="muted">You have not saved any neighbourhood searches yet.</p><?php else: ?><ul><?php foreach($saved as $s): ?><li><a href="neighbourhood_match.php?load=<?php echo (int)$s['saved_search_id']; ?>"><?php echo h($s['search_name']); ?></a> — <?php echo h($s['workplace_location']); ?> (<?php echo h($s['created_at']); ?>)</li><?php endforeach; ?></ul><?php endif; ?></div>
</main><?php include 'include/footer.php'; ?></div><script src="js/jquery.min.js"></script><script src="js/popper.min.js"></script><script src="js/bootstrap.min.js"></script></body></html>
