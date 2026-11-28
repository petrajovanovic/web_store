<?php

$_output['page_title'] = 'Sign in';
$_output['template_name'] = DIR_VIEW . 'nalog/view-login.php';
// obrada podataka samo kada je forma poslata.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    $password = $_POST['password'] ?? '';

    if (!is_string($email) || !is_string($password) || $password === '') {
        $_output['app_errors'][] = 'Unesite ispravne podatke.';
    } else {
        try {
            // trazi se ID korisnika, hes lozinke i uloga (admin/customer) po jedinstvenom emailu
            $stmt = mysqli_prepare(
                $_db,
                'SELECT `id`, `password`, `role` FROM `user` WHERE `email` = ?'
            );
            mysqli_stmt_bind_param($stmt, 's', $email);
            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);
            $user = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);

            
            if (!$user || !password_verify($password, $user['password'])) {
                $_output['app_errors'][] = 'Podaci nisu ispravni.';
            } else {
                // Posle uspesne prijave menja se ID sesije i pamti ID korisnika
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $user['id'];
                // pamtimo i ulogu, da bi sajt znao da li je korisnik admin
                $_SESSION['user_role'] = $user['role'];

                // admin posle prijave ide pravo u admin panel, a kupac na pocetnu
                common_redirect(FILE_INDEX . ($user['role'] === 'admin' ? '?modul=admin' : '?modul=home'));
            }
        } catch (mysqli_sql_exception $error) {
            $_output['app_errors'][] = 'Prijava trenutno nije uspela. Pokusajte ponovo.';
        }
    }
}
?>