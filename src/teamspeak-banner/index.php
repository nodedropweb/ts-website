<?php
/**
 * Host banner for the TeamSpeak server (virtualserver_hostbanner_gfx_url).
 * Every TeamSpeak client loads this image, so it is rendered at most once a minute
 * and served from the cache otherwise, without loading the website.
 */

const BANNER_WIDTH = 960;
const BANNER_HEIGHT = 240;
const BANNER_TTL = 60;

$cacheFile = __DIR__ . "/../private/cache/teamspeak-banner.png";

function sendBanner(string $png): void {
    header("Content-Type: image/png");
    header("Content-Length: " . strlen($png));
    header("Cache-Control: public, max-age=" . BANNER_TTL);
    header_remove("Set-Cookie");
    header_remove("Pragma");
    header_remove("Expires");
    echo $png;
}

clearstatcache();
if (is_file($cacheFile) && filemtime($cacheFile) > time() - BANNER_TTL) {
    sendBanner(file_get_contents($cacheFile));
    exit;
}

// number of people online, null if the TeamSpeak server cannot be asked
$online = $max = null;
try {
    require_once __DIR__ . "/../private/php/load.php";
    $info = \Wruczek\TSWebsite\CacheManager::i()->getServerInfo();
    if ($info) {
        $max = (int) (string) $info["virtualserver_maxclients"];
        $online = max(0, (int) (string) $info["virtualserver_clientsonline"]
            - (int) (string) $info["virtualserver_queryclientsonline"]);
    }
} catch (\Throwable $e) {
    error_log("teamspeak-banner: " . $e->getMessage());
}

$img = imagecreatetruecolor(BANNER_WIDTH, BANNER_HEIGHT);

// background: dark base with a purple glow from the top right and a faint grid
for ($y = 0; $y < BANNER_HEIGHT; $y++) {
    for ($x = 0; $x < BANNER_WIDTH; $x++) {
        $glow = max(0, 1 - hypot($x - BANNER_WIDTH * 0.85, ($y + 40) * 2) / 620) ** 1.5;
        imagesetpixel($img, $x, $y,
            ((int) (13 + 62 * $glow) << 16) | ((int) (11 + 43 * $glow) << 8) | (int) (25 + 125 * $glow));
    }
}
$grid = imagecolorallocatealpha($img, 255, 255, 255, 122);
for ($x = 0; $x < BANNER_WIDTH; $x += 40) imageline($img, $x, 0, $x, BANNER_HEIGHT, $grid);
for ($y = 0; $y < BANNER_HEIGHT; $y += 40) imageline($img, 0, $y, BANNER_WIDTH, $y, $grid);

$bold = __DIR__ . "/../lib/fonts/saira/saira-semi-condensed-700.woff2";
$medium = __DIR__ . "/../lib/fonts/saira/saira-semi-condensed-500.woff2";
$white = imagecolorallocate($img, 255, 255, 255);
$soft = imagecolorallocate($img, 205, 198, 228);
$accent = imagecolorallocate($img, 124, 92, 255);
$link = imagecolorallocate($img, 190, 170, 255);

$textWidth = function (float $size, string $font, string $text): int {
    $box = imagettfbbox($size, 0, $font, $text);
    return $box[2] - $box[0];
};

imagettftext($img, 54, 0, 40, 96, $white, $bold, "Wir sind keine Gilde");
imagettftext($img, 22, 0, 43, 140, $soft, $medium, "Bei uns macht keiner den Gildenleiter.");
imagettftext($img, 24, 0, BANNER_WIDTH - 40 - $textWidth(24, $medium, "wskg.de"), 205, $link, $medium, "wskg.de");

if ($online !== null) {
    $label = "$online von $max online";
    $width = $textWidth(22, $bold, $label) + 70;
    imagefilledrectangle($img, 40, 170, 40 + $width, 216, $accent);
    imagefilledellipse($img, 66, 193, 14, 14, imagecolorallocate($img, 90, 230, 140));
    imagettftext($img, 22, 0, 86, 202, $white, $bold, $label);
}

ob_start();
imagepng($img, null, 9);
$png = ob_get_clean();

// write and rename, so a parallel request never reads half an image
$tmp = $cacheFile . "." . getmypid();
if (@file_put_contents($tmp, $png) !== false) {
    @rename($tmp, $cacheFile);
}

sendBanner($png);
