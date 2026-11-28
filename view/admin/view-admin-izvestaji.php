<?php
$escape = static fn ($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
[$from, $to] = $_output['report_dates'];
$report = $_output['report'];
?>
<section class="admin">
    <div class="admin_container">
        <?php include DIR_VIEW . 'admin/admin-nav.php'; ?>
        <div class="admin_content admin_reports">
            <header class="admin_head">
                <h1 class="admin_title">Izveštaji</h1>
                <p class="admin_subtitle">Porudžbine prema datumu kreiranja. Vrednost prodaje i najprodavaniji proizvodi računaju se iz isporučenih porudžbina.</p>
            </header>

            <form class="admin_report_filter" action="<?= FILE_INDEX ?>" method="get">
                <input type="hidden" name="modul" value="admin-izvestaji">
                <label>Od <input type="date" name="od" value="<?= $escape($from) ?>" required></label>
                <label>Do <input type="date" name="do" value="<?= $escape($to) ?>" required></label>
                <button class="admin_btn" type="submit">Prikaži</button>
                <a class="admin_link" href="<?= FILE_INDEX ?>?modul=admin-izvestaji">Poslednjih 12 meseci</a>
            </form>

            <?php if ($_output['app_errors']): ?>
                <ul class="admin_errors" role="alert">
                    <?php foreach ($_output['app_errors'] as $error): ?>
                        <li><?= $escape($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <?php if ($report !== null): ?>
                <?php [$orders, $delivered, $amount] = $report['summary']; ?>
                <div class="admin_stats">
                    <div class="admin_stat">
                        <p class="admin_stat_label">Ukupno porudžbina</p>
                        <p class="admin_stat_value"><?= number_format($orders, 0, ',', '.') ?></p>
                    </div>
                    <div class="admin_stat">
                        <p class="admin_stat_label">Isporučene porudžbine</p>
                        <p class="admin_stat_value"><?= number_format($delivered, 0, ',', '.') ?></p>
                    </div>
                    <div class="admin_stat">
                        <p class="admin_stat_label">Vrednost isporučenih porudžbina</p>
                        <p class="admin_stat_value"><?= number_format($amount, 2, ',', '.') ?> RSD</p>
                    </div>
                </div>

                <?php if ($orders === 0): ?>
                    <p class="admin_empty">Nema porudžbina u izabranom periodu.</p>
                <?php else: ?>
                    <?php foreach ($report['charts'] as $index => $chart): ?>
                        <section class="admin_panel admin_panel_spaced" aria-labelledby="report-title-<?= $index ?>">
                            <div class="admin_panel_head">
                                <h2 class="admin_panel_title" id="report-title-<?= $index ?>"><?= $escape($chart['title']) ?></h2>
                            </div>
                            <?php if (!array_filter(array_column($chart['rows'], 1), static fn ($value) => (float) $value > 0)): ?>
                                <p class="admin_empty">Nema podataka za ovaj prikaz.</p>
                            <?php else: ?>
                                <div class="admin_report_scroll">
                                    <div class="admin_report_chart" hidden>
                                        <canvas aria-hidden="true"></canvas>
                                    </div>
                                </div>
                                <details class="admin_report_data" open>
                                    <summary>Podaci u tabeli</summary>
                                    <div class="admin_table_wrap">
                                        <table class="admin_table" aria-labelledby="report-title-<?= $index ?>">
                                            <thead>
                                                <tr>
                                                    <th scope="col"><?= $escape($chart['label']) ?></th>
                                                    <th scope="col"><?= $escape($chart['unit']) ?></th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($chart['rows'] as [$label, $value]): ?>
                                                    <tr data-value="<?= $escape($value) ?>">
                                                        <th scope="row"><?= $escape($label) ?></th>
                                                        <td><?= number_format((float) $value, $chart['unit'] === 'RSD' ? 2 : 0, ',', '.') ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </details>
                            <?php endif; ?>
                        </section>
                    <?php endforeach; ?>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</section>
