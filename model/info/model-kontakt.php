<?php
// Stranica Kontakt: podaci o prodavnici i forma za poruku.
// Poslata poruka se cuva u tabeli contact_message (napravljena preko kontakt.sql).
 
$_output['page_title'] = 'Contact';
$_output['template_name'] = DIR_VIEW . 'info/view-kontakt.php';
 
// teme poruke: kljuc se cuva u bazi, a tekst se prikazuje u padajucem meniju
$subjects = [
    'porudzbina' => 'Pitanje o porudžbini',
    'proizvod'   => 'Pitanje o proizvodu',
    'povrat'     => 'Zamena ili povrat',
    'saradnja'   => 'Saradnja',
    'ostalo'     => 'Ostalo',
];
 
// teme poruka stavljamo u niz, da view moze da napravi padajuci meni
$_output['subjects'] = $subjects;

$_output['form'] = ['name' => '', 'email' => '', 'subject' => '', 'message' => ''];

// posle uspesnog slanja preusmeravamo na ?modul=kontakt&poslato=1 i prikazujemo zahvalnicu
$_output['sent'] = isset($_GET['poslato']);
 
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // filter_output = uzmi iz poslate forme polje koje se zove name
    $name = trim((string) filter_input(INPUT_POST, 'name'));
    $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    $subject = (string) filter_input(INPUT_POST, 'subject');
    $message = trim((string) filter_input(INPUT_POST, 'message'));
 
    // vracamo unete vrednosti u formu, da korisnik ne kuca sve ponovo ako ima greske
    $_output['form'] = [
        'name' => $name,
        'email' => (string) filter_input(INPUT_POST, 'email'),
        'subject' => $subject,
        'message' => $message,
    ];
    // mb_len = koliko znakoiva ima text, mb da se ch, sh broje kao 1 
    if (mb_strlen($name, 'UTF-8') < 2 || mb_strlen($name, 'UTF-8') > 60) {
        $_output['app_errors'][] = 'Unesite ime i prezime (od 2 do 60 znakova).';
    }
 
    if (!is_string($email) || strlen($email) > 255) {
        $_output['app_errors'][] = 'Unesite ispravnu email adresu.';
    }
 
    if (!isset($subjects[$subject])) {
        $_output['app_errors'][] = 'Izaberite temu poruke.';
    }
 
    if (mb_strlen($message, 'UTF-8') < 10 || mb_strlen($message, 'UTF-8') > 2000) {
        $_output['app_errors'][] = 'Poruka mora imati od 10 do 2000 znakova.';
    }
 
    if (empty($_output['app_errors'])) {
        // ako je korisnik prijavljen, pamtimo i njegov ID
        $userId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
 
        try {
            $stmt = mysqli_prepare(
                $_db,
                'INSERT INTO `contact_message` (`name`, `email`, `subject`, `message`, `user_id`)
                 VALUES (?, ?, ?, ?, ?)'
            );
            mysqli_stmt_bind_param($stmt, 'ssssi', $name, $email, $subject, $message, $userId);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
 
            // preusmeravanje sprecava da se poruka posalje dva puta ako korisnik osvezi stranicu
            common_redirect(FILE_INDEX . '?modul=kontakt&poslato=1');
        } catch (mysqli_sql_exception $error) {
            $_output['app_errors'][] = 'Poruka trenutno nije poslata. Pokušajte ponovo ili nam pišite na info@senoritafashion.rs.';
        }
    }
}