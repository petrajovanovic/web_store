<?php


if ($_SERVER['REQUEST_METHOD'] === 'POST') {//user sent data
//Reading the name and surname and removing spaces
    $firstName = trim((string) filter_input(INPUT_POST, 'first_name'));
    $lastName = trim((string) filter_input(INPUT_POST, 'last_name'));
    //Email reading and format checking, if format is not a good $email will not be a string
    $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    //Read both passwords, if any field is not sent an empty string
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';

    //We add any error to the app_errors
    if ($firstName === '' || mb_strlen($firstName, 'UTF-8') > 30) {// mb_strlen() counts the letters as h as one character.
        $_output['app_errors'][] = 'Enter your first name with up to 30 characters.';
    }

    if ($lastName === '' || mb_strlen($lastName, 'UTF-8') > 50) {
        $_output['app_errors'][] = 'Enter your last name up to 50 characters.';
    }

    if (!is_string($email) || strlen($email) > 255) {
        $_output['app_errors'][] = 'Please enter a valid email.';
    }
    //Check whether both fields are filled in and whether they match
    if (!is_string($password) || !is_string($passwordConfirm)
        || $password === '' || $passwordConfirm === '') {
        $_output['app_errors'][] = 'Enter your password in both fields.';
    } elseif ($password !== $passwordConfirm) {
        $_output['app_errors'][] = 'Passwords don\'t match.';
    } elseif (mb_strlen($password, 'UTF-8') < 8) {
        $_output['app_errors'][] = 'The password must have at least 8 characters.';
    } elseif (strlen($password) > 72 || str_contains($password, "\0")) {
        $_output['app_errors'][] = 'Enter a different password. It is too long or contains an invalid character.';
    }

    //Only result in a check if no error has been added
    if (empty($_output['app_errors'])) {
        //hash passwords are stored in the database
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        try {
            // $_db connection opened in index.php.
            // Signs are places for values that we transmit separately from SQL.
            // Baza sama popunjava ulogu i datum registracije.
            $stmt = mysqli_prepare(
                $_db,
                'INSERT INTO `user` (`first_name`, `last_name`, `email`, `password`)
                 VALUES (?, ?, ?, ?)'
            );
            // Every letter with a sign means one of the four values is a string.
            mysqli_stmt_bind_param($stmt, 'ssss', $firstName, $lastName, $email, $passwordHash);
            // Izvrsavanje upisa i zatvranje pripremljenog upita
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            // If the order is entered, we redirect the user to login
            common_redirect(FILE_INDEX . '?modul=login');
        } catch (mysqli_sql_exception $error) {
            // Code 1062 means the UNIQUE limit has been breached.
            // In this query, it means that the email is already busy.
            if ($error->getCode() === 1062) {
                $_output['app_errors'][] = 'An account with that email already exists.';
            } else {
                // For other errors the form displays a general message to the user
                $_output['app_errors'][] = 'Registration failed. Please try again.';
            }
        }
    }
}



$_output['page_title'] = 'Sign up';
$_output['template_name'] = DIR_VIEW . 'nalog/view-register.php';


?>