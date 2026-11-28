<?php
// Dodavanje u omiljeno i uklanjanje iz omiljenog (?modul=omiljeno-izmeni).
// Prima samo POST iz forme sa srcem (lista proizvoda, početna, stranica proizvoda) ili sa kantom (stranica Omiljeno).
//
// Polja forme: favorites_token, item_id, akcija ("dodaj" ili "ukloni") i povratak (adresa stranice sa koje je kliknuto).
// Kada zahtev šalje JavaScript (public/js/favorites.js), odgovor je JSON i stranica se ne učitava ponovo.
// Bez JavaScript-a radi obično slanje forme i preusmeravanje nazad na istu stranicu.

require_once(DIR_CORE . 'functions_favorites.php');

// favorites.js uz zahtev šalje zaglavlje X-Requested-With: fetch
$isAjax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';

// Odgovor za JavaScript: HTTP status + JSON, pa prekid (stranica se ne iscrtava).
function favorites_json($status, $data)
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    common_exit();
}

// 1. samo slanje forme - otvaranje adrese u browseru ne menja ništa
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    common_redirect(FILE_INDEX . '?modul=omiljeno');
}

// adresa za povratak - samo stranice našeg sajta
$returnUrl = favorites_return_url(common_post_text('povratak'));
// poruke posle radnje prikazuje samo stranica Omiljeno
$backToFavorites = str_contains($returnUrl, 'modul=omiljeno');

// 2. omiljeno imaju samo prijavljeni korisnici - gost ide na prijavu
$loginUrl = FILE_INDEX . '?modul=login';
if (!isset($_SESSION['user_id'])) {
    if ($isAjax) {
        favorites_json(401, ['ok' => false, 'login' => $loginUrl]);
    }
    common_redirect($loginUrl);
}

$userId = (int) $_SESSION['user_id'];

// Greška: JavaScript dobija poruku, a bez JavaScript-a poruka ide u sesiju i vraćamo se nazad.
function favorites_fail($isAjax, $backToFavorites, $returnUrl, $status, $message)
{
    if ($isAjax) {
        favorites_json($status, ['ok' => false, 'message' => $message]);
    }
    if ($backToFavorites) {
        $_SESSION['favorites_error'] = $message;
    }
    common_redirect($returnUrl);
}

// 3. token - zahtev mora da stiže iz naše forme
$sessionToken = $_SESSION['favorites_token'] ?? '';
if ($sessionToken === '' || !hash_equals($sessionToken, common_post_text('favorites_token'))) {
    favorites_fail($isAjax, $backToFavorites, $returnUrl, 403, 'Zahtev nije važeći. Osvežite stranicu i pokušajte ponovo.');
}

// 4. koji proizvod i šta se radi
$itemId = filter_input(INPUT_POST, 'item_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$action = common_post_text('akcija');

if (!is_int($itemId) || !in_array($action, ['dodaj', 'ukloni'], true)) {
    favorites_fail($isAjax, $backToFavorites, $returnUrl, 400, 'Neispravan zahtev.');
}

try {
    mysqli_begin_transaction($_db);

    // Zaključavamo red korisnika (isto kao korpa), da dva brza klika ne naprave dve liste.
    $users = common_fetch_all($_db, 'SELECT `id` FROM `user` WHERE `id` = ? FOR UPDATE', 'i', [$userId]);
    if (empty($users)) {
        mysqli_rollback($_db);
        unset($_SESSION['user_id'], $_SESSION['user_role']);
        if ($isAjax) {
            favorites_json(401, ['ok' => false, 'login' => $loginUrl]);
        }
        common_redirect($loginUrl);
    }

    // lista omiljenih ovog korisnika
    $lists = common_fetch_all($_db, 'SELECT `id` FROM `wish_list` WHERE `user_id` = ? ORDER BY `id` LIMIT 1', 'i', [$userId]);
    $listId = empty($lists) ? null : (int) $lists[0]['id'];

    if ($action === 'dodaj') {
        // u omiljeno može samo proizvod koji postoji i vidi se u prodavnici
        $items = common_fetch_all($_db, 'SELECT `id` FROM `item` WHERE `id` = ? AND `is_active` = 1', 'i', [$itemId]);
        if (empty($items)) {
            throw new RuntimeException('Ovaj proizvod više nije dostupan.');
        }

        // korisnik još nema listu - pravimo je
        if ($listId === null) {
            common_execute($_db, 'INSERT INTO `wish_list` (`user_id`) VALUES (?)', 'i', [$userId]);
            $listId = (int) mysqli_insert_id($_db);
        }

        // dodajemo samo ako proizvod već nije u listi (drugi klik na srce ne pravi duplikat)
        $existing = common_fetch_all(
            $_db,
            'SELECT `id` FROM `wish_list_has_item` WHERE `wish_list_id` = ? AND `item_id` = ?',
            'ii',
            [$listId, $itemId]
        );
        if (empty($existing)) {
            common_execute(
                $_db,
                'INSERT INTO `wish_list_has_item` (`wish_list_id`, `item_id`) VALUES (?, ?)',
                'ii',
                [$listId, $itemId]
            );
        }
    } elseif ($listId !== null) {
        // uklanjanje - ako proizvod nije u listi, DELETE samo ne obriše ništa
        common_execute(
            $_db,
            'DELETE FROM `wish_list_has_item` WHERE `wish_list_id` = ? AND `item_id` = ?',
            'ii',
            [$listId, $itemId]
        );
    }

    // koliko proizvoda je sada u omiljenom (za poruku)
    $count = $listId === null ? 0 : (int) common_fetch_all(
        $_db,
        'SELECT COUNT(*) AS `total` FROM `wish_list_has_item` WHERE `wish_list_id` = ?',
        'i',
        [$listId]
    )[0]['total'];

    mysqli_commit($_db);
} catch (RuntimeException $error) {
    mysqli_rollback($_db);
    favorites_fail($isAjax, $backToFavorites, $returnUrl, 409, $error->getMessage());
} catch (mysqli_sql_exception $error) {
    mysqli_rollback($_db);
    favorites_fail($isAjax, $backToFavorites, $returnUrl, 500, 'Omiljeno trenutno ne može da se sačuva. Pokušajte ponovo.');
}

$isFavorite = $action === 'dodaj';
$message = $isFavorite ? 'Proizvod je dodat u omiljeno.' : 'Proizvod je uklonjen iz omiljenog.';

// 5. odgovor
if ($isAjax) {
    favorites_json(200, ['ok' => true, 'favorite' => $isFavorite, 'count' => $count, 'message' => $message]);
}

if ($backToFavorites) {
    $_SESSION['favorites_message'] = $message;
}
// #proizvod-5 - posle ponovnog učitavanja stranica se vraća na karticu na koju je kliknuto
common_redirect($returnUrl . '#proizvod-' . $itemId);