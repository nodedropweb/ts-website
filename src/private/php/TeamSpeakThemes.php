<?php

namespace Wruczek\TSWebsite;

/**
 * TeamSpeak themes offered for download. A theme is offered as soon as its file lies in
 * src/downloads/teamspeak/; page and menu entry need nothing else.
 */
class TeamSpeakThemes {

    /** id => file name */
    private const FILES = [
        "ts6" => "WSKG-Neon-TeamSpeak6.zip",
        "ts3" => "WSKG-Neon.ts3_style",
    ];

    public static string $dir = __DIR__ . "/../../downloads/teamspeak";

    /** @return array id => [url, name, size in KB, date of the file] of the themes which are there */
    public static function available(): array {
        $themes = [];

        foreach (self::FILES as $id => $name) {
            $path = self::$dir . "/" . $name;

            if (is_file($path) && filesize($path) > 0) {
                $themes[$id] = [
                    // the time stamp makes browsers fetch a replaced file again
                    "url" => "downloads/teamspeak/" . rawurlencode($name) . "?v=" . filemtime($path),
                    "name" => $name,
                    "size" => (int) ceil(filesize($path) / 1024),
                    "date" => date("d.m.Y", filemtime($path)),
                ];
            }
        }

        return $themes;
    }
}
