<?php

use Wruczek\TSWebsite\GameStore;
use Wruczek\TSWebsite\Utils\TemplateUtils;

require_once __DIR__ . "/private/php/load.php";

$games = GameStore::i()->getVisible();
$slug = $_GET["game"] ?? null;

$nowPlaying = GameStore::i()->getNowPlaying($games);

if ($slug === null) {
    TemplateUtils::i()->renderTemplate("games", ["games" => $games, "nowPlaying" => $nowPlaying]);
    exit;
}

$bySlug = array_column($games, null, "slug");

if (!is_string($slug) || !isset($bySlug[$slug])) {
    http_response_code(404);
    TemplateUtils::i()->renderErrorTemplate("404", __get("GAMES_TITLE"), __get("GAMES_NOT_FOUND"));
    exit;
}

$game = $bySlug[$slug];
unset($bySlug[$slug]);

TemplateUtils::i()->renderTemplate("game", [
    "game" => $game,
    "nowPlaying" => $nowPlaying,
    "games" => array_values($bySlug),
    "hero" => GameStore::i()->getHeroImage($game),
    "shareImage" => GameStore::i()->getShareImage($game),
    "screenshots" => GameStore::i()->getScreenshots($game["slug"]),
]);
