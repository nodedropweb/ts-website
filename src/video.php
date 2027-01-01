<?php

use Wruczek\TSWebsite\Auth;
use Wruczek\TSWebsite\Utils\TemplateUtils;
use Wruczek\TSWebsite\VideoRoom;
use Wruczek\TSWebsite\WebClient;

require_once __DIR__ . "/private/php/load.php";

TemplateUtils::i()->renderTemplate("video", [
    "configured" => VideoRoom::isConfigured(),
    "loggedIn"   => Auth::isLoggedIn(),
    "mayJoin"    => VideoRoom::mayJoin(Auth::getCldbid()),
    "webClient"  => WebClient::mayUse(Auth::getCldbid()),
    "videoConfig" => VideoRoom::getPageConfig(),
]);
