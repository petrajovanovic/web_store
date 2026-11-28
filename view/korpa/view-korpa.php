<?php

// Funkciju koristimo pri ispisu tekstova u HTML.
// htmlspecialchars sprečava da se sadržaj podatka tumači kao HTML.
$e = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

// Funkcija prima cenu u parama i pretvara je u dinare za prikaz.
// Deljenje sa 100 vraća iznos u dinarima.
// number_format prikazuje dve decimale, decimalni zarez i tačku za hiljade.
$money = fn($cents) => number_format($cents / 100, 2, ',', '.') . ' RSD';
?>

<section class="cart_page">
    <div class="cart_container">
        <h1>My cart</h1>

        <!-- Koraci kupovine (view/checkout-steps.php): korpa je prvi korak. -->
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

        <!-- Prvo proveravamo da li je modul prijavio grešku. -->
        <?php if (!empty($_output['app_errors'])): ?>
            <ul role="alert">
                <?php foreach ($_output['app_errors'] as $error): ?>
                    <li><?= $e($error) ?></li>
                <?php endforeach; ?>
            </ul>

        <!-- Ako nema greške, ali nema ni stavki, prikazujemo praznu korpu. -->
        <?php elseif (empty($_output['cart_items'])): ?>
            <p>Your cart is empty.</p>

            <a href="<?= FILE_INDEX ?>?modul=proizvodi">
                Pogledaj proizvode
            </a>

        <!-- Ako postoje stavke, prikazujemo kartice i pregled ukupne cene. -->
        <?php else: ?>
            <div class="cart_layout">

                <!-- Ovaj deo sadrži sve kartice proizvoda. -->
                <div class="cart_grid">

                    <!-- Jedan prolazak kroz petlju pravi jednu karticu. -->
                    <?php foreach ($_output['cart_items'] as $item): ?>
                        <?php $isAvailable = (int) $item['is_active'] === 1; ?>
                        <article class="cart_card<?= $isAvailable ? '' : ' is-unavailable' ?>">

                            <!-- Klik na sliku otvara detalje tog proizvoda. -->
                            <a class="cart_image"
                               href="<?= FILE_INDEX ?>?modul=proizvod&amp;id=<?= (int) $item['item_id'] ?>">

                                <!-- Putanju do foldera spajamo sa nazivom slike iz baze. -->
                                <img src="<?= DIR_PUBLIC_PRODUCTS . $e($item['photo']) ?>"
                                     alt="<?= $e($item['name']) ?>">
                            </a>

                            <!-- Naziv proizvoda je takođe link ka detaljima. -->
                            <h2 class="cart_name">
                                <a href="<?= FILE_INDEX ?>?modul=proizvod&amp;id=<?= (int) $item['item_id'] ?>">
                                    <?= $e($item['name']) ?>
                                </a>
                            </h2>

                            <!-- Size pripada izabranoj varijanti proizvoda. -->
                            <p class="cart_variant">
                                <?= $e($item['size_name']) ?>
                                | <?= $e($item['color_name']) ?>
                            </p>

                            <!-- Ovde prikazujemo cenu jednog komada. -->
                            <p class="cart_price">
                                <?= $money((int) $item['unit_cents']) ?>
                            </p>

                            <?php if (!$isAvailable): ?>
                                <!-- Admin je uklonio proizvod iz prodavnice dok je bio u korpi. -->
                                <p class="cart_unavailable" role="note">
                                    Ovaj proizvod više nije dostupan. Ne računa se u ukupnu cenu &mdash; možete ga izbrisati iz korpe.
                                </p>
                            <?php endif; ?>

                            <!-- Svaka kartica ima svoju formu za izmenu stavke. -->
                            <form class="cart_actions"
                                method="post"
                                action="<?= FILE_INDEX ?>?modul=korpa-izmeni">

                                <!-- Šaljemo ID stavke iz korpe i token sesije. -->
                                <input type="hidden"
                                        name="cart_item_id"
                                        value="<?= (int) $item['id'] ?>">

                                <input type="hidden"
                                        name="cart_token"
                                        value="<?= $e($_SESSION['cart_token']) ?>">

                                <!-- Samo kliknuto submit dugme šalje svoju vrednost action. -->
                                <button type="submit"
                                    class="cart_remove"
                                    name="action"
                                    value="remove">
                                    Izbriši
                                </button>

                                <div class="cart_quantity" aria-label="Quantity">
                                <!-- Na količini 1 minus je onemogućen. -->
                                    <button type="submit"
                                            name="action"
                                            value="decrease"
                                            aria-label="Decrease quantity"
                                            <?= (int) $item['quantity'] <= 1 ? 'disabled' : '' ?>>
                                        −
                                    </button>

                                    <span><?= (int) $item['quantity'] ?></span>

                                <!-- Plus se zaustavlja na lageru ili na ograničenju od 10. -->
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

                <!-- Odvojeni pregled ukupne vrednosti svih stavki. -->
                <aside class="cart_summary" aria-labelledby="cart-summary-title">
                    <h2 id="cart-summary-title">Cart summary</h2>

                    <div class="cart_total">
                        <span>Total</span>

                        <!-- Modul je već sabrao cenu svih komada. -->
                        <strong>
                            <?= $money($_output['cart_total_cents']) ?>
                        </strong>
                    </div>

                    <p class="cart_tax">* Including VAT</p>

                    <!-- Otvara pregled i unos podataka. Shopping se potvrđuje tek na sledećoj stranici. -->
                    <a href="<?= FILE_INDEX ?>?modul=porucivanje" class="btn">
                        Checkout
                    </a>
                </aside>
            </div>
        <?php endif; ?>
    </div>
</section>