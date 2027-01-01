<?php

use Wruczek\TSWebsite\Auth;
use Wruczek\TSWebsite\Utils\TemplateUtils;
use Wruczek\TSWebsite\VideoRoom;
use Wruczek\TSWebsite\WebClient;

require_once __DIR__ . "/private/php/load.php";

$mayUse = WebClient::mayUse(Auth::getCldbid());
$state = $mayUse ? WebClient::getState(Auth::getCldbid()) : null;

if (!$mayUse) {
    http_response_code(403);
}

TemplateUtils::i()->renderTemplate("webclient", [
    "configured" => VideoRoom::isConfigured(),
    "loggedIn"   => Auth::isLoggedIn(),
    "mayUse"     => $mayUse,
    "html"       => $state["html"] ?? null,
    "videoConfig" => ["room" => "channel"] + VideoRoom::getPageConfig(),
    "webclientConfig" => [
        "refreshSeconds" => WebClient::REFRESH_SECONDS,
        "state" => $state === null ? null : ["channel" => $state["channel"], "video" => $state["video"]],
        "text" => [
            "LOBBY" => __get("WEBCLIENT_LOBBY"),
            "NOBODY" => __get("WEBCLIENT_NOBODY"),
            "ONE" => __get("WEBCLIENT_ONE"),
            "SEVERAL" => __get("WEBCLIENT_SEVERAL"),
            "CAMERA" => __get("WEBCLIENT_CAMERA"),
            "SCREEN" => __get("WEBCLIENT_SCREEN"),
            "MOVED" => __get("WEBCLIENT_MOVED"),
            "MOVED_OFF" => __get("WEBCLIENT_MOVED_OFF"),
            "LEFT" => __get("WEBCLIENT_LEFT"),
            "MOVE_PASSWORD" => __get("WEBCLIENT_MOVE_PASSWORD"),
            "MOVE_FULL" => __get("WEBCLIENT_MOVE_FULL"),
            "MOVE_POWER" => __get("WEBCLIENT_MOVE_POWER"),
            "MOVE_TOO_FAST" => __get("WEBCLIENT_MOVE_TOO_FAST"),
            "MOVE_FAILED" => __get("WEBCLIENT_MOVE_FAILED"),
        ],
    ],
]);
