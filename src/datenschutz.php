<?php

use Wruczek\TSWebsite\Utils\TemplateUtils;

require_once __DIR__ . "/private/php/load.php";

// the own text is kept in private/sql/datenschutz.html, until then a template is shown
$file = __DIR__ . "/private/sql/datenschutz.html";
if (!is_file($file)) $file = __DIR__ . "/private/sql/datenschutz.example.html";

TemplateUtils::i()->renderTemplate("simple-page", [
    "pagetitle"    => "Datenschutzerklärung",
    "pageclass"    => "page-imprint",
    "panelcontent" => file_get_contents($file),
]);
