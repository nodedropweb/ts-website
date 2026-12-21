<?php

use Wruczek\TSWebsite\CacheManager;
use Wruczek\TSWebsite\GameStore;

// Who is on the TeamSpeak server right now and in which game. Names are public anyway: the viewer shows them.
require_once __DIR__ . "/../private/php/load.php";

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

$clients = CacheManager::i()->getClientList();
$channels = CacheManager::i()->getChannelList();

if ($clients === null || $channels === null) {
    echo json_encode(["success" => false]);
    exit;
}

$games = GameStore::i()->getVisible();
$bySlug = array_column($games, null, "slug");
$matches = GameStore::i()->matchGames($games, $clients, $channels);

$rows = [];
$others = [];
foreach ($matches as $key => $slugs) {
    $name = (string) $clients[$key]["client_nickname"];
    if (!$slugs) {
        $others[] = $name;
        continue;
    }
    foreach ($slugs as $slug) {
        $rows[$slug][] = $name;
    }
}

$list = [];
foreach ($rows as $slug => $names) {
    $game = $bySlug[$slug];
    $list[] = [
        "slug" => $slug,
        "title" => $game["title"],
        "cover" => $game["cover"],
        "icon" => $game["icon"],
        "accent" => $game["accent"],
        "names" => $names,
    ];
}
usort($list, static fn(array $a, array $b) => count($b["names"]) <=> count($a["names"]) ?: strcmp($a["title"], $b["title"]));

echo json_encode(["success" => true, "games" => $list, "others" => $others], JSON_UNESCAPED_UNICODE);
