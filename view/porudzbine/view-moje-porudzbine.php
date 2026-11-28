<?php
$e = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
// In the base remain technical values, while the user sees understandable status names.
$statuses = [
    'received' => 'Received',
    'processing' => 'Processing',
    'shipped' => 'Shipped',
    'delivered' => 'Delivered',
    'cancelled' => 'Cancelled',
];
?>
<section class="checkout">
    <div class="checkout_container">
        <h1>My orders</h1>
        <a class="checkout_back" href="<?= FILE_INDEX ?>?modul=profil">← My profile</a>

        <?php if ($_output['app_errors']): ?>
            <ul class="checkout_errors" role="alert">
                <?php foreach ($_output['app_errors'] as $error): ?><li><?= $e($error) ?></li><?php endforeach; ?>
            </ul>
        <?php elseif (!$_output['orders']): ?>
            <div class="checkout_panel">
                <p>You don't have orders yet.</p>
                <a class="btn" href="<?= FILE_INDEX ?>?modul=proizvodi">Browse products</a>
            </div>
        <?php else: ?>
            <p>Total orders: <?= count($_output['orders']) ?></p>
            <div class="order_history">
                <?php foreach ($_output['orders'] as $order): ?>
                    <article class="checkout_panel order_history_card">
                        <header class="order_history_head">
                            <h2>Order #<?= (int) $order['id'] ?></h2>
                            <span class="order_history_status"><?= $e($statuses[$order['status']] ?? 'Status not available') ?></span>
                        </header>
                        <?php
                        // Small order status bar (view/order-tracker.php).
                        $trackerStatus = $order['status'];
                        $trackerDates = [];
                        $trackerCompact = true;
                        include DIR_VIEW . 'porudzbine/order-tracker.php';
                        ?>
                        <dl class="order_history_details">
                            <div><dt>Date</dt><dd><time datetime="<?= $e($order['date']) ?>"><?= $e(date('M j, Y', strtotime($order['date']))) ?></time></dd></div>
                            <div><dt>Item quantity</dt><dd><?= (int) $order['quantity'] ?></dd></div>
                            <div><dt>Payment</dt><dd><?= $order['payment_method'] === 'cash_on_delivery' ? 'Cash on delivery' : 'Not specified' ?></dd></div>
                            <div><dt>Total</dt><dd><strong><?= $e(number_format((float) $order['price'], 2, '.', ',')) ?> RSD</strong><small>* with VAT</small></dd></div>
                        </dl>
                        <!-- The confirmation page verifies order ownership and shows the saved items and address. -->
                        <div class="order_history_actions">
                            <!-- The monitoring shows the date of each step (model-work-recommendation.php). -->
                            <a class="btn" href="<?= FILE_INDEX ?>?modul=pracenje-porudzbine&amp;id=<?= (int) $order['id'] ?>">Track order</a>
                            <a class="btn btn_outline" href="<?= FILE_INDEX ?>?modul=porucivanje&amp;potvrda=<?= (int) $order['id'] ?>">Order details</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>