<?php
// Admin - brisanje proizvoda (?modul=admin-proizvod-obrisi), prima samo POST iz liste proizvoda.
//
// Pravilo:
//  - proizvod koji je u necijoj korpi (ili porudzbini) se NE brise, vec se SAKRIJE (is_active = 0):
//    ostaje u bazi, ali se vise ne prikazuje u prodavnici
//  - proizvod koji nije nigde koriscen se brise iz baze (zajedno sa velicinama), a njegova slika sa diska

// Zastita: dalje prolazi samo admin.
if (!common_require_admin($_db, $_output)) {
    return;
}

require_once(DIR_CORE . 'functions_admin.php');

$listUrl = FILE_INDEX . '?modul=admin-proizvodi';

// 1. brisanje ide samo kroz formu (POST) - otvaranje adrese u browseru ne brise nista
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    common_redirect($listUrl);
}

// 2. token - zahtev mora da stize iz nase forme
if (!admin_check_token()) {
    $_SESSION['admin_flash'] = admin_flash_error('Zahtev nije važeći. Osvežite stranicu i pokušajte ponovo.');
    common_redirect($listUrl);
}

// 3. koji proizvod
$itemId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!is_int($itemId)) {
    $_SESSION['admin_flash'] = admin_flash_error('Neispravan proizvod.');
    common_redirect($listUrl);
}

try {
    mysqli_begin_transaction($_db);

    // FOR UPDATE zakljucava red proizvoda dok ne zavrsimo, da ga niko ne menja u medjuvremenu
    $rows = common_fetch_all(
        $_db,
        'SELECT `id`, `name`, `photo` FROM `item` WHERE `id` = ? FOR UPDATE',
        'i',
        [$itemId]
    );

    if (empty($rows)) {
        mysqli_rollback($_db);
        $_SESSION['admin_flash'] = admin_flash_error('Proizvod ne postoji ili je već obrisan.');
        common_redirect($listUrl);
    }

    $item = $rows[0];

    // 4. da li je neka velicina ovog proizvoda u nekoj korpi ili porudzbini?
    $usage = common_fetch_all(
        $_db,
        'SELECT
            (SELECT COUNT(*) FROM `cart_has_items` ci
             JOIN `item_size` s ON s.`id` = ci.`item_size_id`
             WHERE s.`item_id` = ?) AS `in_carts`,
            (SELECT COUNT(*) FROM `order_item` oi
             JOIN `item_size` s ON s.`id` = oi.`item_size_id`
             WHERE s.`item_id` = ?) AS `in_orders`',
        'ii',
        [$itemId, $itemId]
    )[0];

    if ((int) $usage['in_carts'] > 0 || (int) $usage['in_orders'] > 0) {
        // 5a. koristi se - samo ga sakrivamo
        common_execute($_db, 'UPDATE `item` SET `is_active` = 0 WHERE `id` = ?', 'i', [$itemId]);
        // sakriven proizvod se vise ne racuna u cenu korpi u kojima je
        admin_recalculate_carts_with_item($_db, $itemId);
        mysqli_commit($_db);

        $_SESSION['admin_flash'] = [
            'title' => 'Proizvod je sakriven',
            'text' => '„' . $item['name'] . '“ je u korpi kod kupaca, pa nije obrisan iz baze. '
                . 'Uklonjen je iz prodavnice, a kupci ga u korpi vide kao nedostupan.',
        ];
        common_redirect($listUrl);
    }

    // 5b. ne koristi se - brisemo ga. Redosled je bitan zbog stranih kljuceva:
    //     prvo redovi koji pokazuju na proizvod, pa tek onda sam proizvod.
    common_execute($_db, 'DELETE FROM `wish_list_has_item` WHERE `item_id` = ?', 'i', [$itemId]);
    common_execute($_db, 'DELETE FROM `item_size` WHERE `item_id` = ?', 'i', [$itemId]);
    common_execute($_db, 'DELETE FROM `item` WHERE `id` = ?', 'i', [$itemId]);

    mysqli_commit($_db);
} catch (mysqli_sql_exception $error) {
    mysqli_rollback($_db);
    $_SESSION['admin_flash'] = admin_flash_error('Proizvod trenutno ne može da se obriše. Pokušajte ponovo.');
    common_redirect($listUrl);
}

// 6. slika: brise se tek posle uspesnog brisanja iz baze, i samo ako je otpremljena kroz admin
//    (originalne slike projekta delimo preko Git-a - vidi admin_delete_photo_if_unused)
try {
    admin_delete_photo_if_unused($_db, $item['photo']);
} catch (mysqli_sql_exception $error) {
    // proizvod je vec obrisan; slika ce samo ostati na disku
}

$_SESSION['admin_flash'] = [
    'title' => 'Proizvod je obrisan',
    'text' => '„' . $item['name'] . '“ je obrisan iz prodavnice i iz baze.',
];
common_redirect($listUrl);
