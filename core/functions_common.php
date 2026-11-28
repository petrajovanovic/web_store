<?php
function common_exit(){
    exit;           // exit - prekida izvrsavanje PHP-a
}
 
 
// salje korisnika na drugu stranicu
function common_redirect($location){
    if($location == '')
        return;
    header("Location: {$location}"); // salje brosweru HTTP zaglavlje koje kaze da idemo na zadatu adresu
    common_exit(); // posle preusmeravanje obavezno prekidamo PHP.
}
 
// Pravi "slug" od teksta za lepse adrese: "Košulje i bluze" -> "kosulje-i-bluze"
function common_slug($text)
{
    $text = mb_strtolower($text, 'UTF-8');
    // menja slova po listi
    $text = strtr($text, ['č' => 'c', 'ć' => 'c', 'š' => 's', 'ž' => 'z', 'đ' => 'dj']);
   // sve sto nije slovo stavi -
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    // skida - sa pocetka i kraja
    return trim($text, '-');
}
 
// Vraca boju kruzica (hex) za naziv boje iz baze. Nepoznata boja dobija sivu.
function common_color_hex($colorName)
{
    $swatches = [
        'bela'        => '#ffffff',
        'krem'        => '#f3e9d2',
        'bež'         => '#d9c4a9',
        'braon'       => '#7a5137',
        'crna'        => '#1f1f1f',
        'siva'        => '#9e9e9e',
        'plava'       => '#3d5a80',
        'svetloplava' => '#a7c4e2',
        'teget'       => '#1f2a44',
        'zelena'      => '#6b7b5a',
        'crvena'      => '#a23b2a',
        'roze'        => '#e8b4b8',
        'breskva'     => '#f2c9ad',
    ];
    return $swatches[mb_strtolower($colorName, 'UTF-8')] ?? '#c9c2bc';
}
 
// Da li je boja sara (npr. "cvetna") - tada se kruzic crta kao mesavina boja
function common_color_is_pattern($colorName)
{
    return in_array(mb_strtolower($colorName, 'UTF-8'), ['cvetna', 'šarena'], true);
}
 
// Izvrsava pripremljeni SELECT upit i vraca sve redove kao niz.
// $types i $params su isti kao kod mysqli_stmt_bind_param (npr. 'is' i [5, 'tekst']).
// db - veza sa bazom
// sql - upit
function common_fetch_all($db, $sql, $types = '', $params = [])
{
    $stmt = mysqli_prepare($db, $sql);
    if ($types !== '') {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    return $rows;
}
 
// Sredjuje tekst pretrage: uklanja visak razmaka i skracuje na 50 znakova
function common_search_text($value)
{
    if (!is_string($value)) {
        return '';
    }
    $value = trim(preg_replace('/\s+/u', ' ', $value));
    return mb_substr($value, 0, 50, 'UTF-8');
}
 
// Pravi WHERE uslov za pretragu proizvoda (tabela item mora imati alias "i").
// Svaka rec mora da se nadje u nazivu, kategoriji ili boji, pa "crna haljina" nalazi crne haljine.
// Vraca [sql, tipovi, vrednosti] za pripremljeni upit.
function common_search_condition($searchText)
{
    $words = array_slice(explode(' ', $searchText), 0, 5); // najvise 5 reci
    $conditions = [];
    $types = '';
    $params = [];
 
    foreach ($words as $word) {
        // % i _ imaju posebno znacenje u LIKE, pa ispred njih stavljamo \
        $like = '%' . addcslashes($word, '%_\\') . '%';
        $conditions[] = '(i.`name` LIKE ?'
            . ' OR i.`category_id` IN (SELECT `id` FROM `category` WHERE `name` LIKE ?)'
            . ' OR i.`color_id` IN (SELECT `id` FROM `color` WHERE `color` LIKE ?))';
        $types .= 'sss';
        array_push($params, $like, $like, $like);
    }
 
    return ['(' . implode(' AND ', $conditions) . ')', $types, $params];
}
 
// Čita tekstualno POST polje i uklanja razmake sa krajeva.
function common_post_text($name)
{
    $value = filter_input(INPUT_POST, $name);
    return is_string($value) ? trim($value) : '';
}
 
// Izvršava pripremljeni INSERT, UPDATE ili DELETE.
// SELECT upiti i dalje koriste postojeću common_fetch_all().
function common_execute($db, $sql, $types, $params)
{
    $stmt = mysqli_prepare($db, $sql);
 
    try {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
        mysqli_stmt_execute($stmt);
        // Broj izmenjenih redova čitamo pre zatvaranja statement-a.
        // Poručivanje ga koristi da proveri da je lager stvarno umanjen.
        return mysqli_stmt_affected_rows($stmt);
    } finally {
        mysqli_stmt_close($stmt);
    }
}
 
// računa cenu korpe iz količina i cena proizvoda.
function common_cart_recalculate($db, $cartId)
{
    common_execute(
        $db,
        'UPDATE `cart`
         SET `price` = (
             SELECT COALESCE(SUM(ci.`quantity` * i.`price`), 0)
             FROM `cart_has_items` ci
             JOIN `item_size` s ON s.`id` = ci.`item_size_id`
             JOIN `item` i ON i.`id` = s.`item_id`
             WHERE ci.`cart_id` = ? AND i.`is_active` = 1   -- sakriveni proizvodi se ne racunaju
         )
         WHERE `id` = ?',
        'ii',
        [$cartId, $cartId]
    );
}
 
// Zastita admin stranica. Poziva se na samom pocetku SVAKOG admin modela:
//
//     if (!common_require_admin($_db, $_output)) {
//         return;
//     }
//
// - neprijavljen korisnik se salje na stranicu za prijavu
// - prijavljen korisnik koji nije admin dobija stranicu 403 (Pristup odbijen)
// - admin prolazi, funkcija vraca true
// Uloga se uvek proverava u BAZI, a ne samo u sesiji, jer je mogla da se promeni posle prijave.
// & ispred $output znaci da funkcija menja bas $_output iz modela, a ne njegovu kopiju.
function common_require_admin($db, &$output)
{
    // 1. nije prijavljen
    if (!isset($_SESSION['user_id'])) {
        common_redirect(FILE_INDEX . '?modul=login');
    }
 
    // 2. citamo trenutnu ulogu iz baze
    try {
        $rows = common_fetch_all($db, 'SELECT `role` FROM `user` WHERE `id` = ?', 'i', [(int) $_SESSION['user_id']]);
    } catch (mysqli_sql_exception $error) {
        $rows = null; // baza ne radi - ne mozemo da proverimo, pa ne pustamo nikoga
    }
 
    // 3. nalog vise ne postoji (obrisan je) - odjavljujemo korisnika
    if ($rows === []) {
        unset($_SESSION['user_id'], $_SESSION['user_role']);
        common_redirect(FILE_INDEX . '?modul=login');
    }
 
    // azuriramo ulogu u sesiji, da bi meni prikazivao tacno stanje
    if ($rows !== null) {
        $_SESSION['user_role'] = $rows[0]['role'];
    }
 
    // 4. nije admin (ili baza ne radi) - stranica 403
    if ($rows === null || $rows[0]['role'] !== 'admin') {
        http_response_code(403);
        $output['page_title'] = 'Pristup odbijen';
        $output['template_name'] = DIR_VIEW . 'greske/view-error-403.php';
        return false;
    }
 
    // 5. admin je - moze dalje
    return true;
}
 
?>
