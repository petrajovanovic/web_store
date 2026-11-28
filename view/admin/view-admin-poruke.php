<?php
// kraca funkcija za bezbedan ispis teksta u HTML
$e = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
// broj sa tackom za hiljade: 1250 -> 1.250
$number = fn($value) => number_format((int) $value, 0, ',', '.');
// inicijali za krug: "Ana Petrović" -> "AP", "Ana" -> "A"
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
                <h1 class="admin_title">Poruke</h1>
                <p class="admin_subtitle">Poruke koje su kupci poslali preko kontakt forme.</p>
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
                        <p class="admin_stat_label">Ukupno poruka</p>
                        <p class="admin_stat_value"><?= $number($stats['total']) ?></p>
                    </div>
                    <div class="admin_stat">
                        <p class="admin_stat_label">Poslednjih 7 dana</p>
                        <p class="admin_stat_value"><?= $number($stats['last_week']) ?></p>
                    </div>
                    <div class="admin_stat">
                        <p class="admin_stat_label">Od kupaca sa nalogom</p>
                        <p class="admin_stat_value"><?= $number($stats['registered']) ?></p>
                    </div>
                    <div class="admin_stat">
                        <p class="admin_stat_label">Od gostiju</p>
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
                           placeholder="Ime, email ili tekst poruke" maxlength="50">
                </label>

                <label class="admin_field">
                    <span class="admin_field_label">Tema</span>
                    <select name="tema">
                        <option value="">Sve teme</option>
                        <?php foreach ($subjects as $key => $label): ?>
                            <option value="<?= $e($key) ?>" <?= $_output['subject'] === $key ? 'selected' : '' ?>>
                                <?= $e($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <label class="admin_field">
                    <span class="admin_field_label">Sortiranje</span>
                    <select name="sort">
                        <?php foreach ($_output['sort_options'] as $key => $option): ?>
                            <option value="<?= $e($key) ?>" <?= $_output['sort'] === $key ? 'selected' : '' ?>>
                                <?= $e($option['label']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <div class="admin_toolbar_actions">
                    <button type="submit" class="admin_btn">Primeni</button>
                    <?php if ($isFiltered): ?>
                        <a href="<?= FILE_INDEX ?>?modul=admin-poruke" class="admin_link">Poništi</a>
                    <?php endif; ?>
                </div>
            </form>

            <!-- LISTA PORUKA (ako baza nije odgovorila, gore je vec poruka o gresci - listu ne prikazujemo) -->
            <?php if (empty($_output['app_errors'])): ?>
            <section class="admin_panel" aria-labelledby="messages-title">
                <div class="admin_panel_head">
                    <h2 id="messages-title" class="admin_panel_title">Primljene poruke</h2>
                    <p class="admin_panel_note">
                        <?php if ($total > 0): ?>
                            Prikazano <?= $from ?>–<?= $to ?> od <?= $total ?>
                        <?php else: ?>
                            0 poruka
                        <?php endif; ?>
                    </p>
                </div>

                <?php if (empty($_output['messages'])): ?>
                    <p class="admin_empty">
                        <?= $isFiltered ? 'Nema poruka za izabrane filtere.' : 'Još nema poruka sa kontakt forme.' ?>
                    </p>
                <?php else: ?>
                    <ul class="admin_messages">
                        <?php foreach ($_output['messages'] as $message): ?>
                            <?php
                            $subjectLabel = $subjects[$message['subject']] ?? $message['subject'];
                            $isRegistered = $message['user_id'] !== null;
                            $sentAt = strtotime($message['created_at']);
                            // "Odgovori" otvara Gmail (u novom tabu) sa vec upisanim primaocem, naslovom i pozdravom
                            // to = kome, su = naslov, body = tekst; http_build_query pravilno kodira razmake, nova reda i slova č, ć, š...
                            $firstName = preg_split('/\s+/u', trim($message['name']))[0];
                            $replyLink = 'https://mail.google.com/mail/?' . http_build_query([
                                'view' => 'cm',
                                'fs' => 1,
                                'to' => $message['email'],
                                'su' => 'Re: ' . $subjectLabel . ' - Senorita Fashion',
                                'body' => "Zdravo {$firstName},\n\n\n\nSrdačan pozdrav,\nSenorita Fashion",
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
                                        <?= $e(date('d.m.Y.', $sentAt)) ?>
                                        <span>u <?= $e(date('H:i', $sentAt)) ?></span>
                                    </time>
                                </div>

                                <div class="admin_message_tags">
                                    <span class="admin_badge admin_badge_subject"><?= $e($subjectLabel) ?></span>
                                    <?php if ($isRegistered): ?>
                                        <span class="admin_badge admin_badge_admin">Kupac sa nalogom</span>
                                        <?php if ($message['account_email'] !== null && strcasecmp($message['account_email'], $message['email']) !== 0): ?>
                                            <!-- prijavljen korisnik je u formu upisao drugi email - prikazujemo i email sa naloga -->
                                            <span class="admin_message_account">
                                                Nalog: <?= $e($message['first_name'] . ' ' . $message['last_name']) ?>, <?= $e($message['account_email']) ?>
                                            </span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="admin_badge admin_badge_customer">Gost</span>
                                    <?php endif; ?>
                                </div>

                                <!-- white-space: pre-line u CSS-u cuva redove kako ih je kupac otkucao -->
                                <p class="admin_message_text"><?= $e($message['message']) ?></p>

                                <div class="admin_message_actions">
                                    <!-- target="_blank" - Gmail se otvara u novom tabu, admin panel ostaje otvoren -->
                                    <a href="<?= $e($replyLink) ?>" target="_blank" rel="noopener" class="admin_btn admin_btn_light">Odgovori</a>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
            <?php endif; ?>

            <!-- STRANICENJE -->
            <?php if ($totalPages > 1): ?>
                <nav class="pagination" aria-label="Stranice">
                    <?php if ($page > 1): ?>
                        <a href="<?= $e(admin_messages_url($query + ['strana' => $page - 1])) ?>" class="pagination_arrow" aria-label="Prethodna stranica">&lsaquo;</a>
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
                        <a href="<?= $e(admin_messages_url($query + ['strana' => $page + 1])) ?>" class="pagination_arrow" aria-label="Sledeća stranica">&rsaquo;</a>
                    <?php else: ?>
                        <span class="pagination_arrow is-disabled" aria-hidden="true">&rsaquo;</span>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        </div>

    </div>
</section>
