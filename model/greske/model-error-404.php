<?php

// u odgovoru posalju statusni kod 404 - umesto 200 koji je podrazumevani
// http response mora pre html-a, jer statusni kod putuje na samom pocetku odgovora
http_response_code(404);
$_output['page_title'] = 'Page not found';
$_output['template_name'] = DIR_VIEW . 'greske/view-error-404.php';
