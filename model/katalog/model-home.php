<?php

$_output['page_title'] = 'Home';
$_output['template_name'] = DIR_VIEW . 'katalog/view-home.php';
$_output['featured'] = [];

// "Separated models": 4 latest products from the base
// is called a function from core folder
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
    // If the base doesn't work, the starter's still showing, only without this part
    $_output['featured'] = [];
}

// products that the registered user added to their favorite - their heart is filled
require_once(DIR_CORE . 'functions_favorites.php');
$_output['favorite_ids'] = favorites_item_ids($_db);