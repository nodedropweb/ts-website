<?php

use Wruczek\TSWebsite\Auth;
use Wruczek\TSWebsite\I18n;
use Wruczek\TSWebsite\Push;

// the CSRF token of every POST is checked in load.php
require_once __DIR__ . "/../private/php/load.php";

header("Content-Type: application/json");
header("Cache-Control: no-store");

if ($_SERVER["REQUEST_METHOD"] !== "POST" || !Auth::isLoggedIn()) {
    http_response_code(403);
    echo json_encode(["success" => false]);
    exit;
}

$push = Push::i();
$cldbid = Auth::getCldbid();
$endpoint = (string) ($_POST["endpoint"] ?? "");
$success = false;

switch ($_POST["action"] ?? "") {
    // what the browser says, see js/push.js
    case "report":
        Push::log("browser: " . (string) ($_POST["text"] ?? "") . " | " . ($_SERVER["HTTP_USER_AGENT"] ?? ""));
        $success = true;
        break;
    case "subscribe":
        $success = $push->subscribe($cldbid, $endpoint, (string) ($_POST["p256dh"] ?? ""), (string) ($_POST["auth"] ?? ""), I18n::getLocale());
        break;
    case "unsubscribe":
        $push->unsubscribe($cldbid, $endpoint);
        $success = true;
        break;
    case "test":
        // not more than one every ten seconds
        if (time() - ($_SESSION["pushTest"] ?? 0) >= 10) {
            $_SESSION["pushTest"] = time();
            $success = $push->sendTest($cldbid) > 0;
        }
        break;
}

echo json_encode(["success" => $success]);
