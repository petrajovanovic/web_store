<?php
// HEART ON THE PRODUCT card - a small form that adds or removes the product.
// It is included in view-products.php, view-home.php and view-product.php (similar products):
//     $avouriteItem = $time; // order of products from the base (we need id and name)
//     include(DIR_VIEW . 'omiljeno/favorite-button.php');
// Filled heart = product is already in favorite ($_output['favorite_ids'] real model, function_favorites.php).
// public/js/favorites.js sends the form without reloading the page; without JavaScript form normally works.

$favoriteId = (int) $favoriteItem['id'];
$favoriteName = htmlspecialchars($favoriteItem['name'], ENT_QUOTES, 'UTF-8');
$isFavorite = in_array($favoriteId, $_output['favorite_ids'] ?? [], true);
?>
<form class="favorite_form" method="post" action="<?= FILE_INDEX ?>?modul=omiljeno-izmeni" data-favorite-form>
    <input type="hidden" name="favorites_token" value="<?= htmlspecialchars(favorites_token(), ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="item_id" value="<?= $favoriteId ?>">
    <input type="hidden" name="akcija" value="<?= $isFavorite ? 'ukloni' : 'dodaj' ?>">
    <input type="hidden" name="povratak" value="<?= htmlspecialchars(favorites_current_url(), ENT_QUOTES, 'UTF-8') ?>">
    <button type="submit" class="product_card_like favorite_btn" data-favorite-item="<?= $favoriteId ?>" data-favorite-name="<?= $favoriteName ?>"
            aria-pressed="<?= $isFavorite ? 'true' : 'false' ?>"
            aria-label="<?= $isFavorite ? 'Remove from favorites' : 'Add to favorites' ?>: <?= $favoriteName ?>"
            title="<?= $isFavorite ? 'Remove from favorites' : 'Add to favorites' ?>">
        <svg class="favorite_icon" viewBox="0 0 24 24" aria-hidden="true">
            <path d="M12 20.5s-7.5-4.6-9.3-9.2C1.4 8 3.3 4.5 6.8 4.5c2.1 0 3.6 1.2 5.2 3.1 1.6-1.9 3.1-3.1 5.2-3.1 3.5 0 5.4 3.5 4.1 6.8-1.8 4.6-9.3 9.2-9.3 9.2z"/>
        </svg>
    </button>
</form>
