<?php
// Side menu admin panel - it starts at the beginning of each admin view.
// Svaka nova admin stranica dodaje ovde jedan red.
// The key (e. g. 'view') is compared to $_output['admin_page' from the model to mark the current link.
$adminLinks = [
    'pregled' => ['label' => 'Overview', 'modul' => 'admin'],
    'izvestaji' => ['label' => 'Reports', 'modul' => 'admin-izvestaji'],
    'porudzbine' => ['label' => 'Orders', 'modul' => 'admin-porudzbine'],
    'proizvodi' => ['label' => 'Products', 'modul' => 'admin-proizvodi'],
    'kategorije' => ['label' => 'Categories and colors', 'modul' => 'admin-kategorije'],
    'korisnici' => ['label' => 'Users', 'modul' => 'admin-korisnici'],
    'poruke' => ['label' => 'Messages', 'modul' => 'admin-poruke'],
];
$currentAdminPage = $_output['admin_page'] ?? '';
?>
<aside class="admin_sidebar">
    <p class="admin_sidebar_title">Admin dashboard</p>

    <nav aria-label="Admin menu">
        <ul class="admin_nav">
            <?php foreach ($adminLinks as $key => $link): ?>
                <li>
                    <a href="<?= FILE_INDEX ?>?modul=<?= $link['modul'] ?>"
                       class="admin_nav_link<?= $key === $currentAdminPage ? ' is-current' : '' ?>"
                       <?= $key === $currentAdminPage ? 'aria-current="page"' : '' ?>>
                        <?= htmlspecialchars($link['label'], ENT_QUOTES, 'UTF-8') ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>

    <a href="<?= FILE_INDEX ?>" class="admin_back">← Back to site</a>
</aside>
