<?php

use Wruczek\TSWebsite\Config;
use Wruczek\TSWebsite\Utils\DatabaseUtils;
use Wruczek\TSWebsite\Utils\TemplateUtils;

require_once __DIR__ . "/private/php/load.php";

$db = DatabaseUtils::i()->getDb();
$qa = $db->select("faq", "*");

// only show the contact link if a real address is configured
$contactUrl = (string) Config::get('faq_contact_url', '');
if (!preg_match('~^(https?://[^\s"]+|mailto:[^\s"@]+@[^\s"@]+)$~', $contactUrl)) {
    $contactUrl = null;
}

// address for the "connect" button; the display setting may hold a name instead of an address
$tsAddress = (string) Config::get('query_displayip', '');
if (!preg_match('~^[a-z0-9.\-]+\.[a-z0-9\-]+(:\d+)?$~i', $tsAddress)) {
    $tsAddress = (string) parse_url((string) Config::get('baseurl', ''), PHP_URL_HOST);
}

$data = [
    "contactUrl" => $contactUrl,
    "tsAddress" => $tsAddress,
    "qa" => $qa
];

TemplateUtils::i()->renderTemplate("faq", $data);
