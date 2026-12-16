<?php
ini_set('session.cache_limiter','public'); session_cache_limiter(false); session_start();
include('config.php'); include('include/property_helpers.php');
function goinvest_options($con, $column) {
    $allowed = array('type','city','Malls','Placeofwork','state');
    if (!in_array($column, $allowed, true)) return array();
    $values = array();
    $result = mysqli_query($con, "SELECT DISTINCT `$column` AS option_value FROM property WHERE `$column` IS NOT NULL AND `$column` <> '' ORDER BY `$column`");
    if ($result) while ($r = mysqli_fetch_assoc($result)) $values[] = $r['option_value'];
    return $values;
}
$types = goinvest_options($con, 'type'); $cities = goinvest_options($con, 'city');
$malls = goinvest_options($con, 'Malls'); $workplaces = goinvest_options($con, 'Placeofwork'); $counties = goinvest_options($con, 'state');
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="description" content="Find a home that fits your budget, preferred location and everyday needs with GOInvest Rent Ease Finder.">
<link rel="shortcut icon" href="images/logo/LOGO.PNG"><title>Find a Property | GOInvest</title>
<link rel="stylesheet" href="css/bootstrap.min.css"><link rel="stylesheet" href="css/font-awesome.min.css"><link rel="stylesheet" href="css/style.css"><link rel="stylesheet" href="css/goinvest-modern.css">
</head><body><div id="page-wrapper"><div class="row"><?php include('include/header.php'); ?></div>
<section class="go-hero"><div class="container"><div class="row"><div class="col-lg-8">
<div class="go-eyebrow">GOInvest Rent Ease Finder</div><h1>Find a home that fits your life.</h1><p>Search homes by county, neighbourhood, monthly rent, bedrooms, property type and the places that matter in your daily routine.</p>
<div class="go-search-panel"><form method="get" action="propertygrid.php"><div class="row">
<div class="col-md-6 col-lg-4 mb-3"><label for="type">Property type</label><select class="form-control" name="type" id="type"><option value="">Any type</option><?php foreach($types as $v): ?><option value="<?php echo goinvest_h($v); ?>"><?php echo goinvest_h(ucwords($v)); ?></option><?php endforeach; ?></select></div>
<div class="col-md-6 col-lg-4 mb-3"><label for="stype">Looking to</label><select class="form-control" name="stype" id="stype"><option value="">Rent or buy</option><option value="rent">Rent</option><option value="sale">Buy</option></select></div>
<div class="col-md-6 col-lg-4 mb-3"><label for="state">County</label><select class="form-control" name="state" id="state"><option value="">Any county</option><?php foreach(array('Nairobi County','Mombasa County','Kilifi County') as $v): ?><option value="<?php echo goinvest_h($v); ?>"><?php echo goinvest_h($v); ?></option><?php endforeach; ?></select></div>
<div class="col-md-6 col-lg-4 mb-3"><label for="city">Preferred neighbourhood / town</label><select class="form-control" name="city" id="city"><option value="">Any area</option><?php foreach($cities as $v): ?><option value="<?php echo goinvest_h($v); ?>"><?php echo goinvest_h($v); ?></option><?php endforeach; ?></select></div>
<div class="col-md-6 col-lg-4 mb-3"><label for="min_price">Minimum monthly rent (KSh)</label><input class="form-control" type="number" min="0" name="min_price" id="min_price" placeholder="e.g. 10000"></div>
<div class="col-md-6 col-lg-4 mb-3"><label for="max_price">Maximum monthly rent (KSh)</label><input class="form-control" type="number" min="0" name="max_price" id="max_price" placeholder="e.g. 50000"></div>
<div class="col-md-6 col-lg-4 mb-3"><label for="bedrooms">Minimum bedrooms</label><select class="form-control" name="bedrooms" id="bedrooms"><option value="">Any</option><?php for($i=1;$i<=6;$i++): ?><option value="<?php echo $i; ?>"><?php echo $i===6?'6 or more':$i; ?></option><?php endfor; ?></select></div>
<div class="col-md-6 col-lg-4 mb-3"><label for="mall">Shopping centre / mall</label><select class="form-control" name="Malls" id="mall"><option value="">No preference</option><?php foreach($malls as $v): ?><option value="<?php echo goinvest_h($v); ?>"><?php echo goinvest_h($v); ?></option><?php endforeach; ?></select></div>
<div class="col-md-6 col-lg-4 mb-3"><label for="workplace">Workplace / commute destination</label><select class="form-control" name="Placeofwork" id="workplace"><option value="">No preference</option><?php foreach($workplaces as $v): ?><option value="<?php echo goinvest_h($v); ?>"><?php echo goinvest_h($v); ?></option><?php endforeach; ?></select></div>
<div class="col-md-6 col-lg-4 mb-3 d-flex align-items-end"><button type="submit" class="go-btn btn btn-block"><i class="fa fa-search"></i> Find properties</button></div>
</div><p class="mb-0 text-muted small">Budget and bedrooms narrow your results. Shopping and workplace preferences help rank suitable homes without excluding them.</p></form></div>
</div></div></div></section>
<section class="go-section go-section-soft"><div class="container"><div class="row"><div class="col-md-4 mb-3"><h2 class="go-section-title">A simpler way to search</h2><p class="go-section-subtitle">Bring your main preferences together in one search instead of moving through separate filter pages.</p></div><div class="col-md-8"><div class="row"><div class="col-sm-4 mb-3"><h5><i class="fa fa-map-marker text-success"></i> Location-led</h5><p class="text-muted small">Narrow results to the areas available in the listings.</p></div><div class="col-sm-4 mb-3"><h5><i class="fa fa-shopping-bag text-success"></i> Daily needs</h5><p class="text-muted small">Include shopping centres and workplace destinations.</p></div><div class="col-sm-4 mb-3"><h5><i class="fa fa-home text-success"></i> Clear listings</h5><p class="text-muted small">Open a property card to see its details and contact information.</p></div></div></div></div></div></section>
<?php include('include/footer.php'); ?></div>
<script src="js/jquery.min.js"></script><script src="js/popper.min.js"></script><script src="js/bootstrap.min.js"></script><script src="js/custom.js"></script></body></html>
