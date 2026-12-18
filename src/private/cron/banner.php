<?php
// Keeps the TeamSpeak host banner current. The TeamSpeak client keeps the banner image cached
// and ignores the reload interval, but it reloads it when the banner URL changes. So when the
// number of people online changes, the URL gets a new "?n=" and the cached image is dropped.
// Run every minute from cron.
if (PHP_SAPI !== 'cli') exit;

define('DISABLE_CSRF_CHECK', true);
$_SERVER['REQUEST_METHOD'] = 'GET';

require_once __DIR__ . '/../php/load.php';

use Wruczek\TSWebsite\Utils\TeamSpeakUtils;

try {
    if (!TeamSpeakUtils::i()->checkTSConnection()) exit(1);
    $server = TeamSpeakUtils::i()->getTSNodeServer();
    $info = $server->getInfo();
    $url = (string) $info["virtualserver_hostbanner_gfx_url"];
    // only touch a banner which points to our own generator
    if (strpos($url, "/teamspeak-banner/") === false) exit;

    $online = max(0, (int) (string) $info["virtualserver_clientsonline"]
        - (int) (string) $info["virtualserver_queryclientsonline"]);

    $base = explode("?", $url, 2)[0];
    $new = $base . "?n=" . $online;
    if ($new === $url) exit;

    @unlink(__DIR__ . '/../cache/teamspeak-banner.png');
    $server->modify(["virtualserver_hostbanner_gfx_url" => $new]);
    echo date('c') . " banner -> $online online\n";
} catch (\Throwable $e) {
    fwrite(STDERR, date('c') . " banner: " . $e->getMessage() . "\n");
    exit(1);
}
