<?php
// Svaki podatak iz baze ili forme bezbedno ispisujemo kao tekst.
$e = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$money = fn($cents) => number_format($cents / 100, 2, ',', '.') . ' RSD';
$order = $_output['order'];
$form = $_output['checkout_form'];
?>
<section class="checkout">
    <div class="checkout_container">
        <h1><?= $order ? 'Order received' : 'Checkout' ?></h1>

        <!-- Koraci kupovine (view/checkout-steps.php): forma je drugi korak, a potvrda znači da su svi koraci završeni. -->
        <?php if ($order || $_output['checkout_cart']['items']): ?>
            <?php $checkoutStep = $order ? 3 : 2; include DIR_VIEW . 'korpa/checkout-steps.php'; ?>
        <?php endif; ?>

        <?php if ($_output['app_errors']): ?>
            <div class="checkout_errors" role="alert">
                <ul><?php foreach ($_output['app_errors'] as $error): ?><li><?= $e($error) ?></li><?php endforeach; ?></ul>
                <a href="<?= FILE_INDEX ?>?modul=korpa">Nazad u korpu</a>
            </div>
        <?php endif; ?>

        <?php if ($order): ?>
            <!-- Potvrdu čitamo iz baze uz proveru vlasnika, a ne iz POST podataka. -->
            <p role="status">Hvala na kupovini! Broj vaše porudžbine je <strong>#<?= (int) $order['id'] ?></strong>.</p>
            <a class="checkout_back" href="<?= FILE_INDEX ?>?modul=moje-porudzbine">← Sve moje porudžbine</a>
            <div class="checkout_layout">
                <section class="checkout_panel">
                    <h2>Vaši proizvodi</h2>
                    <?php $orderItems = $_output['order_items']; include DIR_VIEW . 'porudzbine/order-items.php'; ?>
                    <p class="checkout_total">Ukupno <strong><?= $e(number_format((float) $order['price'], 2, ',', '.')) ?> RSD</strong></p>
                    <p class="checkout_hint">* Including VAT</p>
                </section>
                <aside class="checkout_panel">
                    <h2>Podaci za dostavu</h2>
                    <p><?= $e($order['name_surname']) ?></p>
                    <p><?= $e($order['phone_number']) ?></p>
                    <p><?= $e($order['street_name']) ?> <?= $e($order['street_number']) ?></p>
                    <p><?= $e($order['postal_code']) ?> <?= $e($order['city_name']) ?></p>
                    <?php if ($order['note'] !== ''): ?><p>Interfon, sprat i stan: <?= $e($order['note']) ?></p><?php endif; ?>
                    <h2>Plaćanje</h2>
                    <p>Pouzećem — gotovinom prilikom preuzimanja.</p>
                    <a class="btn" href="<?= FILE_INDEX ?>?modul=proizvodi">Nastavi kupovinu</a>
                </aside>
            </div>
        <?php elseif ($_output['checkout_cart']['items']): ?>
            <a class="checkout_back" href="<?= FILE_INDEX ?>?modul=korpa">← Nazad u korpu</a>
            <form method="post" action="<?= FILE_INDEX ?>?modul=porucivanje" class="checkout_layout">
                <!-- Potpis pregleda sprečava kupovinu po cenama koje korisnik još nije video. -->
                <input type="hidden" name="order_token" value="<?= $e($_SESSION['order_token']) ?>">
                <input type="hidden" name="checkout_key" value="<?= $e($_output['checkout_key']) ?>">
                <input type="hidden" name="cart_signature" value="<?= $e($_output['cart_signature'] ?? '') ?>">
                <div>
                    <fieldset class="checkout_panel">
                        <legend>Podaci za dostavu</legend>
                        <p class="checkout_hint">Podaci su preuzeti sa vašeg naloga. Možete ih promeniti za ovu porudžbinu.</p>
                        <div class="checkout_fields">
                            <?php foreach ($_output['checkout_fields'] as $name => $settings): ?>
                                <div class="checkout_field<?= $name === 'note' ? ' checkout_field_wide' : '' ?>">
                                    <label for="checkout-<?= $e($name) ?>"><?= $e($settings['label']) ?><?= !empty($settings['optional']) ? ' (opciono)' : ' *' ?></label>
                                    <input id="checkout-<?= $e($name) ?>" name="<?= $e($name) ?>"
                                           type="<?= $e($settings['type'] ?? 'text') ?>"
                                           value="<?= $e($form[$name]) ?>" maxlength="<?= (int) $settings['max'] ?>"
                                           autocomplete="<?= $e($settings['autocomplete']) ?>"
                                           <?= empty($settings['optional']) ? 'required' : '' ?>
                                           <?= $name === 'postal_code' ? 'inputmode="numeric" pattern="[0-9]{5}" title="Unesite pet cifara"' : '' ?>
                                           <?= $name === 'city_name' ? 'list="checkout-cities"' : '' ?>
                                           <?= $name === 'note' ? 'placeholder="Npr. interfon Petrović, 2. sprat, stan 8"' : '' ?>>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <!-- Predlozi mesta olakšavaju unos; dozvoljen je i ručni unos drugog mesta. -->
                        <datalist id="checkout-cities">
                            <?php foreach ($_output['cities'] as $city): ?>
                                <option value="<?= $e($city['name']) ?>" label="<?= $e($city['postal_code']) ?>"></option>
                            <?php endforeach; ?>
                        </datalist>
                    </fieldset>
                    <fieldset class="checkout_panel">
                        <legend>Način plaćanja</legend>
                        <label class="checkout_payment"><input type="radio" name="payment_method" value="cash_on_delivery" checked required> Pouzećem — u gotovini</label>
                        <p class="checkout_hint">Plaćate prilikom preuzimanja porudžbine.</p>
                    </fieldset>
                </div>
                <aside class="checkout_panel checkout_summary">
                    <h2>Pregled porudžbine</h2>
                    <?php $orderItems = $_output['checkout_cart']['items']; include DIR_VIEW . 'porudzbine/order-items.php'; ?>
                    <p class="checkout_total">Ukupno <strong><?= $money($_output['checkout_cart']['total']) ?></strong></p>
                    <p class="checkout_hint">* Including VAT</p>
                    <button type="submit" class="btn" <?= $_output['checkout_blocked'] ? 'disabled' : '' ?>>Potvrdi porudžbinu</button>
                </aside>
            </form>
        <?php endif; ?>
    </div>
</section>