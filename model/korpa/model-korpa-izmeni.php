<?php

// Promena korpe dozvoljena je prijavljenom korisniku.
if (!isset($_SESSION['user_id'])) {
    common_redirect(FILE_INDEX . '?modul=login');
}

// Izmene prihvatamo samo kroz POST formu.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    common_redirect(FILE_INDEX . '?modul=korpa');
}

$userId = (int) $_SESSION['user_id'];

// cart_item_id je ID reda iz cart_has_items.
// Tako znamo tačno koju stavku i veličinu menjamo.
$cartItemId = filter_input(
    INPUT_POST,
    'cart_item_id',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

// Kliknuto dugme određuje koju radnju izvršavamo.
$action = common_post_text('action');

$token = common_post_text('cart_token');
$sessionToken = $_SESSION['cart_token'] ?? '';

// Proveravamo token iz forme.
if ($sessionToken === '' || !hash_equals($sessionToken, $token)) {
    $_SESSION['cart_error'] = 'Zahtev nije važeći. Osvežite korpu.';
    common_redirect(FILE_INDEX . '?modul=korpa');
}

// Prihvatamo samo poznate radnje i pozitivan ID stavke.
if (!is_int($cartItemId)
    || !in_array($action, ['increase', 'decrease', 'remove'], true)) {
    $_SESSION['cart_error'] = 'Neispravan zahtev za izmenu korpe.';
    common_redirect(FILE_INDEX . '?modul=korpa');
}

try {
    // Promenu stavke i ukupne cene izvršavamo zajedno.
    mysqli_begin_transaction($_db);

    // Isto zaključavanje koristi modul za dodavanje.
    // Istovremene izmene korpe istog korisnika izvršavaju se redom.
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

    // Čitamo količinu i lager.
    // Uslov c.user_id sprečava menjanje tuđe stavke kroz poslati ID.
    $rows = common_fetch_all(
        $_db,
        'SELECT ci.`id`, ci.`cart_id`, ci.`quantity`, s.`in_stock`, i.`is_active`
         FROM `cart_has_items` ci
         JOIN `cart` c ON c.`id` = ci.`cart_id`
         JOIN `item_size` s ON s.`id` = ci.`item_size_id`
         JOIN `item` i ON i.`id` = s.`item_id`
         WHERE ci.`id` = ? AND c.`user_id` = ?
         FOR UPDATE',
        'ii',
        [$cartItemId, $userId]
    );

    if (empty($rows)) {
        throw new RuntimeException('Stavka više nije dostupna u tvojoj korpi.');
    }

    $item = $rows[0];
    $cartId = (int) $item['cart_id'];

    if ($action === 'remove') {
        // Brišemo samo izabranu stavku iz korpe.
        common_execute(
            $_db,
            'DELETE FROM `cart_has_items` WHERE `id` = ?',
            'i',
            [$cartItemId]
        );
    } else {
        // Plus dodaje jedan komad, a minus oduzima jedan.
        $change = $action === 'increase' ? 1 : -1;
        $newQuantity = (int) $item['quantity'] + $change;

        // Količina ostaje između 1 i 10.
        // Za uklanjanje poslednjeg komada koristi se dugme Izbriši.
        if ($newQuantity < 1 || $newQuantity > 10) {
            throw new RuntimeException('Količina mora biti od 1 do 10.');
        }

        // Proizvod koji je admin uklonio iz prodavnice moze samo da se smanji ili izbrise.
        if ($action === 'increase' && (int) $item['is_active'] !== 1) {
            throw new RuntimeException('Ovaj proizvod više nije dostupan.');
        }

        // Povećanje dozvoljavamo samo do trenutnog stanja na lageru.
        // Smanjivanje ostaje dostupno ako se lager u međuvremenu smanjio.
        if ($action === 'increase' && $newQuantity > (int) $item['in_stock']) {
            throw new RuntimeException('Nema dovoljno komada ove veličine na lageru.');
        }

        common_execute(
            $_db,
            'UPDATE `cart_has_items` SET `quantity` = ? WHERE `id` = ?',
            'ii',
            [$newQuantity, $cartItemId]
        );
    }

    // Posle bilo koje uspešne radnje ponovo računamo cenu korpe.
    common_cart_recalculate($_db, $cartId);

    mysqli_commit($_db);

    $_SESSION['cart_message'] = $action === 'remove'
        ? 'Proizvod je uklonjen iz korpe.'
        : 'Količina je promenjena.';
} catch (mysqli_sql_exception $error) {
    mysqli_rollback($_db);
    $_SESSION['cart_error'] = 'Korpa trenutno nije izmenjena. Pokušajte ponovo.';
} catch (RuntimeException $error) {
    mysqli_rollback($_db);
    $_SESSION['cart_error'] = $error->getMessage();
}

// Vraćamo se na prikaz.
// Osvežavanje stranice tada ne ponavlja poslednji POST zahtev.
common_redirect(FILE_INDEX . '?modul=korpa');