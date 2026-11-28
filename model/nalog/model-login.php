<?php

$_output['page_title'] = 'Sign in';
$_output['template_name'] = DIR_VIEW . 'nalog/view-login.php';
// data processing only when the form has been sent.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    $password = $_POST['password'] ?? '';

    if (!is_string($email) || !is_string($password) || $password === '') {
        $_output['app_errors'][] = 'Please enter correct information.';
    } else {
        try {
            // Looking for user ID, password hess and role (admin/customer) in a unique email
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
                $_output['app_errors'][] = 'The data is not valid.';
            } else {
                // After a successful login, the session ID changes and remembers the user ID
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $user['id'];
                // Remember the role, so the site knows if the user is admin
                $_SESSION['user_role'] = $user['role'];

                // admin after login goes straight to admin panel, and customer to start
                common_redirect(FILE_INDEX . ($user['role'] === 'admin' ? '?modul=admin' : '?modul=home'));
            }
        } catch (mysqli_sql_exception $error) {
            $_output['app_errors'][] = 'Login currently failed. Try again.';
        }
    }
}
?>