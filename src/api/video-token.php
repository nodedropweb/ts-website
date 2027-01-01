<?php

use Wruczek\TSWebsite\Auth;
use Wruczek\TSWebsite\Utils\ApiUtils;
use Wruczek\TSWebsite\VideoRoom;
use Wruczek\TSWebsite\WebClient;

// the CSRF token of every POST is checked in load.php
require_once __DIR__ . "/../private/php/load.php";

header("Cache-Control: no-store");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit;
}

ApiUtils::checkAuth();

if (!VideoRoom::mayJoin(Auth::getCldbid())) {
    ApiUtils::jsonError("You may not join the video rooms", "FORBIDDEN", 403);
    exit;
}

if (!VideoRoom::isConfigured()) {
    ApiUtils::jsonError("LiveKit is not configured", "NOT_CONFIGURED", 503);
    exit;
}

// the room of the channel the person is in right now. TeamSpeak decides that, not the browser.
$channel = WebClient::getChannelOf(Auth::getCldbid(), 0);

if ($channel === null) {
    ApiUtils::jsonError("You are not on the TeamSpeak server", "NOT_ON_TEAMSPEAK", 409);
    exit;
}

ApiUtils::jsonSuccess([
    "url" => VideoRoom::getUrl(),
    "token" => VideoRoom::createToken(Auth::getCldbid(), (string) Auth::getNickname(), VideoRoom::channelRoom($channel["id"])),
    "channel" => $channel,
]);
