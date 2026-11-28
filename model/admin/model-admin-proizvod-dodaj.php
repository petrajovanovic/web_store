<?php
// Admin - dodavanje novog proizvoda (?modul=admin-proizvod-dodaj).
// Priprema forme i provere su zajednicke sa izmenom proizvoda (core/functions_admin.php).
 
// Zastita: dalje prolazi samo admin.
if (!common_require_admin($_db, $_output)) {
    return;
}
 
// funkcije za formu proizvoda - koriste ih samo admin stranice
require_once(DIR_CORE . 'functions_admin.php');
 
$_output['page_title'] = 'New product - Admin';
$_output['template_name'] = DIR_VIEW . 'admin/view-admin-proizvod-dodaj.php';
$_output['admin_page'] = 'proizvodi';   // u bocnom meniju ostaje oznacen link "Proizvodi"
 
// 1. token, kategorije, boje, velicine, prazna forma i poruka o uspehu
if (!admin_prepare_product_form($_db, $_output)) {
    return;
}
 
// 2. forma jos nije poslata - samo je prikazujemo
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    return;
}
 
// 3. token i sve provere (slika je obavezna kod dodavanja)
if (!admin_handle_product_post($_output, true)) {
    return; // view prikazuje greske i forma ostaje popunjena
}
 
$form = $_output['form'];
 
// 4. slika ide u public/images/products/ pod novim, nasumicnim imenom
$photo = admin_save_image($_FILES['photo'], $form['name']);
if ($photo === '') {
    $_output['app_errors'][] = 'Slika trenutno ne može da se sačuva. Pokušajte ponovo.';
    return;
}
 
// 5. upis u bazu - proizvod i sve velicine zajedno, u jednoj transakciji
try {
    mysqli_begin_transaction($_db);
 
    // red u tabeli item
    // date_created = danasnji datum, gender = 'female' jer je prodavnica za zene
    common_execute(
        $_db,
        "INSERT INTO `item` (`name`, `description`, `price`, `gender`, `date_created`, `photo`, `category_id`, `color_id`)
         VALUES (?, ?, ?, 'female', CURDATE(), ?, ?, ?)",
        'ssdsii',
        [
            $form['name'],
            $form['description'],
            (float) str_replace(',', '.', $form['price']),
            $photo,
            (int) $form['category_id'],
            (int) $form['color_id'],
        ]
    );
 
    // ID koji je baza upravo dodelila novom proizvodu
    $itemId = (int) mysqli_insert_id($_db);
 
    // po jedan red u item_size za svaku velicinu (i za one sa 0 komada - prikazuju se kao rasprodate)
    foreach ($form['stock'] as $sizeId => $stock) {
        common_execute(
            $_db,
            'INSERT INTO `item_size` (`item_id`, `size_id`, `in_stock`) VALUES (?, ?, ?)',
            'iii',
            [$itemId, (int) $sizeId, (int) $stock]
        );
    }
 
    mysqli_commit($_db);
} catch (mysqli_sql_exception $error) {
    // nesto nije uspelo - ponistavamo sve upise i brisemo vec sacuvanu sliku
    mysqli_rollback($_db);
    @unlink(DIR_ROOT . DIR_PUBLIC_PRODUCTS . $photo);
    $_output['app_errors'][] = 'Proizvod trenutno ne može da se sačuva. Pokušajte ponovo.';
    return;
}
 
// 6. uspeh: poruka za prozor + preusmeravanje na PRAZNU formu (Post/Redirect/Get).
//    Osvezavanje stranice zato ne dodaje isti proizvod ponovo.
$_SESSION['admin_flash'] = [
    'title' => 'Proizvod je uspešno dodat',
    'text' => '„' . $form['name'] . '“ je sačuvan i već se prikazuje u prodavnici.',
];
common_redirect(FILE_INDEX . '?modul=admin-proizvod-dodaj');