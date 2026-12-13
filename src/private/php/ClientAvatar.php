<?php

namespace Wruczek\TSWebsite;

use Wruczek\PhpFileCache\PhpFileCache;
use Wruczek\TSWebsite\Utils\TeamSpeakUtils;

/**
 * TeamSpeak avatars of the people who are online. The pictures are uploaded by users,
 * so they are never passed on as they are but drawn again as a small square JPEG.
 */
class ClientAvatar {

    private const SIZE = 128;

    /** @return string Address relative to the website, empty when the person has no avatar */
    public static function url(int $cldbid): string {
        $info = self::info($cldbid);

        return $info === null ? "" : "api/getavatar.php?cldbid=$cldbid&v={$info['flag']}";
    }

    /** @return string|null Path of the JPEG file */
    public static function file(int $cldbid): ?string {
        $info = self::info($cldbid);

        if ($info === null) {
            return null;
        }

        $file = __CACHE_DIR . "/avatars/{$info['flag']}.jpg";

        if (is_file($file)) {
            return $file;
        }

        try {
            $data = (string) TeamSpeakUtils::i()->ftDownloadFile("/avatar_{$info['hash']}");
        } catch (\Exception $e) {
            error_log("avatar: " . $e->getMessage());
            return null;
        }

        // check the dimensions first, a tiny file can unpack to a huge picture
        $size = @getimagesizefromstring($data);

        if ($size === false || $size[0] > 4096 || $size[1] > 4096 || !($source = @imagecreatefromstring($data))) {
            return null;
        }

        $square = min(imagesx($source), imagesy($source));
        $image = imagecreatetruecolor(self::SIZE, self::SIZE);
        imagefill($image, 0, 0, imagecolorallocate($image, 20, 17, 42));
        imagecopyresampled($image, $source, 0, 0, (int) ((imagesx($source) - $square) / 2),
            (int) ((imagesy($source) - $square) / 2), self::SIZE, self::SIZE, $square, $square);

        if (!is_dir(dirname($file))) {
            mkdir(dirname($file), 0755, true);
        }

        return imagejpeg($image, $file, 88) ? $file : null;
    }

    /** @return array|null ["flag" => checksum of the avatar, "hash" => file name part] */
    private static function info(int $cldbid): ?array {
        $client = CacheManager::i()->getClient($cldbid);

        if ($client === null || (int) (string) $client["client_type"]) {
            return null;
        }

        $info = (new PhpFileCache(__CACHE_DIR, "avatars"))->refreshIfExpired("client_$cldbid", function () use ($client) {
            if (!TeamSpeakUtils::i()->checkTSConnection()) {
                return null;
            }

            try {
                $details = TeamSpeakUtils::i()->getTSNodeServer()->clientGetById((int) (string) $client["clid"])->getInfo(true);

                return [
                    "flag" => (string) ($details["client_flag_avatar"] ?? ""),
                    "hash" => (string) ($details["client_base64HashClientUID"] ?? ""),
                ];
            } catch (\Exception $e) {
                // the person just left
                return null;
            }
        }, 60);

        // both end up in file names
        return $info !== null && preg_match('/^[a-f0-9]{32}$/', $info["flag"]) && preg_match('/^[a-p]+$/', $info["hash"])
            ? $info : null;
    }
}
