<?php

use Wruczek\TSWebsite\Config;

require_once __DIR__ . "/private/php/load.php";

$name = (string) Config::get("website_title") ?: "TeamSpeak";

$icons = [];
$custom = __DIR__ . "/img/icons/site-icon.png";
$size = Config::get("website_siteicon_custom") && is_file($custom) ? getimagesize($custom) : null;

// browsers only offer installation with a square icon of at least 192px
if ($size && $size[0] === $size[1] && $size[0] >= 192) {
    $icons[] = ["src" => "img/icons/site-icon.png", "sizes" => "$size[0]x$size[1]", "type" => "image/png"];
} else {
    foreach ([256, 512] as $px) {
        $icons[] = ["src" => "img/icons/defaulticon-$px.png", "sizes" => "{$px}x$px", "type" => "image/png"];
    }
}

// shown in the install dialog
$screenshots = [];
foreach (["viewer" => __get("MANIFEST_SCREEN_VIEWER"), "games" => __get("MANIFEST_SCREEN_GAMES")] as $page => $label) {
    foreach (["wide" => "1280x720", "narrow" => "540x1170"] as $form => $sizes) {
        $screenshots[] = ["src" => "img/pwa/$page-$form.jpg", "sizes" => $sizes, "type" => "image/jpeg", "form_factor" => $form, "label" => $label];
    }
}

header("Content-Type: application/manifest+json; charset=utf-8");

// All paths are relative, so the website also works in a subfolder
echo json_encode([
    "id" => "viewer.php",
    "name" => "$name – Viewer",
    "short_name" => "Viewer",
    "start_url" => "viewer",
    "scope" => "./",
    "display" => "standalone",
    "background_color" => "#0b0a16",
    "theme_color" => "#0b0a16",
    "icons" => $icons,
    "description" => __get("MANIFEST_DESCRIPTION"),
    "screenshots" => $screenshots,
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
