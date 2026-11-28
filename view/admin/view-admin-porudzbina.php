<?php
// shortcut function for secure text printing in HTML
$e = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

$order = $_output['order'];
$orderId = (int) $order['id'];
$statuses = $_output['statuses'];
$currentStatus = $order['status'];
$status = $statuses[$currentStatus] ?? ['label' => $currentStatus, 'class' => ''];
$createdAt = strtotime($order['created_at']);
$pieces = array_sum(array_map(fn($item) => (int) $item['quantity'], $_output['items']));
$isCancelled = $currentStatus === 'cancelled';

// order flow (without "Cancel") and how many steps have already been passed
$flow = ['received', 'processing', 'shipped', 'delivered'];
$currentStep = array_search($currentStatus, $flow, true);

// reply to customer in Gmail (as in Message page) - recipient and title have already been entered
$mailLink = 'https://mail.google.com/mail/?' . http_build_query([
    'view' => 'cm',
    'fs' => 1,
    'to' => $order['email'],
    'su' => 'Order #' . $orderId . ' - Senorita Fashion',
], '', '&', PHP_QUERY_RFC3986);

$accountName = trim($order['account_first_name'] . ' ' . $order['account_last_name']);
$customerOrders = (int) $order['customer_orders'];
?>
<section class="admin">
    <div class="admin_container">

        <?php include(DIR_VIEW . 'admin/admin-nav.php'); ?>

        <div class="admin_content">
            <a href="<?= FILE_INDEX ?>?modul=admin-porudzbine" class="admin_back_link">← All orders</a>

            <header class="admin_head admin_order_head">
                <div>
                    <h1 class="admin_title">Order #<?= $orderId ?></h1>
                    <p class="admin_subtitle">
                        Placed on <?= $e(date('M j, Y', $createdAt)) ?> at <?= $e(date('H:i', $createdAt)) ?>
                        &middot; <?= $pieces ?> <?= $pieces === 1 ? 'item' : 'items' ?>
                    </p>
                </div>
                <span class="admin_status admin_status_large <?= $e($status['class']) ?>"><?= $e($status['label']) ?></span>
            </header>

            <?php if (!empty($_output['app_errors'])): ?>
                <ul class="admin_errors" role="alert">
                    <?php foreach ($_output['app_errors'] as $error): ?>
                        <li><?= $e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <!-- ============ STATUS ============ -->
            <section class="admin_panel admin_order_flow" aria-labelledby="status-title">
                <div class="admin_panel_head">
                    <h2 id="status-title" class="admin_panel_title">Order status</h2>
                    <p class="admin_panel_note">The customer sees this status under My orders.</p>
                </div>

                <div class="admin_order_flow_body">
                    <?php if ($isCancelled): ?>
                        <p class="admin_order_cancelled">
                            Order cancelled<?= !empty($_output['status_dates']['cancelled']) ? ' ' . $e(tracking_date_label($_output['status_dates']['cancelled'])) : '' ?>.
                            All items were returned to stock.
                        </p>
                    <?php else: ?>
                        <!-- Steps: completed (is-done), current (is-current) and next -->
                        <ol class="admin_steps">
                            <?php foreach ($flow as $index => $step): ?>
                                <?php
                                $stepClass = $index < $currentStep ? ' is-done' : ($index === $currentStep ? ' is-current' : '');
                                ?>
                                <li class="admin_step<?= $stepClass ?>" <?= $index === $currentStep ? 'aria-current="step"' : '' ?>>
                                    <span class="admin_step_dot" aria-hidden="true"><?= $index + 1 ?></span>
                                    <?= $e($statuses[$step]['label']) ?>
                                    <?php if ($index <= $currentStep && !empty($_output['status_dates'][$step])): ?>
                                        <!-- when the order received this status -->
                                        <span class="admin_step_date"><?= $e(tracking_date_label($_output['status_dates'][$step])) ?></span>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    <?php endif; ?>

                    <div class="admin_order_actions">
                        <?php if (empty($_output['next_statuses'])): ?>
                            <p class="admin_muted_text">This order has reached its final status.</p>
                        <?php else: ?>
                            <?php foreach ($_output['next_statuses'] as $next): ?>
                                <?php $isCancel = $next === 'cancelled'; ?>
                                <!-- status change: POST form; cancellation first asks "Are you sure?" (admin.js) -->
                                <form method="post" action="<?= $e(FILE_INDEX . '?modul=admin-porudzbina&id=' . $orderId) ?>" class="admin_inline_form"
                                      <?= $isCancel ? 'data-confirm-delete data-name="' . $orderId . '"' : '' ?>>
                                    <input type="hidden" name="admin_token" value="<?= $e($_SESSION['admin_token']) ?>">
                                    <input type="hidden" name="status" value="<?= $e($next) ?>">
                                    <button type="submit" class="admin_btn<?= $isCancel ? ' admin_btn_light admin_btn_cancel' : '' ?>">
                                        <?= $e(admin_order_action_label($next)) ?>
                                    </button>
                                </form>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </section>

            <div class="admin_order_layout">

                <!-- ============= PRODUCTS============================================================ -->
                <section class="admin_panel" aria-labelledby="items-title">
                    <div class="admin_panel_head">
                        <h2 id="items-title" class="admin_panel_title">Products</h2>
                        <p class="admin_panel_note">Prices at purchase</p>
                    </div>

                    <div class="admin_table_wrap">
                        <table class="admin_table admin_order_items">
                            <thead>
                                <tr>
                                    <th scope="col">Product</th>
                                    <th scope="col" class="admin_num admin_col_price">Price</th>
                                    <th scope="col" class="admin_num">Qty.</th>
                                    <th scope="col" class="admin_num">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($_output['items'] as $item): ?>
                                    <tr>
                                        <td>
                                            <div class="admin_product">
                                                <img src="<?= DIR_PUBLIC_PRODUCTS . $e($item['photo']) ?>" alt="" class="admin_thumb" loading="lazy">
                                                <span>
                                                    <?php if ($item['item_id'] !== null): ?>
                                                        <!-- The product still exists - link leads to its change -->
                                                        <a href="<?= FILE_INDEX ?>?modul=admin-proizvod-izmeni&amp;id=<?= (int) $item['item_id'] ?>" class="admin_order_item_name"><?= $e($item['product_name']) ?></a>
                                                    <?php else: ?>
                                                        <span class="admin_order_item_name"><?= $e($item['product_name']) ?></span>
                                                    <?php endif; ?>
                                                    <small class="admin_product_id">
                                                        Size: <?= $e($item['size_name']) ?> &middot; Color: <?= $e(mb_convert_case((string) $item['color_name'], MB_CASE_TITLE, 'UTF-8')) ?>
                                                    </small>
                                                    <?php if ($item['item_id'] !== null && (int) $item['is_active'] === 0): ?>
                                                        <small class="admin_stock_note">The product is hidden in the store</small>
                                                    <?php endif; ?>
                                                </span>
                                            </div>
                                        </td>
                                        <td class="admin_num admin_col_price"><?= $e(admin_order_money($item['unit_price'])) ?></td>
                                        <td class="admin_num"><?= (int) $item['quantity'] ?></td>
                                        <td class="admin_num admin_order_price"><?= $e(admin_order_money((float) $item['unit_price'] * (int) $item['quantity'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- The total amount is below the table (not in the table) to be seen on the phone when the table is scrolled -->
                    <p class="admin_order_summary">
                        <span>Total for payment <small>(with VAT)</small></span>
                        <strong class="admin_order_total"><?= $e(admin_order_money($order['price'])) ?></strong>
                    </p>
                </section>

                <div class="admin_order_side">

                    <!-- ============ KUPAC ============ -->
                    <section class="admin_panel admin_info" aria-labelledby="customer-title">
                        <h2 id="customer-title" class="admin_info_title">Customer</h2>
                        <p class="admin_info_main"><?= $e($order['name_surname']) ?></p>
                        <?php if ($accountName !== '' && $accountName !== $order['name_surname']): ?>
                            <p class="admin_info_line">Account: <?= $e($accountName) ?></p>
                        <?php endif; ?>
                        <p class="admin_info_line">
                            <a href="<?= $e($mailLink) ?>" target="_blank" rel="noopener" class="admin_plain_link"><?= $e($order['email']) ?></a>
                        </p>
                        <p class="admin_info_line">
                            <a href="tel:<?= $e(preg_replace('/[^0-9+]/', '', $order['phone_number'])) ?>" class="admin_plain_link"><?= $e($order['phone_number']) ?></a>
                        </p>
                        <p class="admin_info_foot">
                            <a href="<?= $e(FILE_INDEX . '?' . http_build_query(['modul' => 'admin-porudzbine', 'q' => $order['email']])) ?>" class="admin_link">
                                <?= $customerOrders === 1 ? 'First order for this customer' : 'All orders for this customer (' . $customerOrders . ')' ?>
                            </a>
                        </p>
                    </section>

                    <!-- ============= ===== DELIVERY======== ===== ===== ===== -->
                    <section class="admin_panel admin_info" aria-labelledby="delivery-title">
                        <h2 id="delivery-title" class="admin_info_title">Delivery Address</h2>
                        <p class="admin_info_main"><?= $e($order['street_name']) ?> <?= $e($order['street_number']) ?></p>
                        <p class="admin_info_line"><?= $e($order['postal_code']) ?> <?= $e($order['city_name']) ?></p>
                        <?php if (trim((string) $order['note']) !== ''): ?>
                            <p class="admin_info_line">Intercom, floor, and apartment: <?= $e($order['note']) ?></p>
                        <?php endif; ?>
                    </section>

                    <!-- ============= ===== ===== ===== ===== ===== ===== ===== ===== -->
                    <section class="admin_panel admin_info" aria-labelledby="payment-title">
                        <h2 id="payment-title" class="admin_info_title">Payment</h2>
                        <p class="admin_info_main"><?= $order['payment_method'] === 'cash_on_delivery' ? 'Cash on delivery' : $e($order['payment_method']) ?></p>
                        <p class="admin_info_line">The courier collects <?= $e(admin_order_money($order['price'])) ?> on delivery.</p>
                    </section>
                </div>
            </div>
        </div>

    </div>
</section>

<!-- CONFIDENTIAL SURVEY - admin.js enters the order number and sends the form only when the admin confirms -->
<dialog class="admin_dialog is-danger" id="confirm-delete" aria-labelledby="confirm-cancel-title">
    <div class="admin_dialog_inner">
        <div class="admin_dialog_icon" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M7 7l10 10M17 7L7 17"/></svg>
        </div>
        <h2 id="confirm-cancel-title" class="admin_dialog_title">Cancel this order?</h2>
        <p class="admin_dialog_text">
            Order #<strong data-confirm-name></strong> will be cancelled and all items will be returned to stock.
            Cancellation can't be undone.
        </p>
        <div class="admin_dialog_buttons">
            <button type="button" class="admin_btn admin_btn_light" data-confirm-no>Cancel</button>
            <button type="button" class="admin_btn admin_btn_danger" data-confirm-yes>Cancel order</button>
        </div>
    </div>
</dialog>

<?php include(DIR_VIEW . 'admin/admin-flash.php'); // messages after status change ?>

<script src="<?= DIR_PUBLIC_JS ?>admin.js?v=<?= filemtime(DIR_ROOT . 'public/js/admin.js') ?>"></script>