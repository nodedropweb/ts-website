<?php

use Wruczek\TSWebsite\ChannelDetails;

require_once __DIR__ . "/../private/php/load.php";

$html = ChannelDetails::render((int) ($_GET["cid"] ?? 0));

if ($html === null) {
    http_response_code(404);
    exit;
}

header("Content-Type: text/html; charset=utf-8");
echo $html !== "" ? $html : '<p class="mb-0">' . __get("VIEWER_CHANNEL_NO_INFO") . '</p>';
