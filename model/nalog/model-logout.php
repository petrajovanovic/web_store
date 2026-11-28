<?php

// direktno otvaranje adrese ne pokrece odjavu.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    common_redirect(FILE_INDEX . '?modul=home');
}

// Uporedjujemo token iz forme sa tokenom iz sesije.
$submittedToken = $_POST['logout_token'] ?? '';
$sessionToken = $_SESSION['logout_token'] ?? '';

if (!is_string($submittedToken) || $sessionToken === ''
    || !hash_equals($sessionToken, $submittedToken)) {
    http_response_code(403);
    exit('Zahtev za odjavu nije vazeci.');
}

// Uklanjamo podatak o prijavi i menjamo identifikator sesije.
unset($_SESSION['user_id'], $_SESSION['user_role'], $_SESSION['logout_token']);
session_regenerate_id(true);

common_redirect(FILE_INDEX . '?modul=home');
?>