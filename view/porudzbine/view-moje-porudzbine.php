<?php
$e = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
// U bazi ostaju tehničke vrednosti, dok korisnik vidi razumljive nazive statusa.
$statuses = [
    'received' => 'Primljena',
    'processing' => 'U pripremi',
    'shipped' => 'Poslata',
    'delivered' => 'Isporučena',
    'cancelled' => 'Otkazana',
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
                <p>Još nemate porudžbine.</p>
                <a class="btn" href="<?= FILE_INDEX ?>?modul=proizvodi">Pogledaj proizvode</a>
            </div>
        <?php else: ?>
            <p>Ukupno porudžbina: <?= count($_output['orders']) ?></p>
            <div class="order_history">
                <?php foreach ($_output['orders'] as $order): ?>
                    <article class="checkout_panel order_history_card">
                        <header class="order_history_head">
                            <h2>Order #<?= (int) $order['id'] ?></h2>
                            <span class="order_history_status"><?= $e($statuses[$order['status']] ?? 'Status nije dostupan') ?></span>
                        </header>
                        <?php
                        // Mala traka sa statusom porudžbine (view/order-tracker.php).
                        $trackerStatus = $order['status'];
                        $trackerDates = [];
                        $trackerCompact = true;
                        include DIR_VIEW . 'porudzbine/order-tracker.php';
                        ?>
                        <dl class="order_history_details">
                            <div><dt>Datum</dt><dd><time datetime="<?= $e($order['date']) ?>"><?= $e(date('d.m.Y.', strtotime($order['date']))) ?></time></dd></div>
                            <div><dt>Broj komada</dt><dd><?= (int) $order['quantity'] ?></dd></div>
                            <div><dt>Plaćanje</dt><dd><?= $order['payment_method'] === 'cash_on_delivery' ? 'Pouzećem u gotovini' : 'Nije navedeno' ?></dd></div>
                            <div><dt>Ukupno</dt><dd><strong><?= $e(number_format((float) $order['price'], 2, ',', '.')) ?> RSD</strong><small>* sa PDV-om</small></dd></div>
                        </dl>
                        <!-- Postojeća potvrda prikazuje sačuvane proizvode i adresu.
                             Taj modul ponovo proverava da porudžbina pripada korisniku. -->
                        <div class="order_history_actions">
                            <!-- Praćenje prikazuje datum svakog koraka (model-pracenje-porudzbine.php). -->
                            <a class="btn" href="<?= FILE_INDEX ?>?modul=pracenje-porudzbine&amp;id=<?= (int) $order['id'] ?>">Prati porudžbinu</a>
                            <a class="btn btn_outline" href="<?= FILE_INDEX ?>?modul=porucivanje&amp;potvrda=<?= (int) $order['id'] ?>">Detalji porudžbine</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>