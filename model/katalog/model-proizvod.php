<?php
// Stranica jednog proizvoda (?modul=proizvod&id=5):
// podaci o proizvodu, velicine sa stanjem na lageru i slicni proizvodi iz iste kategorije.
 
$itemId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$item = null;
 
if (is_int($itemId)) {
    try {
        // 1. proizvod zajedno sa nazivom kategorije i boje
        $stmt = mysqli_prepare(
            $_db,
            'SELECT i.`id`, i.`name`, i.`description`, i.`price`, i.`photo`, i.`category_id`,
                    c.`name` AS `category_name`, co.`color` AS `color_name`, co.`hex` AS `color_hex`
             FROM `item` i
             JOIN `category` c ON c.`id` = i.`category_id`
             JOIN `color` co ON co.`id` = i.`color_id`
             WHERE i.`id` = ? AND i.`is_active` = 1'
        );
        mysqli_stmt_bind_param($stmt, 'i', $itemId);
        mysqli_stmt_execute($stmt);
        $item = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);
 
        if ($item) {
            // 2. velicine redom (XS, S, M, L, XL) i koliko komada ima od svake
            // item_size.id se salje u korpu, jer jedinstveno odredjuje "ovaj proizvod u ovoj velicini"
            $stmt = mysqli_prepare(
                $_db,
                'SELECT isz.`id`, s.`name`, isz.`in_stock`
                 FROM `item_size` isz
                 JOIN `size` s ON s.`id` = isz.`size_id`
                 WHERE isz.`item_id` = ?
                 ORDER BY s.`order`'
            );
            mysqli_stmt_bind_param($stmt, 'i', $itemId);
            mysqli_stmt_execute($stmt);
            $sizes = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
            mysqli_stmt_close($stmt);
 
            // 3. do 4 slicna proizvoda iz iste kategorije (bez ovog proizvoda)
            $stmt = mysqli_prepare(
                $_db,
                'SELECT `id`, `name`, `price`, `photo`
                 FROM `item`
                 WHERE `category_id` = ? AND `id` <> ? AND `is_active` = 1
                 ORDER BY `date_created` DESC, `id` DESC
                 LIMIT 4'
            );
            mysqli_stmt_bind_param($stmt, 'ii', $item['category_id'], $itemId);
            mysqli_stmt_execute($stmt);
            $related = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
            mysqli_stmt_close($stmt);
        }
    } catch (mysqli_sql_exception $error) {
        $item = null;
        $_output['app_errors'][] = 'Proizvod trenutno nije moguće prikazati. Pokušajte ponovo.';
    }
}
 
// ako proizvod ne postoji (pogresan ili obrisan id) prikazujemo stranicu 404
if (!$item) {
    http_response_code(404);
    $_output['page_title'] = 'Product not found';
    $_output['template_name'] = DIR_VIEW . 'greske/view-error-404.php';
    return; // prekida ovaj fajl, index.php nastavlja sa iscrtavanjem stranice
}
 
$totalStock = array_sum(array_map(fn($size) => (int) $size['in_stock'], $sizes));
 
$_output['page_title'] = $item['name'];
$_output['template_name'] = DIR_VIEW . 'katalog/view-proizvod.php';
$_output['item'] = $item;
$_output['sizes'] = $sizes;
$_output['is_sold_out'] = $totalStock === 0;
$_output['related'] = $related;
$_output['category_url'] = FILE_INDEX . '?modul=proizvodi&kategorija=' . common_slug($item['category_name']);

// Token proverava da zahtev dolazi iz korisnikove forme.
$_SESSION['cart_token'] ??= bin2hex(random_bytes(32));

// Poruku prenosimo preko sesije nakon preusmeravanja.
$_output['cart_message'] = $_SESSION['cart_message'] ?? '';
$_output['cart_error'] = $_SESSION['cart_error'] ?? '';

// Poruka se prikazuje samo jednom.
unset($_SESSION['cart_message'], $_SESSION['cart_error']);

// proizvodi koje je prijavljeni korisnik dodao u omiljeno - njihovo srce je popunjeno
require_once(DIR_CORE . 'functions_favorites.php');
$_output['favorite_ids'] = favorites_item_ids($_db);