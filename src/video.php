<?php

use Wruczek\TSWebsite\Auth;
use Wruczek\TSWebsite\Utils\TemplateUtils;
use Wruczek\TSWebsite\VideoRoom;

require_once __DIR__ . "/private/php/load.php";

TemplateUtils::i()->renderTemplate("video", [
    "configured" => VideoRoom::isConfigured(),
    "loggedIn"   => Auth::isLoggedIn(),
    "mayJoin"    => VideoRoom::mayJoin(Auth::getCldbid()),
    "videoConfig" => VideoRoom::getPageConfig(),
]);
