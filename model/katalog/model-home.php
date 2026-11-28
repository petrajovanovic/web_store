<?php

$_output['page_title'] = 'Home';
$_output['template_name'] = DIR_VIEW . 'katalog/view-home.php';
$_output['featured'] = [];

// "Izdvojeni modeli": 4 najnovija proizvoda iz baze
// poziva se funkcija iz core foldera
// funkcija izvrsi upit i rezultat stavlja u featured niz
try {
    $_output['featured'] = common_fetch_all(
        $_db,
        'SELECT `id`, `name`, `price`, `photo`
         FROM `item`
         WHERE `is_active` = 1
         ORDER BY `date_created` DESC, `id` DESC
         LIMIT 4'
    );
} catch (mysqli_sql_exception $error) {
    // ako baza ne radi, pocetna se i dalje prikazuje, samo bez ovog dela
    $_output['featured'] = [];
}

// proizvodi koje je prijavljeni korisnik dodao u omiljeno - njihovo srce je popunjeno
require_once(DIR_CORE . 'functions_favorites.php');
$_output['favorite_ids'] = favorites_item_ids($_db);