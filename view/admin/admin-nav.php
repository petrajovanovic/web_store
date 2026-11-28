<?php
// Bocni meni admin panela - ukljucuje se na pocetku svakog admin view-a.
// Svaka nova admin stranica dodaje ovde jedan red.
// Kljuc (npr. 'pregled') se poredi sa $_output['admin_page'] iz modela, da bi se oznacio trenutni link.
$adminLinks = [
    'pregled' => ['label' => 'Pregled', 'modul' => 'admin'],
    'izvestaji' => ['label' => 'Izveštaji', 'modul' => 'admin-izvestaji'],
    'porudzbine' => ['label' => 'Porudžbine', 'modul' => 'admin-porudzbine'],
    'proizvodi' => ['label' => 'Proizvodi', 'modul' => 'admin-proizvodi'],
    'kategorije' => ['label' => 'Kategorije i boje', 'modul' => 'admin-kategorije'],
    'korisnici' => ['label' => 'Korisnici', 'modul' => 'admin-korisnici'],
    'poruke' => ['label' => 'Poruke', 'modul' => 'admin-poruke'],
];
$currentAdminPage = $_output['admin_page'] ?? '';
?>
<aside class="admin_sidebar">
    <p class="admin_sidebar_title">Admin dashboard</p>

    <nav aria-label="Admin meni">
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

    <a href="<?= FILE_INDEX ?>" class="admin_back">&larr; Nazad na sajt</a>
</aside>
