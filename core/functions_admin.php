<?php
// Funkcije za admin stranice sa proizvodima (dodavanje i izmena).
// Ne ucitavaju se na svakoj stranici sajta, vec samo u modelima kojima trebaju:
//     require_once(DIR_CORE . 'functions_admin.php');

// Proverava token iz forme (zastita od laznih zahteva sa drugih sajtova - CSRF).
// Vraca true ako se token iz forme poklapa sa tokenom iz sesije.
function admin_check_token()
{
    $sessionToken = $_SESSION['admin_token'] ?? '';
    $formToken = common_post_text('admin_token');

    // hash_equals poredi dva teksta uvek istom brzinom, pa napadac ne moze da pogadja token znak po znak
    return $sessionToken !== '' && hash_equals($sessionToken, $formToken);
}

// Cita polja forme za proizvod iz $_POST.
// Vraca niz istog oblika kao $_output['form'], da bi view mogao da vrati unete vrednosti u polja.
// $sizes su velicine iz baze - citamo stanje samo za njih, a sve ostalo sto stigne u $_POST['stock'] ignorisemo.
function admin_read_product_form($sizes)
{
    $postedStock = $_POST['stock'] ?? [];
    $stock = [];

    foreach ($sizes as $size) {
        $sizeId = (int) $size['id'];
        $value = is_array($postedStock) ? ($postedStock[$sizeId] ?? '') : '';
        $stock[$sizeId] = is_string($value) ? trim($value) : '';
    }

    return [
        'name' => common_post_text('name'),
        'description' => common_post_text('description'),
        'price' => common_post_text('price'),
        'category_id' => common_post_text('category_id'),
        'color_id' => common_post_text('color_id'),
        'stock' => $stock,
    ];
}

// Proverava podatke o proizvodu.
// Vraca niz gresaka - prazan niz znaci da je sve ispravno.
// $categories i $colors su liste iz baze: prihvatamo samo ID-jeve koji stvarno postoje.
function admin_validate_product($form, $categories, $colors)
{
    $errors = [];

    // naziv: kolona name je varchar(30)
    $nameLength = mb_strlen($form['name'], 'UTF-8');
    if ($nameLength < 2 || $nameLength > 30) {
        $errors[] = 'Naziv mora imati od 2 do 30 znakova.';
    }

    // opis
    $descriptionLength = mb_strlen($form['description'], 'UTF-8');
    if ($descriptionLength < 10 || $descriptionLength > 2000) {
        $errors[] = 'Opis mora imati od 10 do 2000 znakova.';
    }

    // cena: ceo broj ili najvise 2 decimale, a prihvatamo i zarez (7200,50)
    $price = str_replace(',', '.', $form['price']);
    if (!preg_match('/\A[0-9]{1,6}(\.[0-9]{1,2})?\z/', $price) || (float) $price <= 0) {
        $errors[] = 'Unesite cenu veću od 0, najviše 999.999,99 RSD.';
    }

    // kategorija i boja: ID mora postojati u bazi (bela lista)
    $categoryIds = array_map('intval', array_column($categories, 'id'));
    if (!in_array(filter_var($form['category_id'], FILTER_VALIDATE_INT), $categoryIds, true)) {
        $errors[] = 'Izaberite kategoriju.';
    }

    $colorIds = array_map('intval', array_column($colors, 'id'));
    if (!in_array(filter_var($form['color_id'], FILTER_VALIDATE_INT), $colorIds, true)) {
        $errors[] = 'Izaberite boju.';
    }

    // stanje: za svaku velicinu ceo broj od 0 do 999
    foreach ($form['stock'] as $value) {
        $stock = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 999]]);
        if ($stock === false) {
            $errors[] = 'Stanje za svaku veličinu mora biti ceo broj od 0 do 999.';
            break; // dovoljna je jedna poruka za sva polja
        }
    }

    return $errors;
}

// Proverava otpremljenu sliku ($_FILES['photo']).
// Vraca tekst greske, ili prazan tekst ako je slika ispravna.
function admin_validate_image($file, $maxBytes, $allowedTypes)
{
    // polje nije poslato ili je neko podmetnuo niz fajlova
    if (!is_array($file) || !isset($file['error']) || !is_int($file['error'])) {
        return 'Izaberite sliku proizvoda.';
    }

    // PHP za svaki fajl javlja kod greske pri otpremanju
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return 'Izaberite sliku proizvoda.';
    }
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        return 'Slika je prevelika.';
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return 'Slika nije otpremljena. Pokušajte ponovo.';
    }

    // nasa granica (manja od one u podesavanjima PHP-a)
    if ($file['size'] > $maxBytes) {
        return 'Slika je veća od ' . round($maxBytes / 1024 / 1024) . ' MB.';
    }

    // fajl mora stvarno da stize iz forme (zastita od podmetanja putanje do nekog drugog fajla)
    if (!is_uploaded_file($file['tmp_name'])) {
        return 'Slika nije ispravno otpremljena.';
    }

    // Ne verujemo nazivu fajla ni tipu koji posalje browser - citamo sam sadrzaj fajla.
    // getimagesize vraca false ako fajl nije slika (@ sprecava upozorenje za takve fajlove).
    $info = @getimagesize($file['tmp_name']);
    if ($info === false || !in_array($info['mime'], $allowedTypes, true)) {
        return 'Fajl mora biti slika u formatu JPG, PNG ili WEBP.';
    }

    return '';
}

// Cuva otpremljenu sliku u folder public/images/products/ pod novim, nasumicnim imenom.
// Poziva se tek POSLE admin_validate_image, kad znamo da je fajl ispravna slika.
// Vraca novo ime fajla (npr. "lanena-haljina-3f9a1c2b.webp") ili prazan tekst ako cuvanje nije uspelo.
function admin_save_image($file, $productName)
{
    // ekstenziju odredjujemo prema PRAVOM tipu slike, a ne prema imenu koje je poslao korisnik
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $info = @getimagesize($file['tmp_name']);
    if ($info === false || !isset($extensions[$info['mime']])) {
        return '';
    }

    // ime: deo naziva proizvoda + 8 nasumicnih znakova, da se dve slike nikad ne poklope
    $base = substr(common_slug($productName), 0, 40);
    if ($base === '') {
        $base = 'proizvod';
    }
    $fileName = $base . '-' . bin2hex(random_bytes(4)) . '.' . $extensions[$info['mime']];

    // folder za slike mora da postoji i da u njega moze da se pise
    $folder = DIR_ROOT . DIR_PUBLIC_PRODUCTS;
    if (!is_dir($folder) || !is_writable($folder)) {
        return '';
    }

    // move_uploaded_file premesta fajl iz privremenog foldera PHP-a u nas folder
    if (!move_uploaded_file($file['tmp_name'], $folder . $fileName)) {
        return '';
    }

    return $fileName;
}


// ---------------------------------------------------------------------
// Zajednicko za dodavanje i izmenu proizvoda (celina 8)
// ---------------------------------------------------------------------

// Prazna forma za proizvod - isti oblik koristi i view.
function admin_empty_product_form()
{
    return [
        'name' => '',
        'description' => '',
        'price' => '',
        'category_id' => '',
        'color_id' => '',
        'stock' => [],   // stanje po velicini: [id velicine => broj komada]
    ];
}

// Priprema sve sto treba formi za proizvod: token, ogranicenja za sliku,
// kategorije, boje i velicine iz baze, praznu formu i poruku o uspehu (ako postoji).
// Vraca false ako podaci iz baze nisu mogli da se ucitaju.
function admin_prepare_product_form($db, &$output)
{
    // Token stiti forme admin panela od laznih zahteva sa drugih sajtova (CSRF).
    $_SESSION['admin_token'] ??= bin2hex(random_bytes(32));

    // ogranicenja za sliku - koristi ih i view (tekst ispod polja) i provera
    $output['image_max_mb'] = 2;
    $output['image_types'] = ['image/jpeg', 'image/png', 'image/webp'];

    $output['categories'] = [];
    $output['colors'] = [];
    $output['sizes'] = [];
    $output['form'] = admin_empty_product_form();

    // Poruka o uspehu stize preko sesije, posle preusmeravanja (flash poruka).
    $output['flash'] = admin_take_flash();

    try {
        $output['categories'] = common_fetch_all($db, 'SELECT `id`, `name` FROM `category` ORDER BY `name`');
        $output['colors'] = common_fetch_all($db, 'SELECT `id`, `color` FROM `color` ORDER BY `color`');
        $output['sizes'] = common_fetch_all($db, 'SELECT `id`, `name` FROM `size` ORDER BY `order`');
    } catch (mysqli_sql_exception $error) {
        $output['app_errors'][] = 'Podaci za formu trenutno nisu dostupni.';
        return false;
    }

    return true;
}

// Da li je admin izabrao sliku? Kod izmene je slika opciona.
function admin_image_was_sent($file)
{
    return is_array($file) && isset($file['error']) && $file['error'] !== UPLOAD_ERR_NO_FILE;
}

// Obrada poslate forme za proizvod: token, citanje polja i sve provere.
// $imageRequired: true kod dodavanja (slika je obavezna), false kod izmene (slika je opciona).
// Vraca true ako je sve ispravno; inace su greske u $output['app_errors'].
function admin_handle_product_post(&$output, $imageRequired)
{
    $output['form_sent'] = true;

    // Ako je poslato vise podataka nego sto PHP dozvoljava (post_max_size u php.ini),
    // PHP isprazni i $_POST i $_FILES - tada ne mozemo ni da procitamo token.
    if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        $output['app_errors'][] = 'Poslati podaci su preveliki. Izaberite manju sliku.';
        return false;
    }

    // 1. token - zahtev mora da stize iz nase forme
    if (!admin_check_token()) {
        $output['app_errors'][] = 'Zahtev nije važeći. Osvežite stranicu i pokušajte ponovo.';
        return false;
    }

    // 2. citamo polja i vracamo ih u formu (da admin ne kuca ponovo ako ima greske)
    $output['form'] = admin_read_product_form($output['sizes']);

    // 3. provera polja
    $errors = admin_validate_product($output['form'], $output['categories'], $output['colors']);

    // 4. provera slike - kod izmene samo ako je izabrana nova
    $file = $_FILES['photo'] ?? null;
    if ($imageRequired || admin_image_was_sent($file)) {
        $imageError = admin_validate_image($file, $output['image_max_mb'] * 1024 * 1024, $output['image_types']);
        if ($imageError !== '') {
            $errors[] = $imageError;
        }
    }

    $output['app_errors'] = array_merge($output['app_errors'], $errors);
    return empty($output['app_errors']);
}

// Cena iz baze u oblik za polje forme: 7200.00 -> 7200, a 7200.50 ostaje 7200.50
function admin_price_for_form($price)
{
    $price = number_format((float) $price, 2, '.', '');
    return str_ends_with($price, '.00') ? substr($price, 0, -3) : $price;
}

// Brise staru sliku sa diska posle zamene, ali samo ako:
//  - je otpremljena kroz admin panel (ime ima 8 nasumicnih znakova, npr. "haljina-3f9a1c2b.jpg") -
//    originalne slike projekta (npr. "dress1.webp") delimo preko Git-a i koristi ih i druga baza,
//    pa ih nikad ne brisemo automatski
//  - je vise ne koristi nijedan proizvod niti sačuvana stavka porudžbine
function admin_delete_photo_if_unused($db, $photo)
{
    // zastita: dozvoljeno je samo ime fajla, bez putanje (npr. ne "../index.php")
    if ($photo === '' || basename($photo) !== $photo) {
        return;
    }

    // samo slike koje je napravila funkcija admin_save_image
    if (!preg_match('/-[0-9a-f]{8}\.(jpg|png|webp)\z/', $photo)) {
        return;
    }

    // Porudžbine zadržavaju sliku iz trenutka kupovine i posle izmene proizvoda.
    $rows = common_fetch_all($db,
        'SELECT (SELECT COUNT(*) FROM `item` WHERE `photo` = ?)
              + (SELECT COUNT(*) FROM `order_item` WHERE `photo` = ?) AS `total`',
        'ss', [$photo, $photo]);
    if ((int) $rows[0]['total'] === 0) {
        @unlink(DIR_ROOT . DIR_PUBLIC_PRODUCTS . $photo);
    }
}


// ---------------------------------------------------------------------
// Poruke u prozoru (celina 9)
// ---------------------------------------------------------------------

// Poruka o gresci za prozor (flash). Poruka o uspehu je obican niz ['title' => ..., 'text' => ...].
function admin_flash_error($text)
{
    return ['type' => 'error', 'title' => 'Radnja nije uspela', 'text' => $text];
}

// Cita poruku iz sesije i odmah je brise, da se prikaze samo jednom.
function admin_take_flash()
{
    $flash = $_SESSION['admin_flash'] ?? null;
    unset($_SESSION['admin_flash']);
    return is_array($flash) ? $flash : null;
}

// Ponovo racuna cenu svake korpe u kojoj je ovaj proizvod (cart.price).
// Poziva se kad admin sakrije, vrati ili promeni cenu proizvoda, jer se tada menja i iznos tih korpi.
// common_cart_recalculate je u core/functions_common.php (koristi je i korpa).
function admin_recalculate_carts_with_item($db, $itemId)
{
    $carts = common_fetch_all(
        $db,
        'SELECT DISTINCT ci.`cart_id`
         FROM `cart_has_items` ci
         JOIN `item_size` s ON s.`id` = ci.`item_size_id`
         WHERE s.`item_id` = ?',
        'i',
        [$itemId]
    );

    foreach ($carts as $cart) {
        common_cart_recalculate($db, (int) $cart['cart_id']);
    }
}
