<?php


if ($_SERVER['REQUEST_METHOD'] === 'POST') {//korisnik je poslao podatke
//citanje imena i prezimena i u uklanjanje razmaka
    $firstName = trim((string) filter_input(INPUT_POST, 'first_name'));
    $lastName = trim((string) filter_input(INPUT_POST, 'last_name'));
    //citanje emaila i proveravanje formata, ako format nije dobar $email nece biti string
    $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    //citanje obe lozinke, ako neko polje nije poslato koristi se prazan string
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';

    //svaku gresku dodajemo u app_errors
    if ($firstName === '' || mb_strlen($firstName, 'UTF-8') > 30) {// mb_strlen() broji slova kao sto je č kao jedan znak.
        $_output['app_errors'][] = 'Unesite ime do 30 znakova.';
    }

    if ($lastName === '' || mb_strlen($lastName, 'UTF-8') > 50) {
        $_output['app_errors'][] = 'Unesite prezime do 50 znakova.';
    }

    if (!is_string($email) || strlen($email) > 255) {
        $_output['app_errors'][] = 'Unesite ispravan email.';
    }
    //Provera da li su oba polja popunjena i da li se poklapaju
    if (!is_string($password) || !is_string($passwordConfirm)
        || $password === '' || $passwordConfirm === '') {
        $_output['app_errors'][] = 'Unesite lozinku u oba polja.';
    } elseif ($password !== $passwordConfirm) {
        $_output['app_errors'][] = 'Lozinke se ne poklapaju.';
    } elseif (mb_strlen($password, 'UTF-8') < 8) {
        $_output['app_errors'][] = 'Lozinka mora imati najmanje 8 znakova.';
    } elseif (strlen($password) > 72 || str_contains($password, "\0")) {
        $_output['app_errors'][] = 'Unesite drugu lozinku. Ova je preduga ili sadrži nedozvoljen znak.';
    }

    //do upisa dolazi samo ako nijedna provera nije dodala gresku
    if (empty($_output['app_errors'])) {
        //u bazi se cuva hash lozinke
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        try {
            // $_db je veza otvorena u index.php.
            // Znakovi ? su mesta za vrednosti koje prosledjujemo odvojeno od SQL-a.
            // Baza sama popunjava ulogu i datum registracije.
            $stmt = mysqli_prepare(
                $_db,
                'INSERT INTO `user` (`first_name`, `last_name`, `email`, `password`)
                 VALUES (?, ?, ?, ?)'
            );
            // Svako slovo s znaci da je jedna od cetiri vrednosti string.
            mysqli_stmt_bind_param($stmt, 'ssss', $firstName, $lastName, $email, $passwordHash);
            // Izvrsavanje upisa i zatvranje pripremljenog upita
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            // Ako je nalog upisan, preusmeravamo korisnika na prijavu
            common_redirect(FILE_INDEX . '?modul=login');
        } catch (mysqli_sql_exception $error) {
            // Kod 1062 znaci da je prekrseno UNIQUE ograncenje.
            // U ovom upitu to znaci da je email vec zauzet.
            if ($error->getCode() === 1062) {
                $_output['app_errors'][] = 'Nalog sa tim emailom vec postoji.';
            } else {
                // Za ostale greške forma prikazuje opštu poruku korisniku
                $_output['app_errors'][] = 'Registracija trenutno nije uspela. Pokucajte ponovo.';
            }
        }
    }
}



$_output['page_title'] = 'Sign up';
$_output['template_name'] = DIR_VIEW . 'nalog/view-register.php';


?>