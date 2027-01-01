<?php

use Wruczek\TSWebsite\Auth;
use Wruczek\TSWebsite\Utils\ApiUtils;
use Wruczek\TSWebsite\WebClient;

// Channel list, own channel and who is showing video. js/webclient.js asks every few seconds.
require_once __DIR__ . "/../private/php/load.php";

header("Cache-Control: no-store");

ApiUtils::checkAuth();

if (!WebClient::mayUse(Auth::getCldbid())) {
    ApiUtils::jsonError("You may not use the web client", "FORBIDDEN", 403);
    exit;
}

session_write_close(); // other requests of the same person do not have to wait
$state = WebClient::getState(Auth::getCldbid());

if ($state === null) {
    ApiUtils::jsonError("TeamSpeak does not answer", "NO_DATA", 503);
    exit;
}

ApiUtils::jsonSuccess($state);
