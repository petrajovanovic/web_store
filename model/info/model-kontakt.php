<?php
// Page Contact: information about store and form for message.
// Poslata poruka se cuva u tabeli contact_message (napravljena preko kontakt.sql).
 
$_output['page_title'] = 'Contact';
$_output['template_name'] = DIR_VIEW . 'info/view-kontakt.php';
 
// Message themes: the key is stored in the base and the text is displayed in a drop down menu
$subjects = [
    'porudzbina' => 'Order inquiry',
    'proizvod'   => 'Product inquiry',
    'povrat'     => 'Exchange or return',
    'saradnja'   => 'Saradnja',
    'ostalo'     => 'Ostalo',
];
 
// We're putting message themes in sequence, so the view can make them fall to me
$_output['subjects'] = $subjects;

$_output['form'] = ['name' => '', 'email' => '', 'subject' => '', 'message' => ''];

// After a successful transmission, we redirect to ?module=contact&send=1 and show thanks
$_output['sent'] = isset($_GET['poslato']);
 
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // filter_output = take from sent field form called name
    $name = trim((string) filter_input(INPUT_POST, 'name'));
    $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    $subject = (string) filter_input(INPUT_POST, 'subject');
    $message = trim((string) filter_input(INPUT_POST, 'message'));
 
    // we return entered values in form, that the user does not type everything again if there are errors
    $_output['form'] = [
        'name' => $name,
        'email' => (string) filter_input(INPUT_POST, 'email'),
        'subject' => $subject,
        'message' => $message,
    ];
    // mb_len = koliko znakoiva ima text, mb da se ch, sh broje kao 1 
    if (mb_strlen($name, 'UTF-8') < 2 || mb_strlen($name, 'UTF-8') > 60) {
        $_output['app_errors'][] = 'Enter the name and surname (2 to 60 characters).';
    }
 
    if (!is_string($email) || strlen($email) > 255) {
        $_output['app_errors'][] = 'Please enter a valid email address.';
    }
 
    if (!isset($subjects[$subject])) {
        $_output['app_errors'][] = 'Select the subject of the message.';
    }
 
    if (mb_strlen($message, 'UTF-8') < 10 || mb_strlen($message, 'UTF-8') > 2000) {
        $_output['app_errors'][] = 'The message must have 10 to 2000 characters.';
    }
 
    if (empty($_output['app_errors'])) {
        // If the user is logged in, we remember his ID too.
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
 
            // redirecting prevents the message from being sent twice if the user updates the page
            common_redirect(FILE_INDEX . '?modul=kontakt&poslato=1');
        } catch (mysqli_sql_exception $error) {
            $_output['app_errors'][] = 'The message has not been sent at the moment. Please try again or write to info@senoritafashion.rs.';
        }
    }
}