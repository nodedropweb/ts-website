<?php

use Wruczek\TSWebsite\Auth;
use Wruczek\TSWebsite\Config;
use Wruczek\TSWebsite\Utils\TemplateUtils;
use Wruczek\TSWebsite\VideoRoom;
use Wruczek\TSWebsite\ViewerRenderer;
use Wruczek\TSWebsite\WebClient;

require_once __DIR__ . "/private/php/load.php";

$hasVideo = VideoRoom::isConfigured();
$mayUseVideo = $hasVideo && WebClient::mayUse(Auth::getCldbid());
$html = null;
$state = null;

if ($mayUseVideo) {
    // with the own channel and the video of the others, js/webclient.js keeps it up to date
    $state = WebClient::getState(Auth::getCldbid());
    $html = $state["html"] ?? null;
} else {
    $viewerRenderer = new ViewerRenderer("img/ts-icons", Config::get("viewer_hidden_channel_ids"), WebClient::getVideoCounts());

    if ($viewerRenderer->checkRequiredData()) {
        $html = $viewerRenderer->renderViewer();
    }
}

TemplateUtils::i()->renderTemplate("viewer", [
    "html" => $html,
    "hasVideo" => $hasVideo,
    "loggedIn" => Auth::isLoggedIn(),
    "mayUseVideo" => $mayUseVideo,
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
