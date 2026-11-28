<?php
// We're writing every data from the database safely as a text.
$e = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

$order = $_output['order'];
$orderId = (int) $order['id'];
[$title, $text] = tracking_message($order['status']);
$statusLabels = tracking_steps() + ['cancelled' => 'Cancelled'];
$createdAt = strtotime($order['created_at']);
$pieces = (int) $order['pieces'];
?>
<section class="checkout">
    <div class="checkout_container">
        <h1>Track your order</h1>
        <a class="checkout_back" href="<?= FILE_INDEX ?>?modul=moje-porudzbine">← My orders</a>

        <!-- STATUS + PROGRESS BAR -->
        <section class="checkout_panel tracking_panel" aria-labelledby="tracking-title">
            <div class="tracking_head">
                <div>
                    <p class="tracking_number">Order #<?= $orderId ?></p>
                    <h2 id="tracking-title" class="tracking_title"><?= $e($title) ?></h2>
                    <p class="tracking_text"><?= $e($text) ?></p>
                </div>
                <span class="order_history_status"><?= $e($statusLabels[$order['status']] ?? $order['status']) ?></span>
            </div>

            <?php
            // large tape with each step date (view/order-tracker.php)
            $trackerStatus = $order['status'];
            $trackerDates = $_output['status_dates'];
            $trackerCompact = false;
            include(DIR_VIEW . 'porudzbine/order-tracker.php');
            ?>
        </section>

        <div class="tracking_grid">
            <!-- SUMMARY -->
            <section class="checkout_panel" aria-labelledby="summary-title">
                <h2 id="summary-title">Overview</h2>
                <dl class="order_history_details">
                    <div><dt>Order date</dt><dd><?= $e(date('M j, Y', $createdAt)) ?> at <?= $e(date('H:i', $createdAt)) ?></dd></div>
                    <div><dt>Item quantity</dt><dd><?= $pieces ?></dd></div>
                    <div><dt>Payment</dt><dd><?= $order['payment_method'] === 'cash_on_delivery' ? 'Cash on delivery' : 'Not specified' ?></dd></div>
                    <div><dt>Total</dt><dd><strong><?= $e(number_format((float) $order['price'], 2, '.', ',')) ?> RSD</strong><small>* with VAT</small></dd></div>
                </dl>
            </section>

            <!-- ADDRESS -->
            <section class="checkout_panel tracking_address" aria-labelledby="address-title">
                <h2 id="address-title">Delivery to the address</h2>
                <p><strong><?= $e($order['name_surname']) ?></strong></p>
                <p><?= $e($order['street_name']) ?> <?= $e($order['street_number']) ?></p>
                <p><?= $e($order['postal_code']) ?> <?= $e($order['city_name']) ?></p>
                <p><?= $e($order['phone_number']) ?></p>
            </section>
        </div>

        <div class="tracking_actions">
            <!-- Order products are on an existing page with details -->
            <a class="btn" href="<?= FILE_INDEX ?>?modul=porucivanje&amp;potvrda=<?= $orderId ?>">Order details</a>
            <a class="btn btn_outline" href="<?= FILE_INDEX ?>?modul=dostava-i-povrat">Shipping and returns</a>
        </div>
    </div>
</section>