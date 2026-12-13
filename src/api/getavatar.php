<?php

use Wruczek\TSWebsite\ClientAvatar;

require_once __DIR__ . "/../private/php/load.php";

$file = ClientAvatar::file((int) ($_GET["cldbid"] ?? 0));

if ($file === null) {
    http_response_code(404);
    exit;
}

// the address changes with the picture, so browsers may keep it
header("Content-Type: image/jpeg");
header("Content-Length: " . filesize($file));
header("Cache-Control: private, max-age=86400");
header_remove("Pragma");
header_remove("Expires");
readfile($file);
