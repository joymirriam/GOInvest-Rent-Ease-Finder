<?php
ini_set('session.cache_limiter','public'); session_cache_limiter(false); session_start();
include('config.php'); include('include/property_helpers.php');
$filters = array('type'=>'Property type','stype'=>'Listing');
$softFilters = array('Malls'=>'Shopping centre','Placeofwork'=>'Workplace');
$where = array(); $types = ''; $params = array(); $active = array();
foreach ($filters as $field=>$label) {
    $value = isset($_GET[$field]) ? trim((string)$_GET[$field]) : (isset($_POST[$field]) ? trim((string)$_POST[$field]) : '');
    if ($value !== '') { $where[] = "property.`$field` = ?"; $types .= 's'; $params[] = $value; $active[$label] = $value; }
}
// County and neighbourhood matching accepts the different location formats in legacy records.
$county = trim((string)($_GET['state'] ?? ''));
if ($county !== '') { $where[] = "(property.state = ? OR property.city IN (SELECT neighbourhood_name FROM neighbourhoods WHERE county = ?))"; $types .= 'ss'; $params[] = $county; $params[] = $county; $active['County'] = $county; }
$area = trim((string)($_GET['city'] ?? ''));
if ($area !== '') { $where[] = '(property.city = ? OR property.location = ?)'; $types .= 'ss'; $params[] = $area; $params[] = $area; $active['Neighbourhood / town'] = $area; }
$soft = array();
foreach ($softFilters as $field=>$label) { $value=trim((string)($_GET[$field] ?? '')); if($value!==''){ $soft[$field]=$value; $active[$label]=$value; } }
$sql = "SELECT property.*, user.uname FROM property INNER JOIN user ON property.uid=user.uid";
$minPrice = isset($_GET['min_price']) && $_GET['min_price'] !== '' ? max(0,(int)$_GET['min_price']) : null;
$maxPrice = isset($_GET['max_price']) && $_GET['max_price'] !== '' ? max(0,(int)$_GET['max_price']) : null;
$bedrooms = isset($_GET['bedrooms']) && ctype_digit((string)$_GET['bedrooms']) ? (int)$_GET['bedrooms'] : null;
if ($minPrice !== null) { $where[] = 'property.price >= ?'; $types .= 'i'; $params[] = $minPrice; $active['Minimum rent'] = 'KSh '.number_format($minPrice); }
if ($maxPrice !== null) { $where[] = 'property.price <= ?'; $types .= 'i'; $params[] = $maxPrice; $active['Maximum rent'] = 'KSh '.number_format($maxPrice); }
if ($bedrooms !== null && $bedrooms > 0) { $where[] = 'property.bedroom >= ?'; $types .= 'i'; $params[] = $bedrooms; $active['Minimum bedrooms'] = (string)$bedrooms; }
if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
$sql .= ' ORDER BY property.date DESC';
$stmt = mysqli_prepare($con, $sql); $properties = array();
if ($stmt) {
    if ($params) { $bind = array($types); foreach ($params as $k=>$v) $bind[] = &$params[$k]; call_user_func_array(array($stmt,'bind_param'), $bind); }
    mysqli_stmt_execute($stmt); $result = mysqli_stmt_get_result($stmt);
    if ($result) while ($row = mysqli_fetch_assoc($result)) {
        $row['_preference_score']=0;
        foreach($soft as $field=>$wanted){ $actual=(string)($row[$field] ?? ''); if($actual!=='' && strcasecmp($actual,$wanted)===0) $row['_preference_score']+=1; }
        $properties[] = $row;
    }
    mysqli_stmt_close($stmt);
}
$fallbackMode = '';
if (!$properties) {
    // If the exact search is empty, keep property type/listing type and county first,
    // but relax exact neighbourhood, price and bedroom constraints.
    $fallbackWhere=array(); $fallbackTypes=''; $fallbackParams=array();
    foreach(array('type','stype') as $field){ $value=trim((string)($_GET[$field]??'')); if($value!==''){ $fallbackWhere[]="property.`$field` = ?"; $fallbackTypes.='s'; $fallbackParams[]=$value; } }
    if($county!==''){ $fallbackWhere[]="(property.state = ? OR property.city IN (SELECT neighbourhood_name FROM neighbourhoods WHERE county = ?))"; $fallbackTypes.='ss'; $fallbackParams[]=$county; $fallbackParams[]=$county; }
    $fallbackSql="SELECT property.*, user.uname FROM property INNER JOIN user ON property.uid=user.uid";
    if($fallbackWhere) $fallbackSql.=' WHERE '.implode(' AND ',$fallbackWhere);
    $fallbackSql.=' ORDER BY property.date DESC';
    $fallbackStmt=mysqli_prepare($con,$fallbackSql);
    if($fallbackStmt){
        if($fallbackParams){$fb=array($fallbackTypes);foreach($fallbackParams as $k=>$v)$fb[]=&$fallbackParams[$k];call_user_func_array(array($fallbackStmt,'bind_param'),$fb);}
        mysqli_stmt_execute($fallbackStmt);$fr=mysqli_stmt_get_result($fallbackStmt);
        if($fr) while($row=mysqli_fetch_assoc($fr)) $properties[]=$row;
        mysqli_stmt_close($fallbackStmt);
    }
    if(!$properties && $county!==''){
        // Last-resort alternatives across listed counties, still respecting type/listing type.
        $fallbackWhere=array();$fallbackTypes='';$fallbackParams=array();
        foreach(array('type','stype') as $field){$value=trim((string)($_GET[$field]??''));if($value!==''){$fallbackWhere[]="property.`$field` = ?";$fallbackTypes.='s';$fallbackParams[]=$value;}}
        $fallbackSql="SELECT property.*, user.uname FROM property INNER JOIN user ON property.uid=user.uid";
        if($fallbackWhere)$fallbackSql.=' WHERE '.implode(' AND ',$fallbackWhere);
        $fallbackStmt=mysqli_prepare($con,$fallbackSql);
        if($fallbackStmt){if($fallbackParams){$fb=array($fallbackTypes);foreach($fallbackParams as $k=>$v)$fb[]=&$fallbackParams[$k];call_user_func_array(array($fallbackStmt,'bind_param'),$fb);}mysqli_stmt_execute($fallbackStmt);$fr=mysqli_stmt_get_result($fallbackStmt);if($fr)while($row=mysqli_fetch_assoc($fr))$properties[]=$row;mysqli_stmt_close($fallbackStmt);}
        if($properties)$fallbackMode='across';
    }
    if($properties && $fallbackMode==='')$fallbackMode='county';
    if($properties){
        foreach($properties as &$row){
            $score=0;
            if($county!=='' && (strcasecmp((string)$row['state'],$county)===0))$score+=3;
            if($area!=='' && (strcasecmp((string)$row['city'],$area)===0 || strcasecmp((string)$row['location'],$area)===0))$score+=4;
            if($minPrice!==null && (int)$row['price'] >= $minPrice)$score++;
            if($maxPrice!==null && (int)$row['price'] <= $maxPrice)$score+=2;
            if($bedrooms!==null && (int)$row['bedroom'] >= $bedrooms)$score+=2;
            foreach($soft as $field=>$wanted){if(strcasecmp((string)($row[$field]??''),$wanted)===0)$score++;}
            $row['_preference_score']=$score;
        }unset($row);
    }
}
// Preferences are ranking hints, not exclusion filters.
usort($properties,function($a,$b){ $score=($b['_preference_score']??0)<=>($a['_preference_score']??0); return $score!==0?$score:((int)$b['pid']<=>(int)$a['pid']); });
?>
<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Property Results | GOInvest</title>
<link rel="shortcut icon" href="images/logo/LOGO.PNG"><link rel="stylesheet" href="css/bootstrap.min.css"><link rel="stylesheet" href="css/font-awesome.min.css"><link rel="stylesheet" href="css/style.css"><link rel="stylesheet" href="css/goinvest-modern.css"></head><body>
<div id="page-wrapper"><div class="row"><?php include('include/header.php'); ?></div>
<section class="go-hero" style="min-height:250px;padding:48px 0;background-position:center 45%"><div class="container"><div class="go-eyebrow">Your search results</div><h1 class="go-filter-heading">Homes worth coming home to.</h1><p class="go-filter-sub">Your selected preferences are applied together below.</p><a class="go-btn" href="property.php"><i class="fa fa-sliders"></i> Change search</a></div></section>
<section class="go-section"><div class="container"><div class="go-results-head"><div><h2><?php echo count($properties); ?> properties found</h2><div class="text-muted small">Core filters are applied first. Shopping and workplace preferences rank results without hiding otherwise suitable homes.</div><?php if($fallbackMode==='county'): ?><div class="alert alert-info mt-3 mb-0">No exact matches were found. Showing the closest alternatives in your selected county; some may differ in area, rent or bedroom count.</div><?php elseif($fallbackMode==='across'): ?><div class="alert alert-info mt-3 mb-0">No close matches were found in the selected county. Showing the closest available alternatives across the current listings.</div><?php endif; ?></div></div>
<?php if ($active): ?><div class="mb-4"><?php foreach($active as $label=>$value): ?><span class="badge badge-light border p-2 mr-2 mb-2"><?php echo goinvest_h($label); ?>: <?php echo goinvest_h($value); ?></span><?php endforeach; ?></div><?php endif; ?>
<div class="row"><?php if ($properties): foreach($properties as $property) goinvest_property_card($property); else: ?><div class="col-12"><div class="go-empty"><h4>No properties match these main requirements yet.</h4><p>Try widening your rent range, choosing a nearby neighbourhood, or reducing the minimum bedroom count. Shopping and workplace preferences will not exclude a property.</p><a href="property.php" class="go-btn">Update my search</a></div></div><?php endif; ?></div>
</div></section><?php include('include/footer.php'); ?></div>
<script src="js/jquery.min.js"></script><script src="js/popper.min.js"></script><script src="js/bootstrap.min.js"></script><script src="js/custom.js"></script>
<script>document.addEventListener('click',function(e){if(e.target.closest('a,button,input,select,textarea'))return;var c=e.target.closest('.go-property-card[data-property-url]');if(c)location.href=c.dataset.propertyUrl});document.addEventListener('keydown',function(e){var c=e.target.closest('.go-property-card[data-property-url]');if(c&&(e.key==='Enter'||e.key===' ')){e.preventDefault();location.href=c.dataset.propertyUrl}});</script></body></html>
