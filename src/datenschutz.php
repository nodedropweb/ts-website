<?php

use Wruczek\TSWebsite\Utils\TemplateUtils;

require_once __DIR__ . "/private/php/load.php";

// the text is kept in private/sql/datenschutz.html
TemplateUtils::i()->renderTemplate("simple-page", [
    "pagetitle"    => "Datenschutzerklärung",
    "pageclass"    => "page-imprint",
    "panelcontent" => file_get_contents(__DIR__ . "/private/sql/datenschutz.html"),
]);
