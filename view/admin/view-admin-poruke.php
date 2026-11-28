<?php
// shortcut function for secure text printing in HTML
$e = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
// number with point for thousands: 1250-> 1,250
$number = fn($value) => number_format((int) $value, 0, '.', ',');
// Initials for the circle: "Ana Petrovic" -> "AP", "Ana" -> "A"
$initials = function ($name) {
    $words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY);
    $letters = '';
    foreach (array_slice($words, 0, 2) as $word) {
        $letters .= mb_substr($word, 0, 1, 'UTF-8');
    }
    return mb_strtoupper($letters, 'UTF-8');
};

$stats = $_output['stats'];
$subjects = $_output['subjects'];
$query = $_output['query'];
$page = $_output['page'];
$totalPages = $_output['total_pages'];
$total = $_output['total'];
$from = $total > 0 ? ($page - 1) * $_output['per_page'] + 1 : 0;
$to = min($page * $_output['per_page'], $total);
$isFiltered = $_output['search_text'] !== '' || $_output['subject'] !== '';
?>
<section class="admin">
    <div class="admin_container">

        <?php include(DIR_VIEW . 'admin/admin-nav.php'); ?>

        <div class="admin_content">
            <header class="admin_head">
                <h1 class="admin_title">Messages</h1>
                <p class="admin_subtitle">Messages sent by customers via contact form.</p>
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
                        <p class="admin_stat_label">Total messages</p>
                        <p class="admin_stat_value"><?= $number($stats['total']) ?></p>
                    </div>
                    <div class="admin_stat">
                        <p class="admin_stat_label">Last 7 days</p>
                        <p class="admin_stat_value"><?= $number($stats['last_week']) ?></p>
                    </div>
                    <div class="admin_stat">
                        <p class="admin_stat_label">From registered customers</p>
                        <p class="admin_stat_value"><?= $number($stats['registered']) ?></p>
                    </div>
                    <div class="admin_stat">
                        <p class="admin_stat_label">From Guests</p>
                        <p class="admin_stat_value"><?= $number($stats['guests']) ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <!-- PRETRAGA, FILTER I SORTIRANJE (GET forma - parametri idu u adresu) -->
            <form class="admin_toolbar" method="get" action="<?= FILE_INDEX ?>">
                <input type="hidden" name="modul" value="admin-poruke">

                <label class="admin_field admin_field_grow">
                    <span class="admin_field_label">Search</span>
                    <input type="search" name="q" value="<?= $e($_output['search_text']) ?>"
                           placeholder="Name, email, or message text" maxlength="50">
                </label>

                <label class="admin_field">
                    <span class="admin_field_label">Subject</span>
                    <select name="tema">
                        <option value="">All subjects</option>
                        <?php foreach ($subjects as $key => $label): ?>
                            <option value="<?= $e($key) ?>" <?= $_output['subject'] === $key ? 'selected' : '' ?>>
                                <?= $e($label) ?>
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
                        <a href="<?= FILE_INDEX ?>?modul=admin-poruke" class="admin_link">Reset</a>
                    <?php endif; ?>
                </div>
            </form>

            <!-- LIST OF Messages (if the database has not replied, but the error message is already on the top - we do not show the list) -->
            <?php if (empty($_output['app_errors'])): ?>
            <section class="admin_panel" aria-labelledby="messages-title">
                <div class="admin_panel_head">
                    <h2 id="messages-title" class="admin_panel_title">Received messages</h2>
                    <p class="admin_panel_note">
                        <?php if ($total > 0): ?>
                            Showing <?= $from ?>–<?= $to ?> of <?= $total ?>
                        <?php else: ?>
                            0 messages
                        <?php endif; ?>
                    </p>
                </div>

                <?php if (empty($_output['messages'])): ?>
                    <p class="admin_empty">
                        <?= $isFiltered ? 'No messages match the selected filters.' : 'No form contact messages yet.' ?>
                    </p>
                <?php else: ?>
                    <ul class="admin_messages">
                        <?php foreach ($_output['messages'] as $message): ?>
                            <?php
                            $subjectLabel = $subjects[$message['subject']] ?? $message['subject'];
                            $isRegistered = $message['user_id'] !== null;
                            $sentAt = strtotime($message['created_at']);
                            // "Answer" opens Gmail (in a new tab) with already entered recipient, title and greeting
                            // to = whom, are = title, body = text; http_build_query correctly encodes spaces, new rows and letters n, t, t...
                            $firstName = preg_split('/\s+/u', trim($message['name']))[0];
                            $replyLink = 'https://mail.google.com/mail/?' . http_build_query([
                                'view' => 'cm',
                                'fs' => 1,
                                'to' => $message['email'],
                                'su' => 'Re: ' . $subjectLabel . ' - Senorita Fashion',
                                'body' => "Hello {$firstName},\n\n\n\nKind regards,\nSenorita Fashion",
                            ], '', '&', PHP_QUERY_RFC3986);
                            ?>
                            <li class="admin_message">
                                <div class="admin_message_head">
                                    <div class="admin_user">
                                        <span class="admin_avatar<?= $isRegistered ? ' is-member' : '' ?>" aria-hidden="true">
                                            <?= $e($initials($message['name'])) ?>
                                        </span>
                                        <span class="admin_user_text">
                                            <span class="admin_user_name"><?= $e($message['name']) ?></span>
                                            <a href="<?= $e($replyLink) ?>" target="_blank" rel="noopener" class="admin_user_email"><?= $e($message['email']) ?></a>
                                        </span>
                                    </div>

                                    <time class="admin_message_date" datetime="<?= $e(date('Y-m-d\TH:i', $sentAt)) ?>">
                                        <?= $e(date('M j, Y', $sentAt)) ?>
                                        <span>at <?= $e(date('H:i', $sentAt)) ?></span>
                                    </time>
                                </div>

                                <div class="admin_message_tags">
                                    <span class="admin_badge admin_badge_subject"><?= $e($subjectLabel) ?></span>
                                    <?php if ($isRegistered): ?>
                                        <span class="admin_badge admin_badge_admin">Registered customer</span>
                                        <?php if ($message['account_email'] !== null && strcasecmp($message['account_email'], $message['email']) !== 0): ?>
                                            <!-- the user entered in form another email - we also display an email from the account -->
                                            <span class="admin_message_account">
                                                Account: <?= $e($message['first_name'] . ' ' . $message['last_name']) ?>, <?= $e($message['account_email']) ?>
                                            </span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="admin_badge admin_badge_customer">Guest</span>
                                    <?php endif; ?>
                                </div>

                                <!-- white-space: pre-lines in CSS guard the lines as the customer typed them -->
                                <p class="admin_message_text"><?= $e($message['message']) ?></p>

                                <div class="admin_message_actions">
                                    <!-- target="_blank" - Gmail opens in a new tab, admin panel stays open -->
                                    <a href="<?= $e($replyLink) ?>" target="_blank" rel="noopener" class="admin_btn admin_btn_light">Reply</a>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
            <?php endif; ?>

            <!-- STRANICENJE -->
            <?php if ($totalPages > 1): ?>
                <nav class="pagination" aria-label="Pagination">
                    <?php if ($page > 1): ?>
                        <a href="<?= $e(admin_messages_url($query + ['strana' => $page - 1])) ?>" class="pagination_arrow" aria-label="Previous page">&lsaquo;</a>
                    <?php else: ?>
                        <span class="pagination_arrow is-disabled" aria-hidden="true">&lsaquo;</span>
                    <?php endif; ?>

                    <?php for ($n = 1; $n <= $totalPages; $n++): ?>
                        <?php if ($n === $page): ?>
                            <span class="pagination_page is-current" aria-current="page"><?= $n ?></span>
                        <?php else: ?>
                            <a href="<?= $e(admin_messages_url($query + ['strana' => $n])) ?>" class="pagination_page"><?= $n ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <a href="<?= $e(admin_messages_url($query + ['strana' => $page + 1])) ?>" class="pagination_arrow" aria-label="Next page">&rsaquo;</a>
                    <?php else: ?>
                        <span class="pagination_arrow is-disabled" aria-hidden="true">&rsaquo;</span>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        </div>

    </div>
</section>
