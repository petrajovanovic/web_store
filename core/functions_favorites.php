<?php
// Omiljeni proizvodi (lista želja) - funkcije koje koriste lista proizvoda, početna,
// stranica proizvoda i stranica Omiljeno.
// Tabele u bazi: wish_list (jedna lista po korisniku) i wish_list_has_item (proizvodi u toj listi).

// Token za forme sa srcem - isti za sva srca na sajtu, čuva se u sesiji.
function favorites_token()
{
    $_SESSION['favorites_token'] ??= bin2hex(random_bytes(32));
    return $_SESSION['favorites_token'];
}

// ID-jevi proizvoda koje je prijavljeni korisnik dodao u omiljeno - da se njihovo srce prikaže popunjeno.
// Gost nema omiljene, pa dobija prazan niz. Ako baza ne odgovori, srca su samo prazna, a stranica radi dalje.
function favorites_item_ids($db)
{
    if (!isset($_SESSION['user_id'])) {
        return [];
    }

    try {
        $rows = common_fetch_all(
            $db,
            'SELECT w.`item_id`
             FROM `wish_list` l
             JOIN `wish_list_has_item` w ON w.`wish_list_id` = l.`id`
             WHERE l.`user_id` = ?',
            'i',
            [(int) $_SESSION['user_id']]
        );
    } catch (mysqli_sql_exception $error) {
        return [];
    }

    return array_map('intval', array_column($rows, 'item_id'));
}

// Adresa trenutne stranice (npr. "index.php?modul=proizvodi&strana=2").
// Šalje se uz srce, da bi se posle klika korisnik vratio tačno tu gde je bio.
function favorites_current_url()
{
    $query = $_SERVER['QUERY_STRING'] ?? '';
    return FILE_INDEX . ($query !== '' ? '?' . $query : '');
}

// Proverava adresu za povratak: prihvatamo samo adrese našeg sajta (index.php ili index.php?...),
// da niko ne bi mogao da podmetne link ka drugom sajtu. Za sve ostalo vraćamo stranicu Omiljeno.
function favorites_return_url($value)
{
    $pattern = '/\A' . preg_quote(FILE_INDEX, '/') . '(\?[^\s<>"\'\\\\]*)?\z/';

    if (is_string($value) && preg_match($pattern, $value)) {
        return $value;
    }
    return FILE_INDEX . '?modul=omiljeno';
}