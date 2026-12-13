<?php

use Wruczek\TSWebsite\Utils\TemplateUtils;

require_once __DIR__ . "/private/php/load.php";

$data = [
    "pagetitle" => __get("RULES_TITLE"),
    "navActiveIndex" => 4,
    "subtitle" => __get("RULES_SUB"),
    "paneltitle" => '<i class="fas fa-book"></i>' . __get("RULES_PANEL_TITLE"),
    "panelcontent" => \Wruczek\TSWebsite\Config::get("rules_content", file_get_contents(__DIR__ . "/private/sql/default-rules.html"))
];

TemplateUtils::i()->renderTemplate("simple-page", $data);
