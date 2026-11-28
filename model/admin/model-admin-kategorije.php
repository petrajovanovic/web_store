<?php
// Admin - kategorije i boje (?modul=admin-kategorije).
// To su filteri u prodavnici (stranica "Sva odeća"): sve sto admin doda ili obrise ovde,
// odmah se vidi svim posetiocima sajta, jer prodavnica kategorije i boje cita iz baze.
//
// Ista stranica prima i forme (POST) - polje "akcija" kaze sta se radi:
//   dodaj-kategoriju, obrisi-kategoriju, dodaj-boju, obrisi-boju
//
// Pravilo za brisanje: kategorija ili boja koju koristi bar jedan proizvod (i sakriven) se NE brise,
// jer bi proizvod ostao bez kategorije/boje (to ne dozvoljava ni strani kljuc u bazi).

// Zastita: dalje prolazi samo admin.
if (!common_require_admin($_db, $_output)) {
    return;
}

require_once(DIR_CORE . 'functions_admin.php');

$_output['page_title'] = 'Categories and colors - Admin';
$_output['template_name'] = DIR_VIEW . 'admin/view-admin-kategorije.php';
$_output['admin_page'] = 'kategorije';

$pageUrl = FILE_INDEX . '?modul=admin-kategorije';
$nameMaxLength = 20; // kolone category.name i color.color su VARCHAR(20)

// Kategorije na koje vode linkovi u glavnom meniju, na pocetnoj strani i u footeru
// (page-nav.php, view-home.php, page-footer.php). Njih ne dozvoljavamo da se obrisu, jer bi ti linkovi prestali da rade.
$menuCategorySlugs = ['skirts-and-dresses', 'shirts-and-blouses', 'trousers', 'accessories'];
$_output['menu_category_slugs'] = $menuCategorySlugs;

// token za forme (isti kao na ostalim admin stranicama)
$_SESSION['admin_token'] ??= bin2hex(random_bytes(32));

// prazne forme i greske (popunjavaju se samo ako dodavanje ne prodje proveru)
$_output['category_form'] = ['name' => ''];
$_output['category_error'] = '';
$_output['color_form'] = ['name' => '', 'hex' => '#c8a27a'];
$_output['color_error'] = '';
$_output['categories'] = [];
$_output['colors'] = [];


// Sredjuje naziv: brise razmake sa krajeva i visestruke razmake pretvara u jedan.
function admin_clean_name($text)
{
    return preg_replace('/\s+/u', ' ', trim($text));
}

// Proverava naziv kategorije ili boje. Vraca tekst greske ili '' ako je sve u redu.
// $existingSlugs - slug-ovi postojecih naziva (npr. "kosulje-i-bluze"), da isti naziv ne postoji dva puta,
// ni kad se razlikuje samo po velikim slovima ili kvacicama (Bež = bez).
function admin_check_filter_name($name, $maxLength, $existingSlugs, $what)
{
    $length = mb_strlen($name, 'UTF-8');

    if ($length < 2 || $length > $maxLength) {
        return "Naziv mora imati od 2 do {$maxLength} znakova.";
    }

    // \p{L} = bilo koje slovo (i č, ć, š, ž, đ); dozvoljeni su jos razmak i crtica
    if (!preg_match('/^\p{L}[\p{L} \-]*$/u', $name)) {
        return 'Naziv može da sadrži samo slova, razmak i crticu.';
    }

    if (in_array(common_slug($name), $existingSlugs, true)) {
        return ucfirst($what) . ' sa ovim nazivom već postoji.';
    }

    return '';
}


// ============ 1. FORME (POST) ============
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // token - zahtev mora da stize iz nase forme
    if (!admin_check_token()) {
        $_SESSION['admin_flash'] = admin_flash_error('Zahtev nije važeći. Osvežite stranicu i pokušajte ponovo.');
        common_redirect($pageUrl);
    }

    $action = common_post_text('akcija');

    try {
        // ---- DODAVANJE KATEGORIJE ----
        if ($action === 'dodaj-kategoriju') {
            $name = admin_clean_name(common_post_text('name'));
            // prvo slovo veliko, kao kod postojecih kategorija ("Suknje i haljine")
            $name = mb_strtoupper(mb_substr($name, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($name, 1, null, 'UTF-8');

            $existing = common_fetch_all($_db, 'SELECT `name` FROM `category`');
            $error = admin_check_filter_name($name, $nameMaxLength, array_map(fn($row) => common_slug($row['name']), $existing), 'kategorija');

            if ($error === '') {
                common_execute($_db, 'INSERT INTO `category` (`name`) VALUES (?)', 's', [$name]);
                $_SESSION['admin_flash'] = [
                    'title' => 'Kategorija je dodata',
                    'text' => '„' . $name . '“ se već vidi u filteru prodavnice i može da se izabere kod dodavanja proizvoda.',
                ];
                common_redirect($pageUrl);
            }

            // greska - ostajemo na stranici, sa unetim tekstom u polju
            $_output['category_form']['name'] = $name;
            $_output['category_error'] = $error;
        }

        // ---- DODAVANJE BOJE ----
        elseif ($action === 'dodaj-boju') {
            // boje se cuvaju malim slovima, kao postojece ("bež", "svetloplava")
            $name = mb_strtolower(admin_clean_name(common_post_text('name')), 'UTF-8');
            $hex = strtolower(common_post_text('hex'));

            $existing = common_fetch_all($_db, 'SELECT `color` FROM `color`');
            $error = admin_check_filter_name($name, $nameMaxLength, array_map(fn($row) => common_slug($row['color']), $existing), 'boja');

            // kod boje iz <input type="color"> je uvek oblika #rrggbb
            if ($error === '' && !preg_match('/^#[0-9a-f]{6}$/', $hex)) {
                $error = 'Izaberite boju kružića.';
            }

            if ($error === '') {
                common_execute($_db, 'INSERT INTO `color` (`color`, `hex`) VALUES (?, ?)', 'ss', [$name, $hex]);
                $_SESSION['admin_flash'] = [
                    'title' => 'Boja je dodata',
                    'text' => '„' . mb_convert_case($name, MB_CASE_TITLE, 'UTF-8') . '“ može da se izabere kod proizvoda. U filteru prodavnice se pojavljuje čim je dobije bar jedan proizvod.',
                ];
                common_redirect($pageUrl);
            }

            $_output['color_form'] = ['name' => $name, 'hex' => preg_match('/^#[0-9a-f]{6}$/', $hex) ? $hex : '#c8a27a'];
            $_output['color_error'] = $error;
        }

        // ---- BRISANJE KATEGORIJE ILI BOJE ----
        elseif ($action === 'obrisi-kategoriju' || $action === 'obrisi-boju') {
            $isCategory = $action === 'obrisi-kategoriju';
            // nazivi tabela i kolona su napisani ovde, ne dolaze iz forme
            $table = $isCategory ? '`category`' : '`color`';
            $nameColumn = $isCategory ? '`name`' : '`color`';
            $itemColumn = $isCategory ? '`category_id`' : '`color_id`';
            $what = $isCategory ? 'Kategorija' : 'Boja';

            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (!is_int($id)) {
                $_SESSION['admin_flash'] = admin_flash_error('Neispravan zahtev.');
                common_redirect($pageUrl);
            }

            mysqli_begin_transaction($_db);

            // FOR UPDATE zakljucava red dok ne zavrsimo, da ga niko ne promeni u medjuvremenu
            $rows = common_fetch_all($_db, "SELECT {$nameColumn} AS `name` FROM {$table} WHERE `id` = ? FOR UPDATE", 'i', [$id]);
            if (empty($rows)) {
                mysqli_rollback($_db);
                $_SESSION['admin_flash'] = admin_flash_error($what . ' ne postoji ili je već obrisana.');
                common_redirect($pageUrl);
            }
            // boje su u bazi malim slovima - u porukama ih pisemo velikim pocetnim slovom ("Maslinasta")
            $name = $isCategory ? $rows[0]['name'] : mb_convert_case($rows[0]['name'], MB_CASE_TITLE, 'UTF-8');

            // kategorija iz glavnog menija sajta se ne brise
            if ($isCategory && in_array(common_slug($name), $menuCategorySlugs, true)) {
                mysqli_rollback($_db);
                $_SESSION['admin_flash'] = admin_flash_error('„' . $name . '“ je u glavnom meniju sajta, pa ne može da se obriše.');
                common_redirect($pageUrl);
            }

            // koliko proizvoda (i sakrivenih) je koristi
            $itemCount = (int) common_fetch_all($_db, "SELECT COUNT(*) AS `total` FROM `item` WHERE {$itemColumn} = ?", 'i', [$id])[0]['total'];
            if ($itemCount > 0) {
                mysqli_rollback($_db);
                $_SESSION['admin_flash'] = admin_flash_error(
                    '„' . $name . '“ ima proizvoda (' . $itemCount . '), pa ne može da se obriše. '
                    . 'Prvo te proizvode prebacite u drugu ' . ($isCategory ? 'kategoriju' : 'boju') . ' ili ih obrišite.'
                );
                common_redirect($pageUrl);
            }

            common_execute($_db, "DELETE FROM {$table} WHERE `id` = ?", 'i', [$id]);
            mysqli_commit($_db);

            $_SESSION['admin_flash'] = [
                'title' => $what . ' je obrisana',
                'text' => '„' . $name . '“ je uklonjena iz baze i više se ne prikazuje u prodavnici.',
            ];
            common_redirect($pageUrl);
        }

        // nepoznata akcija - samo se vracamo na stranicu
        else {
            common_redirect($pageUrl);
        }
    } catch (mysqli_sql_exception $error) {
        // ponistavamo zapocetu transakciju (ako je nema, ovo ne radi nista)
        mysqli_rollback($_db);

        // 1062 = isti naziv je upravo dodat (npr. iz drugog taba) - UNIQUE kljuc u bazi
        $text = $error->getCode() === 1062
            ? 'Taj naziv već postoji.'
            : 'Promena trenutno ne može da se sačuva. Pokušajte ponovo.';
        $_SESSION['admin_flash'] = admin_flash_error($text);
        common_redirect($pageUrl);
    }
}


// ============ 2. PRIKAZ ============
try {
    // kategorije: ukupno proizvoda (i sakrivenih) i koliko ih se vidi u prodavnici
    $_output['categories'] = common_fetch_all(
        $_db,
        'SELECT c.`id`, c.`name`,
                COUNT(i.`id`) AS `item_count`,
                COALESCE(SUM(i.`is_active` = 1), 0) AS `active_count`
         FROM `category` c
         LEFT JOIN `item` i ON i.`category_id` = c.`id`
         GROUP BY c.`id`, c.`name`
         ORDER BY c.`name`'
    );

    $_output['colors'] = common_fetch_all(
        $_db,
        'SELECT co.`id`, co.`color` AS `name`, co.`hex`,
                COUNT(i.`id`) AS `item_count`,
                COALESCE(SUM(i.`is_active` = 1), 0) AS `active_count`
         FROM `color` co
         LEFT JOIN `item` i ON i.`color_id` = co.`id`
         GROUP BY co.`id`, co.`color`, co.`hex`
         ORDER BY co.`color`'
    );
} catch (mysqli_sql_exception $error) {
    $_output['app_errors'][] = 'Kategorije i boje trenutno nije moguće prikazati.';
}

// poruka posle dodavanja ili brisanja (prozor preko stranice)
$_output['flash'] = admin_take_flash();