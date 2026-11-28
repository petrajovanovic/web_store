<?php

if (!common_require_admin($_db, $_output)) {
    return;
}

require_once DIR_CORE . 'functions_admin_orders.php';

$_output['page_title'] = 'Reports - Admin';
$_output['template_name'] = DIR_VIEW . 'admin/view-admin-izvestaji.php';
$_output['admin_page'] = 'izvestaji';

$today = new DateTimeImmutable('today');
$defaultStart = $today->modify('first day of this month')->modify('-11 months');
$from = $_GET['od'] ?? $defaultStart->format('Y-m-d');
$to = $_GET['do'] ?? $today->format('Y-m-d');
$_output['report_dates'] = [is_string($from) ? $from : '', is_string($to) ? $to : ''];
$_output['report'] = null;

$parseDate = static function ($value) {
    if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)) {
        return null;
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value ? $date : null;
};
$start = $parseDate($from);
$end = $parseDate($to);

if ($start === null || $end === null || $start > $end || $end > $today
    || $start < new DateTimeImmutable('1000-01-01')
    || $end >= $start->modify('+1 year')) {
    $_output['app_errors'][] = 'Unesite ispravan period do godinu dana, sa završnim datumom najkasnije danas.';
    return;
}

$range = [$from, $end->modify('+1 day')->format('Y-m-d')];
try {
    $monthlyRows = common_fetch_all($_db,
        "SELECT DATE_FORMAT(created_at, '%Y-%m') AS month, COUNT(*) AS orders,
                SUM(status = 'delivered') AS delivered,
                SUM(CASE WHEN status = 'delivered' THEN price ELSE 0 END) AS amount
         FROM orders WHERE created_at >= ? AND created_at < ? GROUP BY month",
        'ss', $range);
    $monthlyRows = array_column($monthlyRows, null, 'month');

    $statusRows = common_fetch_all($_db,
        'SELECT status, COUNT(*) AS total FROM orders
         WHERE created_at >= ? AND created_at < ? GROUP BY status',
        'ss', $range);
    $statusRows = array_column($statusRows, 'total', 'status');

    $topProducts = common_fetch_all($_db,
        "SELECT COALESCE(MAX(i.name), MAX(oi.product_name), 'Proizvod') AS name, SUM(oi.quantity) AS pieces
         FROM order_item oi JOIN orders o ON o.id = oi.order_id
         JOIN item_size v ON v.id = oi.item_size_id JOIN item i ON i.id = v.item_id
         WHERE o.status = 'delivered' AND o.created_at >= ? AND o.created_at < ?
         GROUP BY i.id ORDER BY pieces DESC, name, i.id LIMIT 8",
        'ss', $range);
} catch (mysqli_sql_exception $error) {
    $_output['app_errors'][] = 'Podaci za izveštaje trenutno nisu dostupni.';
    return;
}

$orders = [];
$amounts = [];
$statuses = [];
$orderCount = 0;
$deliveredCount = 0;
$amount = 0;
for ($month = $start->modify('first day of this month'); $month <= $end; $month = $month->modify('+1 month')) {
    $row = $monthlyRows[$month->format('Y-m')] ?? ['orders' => 0, 'delivered' => 0, 'amount' => 0];
    $label = $month->format('m/Y');
    $orders[] = [$label, $row['orders']];
    $amounts[] = [$label, $row['amount']];
    $orderCount += (int) $row['orders'];
    $deliveredCount += (int) $row['delivered'];
    $amount += (int) round((float) $row['amount'] * 100);
}
foreach (admin_order_statuses() as $status => $info) {
    $statuses[] = [$info['label'], $statusRows[$status] ?? 0];
}

$_output['report'] = [
    'summary' => [$orderCount, $deliveredCount, $amount / 100],
    'charts' => [
        ['title' => 'Broj porudžbina po mesecima', 'label' => 'Mesec', 'unit' => 'Porudžbine', 'rows' => $orders],
        ['title' => 'Vrednost isporučenih porudžbina po mesecima', 'label' => 'Mesec', 'unit' => 'RSD', 'rows' => $amounts],
        ['title' => 'Porudžbine po statusu', 'label' => 'Status', 'unit' => 'Porudžbine', 'rows' => $statuses],
        ['title' => 'Najprodavaniji proizvodi', 'label' => 'Proizvod', 'unit' => 'Komadi',
            'rows' => array_map(static fn ($row) => [$row['name'], $row['pieces']], $topProducts)],
    ],
];
