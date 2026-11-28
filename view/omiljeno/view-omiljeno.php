<?php
// kraca funkcija za bezbedan ispis teksta u HTML
$e = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
// "1 proizvod", "21 proizvod", ali "2 proizvoda", "11 proizvoda", "25 proizvoda"
$productsLabel = fn($count) => $count . ($count % 10 === 1 && $count % 100 !== 11 ? ' proizvod' : ' proizvoda');

$favorites = $_output['favorites'];
$favoritesToken = favorites_token();
?>
<section class="shop favorites">
    <div class="shop_container">

        <!-- putanja -->
        <nav class="shop_breadcrumb" aria-label="Putanja">
            <a href="<?= FILE_INDEX ?>">Home</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">Favorites</span>
        </nav>

        <div class="favorites_head">
            <h1 class="shop_title">Favorites</h1>
            <?php if ($favorites): ?>
                <p class="favorites_count"><?= $productsLabel(count($favorites)) ?></p>
            <?php endif; ?>
        </div>

        <!-- PORUKE posle uklanjanja ili dodavanja u korpu -->
        <?php if ($_output['cart_message'] !== ''): ?>
            <p class="favorites_notice" role="status">
                <?= $e($_output['cart_message']) ?>
                <a href="<?= FILE_INDEX ?>?modul=korpa">Pogledaj korpu</a>
            </p>
        <?php endif; ?>
        <?php if ($_output['favorites_message'] !== ''): ?>
            <p class="favorites_notice" role="status"><?= $e($_output['favorites_message']) ?></p>
        <?php endif; ?>
        <?php foreach (array_filter([$_output['cart_error'], $_output['favorites_error']]) as $error): ?>
            <p class="favorites_notice is-error" role="alert"><?= $e($error) ?></p>
        <?php endforeach; ?>

        <?php if (!empty($_output['app_errors'])): ?>
            <ul class="shop_errors" role="alert">
                <?php foreach ($_output['app_errors'] as $error): ?>
                    <li><?= $e($error) ?></li>
                <?php endforeach; ?>
            </ul>

        <?php elseif (empty($favorites)): ?>
            <!-- PRAZNA LISTA -->
            <div class="shop_empty favorites_empty">
                <span class="favorites_empty_icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M12 20.5s-7.5-4.6-9.3-9.2C1.4 8 3.3 4.5 6.8 4.5c2.1 0 3.6 1.2 5.2 3.1 1.6-1.9 3.1-3.1 5.2-3.1 3.5 0 5.4 3.5 4.1 6.8-1.8 4.6-9.3 9.2-9.3 9.2z"/></svg>
                </span>
                <h2>Lista omiljenih je prazna</h2>
                <p>Kliknite na srce kod proizvoda koji vam se dopada i on će vas čekati ovde.</p>
                <a href="<?= FILE_INDEX ?>?modul=proizvodi" class="home_btn">Pogledaj ponudu</a>
            </div>

        <?php else: ?>
            <!-- LISTA OMILJENIH -->
            <div class="favorites_grid">
                <?php foreach ($favorites as $item): ?>
                    <?php
                    $itemId = (int) $item['id'];
                    $productUrl = FILE_INDEX . '?modul=proizvod&id=' . $itemId;
                    $isAvailable = (int) $item['is_active'] === 1;
                    $isSoldOut = $isAvailable && (int) $item['stock'] === 0;
                    $colorName = mb_convert_case($item['color_name'], MB_CASE_TITLE, 'UTF-8');
                    // kod boje iz baze; ako ga nema, koristi se dosadasnja lista boja
                    $hex = $item['color_hex'] ?: common_color_hex($item['color_name']);
                    ?>
                    <article class="product_card favorite_card<?= $isAvailable ? '' : ' is-unavailable' ?>" id="proizvod-<?= $itemId ?>">

                        <!-- slika - sakriven proizvod nema svoju stranicu, pa ni link -->
                        <?php if ($isAvailable): ?>
                            <a href="<?= $e($productUrl) ?>" class="product_card_link" tabindex="-1" aria-hidden="true">
                        <?php endif; ?>
                            <div class="product_card_image">
                                <img src="<?= DIR_PUBLIC_PRODUCTS . $e($item['photo']) ?>" alt="" loading="lazy">
                                <?php if (!$isAvailable): ?>
                                    <span class="product_card_badge">Nije dostupno</span>
                                <?php elseif ($isSoldOut): ?>
                                    <span class="product_card_badge">Rasprodato</span>
                                <?php endif; ?>
                            </div>
                        <?php if ($isAvailable): ?>
                            </a>
                        <?php endif; ?>

                        <!-- kanta - uklanja proizvod iz omiljenog -->
                        <form class="favorite_form" method="post" action="<?= FILE_INDEX ?>?modul=omiljeno-izmeni">
                            <input type="hidden" name="favorites_token" value="<?= $e($favoritesToken) ?>">
                            <input type="hidden" name="item_id" value="<?= $itemId ?>">
                            <input type="hidden" name="akcija" value="ukloni">
                            <input type="hidden" name="povratak" value="<?= FILE_INDEX ?>?modul=omiljeno">
                            <button type="submit" class="product_card_like favorite_remove"
                                    aria-label="Ukloni iz omiljenog: <?= $e($item['name']) ?>" title="Ukloni iz omiljenog">
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M4 7h16M9 7V4.5h6V7M6.5 7l1 12.5h9l1-12.5M10 11v5.5M14 11v5.5"/>
                                </svg>
                            </button>
                        </form>

                        <div class="favorite_body">
                            <h2 class="product_card_name">
                                <?php if ($isAvailable): ?>
                                    <a href="<?= $e($productUrl) ?>"><?= $e($item['name']) ?></a>
                                <?php else: ?>
                                    <?= $e($item['name']) ?>
                                <?php endif; ?>
                            </h2>
                            <p class="product_card_price"><?= number_format((float) $item['price'], 0, ',', '.') ?> RSD</p>
                            <p class="favorite_color">
                                <span class="swatch<?= common_color_is_pattern($item['color_name']) ? ' swatch_pattern' : '' ?>"
                                      style="--swatch: <?= $e($hex) ?>" aria-hidden="true"></span>
                                <?= $e($colorName) ?>
                            </p>

                            <?php if (!$isAvailable): ?>
                                <p class="favorite_note">Ovaj proizvod više nije u ponudi.</p>
                            <?php elseif ($isSoldOut): ?>
                                <p class="favorite_note">Trenutno je rasprodat u svim veličinama.</p>
                            <?php else: ?>
                                <!-- dodavanje u korpu: ista obrada kao na stranici proizvoda (model-korpa-dodaj.php),
                                     povratak=omiljeno - posle dodavanja vraćamo se na ovu stranicu -->
                                <form class="favorite_cart" method="post" action="<?= FILE_INDEX ?>?modul=korpa-dodaj">
                                    <input type="hidden" name="cart_token" value="<?= $e($_SESSION['cart_token']) ?>">
                                    <input type="hidden" name="item_id" value="<?= $itemId ?>">
                                    <input type="hidden" name="quantity" value="1">
                                    <input type="hidden" name="povratak" value="omiljeno">

                                    <label class="favorite_sr_only" for="size-<?= $itemId ?>">Veličina za <?= $e($item['name']) ?></label>
                                    <select id="size-<?= $itemId ?>" name="item_size_id" required>
                                        <option value="" disabled selected>Izaberite veličinu</option>
                                        <?php foreach ($item['sizes'] as $size): ?>
                                            <?php $inStock = (int) $size['in_stock']; ?>
                                            <option value="<?= (int) $size['id'] ?>" <?= $inStock === 0 ? 'disabled' : '' ?>>
                                                <?= $e($size['name']) ?><?= $inStock === 0 ? ' – rasprodato' : '' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="favorite_add">Dodaj u korpu</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </div>
</section>