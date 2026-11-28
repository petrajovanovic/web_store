<?php

// Menjamo samo lozinku naloga iz sesije; ostali podaci profila ostaju isti.
// Lozinke se ne trimuju: razmak može biti deo stvarne lozinke.
function account_change_password($db, $userId, $current, $password, $confirmation)
{
    $errors = [];
    if ($current === '') {
        $errors[] = 'Unesite staru lozinku.';
    }
    // Pratimo ista pravila kao pri registraciji: najmanje 8 znakova,
    // najviše 72 bajta zbog bcrypt algoritma i bez nultog znaka.
    if ($password === '' || $confirmation === '') {
        $errors[] = 'Unesite novu lozinku u oba polja.';
    } elseif ($password !== $confirmation) {
        $errors[] = 'Nove lozinke se ne poklapaju.';
    } elseif (mb_strlen($password, 'UTF-8') < 8) {
        $errors[] = 'Nova lozinka mora imati najmanje 8 znakova.';
    } elseif (strlen($password) > 72 || str_contains($password, "\0")) {
        $errors[] = 'Unesite drugu lozinku. Ova je preduga ili sadrži nedozvoljen znak.';
    }
    if ($errors) {
        return $errors;
    }

    $users = common_fetch_all($db, 'SELECT `password` FROM `user` WHERE `id` = ?', 'i', [$userId]);
    if (!$users || !password_verify($current, $users[0]['password'])) {
        return ['Stara lozinka nije ispravna.'];
    }
    // U bazi se čuva samo novi hash, nikada uneta lozinka kao običan tekst.
    $hash = password_hash($password, PASSWORD_DEFAULT);
    // Uslov za stari hash štiti od prepisivanja istovremene promene u drugoj kartici.
    $changed = common_execute($db,
        'UPDATE `user` SET `password` = ? WHERE `id` = ? AND BINARY `password` = ?',
        'sis', [$hash, $userId, $users[0]['password']]);
    return $changed === 1 ? [] : ['Lozinka je u međuvremenu promenjena. Pokušajte ponovo sa trenutnom lozinkom.'];
}
