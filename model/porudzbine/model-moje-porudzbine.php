<?php

// Meni je vidljiv prijavljenima, ali pristup proveravamo i pri direktnom otvaranju URL-a.
if (!isset($_SESSION['user_id'])) {
    common_redirect(FILE_INDEX . '?modul=login');
}

$_output['page_title'] = 'My orders';
$_output['template_name'] = DIR_VIEW . 'porudzbine/view-moje-porudzbine.php';
$_output['orders'] = [];

try {
    // ID kupca uzimamo isključivo iz sesije. Parametar u URL-u ne može promeniti
    // čije porudžbine prikazujemo. Najnovije porudžbine nalaze se na vrhu.
    // Podupit sabira količine po porudžbini bez dodatnog upita za svaku karticu.
    $_output['orders'] = common_fetch_all($_db,
        'SELECT o.`id`, o.`date`, o.`price`, o.`status`, o.`payment_method`,
                COALESCE(items.`quantity`, 0) AS `quantity`
         FROM `orders` o
         LEFT JOIN (
             SELECT `order_id`, SUM(`quantity`) AS `quantity`
             FROM `order_item` GROUP BY `order_id`
         ) items ON items.`order_id` = o.`id`
         WHERE o.`user_id` = ?
         ORDER BY o.`date` DESC, o.`id` DESC',
        'i', [(int) $_SESSION['user_id']]);
} catch (mysqli_sql_exception $error) {
    $_output['app_errors'][] = 'Porudžbine trenutno nije moguće prikazati. Pokušajte ponovo.';
}
