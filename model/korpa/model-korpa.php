<?php

// Podaci korpe pripadaju konkretnom korisniku.
// Ako korisnik nije prijavljen, šaljemo ga na prijavu.
if (!isset($_SESSION['user_id'])) {
    common_redirect(FILE_INDEX . '?modul=login');
}

// Token je potreban i kada korisnik otvori korpu direktno.
$_SESSION['cart_token'] ??= bin2hex(random_bytes(32));

// Učitavamo jednokratne poruke prethodne radnje.
$_output['cart_message'] = $_SESSION['cart_message'] ?? '';
$_output['cart_error'] = $_SESSION['cart_error'] ?? '';

unset($_SESSION['cart_message'], $_SESSION['cart_error']);

// Naslov će se koristiti u HTML <title> elementu.
// template_name određuje koji prikaz index.php treba da učita.
$_output['page_title'] = 'My cart';
$_output['template_name'] = DIR_VIEW . 'korpa/view-korpa.php';

// Početne vrednosti omogućavaju prikaz prazne korpe.
// cart_items će sadržati redove sa proizvodima iz korpe.
$_output['cart_items'] = [];

// Ukupnu cenu računamo u parama, kao ceo broj.
// Na primer, 1.900,50 dinara predstavljamo kao 190050 para.
$_output['cart_total_cents'] = 0;

try {
    // Pronalazimo korpu prijavljenog korisnika.
    // ID uzimamo iz sesije, pa korisnik ne bira čiju korpu otvara.
    // ORDER BY i LIMIT prate način izbora korpe iz modula za dodavanje.
    $carts = common_fetch_all(
        $_db,
        'SELECT `id` FROM `cart`
         WHERE `user_id` = ?
         ORDER BY `id`
         LIMIT 1',
        'i',
        [(int) $_SESSION['user_id']]
    );

    // Ako korisnik još nema korpu, preskačemo upit za njene stavke.
    // cart_items tada ostaje prazan niz.
    if (!empty($carts)) {
        // Povezujemo tabele da za svaku stavku dobijemo sve za prikaz.
        //
        // cart_has_items čuva količinu i izabranu varijantu.
        // item_size povezuje proizvod sa veličinom.
        // item čuva naziv, sliku i cenu proizvoda.
        // size daje naziv veličine.
        // color daje naziv boje.
        //
        // AS daje jasnije nazive kolonama u rezultatu.
        // Na primer, s.name postaje size_name.
        //
        // CAST pretvara cenu iz dinara u ceo broj para.
        $_output['cart_items'] = common_fetch_all(
            $_db,
            'SELECT ci.`id`, ci.`quantity`, variant.`in_stock`,
                    i.`id` AS `item_id`, i.`name`, i.`photo`, i.`is_active`,
                    CAST(i.`price` * 100 AS UNSIGNED) AS `unit_cents`,
                    s.`name` AS `size_name`,
                    co.`color` AS `color_name`
             FROM `cart_has_items` ci
             JOIN `item_size` variant ON variant.`id` = ci.`item_size_id`
             JOIN `item` i ON i.`id` = variant.`item_id`
             JOIN `size` s ON s.`id` = variant.`size_id`
             JOIN `color` co ON co.`id` = i.`color_id`
             WHERE ci.`cart_id` = ?
             ORDER BY ci.`id`',
            'i',
            [(int) $carts[0]['id']]
        );
    }

    // Za svaku stavku množimo cenu jednog komada sa količinom.
    // Rezultate sabiramo da dobijemo ukupan iznos korpe.
    foreach ($_output['cart_items'] as $item) {
        // Proizvod koji je admin uklonio iz prodavnice (is_active = 0) ostaje vidljiv u korpi,
        // ali se ne racuna u ukupnu cenu jer vise ne moze da se kupi.
        if ((int) $item['is_active'] !== 1) {
            continue;
        }

        $_output['cart_total_cents'] +=
            (int) $item['unit_cents'] * (int) $item['quantity'];
    }
} catch (mysqli_sql_exception $error) {
    // Ako upit ne uspe, poruku prosleđujemo prikazu.
    // View će je pročitati iz niza app_errors.
    $_output['app_errors'][] = 'Korpu trenutno nije moguće prikazati.';
}