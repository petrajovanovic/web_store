<?php
// shortcut function for secure text printing in HTML
$e = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
// number with point for thousands: 1250-> 1,250
$number = fn($value) => number_format((int) $value, 0, '.', ',');

$stats = $_output['stats'];
?>
<section class="admin">
    <div class="admin_container">

        <?php include(DIR_VIEW . 'admin/admin-nav.php'); ?>

        <div class="admin_content">
            <header class="admin_head">
                <h1 class="admin_title">Overview</h1>
                <p class="admin_subtitle">
                    Welcome<?= $_output['admin_name'] !== '' ? ', ' . $e($_output['admin_name']) : '' ?>.
                    Here's a brief overview of the store activity.
                </p>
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
                        <p class="admin_stat_label">Products</p>
                        <p class="admin_stat_value"><?= $number($stats['products']) ?></p>
                        <?php if ((int) $stats['hidden'] > 0): ?>
                            <p class="admin_stat_note">+ <?= $number($stats['hidden']) ?> hidden<?= (int) $stats['hidden'] === 1 ? '' : 'ih' ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="admin_stat">
                        <p class="admin_stat_label">Units in stock</p>
                        <p class="admin_stat_value"><?= $number($stats['pieces']) ?></p>
                    </div>
                    <div class="admin_stat">
                        <p class="admin_stat_label">Customers</p>
                        <p class="admin_stat_value"><?= $number($stats['customers']) ?></p>
                    </div>
                    <div class="admin_stat">
                        <p class="admin_stat_label">Messages</p>
                        <p class="admin_stat_value"><?= $number($stats['messages']) ?></p>
                    </div>
                </div>

                <!-- LAST ORIGINS -->
                <section class="admin_panel admin_panel_spaced" aria-labelledby="recent-orders-title">
                    <div class="admin_panel_head">
                        <h2 id="recent-orders-title" class="admin_panel_title">Last Orders</h2>
                        <p class="admin_panel_note">
                            <?php if ($_output['new_orders'] > 0): ?>
                                <?php
                                $newOrders = (int) $_output['new_orders'];
                                // 1 new order awaiting, 2-4 new waiting, 5+ new checks (21 new, 22 new, 11-14 new)
                                $newLabel = $newOrders === 1 ? 'new order awaiting' : 'new orders awaiting';
                                ?>
                                <span class="admin_status is-received"><?= $newOrders ?> <?= $newLabel ?> processing</span>
                            <?php endif; ?>
                            <a href="<?= FILE_INDEX ?>?modul=admin-porudzbine" class="admin_link">All Orders</a>
                        </p>
                    </div>

                    <?php if (empty($_output['recent_orders'])): ?>
                        <p class="admin_empty">No orders yet.</p>
                    <?php else: ?>
                        <div class="admin_table_wrap">
                            <table class="admin_table admin_orders_table">
                                <thead>
                                    <tr>
                                        <th scope="col">Order</th>
                                        <th scope="col">Customer</th>
                                        <th scope="col" class="admin_num">Amount</th>
                                        <th scope="col">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($_output['recent_orders'] as $order): ?>
                                        <?php
                                        $orderStatus = $_output['order_statuses'][$order['status']] ?? ['label' => $order['status'], 'class' => ''];
                                        $orderTime = strtotime($order['created_at']);
                                        ?>
                                        <tr>
                                            <td class="admin_nowrap">
                                                <a href="<?= FILE_INDEX ?>?modul=admin-porudzbina&amp;id=<?= (int) $order['id'] ?>" class="admin_order_number">#<?= (int) $order['id'] ?></a>
                                                <span class="admin_order_date"><?= $e(date('M j, Y', $orderTime)) ?> at <?= $e(date('H:i', $orderTime)) ?></span>
                                            </td>
                                            <td>
                                                <span class="admin_user_name"><?= $e($order['name_surname']) ?></span>
                                                <span class="admin_order_email"><?= $e($order['city_name'] ?? '') ?></span>
                                            </td>
                                            <td class="admin_num admin_order_price"><?= $e(admin_order_money($order['price'])) ?></td>
                                            <td><span class="admin_status <?= $e($orderStatus['class']) ?>"><?= $e($orderStatus['label']) ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </section>

                <!-- VELICINE KOJIH PONESTAJE -->
                <section class="admin_panel" aria-labelledby="low-stock-title">
                    <div class="admin_panel_head">
                        <h2 id="low-stock-title" class="admin_panel_title">Low stock</h2>
                        <p class="admin_panel_note">
                            <?= (int) $_output['low_stock_limit'] ?> Product sizes with 3 or fewer units in stock
                            <?php if ($_output['low_stock_total'] > count($_output['low_stock'])): ?>
                                · displayed <?= count($_output['low_stock']) ?> of <?= (int) $_output['low_stock_total'] ?>
                            <?php endif; ?>
                        </p>
                    </div>

                    <?php if (empty($_output['low_stock'])): ?>
                        <p class="admin_empty">All sizes have sufficient stock.</p>
                    <?php else: ?>
                        <div class="admin_table_wrap">
                            <table class="admin_table">
                                <thead>
                                    <tr>
                                        <th scope="col">Product</th>
                                        <th scope="col">Size</th>
                                        <th scope="col">In stock</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($_output['low_stock'] as $row): ?>
                                        <tr>
                                            <td>
                                                <a href="<?= FILE_INDEX ?>?modul=admin-proizvod-izmeni&amp;id=<?= (int) $row['id'] ?>" class="admin_product">
                                                    <img src="<?= DIR_PUBLIC_PRODUCTS . $e($row['photo']) ?>" alt="" class="admin_thumb">
                                                    <span><?= $e($row['name']) ?></span>
                                                </a>
                                            </td>
                                            <td><?= $e($row['size_name']) ?></td>
                                            <td>
                                                <?php if ((int) $row['in_stock'] === 0): ?>
                                                    <span class="admin_badge admin_badge_out">Sold out</span>
                                                <?php else: ?>
                                                    <span class="admin_badge admin_badge_low"><?= (int) $row['in_stock'] ?> pcs.</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
        </div>

    </div>
</section>