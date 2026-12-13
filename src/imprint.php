<?php

use Wruczek\TSWebsite\Utils\TemplateUtils;

require_once __DIR__ . "/private/php/load.php";

$data = [
    "pagetitle"    => __get("IMPRINT_TITLE"),
    "pageclass"    => "page-imprint",
    "paneltitle"   => '<i class="far fa-id-card"></i>' . htmlspecialchars(__get("IMPRINT_TITLE")),
    "panelcontent" => \Wruczek\TSWebsite\Config::get("imprint_content", ""),
];

TemplateUtils::i()->renderTemplate("simple-page", $data);
