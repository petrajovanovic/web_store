<?php
//This PHP code serves to decide which page the user wants to open based on the parameters of the module from the URL.
define('DIR_ROOT', __DIR__ . '/');//Constants that make it easier for us to work with paths
define('DIR_CORE', DIR_ROOT . 'core/');
define('DIR_MODEL', DIR_ROOT . 'model/');
define('DIR_VIEW', DIR_ROOT . 'view/');
define('DIR_PUBLIC', 'public/');
define('DIR_PUBLIC_CSS', DIR_PUBLIC . 'css/');
define('DIR_PUBLIC_IMAGES', DIR_PUBLIC . 'images/');
define('DIR_PUBLIC_PRODUCTS', DIR_PUBLIC_IMAGES . 'products/');
define('DIR_PUBLIC_JS', DIR_PUBLIC . 'js/');
define('FILE_INDEX', 'index.php');

$_db = mysqli_connect('localhost','root', '', 'senorita_fashion_en');//connection to the base, procedural access
mysqli_set_charset($_db, 'utf8mb4');

require_once(DIR_CORE . 'functions_common.php');
session_start();

$_output = [//basic size of the application to look at
    'page_title' => '',
    'template_name' => null,
    'app_errors' => []
];

// URL moduli i njihove putanje unutar model/.
$modeli = [
    'admin' => 'admin/model-admin.php',
    'admin-izvestaji' => 'admin/model-admin-izvestaji.php',
    'admin-kategorije' => 'admin/model-admin-kategorije.php',
    'admin-korisnici' => 'admin/model-admin-korisnici.php',
    'admin-porudzbina' => 'admin/model-admin-porudzbina.php',
    'admin-porudzbine' => 'admin/model-admin-porudzbine.php',
    'admin-poruke' => 'admin/model-admin-poruke.php',
    'admin-proizvod-dodaj' => 'admin/model-admin-proizvod-dodaj.php',
    'admin-proizvod-izmeni' => 'admin/model-admin-proizvod-izmeni.php',
    'admin-proizvod-obrisi' => 'admin/model-admin-proizvod-obrisi.php',
    'admin-proizvod-vrati' => 'admin/model-admin-proizvod-vrati.php',
    'admin-proizvodi' => 'admin/model-admin-proizvodi.php',
    'home' => 'katalog/model-home.php',
    'pretraga' => 'katalog/model-pretraga.php',
    'proizvod' => 'katalog/model-proizvod.php',
    'proizvodi' => 'katalog/model-proizvodi.php',
    'login' => 'nalog/model-login.php',
    'logout' => 'nalog/model-logout.php',
    'profil' => 'nalog/model-profil.php',
    'register' => 'nalog/model-register.php',
    'korpa' => 'korpa/model-korpa.php',
    'korpa-dodaj' => 'korpa/model-korpa-dodaj.php',
    'korpa-izmeni' => 'korpa/model-korpa-izmeni.php',
    'porucivanje' => 'korpa/model-porucivanje.php',
    'moje-porudzbine' => 'porudzbine/model-moje-porudzbine.php',
    'pracenje-porudzbine' => 'porudzbine/model-pracenje-porudzbine.php',
    'omiljeno' => 'omiljeno/model-omiljeno.php',
    'omiljeno-izmeni' => 'omiljeno/model-omiljeno-izmeni.php',
    'cesta-pitanja' => 'info/model-cesta-pitanja.php',
    'dostava-i-povrat' => 'info/model-dostava-i-povrat.php',
    'kontakt' => 'info/model-kontakt.php',
    'uslovi-koriscenja' => 'info/model-uslovi-koriscenja.php',
    'error-404' => 'greske/model-error-404.php',
];

$modul = $_GET['modul'] ?? 'home';
$model = is_string($modul) ? ($modeli[$modul] ?? null) : null;
include(DIR_MODEL . ($model ?? $modeli['error-404']));

mysqli_close($_db);//zatvranje baze 

include(DIR_VIEW . 'layout/page-header.php');
include(DIR_VIEW . 'layout/page-nav.php');
include(DIR_VIEW . 'layout/page-body.php');

if ($_output['template_name'] !== null) {
    include($_output['template_name']);
}

include(DIR_VIEW . 'layout/page-footer.php');

exit;