<?php
// Svaki podatak iz baze bezbedno ispisujemo kao tekst.
$e = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

$order = $_output['order'];
$orderId = (int) $order['id'];
[$title, $text] = tracking_message($order['status']);
$statusLabels = tracking_steps() + ['cancelled' => 'Otkazana'];
$createdAt = strtotime($order['created_at']);
$pieces = (int) $order['pieces'];
?>
<section class="checkout">
    <div class="checkout_container">
        <h1>Praćenje porudžbine</h1>
        <a class="checkout_back" href="<?= FILE_INDEX ?>?modul=moje-porudzbine">← Sve moje porudžbine</a>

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
            // velika traka sa datumom svakog koraka (view/order-tracker.php)
            $trackerStatus = $order['status'];
            $trackerDates = $_output['status_dates'];
            $trackerCompact = false;
            include(DIR_VIEW . 'porudzbine/order-tracker.php');
            ?>
        </section>

        <div class="tracking_grid">
            <!-- PREGLED -->
            <section class="checkout_panel" aria-labelledby="summary-title">
                <h2 id="summary-title">Pregled</h2>
                <dl class="order_history_details">
                    <div><dt>Datum porudžbine</dt><dd><?= $e(date('d.m.Y.', $createdAt)) ?> u <?= $e(date('H:i', $createdAt)) ?></dd></div>
                    <div><dt>Broj komada</dt><dd><?= $pieces ?></dd></div>
                    <div><dt>Plaćanje</dt><dd><?= $order['payment_method'] === 'cash_on_delivery' ? 'Pouzećem u gotovini' : 'Nije navedeno' ?></dd></div>
                    <div><dt>Ukupno</dt><dd><strong><?= $e(number_format((float) $order['price'], 2, ',', '.')) ?> RSD</strong><small>* sa PDV-om</small></dd></div>
                </dl>
            </section>

            <!-- ADRESA -->
            <section class="checkout_panel tracking_address" aria-labelledby="address-title">
                <h2 id="address-title">Dostava na adresu</h2>
                <p><strong><?= $e($order['name_surname']) ?></strong></p>
                <p><?= $e($order['street_name']) ?> <?= $e($order['street_number']) ?></p>
                <p><?= $e($order['postal_code']) ?> <?= $e($order['city_name']) ?></p>
                <p><?= $e($order['phone_number']) ?></p>
            </section>
        </div>

        <div class="tracking_actions">
            <!-- proizvodi iz porudžbine su na postojećoj stranici sa detaljima -->
            <a class="btn" href="<?= FILE_INDEX ?>?modul=porucivanje&amp;potvrda=<?= $orderId ?>">Detalji porudžbine</a>
            <a class="btn btn_outline" href="<?= FILE_INDEX ?>?modul=dostava-i-povrat">Shipping and returns</a>
        </div>
    </div>
</section>