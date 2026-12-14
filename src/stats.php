<?php

use Wruczek\TSWebsite\Auth;
use Wruczek\TSWebsite\Stats;
use Wruczek\TSWebsite\Utils\TemplateUtils;

require_once __DIR__ . "/private/php/load.php";

$stats = Stats::i();

// the CSRF token of every POST is checked in load.php
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (Auth::isLoggedIn()) {
        if (($_POST["action"] ?? "") === "join") {
            $stats->join(Auth::getCldbid(), (string) Auth::getNickname());
        } elseif (($_POST["action"] ?? "") === "leave") {
            $stats->leave(Auth::getCldbid());
        }
    }

    header("Location: statistik", true, 303);
    exit;
}

// names are shown to logged in people only
$loggedIn = Auth::isLoggedIn();

TemplateUtils::i()->renderTemplate("stats", [
    "since"    => $stats->since(),
    "timezone" => $stats->getTimezone(),
    "heatmap"  => $stats->getHeatmap(),
    "topGames" => $stats->getTopGames(),
    "loggedIn" => $loggedIn,
    "isMember" => $loggedIn && $stats->isMember(Auth::getCldbid()),
    "members"  => $loggedIn ? $stats->getMembers() : [],
]);
