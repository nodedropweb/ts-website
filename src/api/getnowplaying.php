<?php

use Wruczek\TSWebsite\GameStore;

require_once __DIR__ . "/../private/php/load.php";

// only numbers per game, no names of the people in the channels
$nowPlaying = GameStore::i()->getNowPlaying(GameStore::i()->getVisible());

header("Content-Type: application/json");
header("Cache-Control: no-store");
echo json_encode(["success" => true, "data" => (object) $nowPlaying]);
