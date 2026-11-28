<?php
// kraca funkcija za bezbedan ispis teksta u HTML
$e = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
// broj sa tackom za hiljade: 1250 -> 1.250
$number = fn($value) => number_format((int) $value, 0, ',', '.');

$stats = $_output['stats'];
?>
<section class="admin">
    <div class="admin_container">

        <?php include(DIR_VIEW . 'admin/admin-nav.php'); ?>

        <div class="admin_content">
            <header class="admin_head">
                <h1 class="admin_title">Pregled</h1>
                <p class="admin_subtitle">
                    Dobro došli<?= $_output['admin_name'] !== '' ? ', ' . $e($_output['admin_name']) : '' ?>.
                    Ovde je kratak pregled stanja prodavnice.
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
                <!-- KARTICE SA BROJEVIMA -->
                <div class="admin_stats">
                    <div class="admin_stat">
                        <p class="admin_stat_label">Proizvodi</p>
                        <p class="admin_stat_value"><?= $number($stats['products']) ?></p>
                        <?php if ((int) $stats['hidden'] > 0): ?>
                            <p class="admin_stat_note">+ <?= $number($stats['hidden']) ?> sakriven<?= (int) $stats['hidden'] === 1 ? '' : 'ih' ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="admin_stat">
                        <p class="admin_stat_label">Komada na lageru</p>
                        <p class="admin_stat_value"><?= $number($stats['pieces']) ?></p>
                    </div>
                    <div class="admin_stat">
                        <p class="admin_stat_label">Kupci</p>
                        <p class="admin_stat_value"><?= $number($stats['customers']) ?></p>
                    </div>
                    <div class="admin_stat">
                        <p class="admin_stat_label">Poruke</p>
                        <p class="admin_stat_value"><?= $number($stats['messages']) ?></p>
                    </div>
                </div>

                <!-- POSLEDNJE PORUDŽBINE -->
                <section class="admin_panel admin_panel_spaced" aria-labelledby="recent-orders-title">
                    <div class="admin_panel_head">
                        <h2 id="recent-orders-title" class="admin_panel_title">Poslednje porudžbine</h2>
                        <p class="admin_panel_note">
                            <?php if ($_output['new_orders'] > 0): ?>
                                <?php
                                $newOrders = (int) $_output['new_orders'];
                                // 1 nova čeka, 2-4 nove čekaju, 5+ novih čeka (21 nova, 22 nove, 11-14 novih)
                                $newLabel = ($newOrders % 10 === 1 && $newOrders % 100 !== 11) ? 'nova čeka'
                                    : (($newOrders % 10 >= 2 && $newOrders % 10 <= 4 && ($newOrders % 100 < 12 || $newOrders % 100 > 14)) ? 'nove čekaju' : 'novih čeka');
                                ?>
                                <span class="admin_status is-received"><?= $newOrders ?> <?= $newLabel ?> obradu</span>
                            <?php endif; ?>
                            <a href="<?= FILE_INDEX ?>?modul=admin-porudzbine" class="admin_link">Sve porudžbine</a>
                        </p>
                    </div>

                    <?php if (empty($_output['recent_orders'])): ?>
                        <p class="admin_empty">Još nema porudžbina.</p>
                    <?php else: ?>
                        <div class="admin_table_wrap">
                            <table class="admin_table admin_orders_table">
                                <thead>
                                    <tr>
                                        <th scope="col">Porudžbina</th>
                                        <th scope="col">Kupac</th>
                                        <th scope="col" class="admin_num">Iznos</th>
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
                                                <span class="admin_order_date"><?= $e(date('d.m.Y.', $orderTime)) ?> u <?= $e(date('H:i', $orderTime)) ?></span>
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
                        <h2 id="low-stock-title" class="admin_panel_title">Potrebna dopuna</h2>
                        <p class="admin_panel_note">
                            <?= (int) $_output['low_stock_limit'] ?> komada ili manje
                            <?php if ($_output['low_stock_total'] > count($_output['low_stock'])): ?>
                                &middot; prikazano <?= count($_output['low_stock']) ?> od <?= (int) $_output['low_stock_total'] ?>
                            <?php endif; ?>
                        </p>
                    </div>

                    <?php if (empty($_output['low_stock'])): ?>
                        <p class="admin_empty">Sve veličine imaju dovoljno komada na lageru.</p>
                    <?php else: ?>
                        <div class="admin_table_wrap">
                            <table class="admin_table">
                                <thead>
                                    <tr>
                                        <th scope="col">Proizvod</th>
                                        <th scope="col">Veličina</th>
                                        <th scope="col">Na lageru</th>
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
                                                    <span class="admin_badge admin_badge_out">Rasprodato</span>
                                                <?php else: ?>
                                                    <span class="admin_badge admin_badge_low"><?= (int) $row['in_stock'] ?> kom.</span>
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