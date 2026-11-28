<?php

// in response send status code 404 - instead of 200 which is default
// http replies must be preceded by html, as the status code travels at the very beginning of the response
http_response_code(404);
$_output['page_title'] = 'Page not found';
$_output['template_name'] = DIR_VIEW . 'greske/view-error-404.php';
