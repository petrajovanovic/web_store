<?php

// direktno otvaranje adrese ne pokrece odjavu.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    common_redirect(FILE_INDEX . '?modul=home');
}

// We're comparing the flow from the shape to the flow from the session.
$submittedToken = $_POST['logout_token'] ?? '';
$sessionToken = $_SESSION['logout_token'] ?? '';

if (!is_string($submittedToken) || $sessionToken === ''
    || !hash_equals($sessionToken, $submittedToken)) {
    http_response_code(403);
    exit('Invalid sign-out request.');
}

// We're removing the application data and changing the session identifier.
unset($_SESSION['user_id'], $_SESSION['user_role'], $_SESSION['logout_token']);
session_regenerate_id(true);

common_redirect(FILE_INDEX . '?modul=home');
?>