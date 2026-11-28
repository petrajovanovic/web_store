<?php

// Funkciju koristimo pri ispisu tekstova u HTML.
// htmlspecialchars prevents data content from being interpreted as HTML.
$e = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

// The function receives a price in money and turns it into dinars.
// Divide by 100 returns the amount in dinars.
// number_format shows two decimal places, a decimal point and a point for thousands.
$money = fn($cents) => number_format($cents / 100, 2, '.', ',') . ' RSD';
?>

<section class="cart_page">
    <div class="cart_container">
        <h1>My cart</h1>

        <!-- Steps of purchase (view/checkout-steps.php): basket is the first step. -->
        <?php if (empty($_output['app_errors']) && !empty($_output['cart_items'])): ?>
            <?php $checkoutStep = 1; include DIR_VIEW . 'korpa/checkout-steps.php'; ?>
        <?php endif; ?>
        <?php if ($_output['cart_message'] !== ''): ?>
            <p role="status"><?= $e($_output['cart_message']) ?></p>
        <?php endif; ?>

        <?php if ($_output['cart_error'] !== ''): ?>
            <p class="cart_error" role="alert">
                <?= $e($_output['cart_error']) ?>
            </p>
        <?php endif; ?>        

        <!-- First, we're checking to see if the module has reported an error. -->
        <?php if (!empty($_output['app_errors'])): ?>
            <ul role="alert">
                <?php foreach ($_output['app_errors'] as $error): ?>
                    <li><?= $e($error) ?></li>
                <?php endforeach; ?>
            </ul>

        <!-- If there is no error, but there are no items, we show an empty basket. -->
        <?php elseif (empty($_output['cart_items'])): ?>
            <p>Your cart is empty.</p>

            <a href="<?= FILE_INDEX ?>?modul=proizvodi">
                Browse products
            </a>

        <!-- If there are items, we show cards and review the total price. -->
        <?php else: ?>
            <div class="cart_layout">

                <!-- This section contains all product cards. -->
                <div class="cart_grid">

                    <!-- Jedan prolazak kroz petlju pravi jednu karticu. -->
                    <?php foreach ($_output['cart_items'] as $item): ?>
                        <?php $isAvailable = (int) $item['is_active'] === 1; ?>
                        <article class="cart_card<?= $isAvailable ? '' : ' is-unavailable' ?>">

                            <!-- Clicking on a picture opens up the details of this product. -->
                            <a class="cart_image"
                               href="<?= FILE_INDEX ?>?modul=proizvod&amp;id=<?= (int) $item['item_id'] ?>">

                                <!-- We connect the path to the folder with the name of the image from the database. -->
                                <img src="<?= DIR_PUBLIC_PRODUCTS . $e($item['photo']) ?>"
                                     alt="<?= $e($item['name']) ?>">
                            </a>

                            <!-- The name of the product is also a link to the details. -->
                            <h2 class="cart_name">
                                <a href="<?= FILE_INDEX ?>?modul=proizvod&amp;id=<?= (int) $item['item_id'] ?>">
                                    <?= $e($item['name']) ?>
                                </a>
                            </h2>

                            <!-- Size belongs to the selected product variant. -->
                            <p class="cart_variant">
                                <?= $e($item['size_name']) ?>
                                | <?= $e($item['color_name']) ?>
                            </p>

                            <!-- Here we show the price of one piece. -->
                            <p class="cart_price">
                                <?= $money((int) $item['unit_cents']) ?>
                            </p>

                            <?php if (!$isAvailable): ?>
                                <!-- Admin removed the product from the store while he was in the basket. -->
                                <p class="cart_unavailable" role="note">
                                    This product is no longer available. It does not count at the total price — you can delete it from the basket.
                                </p>
                            <?php endif; ?>

                            <!-- Each card has its own form for changing the item. -->
                            <form class="cart_actions"
                                method="post"
                                action="<?= FILE_INDEX ?>?modul=korpa-izmeni">

                                <!-- Sending item IDs from the trash and the session streams. -->
                                <input type="hidden"
                                        name="cart_item_id"
                                        value="<?= (int) $item['id'] ?>">

                                <input type="hidden"
                                        name="cart_token"
                                        value="<?= $e($_SESSION['cart_token']) ?>">

                                <!-- Just click the submit button sends its value action. -->
                                <button type="submit"
                                    class="cart_remove"
                                    name="action"
                                    value="remove">
                                    Delete
                                </button>

                                <div class="cart_quantity" aria-label="Quantity">
                                <!-- The quantity 1 minus is disabled. -->
                                    <button type="submit"
                                            name="action"
                                            value="decrease"
                                            aria-label="Decrease quantity"
                                            <?= (int) $item['quantity'] <= 1 ? 'disabled' : '' ?>>
                                        −
                                    </button>

                                    <span><?= (int) $item['quantity'] ?></span>

                                <!-- Plus it stops at the lager or the limit of 10. -->
                                <button type="submit"
                                        name="action"
                                        value="increase"
                                        aria-label="Increase quantity"
                                        <?= !$isAvailable || (int) $item['quantity'] >= min((int) $item['in_stock'], 10)
                                            ? 'disabled'
                                            : '' ?>>
                                    +
                                </button>
                            </div>
                        </form>
                        </article>
                    <?php endforeach; ?>
                </div>

                <!-- A separate review of the total value of all items. -->
                <aside class="cart_summary" aria-labelledby="cart-summary-title">
                    <h2 id="cart-summary-title">Cart summary</h2>

                    <div class="cart_total">
                        <span>Total</span>

                        <!-- The module has already collected the price of all the pieces. -->
                        <strong>
                            <?= $money($_output['cart_total_cents']) ?>
                        </strong>
                    </div>

                    <p class="cart_tax">* Including VAT</p>

                    <!-- Opens the view and data entry. Shopping is confirmed only on the next page. -->
                    <a href="<?= FILE_INDEX ?>?modul=porucivanje" class="btn">
                        Checkout
                    </a>
                </aside>
            </div>
        <?php endif; ?>
    </div>
</section>