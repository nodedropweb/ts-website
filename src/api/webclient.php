<?php

use Wruczek\TSWebsite\Auth;
use Wruczek\TSWebsite\Utils\ApiUtils;
use Wruczek\TSWebsite\WebClient;

// Channel list, own channel and who is showing video. js/webclient.js asks every few seconds.
// POST with "cid" first moves the person to this channel. The CSRF token is checked in load.php.
require_once __DIR__ . "/../private/php/load.php";

header("Cache-Control: no-store");

ApiUtils::checkAuth();

if (!WebClient::mayUse(Auth::getCldbid())) {
    ApiUtils::jsonError("You may not use the web client", "FORBIDDEN", 403);
    exit;
}

$isMove = $_SERVER["REQUEST_METHOD"] === "POST";

// everybody in both channels hears a change, so at most 10 within 30 seconds
if ($isMove) {
    $recent = array_filter($_SESSION["webclient_moves"] ?? [], static fn(int $time) => $time > time() - 30);

    if (count($recent) >= 10) {
        ApiUtils::jsonError("Too many channel changes", "TOO_FAST", 429);
        exit;
    }

    $_SESSION["webclient_moves"] = [...$recent, time()];
}

session_write_close(); // other requests of the same person do not have to wait

if ($isMove) {
    $error = WebClient::move(Auth::getCldbid(), (int) ($_POST["cid"] ?? 0));

    if ($error !== null) {
        ApiUtils::jsonError("The channel cannot be changed", $error, 409);
        exit;
    }
}

$state = $isMove ? WebClient::getState(Auth::getCldbid(), 0) : WebClient::getState(Auth::getCldbid());

if ($state === null) {
    ApiUtils::jsonError("TeamSpeak does not answer", "NO_DATA", 503);
    exit;
}

ApiUtils::jsonSuccess($state);
