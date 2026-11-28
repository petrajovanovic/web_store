<?php
// Admin - list of all products (?module=admin-products):
// search, category filter, sorting and page sorting. All parameters come from a URL ($_GET).

// Zastita: dalje prolazi samo admin.
if (!common_require_admin($_db, $_output)) {
    return;
}

// window message functions (flash) - core/functions_admin.php
require_once(DIR_CORE . 'functions_admin.php');

$_output['page_title'] = 'Products - Admin';
$_output['template_name'] = DIR_VIEW . 'admin/view-admin-proizvodi.php';
$_output['admin_page'] = 'proizvodi';

$perPage = 15; // number of products per page

// Formal flux in the table (draining and returning products)
$_SESSION['admin_token'] ??= bin2hex(random_bytes(32));

// message after deleting or returning a product (over a session, after redirecting)
$_output['flash'] = admin_take_flash();

// sorting methods: key goes to URL, and SQL is written here (text from URL never goes directly to SQL)
$sortOptions = [
    'najnovije'      => ['label' => 'Newest',              'sql' => 'i.`date_created` DESC, i.`id` DESC'],
    'naziv'          => ['label' => 'Name: A–Z',             'sql' => 'i.`name` ASC, i.`id` ASC'],
    'cena-rastuce'   => ['label' => 'Price: low to high',    'sql' => 'i.`price` ASC, i.`id` ASC'],
    'cena-opadajuce' => ['label' => 'Price: high to low',    'sql' => 'i.`price` DESC, i.`id` DESC'],
    'stanje'         => ['label' => 'Stock: low to high',  'sql' => '`stock` ASC, i.`name` ASC'],
];

// The actual address of this page with the specified parameters (for the page in the view).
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

// Could not close temporary folder: %s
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
    // Category 2 for dropdown filter menu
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

    // 4. total number of products for selected filters (for site)
    $total = (int) common_fetch_all($_db, "SELECT COUNT(*) AS `total` FROM `item` i {$whereSql}", $types, $params)[0]['total'];
    $totalPages = max(1, (int) ceil($total / $perPage));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;

    // 5. products for the current page
    //    Stock = total pieces of all sizes
    //    sold_out_sizes = koliko velicina ima 0 komada
    //    LEFT JOIN on item_size to display and a product that does not yet have any size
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
    $_output['app_errors'][] = 'Products are currently unavailable.';
}

// 6. selected filters - for form and link pages
$_output['search_text'] = $searchText;
$_output['category_id'] = $categoryId;
$_output['sort'] = $sort;

$query = [];
if ($searchText !== '') $query['q'] = $searchText;
if ($categoryId !== null) $query['kategorija'] = $categoryId;
if ($sort !== 'najnovije') $query['sort'] = $sort;
$_output['query'] = $query;