<?php
// Admin - izmena postojeceg proizvoda (?modul=admin-proizvod-izmeni&id=5).
// Ista forma i iste provere kao kod dodavanja (core/functions_admin.php),
// samo je forma popunjena podacima iz baze, a nova slika nije obavezna.

// Zastita: dalje prolazi samo admin.
if (!common_require_admin($_db, $_output)) {
    return;
}

require_once(DIR_CORE . 'functions_admin.php');

$_output['admin_page'] = 'proizvodi';

// 1. koji proizvod menjamo - ID mora biti pozitivan ceo broj
$itemId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$item = null;

if (is_int($itemId)) {
    try {
        $rows = common_fetch_all(
            $_db,
            'SELECT `id`, `name`, `description`, `price`, `photo`, `category_id`, `color_id`, `date_created`, `is_active`
             FROM `item`
             WHERE `id` = ?',
            'i',
            [$itemId]
        );
        $item = $rows[0] ?? null;
    } catch (mysqli_sql_exception $error) {
        $item = null;
    }
}

// proizvod ne postoji (pogresan ili obrisan ID) - stranica 404
if ($item === null) {
    http_response_code(404);
    $_output['page_title'] = 'Product not found';
    $_output['template_name'] = DIR_VIEW . 'greske/view-error-404.php';
    return;
}

$_output['page_title'] = 'Edit product - Admin';
$_output['template_name'] = DIR_VIEW . 'admin/view-admin-proizvod-izmeni.php';
$_output['item'] = $item;

// 2. token, kategorije, boje, velicine i poruka o uspehu (isto kao kod dodavanja)
if (!admin_prepare_product_form($_db, $_output)) {
    return;
}

// 3. forma se popunjava trenutnim podacima proizvoda iz baze
try {
    $stockRows = common_fetch_all(
        $_db,
        'SELECT `size_id`, `in_stock` FROM `item_size` WHERE `item_id` = ?',
        'i',
        [$itemId]
    );
} catch (mysqli_sql_exception $error) {
    $_output['app_errors'][] = 'Stanje po veličinama trenutno nije dostupno.';
    return;
}

// [id velicine => komada]; velicina koja jos nema red u bazi dobija 0
$stockBySize = array_column($stockRows, 'in_stock', 'size_id');
$stock = [];
foreach ($_output['sizes'] as $size) {
    $stock[(int) $size['id']] = (string) ($stockBySize[$size['id']] ?? 0);
}

$_output['form'] = [
    'name' => $item['name'],
    'description' => $item['description'],
    'price' => admin_price_for_form($item['price']),
    'category_id' => (string) $item['category_id'],
    'color_id' => (string) $item['color_id'],
    'stock' => $stock,
];

// 4. forma jos nije poslata - samo je prikazujemo
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    return;
}

// 5. token i sve provere (slika NIJE obavezna - ako je ne posalje, ostaje stara)
if (!admin_handle_product_post($_output, false)) {
    return; // greske + forma sa onim sto je admin uneo
}

$form = $_output['form'];

// 6. ako je izabrana nova slika, cuvamo je pod novim imenom
$newPhoto = '';
if (admin_image_was_sent($_FILES['photo'] ?? null)) {
    $newPhoto = admin_save_image($_FILES['photo'], $form['name']);
    if ($newPhoto === '') {
        $_output['app_errors'][] = 'Slika trenutno ne može da se sačuva. Pokušajte ponovo.';
        return;
    }
}
$photo = $newPhoto !== '' ? $newPhoto : $item['photo'];

// 7. izmena u bazi - proizvod i stanje po velicinama zajedno, u jednoj transakciji
try {
    mysqli_begin_transaction($_db);

    // datum dodavanja i pol se ne menjaju
    common_execute(
        $_db,
        'UPDATE `item`
         SET `name` = ?, `description` = ?, `price` = ?, `category_id` = ?, `color_id` = ?, `photo` = ?
         WHERE `id` = ?',
        'ssdiisi',
        [
            $form['name'],
            $form['description'],
            (float) str_replace(',', '.', $form['price']),
            (int) $form['category_id'],
            (int) $form['color_id'],
            $photo,
            $itemId,
        ]
    );

    // stanje: ako red za velicinu postoji - menjamo broj komada, a ako ne postoji - dodajemo ga
    // (par item_id + size_id je UNIQUE u tabeli item_size, pa radi ON DUPLICATE KEY UPDATE)
    foreach ($form['stock'] as $sizeId => $stockValue) {
        common_execute(
            $_db,
            'INSERT INTO `item_size` (`item_id`, `size_id`, `in_stock`) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE `in_stock` = VALUES(`in_stock`)',
            'iii',
            [$itemId, (int) $sizeId, (int) $stockValue]
        );
    }

    // cena je mozda promenjena - preracunavamo korpe u kojima je ovaj proizvod
    admin_recalculate_carts_with_item($_db, $itemId);

    mysqli_commit($_db);
} catch (mysqli_sql_exception $error) {
    // nista se ne menja - ponistavamo upise i brisemo NOVU sliku (stara ostaje)
    mysqli_rollback($_db);
    if ($newPhoto !== '') {
        @unlink(DIR_ROOT . DIR_PUBLIC_PRODUCTS . $newPhoto);
    }
    $_output['app_errors'][] = 'Promene trenutno ne mogu da se sačuvaju. Pokušajte ponovo.';
    return;
}

// 8. slika je zamenjena - staru brisemo sa diska ako je vise ne koristi nijedan proizvod
if ($newPhoto !== '') {
    try {
        admin_delete_photo_if_unused($_db, $item['photo']);
    } catch (mysqli_sql_exception $error) {
        // promene su vec sacuvane; stara slika ce samo ostati na disku
    }
}

// 9. uspeh: poruka za prozor + preusmeravanje na istu stranicu, sa novim podacima (Post/Redirect/Get)
$_SESSION['admin_flash'] = [
    'title' => 'Promene su sačuvane',
    'text' => '„' . $form['name'] . '“ je izmenjen i promene se već vide u prodavnici.',
];
common_redirect(FILE_INDEX . '?modul=admin-proizvod-izmeni&id=' . $itemId);
