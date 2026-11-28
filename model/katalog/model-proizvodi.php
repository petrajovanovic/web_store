<?php
// Stranica sa proizvodima: prikaz iz baze, pretraga (?q=...), filtriranje (kategorija, boja, cena),
// sortiranje i stranicenje. Svi filteri se citaju iz URL-a ($_GET).
 
$perPage = 9; // broj proizvoda po stranici (3 reda po 3 kartice)
 
// Pravi adresu stranice sa proizvodima sa zadatim parametrima (koristi se u view-u)
function products_url($query)
{
    return FILE_INDEX . '?' . http_build_query(['modul' => 'proizvodi'] + $query);
}
 
// nacini sortiranja: kljuc ide u URL, sql ide u ORDER BY (nikad ne ubacujemo tekst iz URL-a direktno u SQL)
$sortOptions = [
    'najnovije'      => ['label' => 'Newest',          'sql' => 'i.`date_created` DESC, i.`id` DESC'],
    'cena-rastuce'   => ['label' => 'Price: low to high', 'sql' => 'i.`price` ASC, i.`id` ASC'],
    'cena-opadajuce' => ['label' => 'Price: high to low', 'sql' => 'i.`price` DESC, i.`id` DESC'],
    'naziv'          => ['label' => 'Name: A–Z',          'sql' => 'i.`name` ASC, i.`id` ASC'],
];
 
$_output['page_title'] = 'All clothing';
$_output['template_name'] = DIR_VIEW . 'katalog/view-proizvodi.php';
$_output['heading'] = 'All clothing';
$_output['categories'] = [];
$_output['colors'] = [];
$_output['items'] = [];
$_output['total'] = 0;
$_output['page'] = 1;
$_output['total_pages'] = 1;
$_output['per_page'] = $perPage;
$_output['sort_options'] = $sortOptions;
 
try {
    // 1. sve kategorije sa brojem proizvoda (za filter sa leve strane)
    $categories = []; // slug => [id, name, count]
    foreach (common_fetch_all($_db,
        'SELECT c.`id`, c.`name`, COUNT(i.`id`) AS `item_count`
         FROM `category` c
         LEFT JOIN `item` i ON i.`category_id` = c.`id` AND i.`is_active` = 1
         GROUP BY c.`id`, c.`name`
         ORDER BY c.`name`') as $row) {
        $categories[common_slug($row['name'])] = [
            'id' => (int) $row['id'],
            'name' => $row['name'],
            'count' => (int) $row['item_count'],
        ];
    }
 
    // 2. boje koje imaju bar jedan proizvod (hex = boja kruzica, admin je bira kod dodavanja boje)
    $colors = []; // id => [name, hex, count]
    foreach (common_fetch_all($_db,
        'SELECT co.`id`, co.`color`, co.`hex`, COUNT(i.`id`) AS `item_count`
         FROM `color` co
         JOIN `item` i ON i.`color_id` = co.`id` AND i.`is_active` = 1
         GROUP BY co.`id`, co.`color`, co.`hex`
         ORDER BY co.`color`') as $row) {
        $colors[(int) $row['id']] = [
            'name' => $row['color'],
            'hex' => $row['hex'],
            'count' => (int) $row['item_count'],
        ];
    }
 
    // 3. najniza i najvisa cena (za placeholder u poljima za cenu)
    $bounds = common_fetch_all($_db, 'SELECT MIN(`price`) AS `min_price`, MAX(`price`) AS `max_price` FROM `item` WHERE `is_active` = 1')[0];
 
    // 4. citanje filtera iz URL-a - prihvatamo samo vrednosti koje stvarno postoje u bazi
    // (array) omogucava i jednu kategoriju (?kategorija=pantalone) i vise njih (?kategorija[]=...)
    $selectedCategories = array_values(array_unique(array_filter(
        (array) ($_GET['kategorija'] ?? []),
        fn($slug) => is_string($slug) && isset($categories[$slug])
    )));
 
    $selectedColors = array_values(array_unique(array_filter(
        array_map(fn($id) => is_string($id) ? (int) $id : 0, (array) ($_GET['boja'] ?? [])),
        fn($id) => isset($colors[$id])
    )));
 
    $priceFrom = filter_input(INPUT_GET, 'cena_od', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    $priceTo = filter_input(INPUT_GET, 'cena_do', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    $priceFrom = is_int($priceFrom) ? $priceFrom : null;
    $priceTo = is_int($priceTo) ? $priceTo : null;
    if ($priceFrom !== null && $priceTo !== null && $priceFrom > $priceTo) {
        [$priceFrom, $priceTo] = [$priceTo, $priceFrom]; // ako je korisnik zamenio polja
    }
 
    // tekst iz pretrage u headeru
    $searchText = common_search_text($_GET['q'] ?? '');
 
    $sort = $_GET['sort'] ?? 'najnovije';
    if (!is_string($sort) || !isset($sortOptions[$sort])) {
        $sort = 'najnovije';
    }
 
    $page = filter_input(INPUT_GET, 'strana', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $page = is_int($page) ? $page : 1;
 
    // 5. sastavljanje WHERE dela - svaka vrednost ide kroz ? (pripremljeni upit)
    // sakriveni proizvodi (is_active = 0) se nikad ne prikazuju u prodavnici
    $where = ['i.`is_active` = 1'];
    $types = '';
    $params = [];
 
    if ($selectedCategories) {
        $where[] = 'i.`category_id` IN (' . implode(', ', array_fill(0, count($selectedCategories), '?')) . ')';
        foreach ($selectedCategories as $slug) {
            $types .= 'i';
            $params[] = $categories[$slug]['id'];
        }
    }
 
    if ($priceFrom !== null) {
        $where[] = 'i.`price` >= ?';
        $types .= 'i';
        $params[] = $priceFrom;
    }
 
    if ($priceTo !== null) {
        $where[] = 'i.`price` <= ?';
        $types .= 'i';
        $params[] = $priceTo;
    }
 
    if ($searchText !== '') {
        [$searchSql, $searchTypes, $searchParams] = common_search_condition($searchText);
        $where[] = $searchSql;
        $types .= $searchTypes;
        array_push($params, ...$searchParams);
    }

    // Prikaži koliko proizvoda svaka boja ima uz izabranu kategoriju, cenu i pretragu.
    if (count($where) > 1) {
        $colorWhereSql = implode(' AND ', $where);
        $colorCounts = array_column(common_fetch_all($_db,
            "SELECT i.`color_id`, COUNT(*) AS `item_count` FROM `item` i
             WHERE {$colorWhereSql} GROUP BY i.`color_id`", $types, $params), 'item_count', 'color_id');
        foreach ($colors as $colorId => $color) {
            $colors[$colorId]['count'] = (int) ($colorCounts[$colorId] ?? 0);
        }
    }

    if ($selectedColors) {
        $where[] = 'i.`color_id` IN (' . implode(', ', array_fill(0, count($selectedColors), '?')) . ')';
        foreach ($selectedColors as $colorId) {
            $types .= 'i';
            $params[] = $colorId;
        }
    }
 
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
 
    // 6. ukupan broj proizvoda za izabrane filtere (potreban za stranicenje)
    $total = (int) common_fetch_all($_db, "SELECT COUNT(*) AS `total` FROM `item` i {$whereSql}", $types, $params)[0]['total'];
    $totalPages = max(1, (int) ceil($total / $perPage));
    $page = min($page, $totalPages); // ako neko upise stranu 99, prikazujemo poslednju
    $offset = ($page - 1) * $perPage;
 
    // 7. proizvodi za trenutnu stranicu + ukupno stanje na lageru (za oznaku "Rasprodato")
    $items = common_fetch_all($_db,
        "SELECT i.`id`, i.`name`, i.`price`, i.`photo`, COALESCE(SUM(s.`in_stock`), 0) AS `stock`
         FROM `item` i
         LEFT JOIN `item_size` s ON s.`item_id` = i.`id`
         {$whereSql}
         GROUP BY i.`id`, i.`name`, i.`price`, i.`photo`, i.`date_created`
         ORDER BY {$sortOptions[$sort]['sql']}
         LIMIT ? OFFSET ?",
        $types . 'ii',
        array_merge($params, [$perPage, $offset])
    );
 
    // 8. naslov stranice: ako je izabrana tacno jedna kategorija, koristimo njen naziv
    if (count($selectedCategories) === 1) {
        $_output['heading'] = $categories[$selectedCategories[0]]['name'];
    } elseif (count($selectedCategories) > 1) {
        $_output['heading'] = 'Selected categories';
    }
    if ($searchText !== '') {
        $_output['heading'] = 'Search results';
    }
    $_output['page_title'] = $searchText !== '' ? 'Search: ' . $searchText : $_output['heading'];
 
    // 9. trenutni filteri u obliku za URL (za stranicenje, da se filteri ne izgube)
    $query = [];
    if ($searchText !== '') $query['q'] = $searchText;
    if ($selectedCategories) $query['kategorija'] = $selectedCategories;
    if ($selectedColors) $query['boja'] = $selectedColors;
    if ($priceFrom !== null) $query['cena_od'] = $priceFrom;
    if ($priceTo !== null) $query['cena_do'] = $priceTo;
    if ($sort !== 'najnovije') $query['sort'] = $sort;
 
    $_output['categories'] = $categories;
    $_output['colors'] = $colors;
    $_output['price_min'] = (int) floor((float) $bounds['min_price']);
    $_output['price_max'] = (int) ceil((float) $bounds['max_price']);
    $_output['selected_categories'] = $selectedCategories;
    $_output['selected_colors'] = $selectedColors;
    $_output['price_from'] = $priceFrom;
    $_output['price_to'] = $priceTo;
    $_output['sort'] = $sort;
    $_output['search_text'] = $searchText;
    $_output['items'] = $items;
    $_output['total'] = $total;
    $_output['page'] = $page;
    $_output['total_pages'] = $totalPages;
    $_output['query'] = $query;
    $_output['active_filter_count'] = count($selectedCategories) + count($selectedColors)
        + ($priceFrom !== null ? 1 : 0) + ($priceTo !== null ? 1 : 0);
} catch (mysqli_sql_exception $error) {
    $_output['app_errors'][] = 'Proizvodi trenutno nisu dostupni. Pokušajte ponovo.';
}

// proizvodi koje je prijavljeni korisnik dodao u omiljeno - njihovo srce je popunjeno
require_once(DIR_CORE . 'functions_favorites.php');
$_output['favorite_ids'] = favorites_item_ids($_db);
