<?php
/**
 * Draws the banners of the server's own channels (not the games, those are drawn when a game
 * is saved in the admin panel). Run on the command line after changing a text:
 *   php bin/channel-banners.php
 */

use Wruczek\TSWebsite\ChannelArt;

if (PHP_SAPI !== "cli") exit;

require_once __DIR__ . "/../src/private/php/constants.php";
require_once __DIR__ . "/../src/private/vendor/autoload.php";

$violet = [75, 54, 150]; $blue = [30, 80, 150]; $green = [20, 105, 95]; $rose = [130, 45, 100]; $grey = [62, 62, 82];

// file name => [title, subtitle, Font Awesome icon, color, slim strip for the viewer]
$channels = [
    "willkommen" => ["Wir sind keine Gilde", "Bei uns macht keiner den Gildenleiter.", 0xf0c0, $violet, false],
    "treffpunkt" => ["Treffpunkt", "Erst mal ankommen.", 0xf041, $violet, false],
    "lobby" => ["Lobby", "Schön, dass du da bist. Von hier geht es los.", 0xf52b, $violet, true],
    "spielplatz" => ["Spielplatz", "Zocken und quatschen.", 0xf11b, $blue, false],
    "labern" => ["Labern", "Über alles und nichts.", 0xf086, $blue, true],
    "quatschen" => ["Quatschen", "Setz dich dazu.", 0xf4ad, $blue, true],
    "trashtalk" => ["Trashtalk", "Hier darf es auch mal Unsinn sein.", 0xf06d, $blue, true],
    "menschen-am-arbeiten" => ["Menschen am Arbeiten", "Nebenbei dabei.", 0xf109, $blue, true],
    "einsam-oder-zweisam" => ["Einsam oder Zweisam", "Für kleine Runden.", 0xf004, $green, false],
    "zu-viert-verwirrt" => ["Zu viert verwirrt", "Für die Vierergruppe.", 0xf522, $green, true],
    "zweisam-gemeinsam" => ["Zweisam gemeinsam", "Quest- und Spielergruppen zu zweit.", 0xf500, $green, true],
    "afk" => ["AFK-Bereich", "Gerade nicht da.", 0xf186, $grey, false],
    "schwer-beschaeftigt" => ["Schwer beschäftigt", "Nicht ansprechbar.", 0xf056, $rose, true],
    "anstupsen-bitte" => ["Anstupsen bitte", "Kurz weg. Stups mich an, wenn was ist.", 0xf0a6, $grey, true],
];

$art = new ChannelArt();
foreach ($channels as $name => [$title, $subtitle, $icon, $color, $strip]) {
    $art->area($name, $title, $subtitle, $icon, $color, $strip);
    echo "$name\n";
}
