<?php
// Stranica Omiljeno (?modul=omiljeno): proizvodi koje je kupac sačuvao klikom na srce.
// Odavde proizvod može da se ukloni (kanta) ili da se doda u korpu (izbor veličine + "Dodaj u korpu").

// omiljeno imaju samo prijavljeni korisnici
if (!isset($_SESSION['user_id'])) {
    common_redirect(FILE_INDEX . '?modul=login');
}

require_once(DIR_CORE . 'functions_favorites.php');

$userId = (int) $_SESSION['user_id'];

$_output['page_title'] = 'Favorites';
$_output['template_name'] = DIR_VIEW . 'omiljeno/view-omiljeno.php';
$_output['favorites'] = [];

// tokeni za forme na ovoj stranici: kanta (omiljeno) i "Dodaj u korpu" (isti token kao na stranici proizvoda)
favorites_token();
$_SESSION['cart_token'] ??= bin2hex(random_bytes(32));

try {
    // 1. proizvodi iz liste omiljenih, od poslednje dodatog
    //    i sakriveni proizvodi (is_active = 0) ostaju u listi, ali se prikazuju kao nedostupni
    $items = common_fetch_all(
        $_db,
        'SELECT i.`id`, i.`name`, i.`price`, i.`photo`, i.`is_active`,
                co.`color` AS `color_name`, co.`hex` AS `color_hex`
         FROM `wish_list` l
         JOIN `wish_list_has_item` w ON w.`wish_list_id` = l.`id`
         JOIN `item` i ON i.`id` = w.`item_id`
         JOIN `color` co ON co.`id` = i.`color_id`
         WHERE l.`user_id` = ?
         ORDER BY w.`created_at` DESC, w.`id` DESC',
        'i',
        [$userId]
    );

    if ($items) {
        // 2. veličine i stanje za sve te proizvode odjednom (IN (?, ?, ?) - po jedan ? za svaki proizvod)
        $ids = array_map(fn($item) => (int) $item['id'], $items);
        $placeholders = implode(', ', array_fill(0, count($ids), '?'));

        $sizes = common_fetch_all(
            $_db,
            "SELECT s.`id`, s.`item_id`, z.`name`, s.`in_stock`
             FROM `item_size` s
             JOIN `size` z ON z.`id` = s.`size_id`
             WHERE s.`item_id` IN ({$placeholders})
             ORDER BY z.`order`",
            str_repeat('i', count($ids)),
            $ids
        );

        // veličine grupišemo po proizvodu: [id proizvoda => [veličine]]
        $sizesByItem = [];
        foreach ($sizes as $size) {
            $sizesByItem[(int) $size['item_id']][] = $size;
        }

        foreach ($items as $item) {
            $itemSizes = $sizesByItem[(int) $item['id']] ?? [];
            $item['sizes'] = $itemSizes;
            $item['stock'] = array_sum(array_map(fn($size) => (int) $size['in_stock'], $itemSizes));
            $_output['favorites'][] = $item;
        }
    }
} catch (mysqli_sql_exception $error) {
    $_output['app_errors'][] = 'Omiljene proizvode trenutno nije moguće prikazati. Pokušajte ponovo.';
}

// 3. poruke posle uklanjanja ili dodavanja u korpu (prikazuju se samo jednom)
$_output['favorites_message'] = $_SESSION['favorites_message'] ?? '';
$_output['favorites_error'] = $_SESSION['favorites_error'] ?? '';
$_output['cart_message'] = $_SESSION['cart_message'] ?? '';
$_output['cart_error'] = $_SESSION['cart_error'] ?? '';
unset($_SESSION['favorites_message'], $_SESSION['favorites_error'], $_SESSION['cart_message'], $_SESSION['cart_error']);