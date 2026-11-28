<?php

// Ovaj modul obrađuje samo slanje forme.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    common_redirect(FILE_INDEX . '?modul=proizvodi');
}

// Provera prijave na serveru.
if (!isset($_SESSION['user_id'])) {
    common_redirect(FILE_INDEX . '?modul=login');
}

$userId = (int) $_SESSION['user_id'];

// Prihvatamo samo pozitivne cele brojeve.
$itemId = filter_input(
    INPUT_POST,
    'item_id',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$itemSizeId = filter_input(
    INPUT_POST,
    'item_size_id',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$quantity = filter_input(
    INPUT_POST,
    'quantity',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1, 'max_range' => 10]]
);

if (!is_int($itemId)) {
    http_response_code(400);
    exit('Neispravan proizvod.');
}

// Posle obrade vraćamo korisnika na isti proizvod.
$productUrl = FILE_INDEX . '?modul=proizvod&id=' . $itemId;

// Ako je proizvod dodat sa stranice Omiljeno, vraćamo korisnika tamo (poruku prikazuje ta stranica).
if (common_post_text('povratak') === 'omiljeno') {
    $productUrl = FILE_INDEX . '?modul=omiljeno#proizvod-' . $itemId;
}

$token = common_post_text('cart_token');
$sessionToken = $_SESSION['cart_token'] ?? '';

if ($sessionToken === '' || !hash_equals($sessionToken, $token)) {
    $_SESSION['cart_error'] = 'Zahtev nije važeći. Osvežite proizvod i pokušajte ponovo.';
    common_redirect($productUrl);
}

if (!is_int($itemSizeId) || !is_int($quantity)) {
    $_SESSION['cart_error'] = 'Izaberite veličinu i količinu od 1 do 10.';
    common_redirect($productUrl);
}

try {
    mysqli_begin_transaction($_db);

    // Zaključavamo korisnika da dva istovremena zahteva
    // ne naprave dve korpe za isti nalog.
    $users = common_fetch_all(
        $_db,
        'SELECT `id` FROM `user` WHERE `id` = ? FOR UPDATE',
        'i',
        [$userId]
    );

    if (empty($users)) {
        mysqli_rollback($_db);
        unset($_SESSION['user_id']);
        common_redirect(FILE_INDEX . '?modul=login');
    }

    // Proveravamo da veličina pripada otvorenom proizvodu
    // i čitamo trenutno stanje iz baze.
    // Uslov is_active = 1: proizvod koji je admin uklonio iz prodavnice ne moze da se doda u korpu.
    $variants = common_fetch_all(
        $_db,
        'SELECT s.`id`, s.`in_stock`
         FROM `item_size` s
         JOIN `item` i ON i.`id` = s.`item_id`
         WHERE s.`id` = ? AND s.`item_id` = ? AND i.`is_active` = 1
         FOR UPDATE',
        'ii',
        [$itemSizeId, $itemId]
    );

    if (empty($variants)) {
        throw new RuntimeException('Izabrana veličina nije dostupna za ovaj proizvod.');
    }

    $stock = (int) $variants[0]['in_stock'];

    // Pronalazimo korisnikovu korpu.
    $carts = common_fetch_all(
        $_db,
        'SELECT `id` FROM `cart`
         WHERE `user_id` = ?
         ORDER BY `id`
         LIMIT 1',
        'i',
        [$userId]
    );

    if (empty($carts)) {
        common_execute(
            $_db,
            'INSERT INTO `cart` (`user_id`, `price`) VALUES (?, 0)',
            'i',
            [$userId]
        );

        $cartId = (int) mysqli_insert_id($_db);
    } else {
        $cartId = (int) $carts[0]['id'];
    }

    // Da li je ista veličina ovog proizvoda već u korpi?
    $existingItems = common_fetch_all(
        $_db,
        'SELECT `quantity` FROM `cart_has_items`
         WHERE `cart_id` = ? AND `item_size_id` = ?',
        'ii',
        [$cartId, $itemSizeId]
    );

    $currentQuantity = empty($existingItems)
        ? 0
        : (int) $existingItems[0]['quantity'];

    $newQuantity = $currentQuantity + $quantity;

    // Pratimo postojeće ograničenje forme od najviše 10 komada.
    // Ukupna količina u korpi mora biti dostupna na lageru.
    if ($newQuantity > min($stock, 10)) {
        throw new RuntimeException(
            'Tražena količina prelazi stanje na lageru ili ograničenje od 10 komada. '
            . 'U korpi već imate ' . $currentQuantity . ' komada ove veličine.'
        );
    }

    // Dodajemo stavku ili ažuriramo količinu postojećeg reda.
    common_execute(
        $_db,
        'INSERT INTO `cart_has_items` (`cart_id`, `item_size_id`, `quantity`)
         VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE `quantity` = VALUES(`quantity`)',
        'iii',
        [$cartId, $itemSizeId, $newQuantity]
    );

    // Ukupnu cenu računamo iz cena proizvoda u bazi.
    common_cart_recalculate($_db, $cartId);

    mysqli_commit($_db);

    $_SESSION['cart_message'] = 'Proizvod je dodat u korpu.';
} catch (mysqli_sql_exception $error) {
    mysqli_rollback($_db);
    $_SESSION['cart_error'] = 'Proizvod trenutno nije dodat. Pokušajte ponovo.';
} catch (RuntimeException $error) {
    mysqli_rollback($_db);
    $_SESSION['cart_error'] = $error->getMessage();
}

common_redirect($productUrl);