<?php

use Wruczek\TSWebsite\GameStore;
use Wruczek\TSWebsite\Utils\TemplateUtils;
use Wruczek\TSWebsite\Utils\Utils;

require_once __DIR__ . "/private/php/load.php";

// Every browser may choose its own start page: the overview (default for everybody) or the viewer.
// The choice is a cookie, so nothing changes for other visitors or for the installed app.
$startPages = ["home", "viewer"];
$startCookie = "tswebsite_start";
if (isset($_GET["start"]) && in_array($_GET["start"], $startPages, true)) {
    setcookie($startCookie, $_GET["start"], [
        "expires" => time() + 365 * 86400,
        "path" => "/",
        "secure" => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",
        "samesite" => "Lax",
    ]);
    $_COOKIE[$startCookie] = $_GET["start"];
}
if (($_GET["start"] ?? null) !== null || (($_COOKIE[$startCookie] ?? "home") === "viewer" && !isset($_GET["page"]))) {
    header("Cache-Control: private, no-store");
    header("Vary: Cookie");
    header("Location: " . (($_COOKIE[$startCookie] ?? "home") === "viewer" ? "viewer" : "./"));
    exit;
}

$newsStore = Utils::getNewsStore();

$perPage = 5; // news per page can be easily changed here, the rest of the code will adapt
$page = 1;    // starting page, if none provided

if (isset($_GET["page"])) {
    $page = (int) $_GET["page"];
}

$newsCount = $newsStore->getNewsCount();
$pageCount = (int) ceil($newsCount / $perPage);
$newsList = [];

// Fetch the news if we are on page 1 or higher
// pages 0 or lower are invalid. Otherwise newsList will be NULL
// and the template will show an invalid page message
if ($page >= 1) {
    try {
        $newsList = $newsStore->getNewsList($perPage, ($page - 1) * $perPage);
    } catch (\Exception $e) {
        $newsList = false;
    }
}

// artwork of a random game as the page background
$games = GameStore::i()->getVisible();
$heroes = array_values(array_filter(array_map([GameStore::i(), "getHeroImage"], $games)));

// the homepage shows only a few games: pick different ones on every visit,
// but always show the ones being played right now first
shuffle($games);
$nowPlaying = GameStore::i()->getNowPlaying($games);
usort($games, static fn(array $a, array $b) => ($nowPlaying[$b["slug"]] ?? 0) <=> ($nowPlaying[$a["slug"]] ?? 0));

TemplateUtils::i()->renderTemplate("index", [
    "backdrop" => $heroes ? $heroes[array_rand($heroes)] : null,
    "games" => $games,
    "nowPlaying" => $nowPlaying,
    "newsCount" => $newsCount,
    "pageCount" => $pageCount,
    "newsList" => $newsList,
    "currentPage" => $page,
]);
