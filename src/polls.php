<?php

use Wruczek\TSWebsite\Auth;
use Wruczek\TSWebsite\Polls;
use Wruczek\TSWebsite\Utils\TemplateUtils;

require_once __DIR__ . "/private/php/load.php";

$polls = Polls::i();

// the CSRF token of every POST is checked in load.php
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $pollId = (int) ($_POST["poll"] ?? 0);

    if (Auth::isLoggedIn()) {
        $polls->vote($pollId, Auth::getCldbid(), (array) ($_POST["option"] ?? []));
    }

    header("Location: abstimmungen#poll-$pollId", true, 303);
    exit;
}

$loggedIn = Auth::isLoggedIn();

TemplateUtils::i()->renderTemplate("polls", [
    "polls"    => $polls->getAll($loggedIn ? Auth::getCldbid() : null),
    "loggedIn" => $loggedIn,
]);
