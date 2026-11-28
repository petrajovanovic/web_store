<?php
// Admin - all orders (?module=admin-recommendations):
// tabs with numbers, tabs per status, search, sorting and page selection. Parameters are coming from a URL ($_GET).
// The page only shows the order - the status changes on the detail page (model-admin-referbina.php).

// Protection: only the admin is still passing.
if (!common_require_admin($_db, $_output)) {
    return;
}

require_once(DIR_CORE . 'functions_admin_orders.php');

$_output['page_title'] = 'Orders - Admin';
$_output['template_name'] = DIR_VIEW . 'admin/view-admin-porudzbine.php';
$_output['admin_page'] = 'porudzbine';

$perPage = 15; // Number of orders per page
$statuses = admin_order_statuses();

// Languages: key goes to URL (?status=new), and value is status in database
$statusTabs = [
    'nove'       => 'received',
    'u-pripremi' => 'processing',
    'poslate'    => 'shipped',
    'isporucene' => 'delivered',
    'otkazane'   => 'cancelled',
];

// sort: key goes to URL, and SQL is written here (text from URL never goes directly to SQL)
$sortOptions = [
    'najnovije'      => ['label' => 'Newest',        'sql' => 'o.`created_at` DESC, o.`id` DESC'],
    'najstarije'     => ['label' => 'Oldest first',       'sql' => 'o.`created_at` ASC, o.`id` ASC'],
    'iznos-opadajuce' => ['label' => 'Amount: higher to lower', 'sql' => 'o.`price` DESC, o.`id` DESC'],
    'iznos-rastuce'  => ['label' => 'Amount: lower to higher', 'sql' => 'o.`price` ASC, o.`id` ASC'],
];

// The actual address of this page with the specified parameters (languages, pages).
function admin_orders_url($query)
{
    return FILE_INDEX . '?' . http_build_query(['modul' => 'admin-porudzbine'] + $query);
}

$_output['statuses'] = $statuses;
$_output['status_tabs'] = $statusTabs;
$_output['sort_options'] = $sortOptions;
$_output['stats'] = null;
$_output['status_counts'] = [];
$_output['orders'] = [];
$_output['total'] = 0;
$_output['page'] = 1;
$_output['total_pages'] = 1;
$_output['per_page'] = $perPage;

// 1. Reading parameters from a URL (accepting only known values)
$searchText = common_search_text($_GET['q'] ?? '');

$tab = $_GET['status'] ?? '';
if (!is_string($tab) || !isset($statusTabs[$tab])) {
    $tab = '';   // all orders
}

$sort = $_GET['sort'] ?? 'najnovije';
if (!is_string($sort) || !isset($sortOptions[$sort])) {
    $sort = 'najnovije';
}

$page = filter_input(INPUT_GET, 'strana', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$page = is_int($page) ? $page : 1;

try {
    // 2nd number for cards (cancelled orders are not counted in value)
    $_output['stats'] = common_fetch_all(
        $_db,
        "SELECT COUNT(*)                                                         AS `total`,
                COALESCE(SUM(`status` = 'received'), 0)                          AS `received`,
                COALESCE(SUM(`status` = 'processing'), 0)                        AS `processing`,
                COALESCE(SUM(CASE WHEN `status` <> 'cancelled' THEN `price` END), 0) AS `revenue`
         FROM `orders`"
    )[0];

    // Number of orders per status - for numbers in tabs
    foreach (common_fetch_all($_db, 'SELECT `status`, COUNT(*) AS `total` FROM `orders` GROUP BY `status`') as $row) {
        $_output['status_counts'][$row['status']] = (int) $row['total'];
    }

    // 3. WHERE deo - svaka vrednost ide kroz ?
    $where = [];
    $types = '';
    $params = [];

    if ($tab !== '') {
        $where[] = 'o.`status` = ?';
        $types .= 's';
        $params[] = $statusTabs[$tab];
    }

    if ($searchText !== '') {
        // pretraga po kupcu, emailu, telefonu i mestu
        // % and _ have special meaning in the like, so we put ahead of them \
        $like = '%' . addcslashes($searchText, '%_\\') . '%';
        $conditions = 'o.`name_surname` LIKE ? OR u.`email` LIKE ? OR o.`phone_number` LIKE ? OR o.`city_name` LIKE ?';
        $types .= 'ssss';
        array_push($params, $like, $like, $like, $like);

        // "12" or "#12" - is also requested with that number
        if (preg_match('/\A#?(\d{1,9})\z/', $searchText, $match)) {
            $conditions .= ' OR o.`id` = ?';
            $types .= 'i';
            $params[] = (int) $match[1];
        }
        $where[] = "({$conditions})";
    }

    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    // 4. Total number for selected filters (for site)
    $total = (int) common_fetch_all(
        $_db,
        "SELECT COUNT(*) AS `total` FROM `orders` o JOIN `user` u ON u.`id` = o.`user_id` {$whereSql}",
        $types,
        $params
    )[0]['total'];
    $totalPages = max(1, (int) ceil($total / $perPage));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;

    // 5th Order for Current Page
    //    Sub-menu "items" collects pieces by order (one query instead of query for each row)
    $_output['orders'] = common_fetch_all(
        $_db,
        "SELECT o.`id`, o.`created_at`, o.`price`, o.`status`, o.`name_surname`, o.`city_name`,
                u.`email`, COALESCE(items.`pieces`, 0) AS `pieces`
         FROM `orders` o
         JOIN `user` u ON u.`id` = o.`user_id`
         LEFT JOIN (
             SELECT `order_id`, SUM(`quantity`) AS `pieces` FROM `order_item` GROUP BY `order_id`
         ) items ON items.`order_id` = o.`id`
         {$whereSql}
         ORDER BY {$sortOptions[$sort]['sql']}
         LIMIT ? OFFSET ?",
        $types . 'ii',
        array_merge($params, [$perPage, $offset])
    );

    $_output['total'] = $total;
    $_output['page'] = $page;
    $_output['total_pages'] = $totalPages;
} catch (mysqli_sql_exception $error) {
    $_output['app_errors'][] = 'The order could not be displayed at the moment.';
}

// 6. selected filters - for form, language and page links
$_output['search_text'] = $searchText;
$_output['tab'] = $tab;
$_output['sort'] = $sort;

$query = [];
if ($searchText !== '') $query['q'] = $searchText;
if ($tab !== '') $query['status'] = $tab;
if ($sort !== 'najnovije') $query['sort'] = $sort;
$_output['query'] = $query;