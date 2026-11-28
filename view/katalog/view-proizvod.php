<?php
// shortcut function for secure text printing in HTML
$e = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
 
$item = $_output['item'];
$colorName = mb_convert_case($item['color_name'], MB_CASE_TITLE, 'UTF-8');
$price = number_format((float) $item['price'], 0, '.', ',');
// is this product in your favorite registered user
$isFavorite = in_array((int) $item['id'], $_output['favorite_ids'] ?? [], true);
?>
<section class="product">
    <div class="product_container">
 
        <!-- route: Home / Category / Product -->
        <nav class="shop_breadcrumb" aria-label="Breadcrumb">
            <a href="<?= FILE_INDEX ?>">Home</a>
            <span aria-hidden="true">/</span>
            <a href="<?= $e($_output['category_url']) ?>"><?= $e($item['category_name']) ?></a>
            <span aria-hidden="true">/</span>
            <span aria-current="page"><?= $e($item['name']) ?></span>
        </nav>
 
        <div class="product_layout">
 
            <!-- SLIKA - leva strana -->
            <div class="product_media">
                <img src="<?= DIR_PUBLIC_PRODUCTS . $e($item['photo']) ?>" alt="<?= $e($item['name']) ?>">
                <?php if ($_output['is_sold_out']): ?>
                    <span class="product_card_badge">Sold out</span>
                <?php endif; ?>
            </div>
 
            <!-- INFORMATION - Right -->
            <div class="product_info">
                <h1 class="product_title"><?= $e($item['name']) ?></h1>
                <p class="product_price"><?= $price ?> RSD</p>
 
                <!-- boja -->
                <div class="product_block">
                    <p class="product_label">Color: <span class="product_label_value"><?= $e($colorName) ?></span></p>
                    <span class="swatch product_swatch<?= common_color_is_pattern($item['color_name']) ? ' swatch_pattern' : '' ?>"
                          style="--swatch: <?= $e($item['color_hex'] ?: common_color_hex($item['color_name'])) ?>" aria-hidden="true"></span>
                </div>
 
                <!-- form to be added to the basket -->
                <form class="product_form" id="add-to-cart" method="post" action="<?= FILE_INDEX ?>?modul=korpa-dodaj" 
                data-logged-in="<?= isset($_SESSION['user_id']) ? '1' : '0' ?>"
                data-login-url="<?= FILE_INDEX ?>?modul=login"
                novalidate>
                    <input type="hidden"
                            name="cart_token"
                            value="<?= $e($_SESSION['cart_token']) ?>">

                    <input type="hidden"
                            name="item_id"
                            value="<?= (int) $item['id'] ?>">
 
                    <fieldset class="product_block product_sizes">
                        <legend class="product_label">Size</legend>
 
                        <div class="size_list">
                            <?php foreach ($_output['sizes'] as $size): ?>
                                <?php $inStock = (int) $size['in_stock']; ?>
                                <label class="size_option<?= $inStock === 0 ? ' is-sold-out' : '' ?>"
                                       title="<?= $inStock === 0 ? 'Sold out' : 'Size ' . $e($size['name']) ?>">
                                    <!-- value is item_size.id - this is sent to the wastebin -->
                                    <input type="radio" name="item_size_id" value="<?= (int) $size['id'] ?>"
                                           data-size="<?= $e($size['name']) ?>" data-stock="<?= $inStock ?>"
                                           <?= $inStock === 0 ? 'disabled' : '' ?>>
                                    <span><?= $e($size['name']) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
 
                        <!-- JavaScript saves the status message for the selected size -->
                        <p class="product_stock" id="stock-note" aria-live="polite"></p>
 
                        <!-- data-size-guide opens a common size table (view/size-guide.php + public/js/size-guide.js) -->
                        <button type="button" class="product_link" data-size-guide>Size guide</button>
                    </fieldset>
 
                    <div class="product_actions">
                        <div class="qty" aria-label="Quantity">
                            <button type="button" class="qty_btn" data-step="-1" aria-label="Decrease quantity">&minus;</button>
                            <input type="number" name="quantity" id="quantity" value="1" min="1" max="10" inputmode="numeric" aria-label="Quantity">
                            <button type="button" class="qty_btn" data-step="1" aria-label="Increase quantity">+</button>
                        </div>
 
                        <button type="submit" class="product_add" <?= $_output['is_sold_out'] ? 'disabled' : '' ?>>
                            <?= $_output['is_sold_out'] ? 'Sold out' : 'Add to cart' ?>
                        </button>
 
                        <!-- The favorite button submits its separate form below the cart form. -->
                        <button type="submit" form="favorite-main" class="product_like favorite_btn"
                                data-favorite-item="<?= (int) $item['id'] ?>" data-favorite-name="<?= $e($item['name']) ?>"
                                aria-pressed="<?= $isFavorite ? 'true' : 'false' ?>"
                                aria-label="<?= $isFavorite ? 'Remove from favorites' : 'Add to favorites' ?>: <?= $e($item['name']) ?>"
                                title="<?= $isFavorite ? 'Remove from favorites' : 'Add to favorites' ?>">
                            <svg class="favorite_icon" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M12 20.5s-7.5-4.6-9.3-9.2C1.4 8 3.3 4.5 6.8 4.5c2.1 0 3.6 1.2 5.2 3.1 1.6-1.9 3.1-3.1 5.2-3.1 3.5 0 5.4 3.5 4.1 6.8-1.8 4.6-9.3 9.2-9.3 9.2z"/>
                            </svg>
                        </button>
                    </div>
 
                    <!-- message if user clicks "Add to basket" without a selected size -->
                    <p class="product_error" id="form-error" role="alert" hidden></p>
                    <?php if ($_output['cart_error'] !== ''): ?>
                        <p class="product_error" role="alert">
                            <?= $e($_output['cart_error']) ?>
                        </p>
                    <?php endif; ?>

                    <?php if ($_output['cart_message'] !== ''): ?>
                        <p role="status">
                            <?= $e($_output['cart_message']) ?>
                        </p>
                    <?php endif; ?>
                </form>

                <!-- form for favorite (the button with the heart is up next to "Add to basket") -->
                <form id="favorite-main" class="favorite_form" method="post" action="<?= FILE_INDEX ?>?modul=omiljeno-izmeni" data-favorite-form>
                    <input type="hidden" name="favorites_token" value="<?= $e(favorites_token()) ?>">
                    <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">
                    <input type="hidden" name="akcija" value="<?= $isFavorite ? 'ukloni' : 'dodaj' ?>">
                    <input type="hidden" name="povratak" value="<?= $e(favorites_current_url()) ?>">
                </form>
 
                <!-- opis i odrzavanje (details/summary se otvaraju klikom bez JavaScript-a) -->
                <div class="product_details">
                    <details open>
                        <summary>Description</summary>
                        <div class="product_details_body">
                            <p><?= nl2br($e($item['description'])) ?></p>
                        </div>
                    </details>
 
                    <details>
                        <summary>Materials and care</summary>
                        <div class="product_details_body">
                            <ul>
                                <li>Machine wash at 30 °C on a delicate cycle</li>
                                <li>Do not tumble dry</li>
                                <li>Iron inside out at a low temperature</li>
                                <li>Do not bleach</li>
                            </ul>
                        </div>
                    </details>
                </div>
            </div>
        </div>
 
        <!-- Similar products -->
        <?php if (!empty($_output['related'])): ?>
            <section class="product_related" aria-labelledby="related-title">
                <h2 id="related-title" class="home_section_title">You may also like</h2>
                <div class="home_products">
                    <?php foreach ($_output['related'] as $related): ?>
                        <article class="product_card" id="proizvod-<?= (int) $related['id'] ?>">
                            <a href="<?= FILE_INDEX ?>?modul=proizvod&amp;id=<?= (int) $related['id'] ?>" class="product_card_link">
                                <div class="product_card_image">
                                    <img src="<?= DIR_PUBLIC_PRODUCTS . $e($related['photo']) ?>" alt="<?= $e($related['name']) ?>" loading="lazy">
                                </div>
                                <div class="product_card_info">
                                    <h3 class="product_card_name"><?= $e($related['name']) ?></h3>
                                    <p class="product_card_price"><?= number_format((float) $related['price'], 0, '.', ',') ?> RSD</p>
                                </div>
                            </a>
                            <!-- heart - add to your favorite / remove from your favorite -->
                            <?php $favoriteItem = $related; include(DIR_VIEW . 'omiljeno/favorite-button.php'); ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
 
    </div>
</section>
 
<script src="<?= DIR_PUBLIC_JS ?>product.js?v=<?= filemtime(DIR_ROOT . 'public/js/product.js') ?>"></script>