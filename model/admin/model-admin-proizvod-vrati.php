<?php
// Admin - vracanje sakrivenog proizvoda u prodavnicu (?modul=admin-proizvod-vrati), prima samo POST.
// Sakriven proizvod je onaj koji je "obrisan" dok je bio u necijoj korpi (is_active = 0).

// Zastita: dalje prolazi samo admin.
if (!common_require_admin($_db, $_output)) {
    return;
}

require_once(DIR_CORE . 'functions_admin.php');

$listUrl = FILE_INDEX . '?modul=admin-proizvodi';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    common_redirect($listUrl);
}

if (!admin_check_token()) {
    $_SESSION['admin_flash'] = admin_flash_error('Zahtev nije važeći. Osvežite stranicu i pokušajte ponovo.');
    common_redirect($listUrl);
}

$itemId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!is_int($itemId)) {
    $_SESSION['admin_flash'] = admin_flash_error('Neispravan proizvod.');
    common_redirect($listUrl);
}

try {
    $rows = common_fetch_all($_db, 'SELECT `name` FROM `item` WHERE `id` = ?', 'i', [$itemId]);

    if (empty($rows)) {
        $_SESSION['admin_flash'] = admin_flash_error('Proizvod ne postoji.');
        common_redirect($listUrl);
    }

    // vracanje i preracunavanje korpi zajedno, u jednoj transakciji
    mysqli_begin_transaction($_db);
    common_execute($_db, 'UPDATE `item` SET `is_active` = 1 WHERE `id` = ?', 'i', [$itemId]);
    admin_recalculate_carts_with_item($_db, $itemId);   // proizvod se ponovo racuna u cenu korpi
    mysqli_commit($_db);
} catch (mysqli_sql_exception $error) {
    mysqli_rollback($_db);
    $_SESSION['admin_flash'] = admin_flash_error('Proizvod trenutno ne može da se vrati. Pokušajte ponovo.');
    common_redirect($listUrl);
}

$_SESSION['admin_flash'] = [
    'title' => 'Proizvod je vraćen',
    'text' => '„' . $rows[0]['name'] . '“ se ponovo prikazuje u prodavnici.',
];
common_redirect($listUrl);
