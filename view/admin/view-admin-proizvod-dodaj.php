<section class="admin">
    <div class="admin_container">
 
        <?php include(DIR_VIEW . 'admin/admin-nav.php'); ?>
 
        <div class="admin_content">
            <header class="admin_head">
                <nav class="admin_breadcrumb" aria-label="Putanja">
                    <a href="<?= FILE_INDEX ?>?modul=admin-proizvodi">Proizvodi</a>
                    <span aria-hidden="true">/</span>
                    <span aria-current="page">Novi proizvod</span>
                </nav>
                <h1 class="admin_title">Novi proizvod</h1>
                <p class="admin_subtitle">Popunite podatke o proizvodu, dodajte sliku i unesite stanje po veličinama.</p>
            </header>
 
            <?php
            // podesavanja za zajednicku formu (view/admin-product-form.php)
            $formAction = FILE_INDEX . '?modul=admin-proizvod-dodaj';
            $submitLabel = 'Sačuvaj proizvod';
            $errorTitle = 'Proizvod nije sačuvan. Ispravite sledeće:';
            $currentPhoto = null;   // novi proizvod jos nema sliku
            include(DIR_VIEW . 'admin/admin-product-form.php');
            ?>
        </div>
 
    </div>
</section>
 