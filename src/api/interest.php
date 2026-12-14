<?php

use Wruczek\TSWebsite\Auth;
use Wruczek\TSWebsite\GameStore;
use Wruczek\TSWebsite\Interest;
use Wruczek\TSWebsite\Push;

// the CSRF token of every POST is checked in load.php
require_once __DIR__ . "/../private/php/load.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit;
}

$games = array_column(GameStore::i()->getVisible(), null, "slug");
$slug = (string) ($_POST["game"] ?? "");

if (!isset($games[$slug])) {
    http_response_code(404);
    exit;
}

header("Location: ../spiele/$slug", true, 303);

if (Auth::isLoggedIn()) {
    $gameId = (int) $games[$slug]["gameid"];
    Interest::i()->toggle($gameId, Auth::getCldbid(), (string) Auth::getNickname());

    // answer the browser first, sending notifications may take a moment
    session_write_close();
    if (function_exists("fastcgi_finish_request")) fastcgi_finish_request();
    Push::i()->checkInterest($gameId);
}
