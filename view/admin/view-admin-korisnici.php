<?php
// shortcut function for secure text printing in HTML
$e = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
// number with point for thousands: 1250-> 1,250
$number = fn($value) => number_format((int) $value, 0, '.', ',');
// Initials for round: "Nina Zlatkovic" -> "NZ"
$initials = fn($first, $last) => mb_strtoupper(mb_substr($first, 0, 1, 'UTF-8') . mb_substr($last, 0, 1, 'UTF-8'), 'UTF-8');
 
$stats = $_output['stats'];
$query = $_output['query'];
$page = $_output['page'];
$totalPages = $_output['total_pages'];
$total = $_output['total'];
$from = $total > 0 ? ($page - 1) * $_output['per_page'] + 1 : 0;
$to = min($page * $_output['per_page'], $total);
$isFiltered = $_output['search_text'] !== '' || $_output['role'] !== '';
?>
<section class="admin">
    <div class="admin_container">
 
        <?php include(DIR_VIEW . 'admin/admin-nav.php'); ?>
 
        <div class="admin_content">
            <header class="admin_head">
                <h1 class="admin_title">Users</h1>
                <p class="admin_subtitle">All accounts registered with the store.</p>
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
                        <p class="admin_stat_label">Total accounts</p>
                        <p class="admin_stat_value"><?= $number($stats['total']) ?></p>
                    </div>
                    <div class="admin_stat">
                        <p class="admin_stat_label">Customers</p>
                        <p class="admin_stat_value"><?= $number($stats['customers']) ?></p>
                    </div>
                    <div class="admin_stat">
                        <p class="admin_stat_label">Admins</p>
                        <p class="admin_stat_value"><?= $number($stats['admins']) ?></p>
                    </div>
                    <div class="admin_stat">
                        <p class="admin_stat_label">New in the last 30 days</p>
                        <p class="admin_stat_value"><?= $number($stats['new_users']) ?></p>
                    </div>
                </div>
            <?php endif; ?>
 
            <!-- PRETRAGA, FILTER I SORTIRANJE (GET forma - parametri idu u adresu) -->
            <form class="admin_toolbar" method="get" action="<?= FILE_INDEX ?>">
                <input type="hidden" name="modul" value="admin-korisnici">
 
                <label class="admin_field admin_field_grow">
                    <span class="admin_field_label">Search</span>
                    <input type="search" name="q" value="<?= $e($_output['search_text']) ?>"
                           placeholder="First name, last name, email, or phone" maxlength="50">
                </label>
 
                <label class="admin_field">
                    <span class="admin_field_label">Role</span>
                    <select name="uloga">
                        <option value="">All users</option>
                        <?php foreach ($_output['role_options'] as $key => $option): ?>
                            <option value="<?= $e($key) ?>" <?= $_output['role'] === $key ? 'selected' : '' ?>>
                                <?= $e($option['label']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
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
                        <a href="<?= FILE_INDEX ?>?modul=admin-korisnici" class="admin_link">Reset</a>
                    <?php endif; ?>
                </div>
            </form>
 
            <!-- USER TABLE (if base hasn't answered, there's already a error message up there - we don't show the table) -->
            <?php if (empty($_output['app_errors'])): ?>
            <section class="admin_panel" aria-labelledby="users-title">
                <div class="admin_panel_head">
                    <h2 id="users-title" class="admin_panel_title">User List</h2>
                    <p class="admin_panel_note">
                        <?php if ($total > 0): ?>
                            Showing <?= $from ?>–<?= $to ?> of <?= $total ?>
                        <?php else: ?>
                            0 users
                        <?php endif; ?>
                    </p>
                </div>
 
                <?php if (empty($_output['users'])): ?>
                    <p class="admin_empty">
                        <?= $isFiltered ? 'No user found for the selected filters.' : 'No registered users yet.' ?>
                    </p>
                <?php else: ?>
                    <div class="admin_table_wrap">
                        <table class="admin_table">
                            <thead>
                                <tr>
                                    <th scope="col">User</th>
                                    <th scope="col">Phone</th>
                                    <th scope="col">City</th>
                                    <th scope="col">Role</th>
                                    <th scope="col" class="admin_num">In cart</th>
                                    <th scope="col">Registered</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($_output['users'] as $user): ?>
                                    <?php
                                    $isAdmin = $user['role'] === 'admin';
                                    $isMe = (int) $user['id'] === $_output['current_user_id'];
                                    $cartItems = (int) $user['cart_items'];
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="admin_user">
                                                <span class="admin_avatar<?= $isAdmin ? ' is-admin' : '' ?>" aria-hidden="true">
                                                    <?= $e($initials($user['first_name'], $user['last_name'])) ?>
                                                </span>
                                                <span class="admin_user_text">
                                                    <span class="admin_user_name">
                                                        <?= $e($user['first_name'] . ' ' . $user['last_name']) ?>
                                                        <?php if ($isMe): ?>
                                                            <span class="admin_user_me">(you)</span>
                                                        <?php endif; ?>
                                                    </span>
                                                    <!-- emailto: click opens email program -->
                                                    <a href="mailto:<?= $e($user['email']) ?>" class="admin_user_email"><?= $e($user['email']) ?></a>
                                                </span>
                                            </div>
                                        </td>
                                        <td class="admin_nowrap">
                                            <?php if ($user['phone_number'] !== null && $user['phone_number'] !== ''): ?>
                                                <a href="tel:<?= $e($user['phone_number']) ?>" class="admin_plain_link"><?= $e($user['phone_number']) ?></a>
                                            <?php else: ?>
                                                <span class="admin_muted">&mdash;</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?= $user['city_name'] !== null ? $e($user['city_name']) : '<span class="admin_muted">&mdash;</span>' ?>
                                        </td>
                                        <td>
                                            <span class="admin_badge <?= $isAdmin ? 'admin_badge_admin' : 'admin_badge_customer' ?>">
                                                <?= $isAdmin ? 'Admin' : 'Customer' ?>
                                            </span>
                                        </td>
                                        <td class="admin_num">
                                            <?= $cartItems > 0 ? $cartItems . ' kom.' : '<span class="admin_muted">&mdash;</span>' ?>
                                        </td>
                                        <td class="admin_date"><?= $e(date('M j, Y', strtotime($user['registration_date']))) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
            <?php endif; ?>
 
            <!-- STRANICENJE -->
            <?php if ($totalPages > 1): ?>
                <nav class="pagination" aria-label="Pagination">
                    <?php if ($page > 1): ?>
                        <a href="<?= $e(admin_users_url($query + ['strana' => $page - 1])) ?>" class="pagination_arrow" aria-label="Previous page">&lsaquo;</a>
                    <?php else: ?>
                        <span class="pagination_arrow is-disabled" aria-hidden="true">&lsaquo;</span>
                    <?php endif; ?>
 
                    <?php for ($n = 1; $n <= $totalPages; $n++): ?>
                        <?php if ($n === $page): ?>
                            <span class="pagination_page is-current" aria-current="page"><?= $n ?></span>
                        <?php else: ?>
                            <a href="<?= $e(admin_users_url($query + ['strana' => $n])) ?>" class="pagination_page"><?= $n ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
 
                    <?php if ($page < $totalPages): ?>
                        <a href="<?= $e(admin_users_url($query + ['strana' => $page + 1])) ?>" class="pagination_arrow" aria-label="Next page">&rsaquo;</a>
                    <?php else: ?>
                        <span class="pagination_arrow is-disabled" aria-hidden="true">&rsaquo;</span>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        </div>
 
    </div>
</section>