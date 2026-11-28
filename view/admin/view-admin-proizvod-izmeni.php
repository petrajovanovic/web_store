<?php
$item = $_output['item'];
?>
<section class="admin">
    <div class="admin_container">

        <?php include(DIR_VIEW . 'admin/admin-nav.php'); ?>

        <div class="admin_content">
            <header class="admin_head">
                <nav class="admin_breadcrumb" aria-label="Putanja">
                    <a href="<?= FILE_INDEX ?>?modul=admin-proizvodi">Proizvodi</a>
                    <span aria-hidden="true">/</span>
                    <span aria-current="page">Izmena proizvoda</span>
                </nav>
                <h1 class="admin_title">Izmena proizvoda</h1>
                <p class="admin_subtitle">
                    #<?= (int) $item['id'] ?>
                    &middot; dodat <?= htmlspecialchars(date('d.m.Y.', strtotime($item['date_created'])), ENT_QUOTES, 'UTF-8') ?>
                    <?php if ((int) $item['is_active'] === 1): ?>
                        &middot; <a href="<?= FILE_INDEX ?>?modul=proizvod&amp;id=<?= (int) $item['id'] ?>" class="admin_link" target="_blank" rel="noopener">Pogledaj na sajtu &#8599;</a>
                    <?php else: ?>
                        &middot; <span class="admin_badge admin_badge_hidden">Sakriven</span>
                        ne prikazuje se u prodavnici (vratiti ga možete na listi proizvoda)
                    <?php endif; ?>
                </p>
            </header>

            <?php
            // podesavanja za zajednicku formu (view/admin-product-form.php)
            $formAction = FILE_INDEX . '?modul=admin-proizvod-izmeni&id=' . (int) $item['id'];
            $submitLabel = 'Sačuvaj promene';
            $errorTitle = 'Promene nisu sačuvane. Ispravite sledeće:';
            $currentPhoto = $item['photo'];   // trenutna slika se prikazuje u formi
            include(DIR_VIEW . 'admin/admin-product-form.php');
            ?>
        </div>

    </div>
</section>
