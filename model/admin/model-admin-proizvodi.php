<?php
// Admin - lista svih proizvoda (?modul=admin-proizvodi):
// pretraga, filter po kategoriji, sortiranje i stranicenje. Svi parametri stizu iz URL-a ($_GET).

// Zastita: dalje prolazi samo admin.
if (!common_require_admin($_db, $_output)) {
    return;
}

// funkcije za poruke u prozoru (flash) - core/functions_admin.php
require_once(DIR_CORE . 'functions_admin.php');

$_output['page_title'] = 'Products - Admin';
$_output['template_name'] = DIR_VIEW . 'admin/view-admin-proizvodi.php';
$_output['admin_page'] = 'proizvodi';

$perPage = 15; // broj proizvoda po stranici

// token za forme u tabeli (brisanje i vracanje proizvoda)
$_SESSION['admin_token'] ??= bin2hex(random_bytes(32));

// poruka posle brisanja ili vracanja proizvoda (stize preko sesije, posle preusmeravanja)
$_output['flash'] = admin_take_flash();

// nacini sortiranja: kljuc ide u URL, a SQL je napisan ovde (tekst iz URL-a nikad ne ide direktno u SQL)
$sortOptions = [
    'najnovije'      => ['label' => 'Newest',              'sql' => 'i.`date_created` DESC, i.`id` DESC'],
    'naziv'          => ['label' => 'Name: A–Z',             'sql' => 'i.`name` ASC, i.`id` ASC'],
    'cena-rastuce'   => ['label' => 'Price: low to high',    'sql' => 'i.`price` ASC, i.`id` ASC'],
    'cena-opadajuce' => ['label' => 'Price: high to low',    'sql' => 'i.`price` DESC, i.`id` DESC'],
    'stanje'         => ['label' => 'Stanje: najmanje prvo',  'sql' => '`stock` ASC, i.`name` ASC'],
];

// Pravi adresu ove stranice sa zadatim parametrima (za stranicenje u view-u).
function admin_products_url($query)
{
    return FILE_INDEX . '?' . http_build_query(['modul' => 'admin-proizvodi'] + $query);
}

$_output['sort_options'] = $sortOptions;
$_output['categories'] = [];
$_output['items'] = [];
$_output['total'] = 0;
$_output['page'] = 1;
$_output['total_pages'] = 1;
$_output['per_page'] = $perPage;
$_output['query'] = [];

// 1. citanje parametara iz URL-a
$searchText = common_search_text($_GET['q'] ?? '');

$categoryId = filter_input(INPUT_GET, 'kategorija', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$categoryId = is_int($categoryId) ? $categoryId : null;

$sort = $_GET['sort'] ?? 'najnovije';
if (!is_string($sort) || !isset($sortOptions[$sort])) {
    $sort = 'najnovije';
}

$page = filter_input(INPUT_GET, 'strana', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$page = is_int($page) ? $page : 1;

try {
    // 2. kategorije za padajuci meni filtera
    $_output['categories'] = common_fetch_all($_db, 'SELECT `id`, `name` FROM `category` ORDER BY `name`');

    // 3. sastavljanje WHERE dela - svaka vrednost ide kroz ?
    $where = [];
    $types = '';
    $params = [];

    if ($searchText !== '') {
        [$searchSql, $searchTypes, $searchParams] = common_search_condition($searchText);
        $where[] = $searchSql;
        $types .= $searchTypes;
        array_push($params, ...$searchParams);
    }

    if ($categoryId !== null) {
        $where[] = 'i.`category_id` = ?';
        $types .= 'i';
        $params[] = $categoryId;
    }

    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    // 4. ukupan broj proizvoda za izabrane filtere (za stranicenje)
    $total = (int) common_fetch_all($_db, "SELECT COUNT(*) AS `total` FROM `item` i {$whereSql}", $types, $params)[0]['total'];
    $totalPages = max(1, (int) ceil($total / $perPage));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;

    // 5. proizvodi za trenutnu stranicu
    //    stock         = ukupno komada svih velicina
    //    sold_out_sizes = koliko velicina ima 0 komada
    //    LEFT JOIN na item_size da se prikaze i proizvod koji jos nema nijednu velicinu
    $_output['items'] = common_fetch_all(
        $_db,
        "SELECT i.`id`, i.`name`, i.`price`, i.`photo`, i.`date_created`, i.`is_active`,
                c.`name` AS `category_name`, co.`color` AS `color_name`, co.`hex` AS `color_hex`,
                COALESCE(SUM(s.`in_stock`), 0) AS `stock`,
                COALESCE(SUM(s.`in_stock` = 0), 0) AS `sold_out_sizes`
         FROM `item` i
         JOIN `category` c ON c.`id` = i.`category_id`
         JOIN `color` co ON co.`id` = i.`color_id`
         LEFT JOIN `item_size` s ON s.`item_id` = i.`id`
         {$whereSql}
         GROUP BY i.`id`, i.`name`, i.`price`, i.`photo`, i.`date_created`, i.`is_active`, c.`name`, co.`color`, co.`hex`
         ORDER BY {$sortOptions[$sort]['sql']}
         LIMIT ? OFFSET ?",
        $types . 'ii',
        array_merge($params, [$perPage, $offset])
    );

    $_output['total'] = $total;
    $_output['page'] = $page;
    $_output['total_pages'] = $totalPages;
} catch (mysqli_sql_exception $error) {
    $_output['app_errors'][] = 'Proizvode trenutno nije moguće prikazati.';
}

// 6. izabrani filteri - za formu i za linkove stranicenja
$_output['search_text'] = $searchText;
$_output['category_id'] = $categoryId;
$_output['sort'] = $sort;

$query = [];
if ($searchText !== '') $query['q'] = $searchText;
if ($categoryId !== null) $query['kategorija'] = $categoryId;
if ($sort !== 'najnovije') $query['sort'] = $sort;
$_output['query'] = $query;