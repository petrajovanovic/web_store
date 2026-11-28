<?php

// We only change the password of the order from the session; the other profile data remains the same.
// Passwords are not tripped: spaces can be part of the actual password.
function account_change_password($db, $userId, $current, $password, $confirmation)
{
    $errors = [];
    if ($current === '') {
        $errors[] = 'Enter your current password.';
    }
    // Pratimo ista pravila kao pri registraciji: najmanje 8 znakova,
    // not more than 72 bytes due to the encryption of the algorithm and no null character.
    if ($password === '' || $confirmation === '') {
        $errors[] = 'Enter a new password in both fields.';
    } elseif ($password !== $confirmation) {
        $errors[] = 'New passwords don\'t match.';
    } elseif (mb_strlen($password, 'UTF-8') < 8) {
        $errors[] = 'The new password must have at least 8 characters.';
    } elseif (strlen($password) > 72 || str_contains($password, "\0")) {
        $errors[] = 'Enter a different password. It is too long or contains an invalid character.';
    }
    if ($errors) {
        return $errors;
    }

    $users = common_fetch_all($db, 'SELECT `password` FROM `user` WHERE `id` = ?', 'i', [$userId]);
    if (!$users || !password_verify($current, $users[0]['password'])) {
        return ['Your current password is incorrect.'];
    }
    // Only new hash is stored in the base, never entered password as plain text.
    $hash = password_hash($password, PASSWORD_DEFAULT);
    // The condition for the old hash protects from rewriting the simultaneous change in the second card.
    $changed = common_execute($db,
        'UPDATE `user` SET `password` = ? WHERE `id` = ? AND BINARY `password` = ?',
        'sis', [$hash, $userId, $users[0]['password']]);
    return $changed === 1 ? [] : ['The password has been changed in the meantime. Try again with the current password.'];
}
