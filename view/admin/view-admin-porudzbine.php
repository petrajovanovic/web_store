<?php
// shortcut function for secure text printing in HTML
$e = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
// number with point for thousands: 1250-> 1,250
$number = fn($value) => number_format((int) $value, 0, '.', ',');

$stats = $_output['stats'];
$statuses = $_output['statuses'];
$counts = $_output['status_counts'];
$query = $_output['query'];
$page = $_output['page'];
$totalPages = $_output['total_pages'];
$total = $_output['total'];
$from = $total > 0 ? ($page - 1) * $_output['per_page'] + 1 : 0;
$to = min($page * $_output['per_page'], $total);
$isFiltered = $_output['search_text'] !== '' || $_output['tab'] !== '';
// Languages keep searching and sorting, and only change status (and return to page 1)
$tabQuery = array_diff_key($query, ['status' => true]);
?>
<section class="admin">
    <div class="admin_container">

        <?php include(DIR_VIEW . 'admin/admin-nav.php'); ?>

        <div class="admin_content">
            <header class="admin_head">
                <h1 class="admin_title">Orders</h1>
                <p class="admin_subtitle">Browse customer orders. Open an order to view its details and update its status.</p>
            </header>

            <?php if (!empty($_output['app_errors'])): ?>
                <ul class="admin_errors" role="alert">
                    <?php foreach ($_output['app_errors'] as $error): ?>
                        <li><?= $e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <?php if ($stats !== null): ?>
                <!-- Cards with numbers -->
                <div class="admin_stats">
                    <div class="admin_stat">
                        <p class="admin_stat_label">Total orders</p>
                        <p class="admin_stat_value"><?= $number($stats['total']) ?></p>
                    </div>
                    <div class="admin_stat<?= (int) $stats['received'] > 0 ? ' is-highlight' : '' ?>">
                        <p class="admin_stat_label">New</p>
                        <p class="admin_stat_value"><?= $number($stats['received']) ?></p>
                        <p class="admin_stat_note">Waiting for processing</p>
                    </div>
                    <div class="admin_stat">
                        <p class="admin_stat_label">Processing</p>
                        <p class="admin_stat_value"><?= $number($stats['processing']) ?></p>
                        <p class="admin_stat_note">Awaiting shipment</p>
                    </div>
                    <div class="admin_stat">
                        <p class="admin_stat_label">Order value</p>
                        <p class="admin_stat_value admin_stat_money"><?= $e(admin_order_money($stats['revenue'])) ?></p>
                        <p class="admin_stat_note">Excludes cancelled orders</p>
                    </div>
                </div>
            <?php endif; ?>

            <!-- STATUS SPEAKERS (with order number) -->
            <nav class="admin_tabs" aria-label="Order status">
                <a href="<?= $e(admin_orders_url($tabQuery)) ?>"
                   class="admin_tab<?= $_output['tab'] === '' ? ' is-current' : '' ?>"
                   <?= $_output['tab'] === '' ? 'aria-current="page"' : '' ?>>
                    All <span class="admin_tab_count"><?= $number(array_sum($counts)) ?></span>
                </a>
                <?php foreach ($_output['status_tabs'] as $key => $status): ?>
                    <a href="<?= $e(admin_orders_url($tabQuery + ['status' => $key])) ?>"
                       class="admin_tab<?= $_output['tab'] === $key ? ' is-current' : '' ?>"
                       <?= $_output['tab'] === $key ? 'aria-current="page"' : '' ?>>
                        <?= $e($statuses[$status]['label']) ?> <span class="admin_tab_count"><?= $number($counts[$status] ?? 0) ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>

            <!-- PRETRAGA I SORTIRANJE (GET forma - parametri idu u adresu) -->
            <form class="admin_toolbar" method="get" action="<?= FILE_INDEX ?>">
                <input type="hidden" name="modul" value="admin-porudzbine">
                <?php if ($_output['tab'] !== ''): ?>
                    <input type="hidden" name="status" value="<?= $e($_output['tab']) ?>">
                <?php endif; ?>

                <label class="admin_field admin_field_grow">
                    <span class="admin_field_label">Search</span>
                    <input type="search" name="q" value="<?= $e($_output['search_text']) ?>"
                           placeholder="Order number, customer, email, phone, or city" maxlength="50">
                </label>

                <label class="admin_field">
                    <span class="admin_field_label">Sort by</span>
                    <select name="sort">
                        <?php foreach ($_output['sort_options'] as $key => $option): ?>
                            <option value="<?= $e($key) ?>" <?= $_output['sort'] === $key ? 'selected' : '' ?>>
                                <?= $e($option['label']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <div class="admin_toolbar_actions">
                    <button type="submit" class="admin_btn">Apply</button>
                    <?php if ($isFiltered): ?>
                        <a href="<?= FILE_INDEX ?>?modul=admin-porudzbine" class="admin_link">Reset</a>
                    <?php endif; ?>
                </div>
            </form>

            <!-- SEARCH TABLE (if base hasn't answered, the error message is already up) -->
            <?php if (empty($_output['app_errors'])): ?>
            <section class="admin_panel" aria-labelledby="orders-title">
                <div class="admin_panel_head">
                    <h2 id="orders-title" class="admin_panel_title">Order List</h2>
                    <p class="admin_panel_note">
                        <?php if ($total > 0): ?>
                            Showing <?= $from ?>–<?= $to ?> of <?= $total ?>
                        <?php else: ?>
                            0 Orders
                        <?php endif; ?>
                    </p>
                </div>

                <?php if (empty($_output['orders'])): ?>
                    <p class="admin_empty">
                        <?= $isFiltered ? 'No orders for the selected filters.' : 'No orders yet.' ?>
                    </p>
                <?php else: ?>
                    <div class="admin_table_wrap">
                        <table class="admin_table admin_orders_table">
                            <thead>
                                <tr>
                                    <th scope="col">Order</th>
                                    <th scope="col">Customer</th>
                                    <th scope="col">City</th>
                                    <th scope="col" class="admin_num">Items</th>
                                    <th scope="col" class="admin_num">Amount</th>
                                    <th scope="col">Status</th>
                                    <th scope="col"><span class="admin_sr_only">Actions</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($_output['orders'] as $order): ?>
                                    <?php
                                    $orderUrl = FILE_INDEX . '?modul=admin-porudzbina&id=' . (int) $order['id'];
                                    $status = $statuses[$order['status']] ?? ['label' => $order['status'], 'class' => ''];
                                    $createdAt = strtotime($order['created_at']);
                                    ?>
                                    <tr>
                                        <td class="admin_nowrap">
                                            <a href="<?= $e($orderUrl) ?>" class="admin_order_number">#<?= (int) $order['id'] ?></a>
                                            <span class="admin_order_date"><?= $e(date('M j, Y', $createdAt)) ?> at <?= $e(date('H:i', $createdAt)) ?></span>
                                        </td>
                                        <td>
                                            <span class="admin_user_name"><?= $e($order['name_surname']) ?></span>
                                            <span class="admin_order_email"><?= $e($order['email']) ?></span>
                                        </td>
                                        <td><?= $e($order['city_name'] ?? '') ?></td>
                                        <td class="admin_num"><?= (int) $order['pieces'] ?></td>
                                        <td class="admin_num admin_order_price"><?= $e(admin_order_money($order['price'])) ?></td>
                                        <td><span class="admin_status <?= $e($status['class']) ?>"><?= $e($status['label']) ?></span></td>
                                        <td class="admin_actions">
                                            <a href="<?= $e($orderUrl) ?>" class="admin_action">Details</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
            <?php endif; ?>

            <!-- PAGE -->
            <?php if ($totalPages > 1): ?>
                <nav class="pagination" aria-label="Pagination">
                    <?php if ($page > 1): ?>
                        <a href="<?= $e(admin_orders_url($query + ['strana' => $page - 1])) ?>" class="pagination_arrow" aria-label="Previous page">&lsaquo;</a>
                    <?php else: ?>
                        <span class="pagination_arrow is-disabled" aria-hidden="true">&lsaquo;</span>
                    <?php endif; ?>

                    <?php for ($n = 1; $n <= $totalPages; $n++): ?>
                        <?php if ($n === $page): ?>
                            <span class="pagination_page is-current" aria-current="page"><?= $n ?></span>
                        <?php else: ?>
                            <a href="<?= $e(admin_orders_url($query + ['strana' => $n])) ?>" class="pagination_page"><?= $n ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <a href="<?= $e(admin_orders_url($query + ['strana' => $page + 1])) ?>" class="pagination_arrow" aria-label="Next page">&rsaquo;</a>
                    <?php else: ?>
                        <span class="pagination_arrow is-disabled" aria-hidden="true">&rsaquo;</span>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        </div>

    </div>
</section>