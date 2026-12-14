<?php

use Wruczek\TSWebsite\Auth;
use Wruczek\TSWebsite\GameStore;
use Wruczek\TSWebsite\Push;
use Wruczek\TSWebsite\Utils\TemplateUtils;
use Wruczek\TSWebsite\WebPush;

require_once __DIR__ . "/private/php/load.php";

$loggedIn = Auth::isLoggedIn();

// the CSRF token of every POST is checked in load.php
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if ($loggedIn) {
        Push::i()->setGames(Auth::getCldbid(), (array) ($_POST["game"] ?? []));
    }

    header("Location: benachrichtigungen?saved=1", true, 303);
    exit;
}

TemplateUtils::i()->renderTemplate("push", [
    "loggedIn"  => $loggedIn,
    "games"     => GameStore::i()->getVisible(),
    "chosen"    => $loggedIn ? Push::i()->getGames(Auth::getCldbid()) : [],
    "publicKey" => $loggedIn ? WebPush::publicKey() : "",
    "saved"     => isset($_GET["saved"]),
]);
