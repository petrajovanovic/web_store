<?php
// We're sure to print every data from the database or form as a text.
$e = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$money = fn($cents) => number_format($cents / 100, 2, '.', ',') . ' RSD';
$order = $_output['order'];
$form = $_output['checkout_form'];
?>
<section class="checkout">
    <div class="checkout_container">
        <h1><?= $order ? 'Order received' : 'Checkout' ?></h1>

        <!-- Steps of purchase (view/checkout-steps.php): form is a second step, and confirmation means that all steps are completed. -->
        <?php if ($order || $_output['checkout_cart']['items']): ?>
            <?php $checkoutStep = $order ? 3 : 2; include DIR_VIEW . 'korpa/checkout-steps.php'; ?>
        <?php endif; ?>

        <?php if ($_output['app_errors']): ?>
            <div class="checkout_errors" role="alert">
                <ul><?php foreach ($_output['app_errors'] as $error): ?><li><?= $e($error) ?></li><?php endforeach; ?></ul>
                <a href="<?= FILE_INDEX ?>?modul=korpa">Back to cart</a>
            </div>
        <?php endif; ?>

        <?php if ($order): ?>
            <!-- We read the certificate from the database with the owner's check, not from POST data. -->
            <p role="status">Thank you for your order! <strong>#<?= (int) $order['id'] ?></strong>.</p>
            <a class="checkout_back" href="<?= FILE_INDEX ?>?modul=moje-porudzbine">← My orders</a>
            <div class="checkout_layout">
                <section class="checkout_panel">
                    <h2>Your items</h2>
                    <?php $orderItems = $_output['order_items']; include DIR_VIEW . 'porudzbine/order-items.php'; ?>
                    <p class="checkout_total">Total <strong><?= $e(number_format((float) $order['price'], 2, '.', ',')) ?> RSD</strong></p>
                    <p class="checkout_hint">* Including VAT</p>
                </section>
                <aside class="checkout_panel">
                    <h2>Delivery details</h2>
                    <p><?= $e($order['name_surname']) ?></p>
                    <p><?= $e($order['phone_number']) ?></p>
                    <p><?= $e($order['street_name']) ?> <?= $e($order['street_number']) ?></p>
                    <p><?= $e($order['postal_code']) ?> <?= $e($order['city_name']) ?></p>
                    <?php if ($order['note'] !== ''): ?><p>Intercom, floor, and apartment: <?= $e($order['note']) ?></p><?php endif; ?>
                    <h2>Payment</h2>
                    <p>Cash on delivery.</p>
                    <a class="btn" href="<?= FILE_INDEX ?>?modul=proizvodi">Continue shopping</a>
                </aside>
            </div>
        <?php elseif ($_output['checkout_cart']['items']): ?>
            <a class="checkout_back" href="<?= FILE_INDEX ?>?modul=korpa">← Back to cart</a>
            <form method="post" action="<?= FILE_INDEX ?>?modul=porucivanje" class="checkout_layout">
                <!-- The signature of the review prevents purchases at prices that the user has not yet seen. -->
                <input type="hidden" name="order_token" value="<?= $e($_SESSION['order_token']) ?>">
                <input type="hidden" name="checkout_key" value="<?= $e($_output['checkout_key']) ?>">
                <input type="hidden" name="cart_signature" value="<?= $e($_output['cart_signature'] ?? '') ?>">
                <div>
                    <fieldset class="checkout_panel">
                        <legend>Delivery details</legend>
                        <p class="checkout_hint">We filled in the saved details from your account.</p>
                        <div class="checkout_fields">
                            <?php foreach ($_output['checkout_fields'] as $name => $settings): ?>
                                <div class="checkout_field<?= $name === 'note' ? ' checkout_field_wide' : '' ?>">
                                    <label for="checkout-<?= $e($name) ?>"><?= $e($settings['label']) ?><?= !empty($settings['optional']) ? ' (optional)' : ' *' ?></label>
                                    <input id="checkout-<?= $e($name) ?>" name="<?= $e($name) ?>"
                                           type="<?= $e($settings['type'] ?? 'text') ?>"
                                           value="<?= $e($form[$name]) ?>" maxlength="<?= (int) $settings['max'] ?>"
                                           autocomplete="<?= $e($settings['autocomplete']) ?>"
                                           <?= empty($settings['optional']) ? 'required' : '' ?>
                                           <?= $name === 'postal_code' ? 'inputmode="numeric" pattern="[0-9]{5}" title="Enter five digits"' : '' ?>
                                           <?= $name === 'city_name' ? 'list="checkout-cities"' : '' ?>
                                           <?= $name === 'note' ? 'placeholder="e.g. Petrović intercom, floor 2, apartment 8"' : '' ?>>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <!-- Place proposals facilitate entry; manual entry of another place is also allowed. -->
                        <datalist id="checkout-cities">
                            <?php foreach ($_output['cities'] as $city): ?>
                                <option value="<?= $e($city['name']) ?>" label="<?= $e($city['postal_code']) ?>"></option>
                            <?php endforeach; ?>
                        </datalist>
                    </fieldset>
                    <fieldset class="checkout_panel">
                        <legend>Payment method</legend>
                        <label class="checkout_payment"><input type="radio" name="payment_method" value="cash_on_delivery" checked required> Cash on delivery</label>
                        <p class="checkout_hint">Pay the courier when your order arrives.</p>
                    </fieldset>
                </div>
                <aside class="checkout_panel checkout_summary">
                    <h2>Order summary</h2>
                    <?php $orderItems = $_output['checkout_cart']['items']; include DIR_VIEW . 'porudzbine/order-items.php'; ?>
                    <p class="checkout_total">Total <strong><?= $money($_output['checkout_cart']['total']) ?></strong></p>
                    <p class="checkout_hint">* Including VAT</p>
                    <button type="submit" class="btn" <?= $_output['checkout_blocked'] ? 'disabled' : '' ?>>Confirm order</button>
                </aside>
            </form>
        <?php endif; ?>
    </div>
</section>