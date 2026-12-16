<?php
/** Shared helpers for GOInvest property pages. */
function goinvest_h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function goinvest_demo_images() {
    return array(
        'images/demo/apartment-exterior.jpg',
        'images/demo/living-room.jpg',
        'images/demo/modern-kitchen.jpg',
        'images/demo/bedroom.jpg',
        'images/house-img-1.webp',
        'images/hall-img-2.webp',
        'images/kitchen-img-3.webp',
        'images/bathroom-img-5.webp'
    );
}
function goinvest_property_image($propertyId, $slot = 0) {
    $images = goinvest_demo_images();
    $index = ((int)$propertyId + (int)$slot) % count($images);
    return $images[$index];
}
function goinvest_property_card($row) {
    $id = (int)$row['pid'];
    $image = goinvest_property_image($id, 0);
    $title = goinvest_h($row['title']);
    $location = goinvest_h(trim($row['location'] . ', ' . $row['city'], ', '));
    $price = number_format((float)$row['price']);
    $status = goinvest_h($row['stype']);
    $beds = goinvest_h($row['bedroom']);
    $baths = goinvest_h($row['bathroom']);
    $url = 'propertydetail.php?pid=' . $id;
    echo '<div class="col-md-6 col-lg-4 mb-4">';
    echo '<article class="go-property-card" tabindex="0" role="link" data-property-url="' . $url . '" aria-label="View ' . $title . '">';
    echo '<div class="go-property-photo"><img src="' . $image . '" alt="Property listing image" loading="lazy">';
    echo '<span class="go-status">For ' . $status . '</span></div>'; 
    echo '<div class="go-property-info"><div class="go-property-price">KSh ' . $price . '</div>';
    echo '<h3><a href="' . $url . '">' . $title . '</a></h3>';
    echo '<p class="go-location"><i class="fa fa-map-marker"></i> ' . $location . '</p>';
    echo '<div class="go-property-meta"><span><i class="fa fa-bed"></i> ' . $beds . ' Beds</span><span><i class="fa fa-bath"></i> ' . $baths . ' Baths</span><span><i class="fa fa-building"></i> ' . goinvest_h($row['type']) . '</span></div>';
    echo '<a class="go-view-link" href="' . $url . '">View property <i class="fa fa-arrow-right"></i></a></div></article></div>';
}
?>
