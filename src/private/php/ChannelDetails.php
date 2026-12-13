<?php

namespace Wruczek\TSWebsite;

use Wruczek\PhpFileCache\PhpFileCache;
use Wruczek\TSWebsite\Utils\TeamSpeakUtils;
use Wruczek\TSWebsite\Utils\Utils;

/**
 * Banner and description of a single channel, shown in the server viewer.
 * Descriptions are written by TeamSpeak users (also owners of private channels),
 * so everything is escaped and only a few BBCode tags are turned into HTML.
 */
class ChannelDetails {

    private const TTL = 60;

    /**
     * @return string|null HTML, or null when the channel must not be shown or cannot be read
     */
    public static function render(int $cid): ?string {
        $details = self::get($cid);

        if ($details === null) {
            return null;
        }

        $html = "";

        if ($details["banner"] !== "") {
            $html .= '<img class="channel-banner" src="' . Utils::escape($details["banner"]) . '" alt="">';
        }

        $description = $details["description"];

        // below a banner a second picture is too much; TeamSpeak 3 clients still need it there
        if ($details["banner"] !== "") {
            $description = preg_replace('~\[img\][^\[\]]*\[/img\]~i', '', $description);
        }

        if (trim($description) !== "") {
            $html .= '<div class="channel-description">' . self::bbcodeToHtml(trim($description)) . '</div>';
        }

        return $html;
    }

    /** Forgets the cached banner and description after a channel was changed */
    public static function clear(int $cid): void {
        (new PhpFileCache(__CACHE_DIR, "channeldetails"))->eraseKey("channel_$cid");
    }

    /**
     * Slim version of the channel banner for the channel list: the file with the same name
     * in img/channel-banners/viewer/.
     * @return string Address relative to the website, empty if there is none
     */
    public static function stripUrl(int $cid): string {
        $path = (string) parse_url(self::get($cid)["banner"] ?? "", PHP_URL_PATH);

        if (!preg_match('~/img/channel-banners/([a-z0-9-]+\.jpg)$~', $path, $matches)) {
            return "";
        }

        $strip = "img/channel-banners/viewer/{$matches[1]}";
        $modified = @filemtime(__BASE_DIR . "/$strip");

        return $modified === false ? "" : "$strip?v=$modified";
    }

    /** @return array|null ["banner" => own image or "", "description" => BBCode] */
    private static function get(int $cid): ?array {
        $channel = CacheManager::i()->getChannelList()[$cid] ?? null;

        // same channels the viewer hides, and nothing from locked ones
        if ($channel === null
            || in_array($cid, (array) Config::get("viewer_hidden_channel_ids"), true)
            || (int) (string) $channel["channel_needed_subscribe_power"] >= 75
            || (int) (string) $channel["channel_flag_password"]) {
            return null;
        }

        $details = (new PhpFileCache(__CACHE_DIR, "channeldetails"))->refreshIfExpired("channel_$cid", function () use ($cid) {
            if (!TeamSpeakUtils::i()->checkTSConnection()) {
                return null;
            }

            try {
                $info = TeamSpeakUtils::i()->getTSNodeServer()->channelGetById($cid)->getInfo(true);

                return [
                    "banner" => (string) ($info["channel_banner_gfx_url"] ?? ""),
                    "description" => (string) ($info["channel_description"] ?? ""),
                ];
            } catch (\Exception $e) {
                TeamSpeakUtils::i()->addExceptionToExceptionsList($e);
                return null;
            }
        }, self::TTL);

        if ($details !== null && !self::isOwnImage($details["banner"])) {
            $details["banner"] = "";
        }

        return $details;
    }

    /** Images are only loaded from this website, so visitors are not tracked by foreign servers */
    private static function isOwnImage(string $url): bool {
        $parts = parse_url($url);
        $host = strtolower(explode(":", $_SERVER["HTTP_HOST"] ?? "")[0]);

        return ($parts["scheme"] ?? "") === "https" && $host !== "" && strtolower($parts["host"] ?? "") === $host;
    }

    public static function bbcodeToHtml(string $text): string {
        $html = Utils::escape($text);

        $link = fn(string $url, string $label) =>
            '<a href="' . $url . '" target="_blank" rel="noopener noreferrer nofollow">' . $label . '</a>';
        $url = 'https?://[^\s\[\]]+';

        // images of this website are shown, others become a link
        $html = preg_replace_callback("~\[img\]($url)\[/img\]~i", fn($m) => self::isOwnImage(htmlspecialchars_decode($m[1], ENT_QUOTES))
            ? '<img src="' . $m[1] . '" alt="">' : $link($m[1], $m[1]), $html);
        $html = preg_replace_callback("~\[url=($url)\](.*?)\[/url\]~is", fn($m) => $link($m[1], $m[2]), $html);
        $html = preg_replace_callback("~\[url\]($url)\[/url\]~i", fn($m) => $link($m[1], $m[1]), $html);
        $html = preg_replace('~\[(b|i|u)\](.*?)\[/\1\]~is', '<$1>$2</$1>', $html);
        // drop formatting which is not supported
        $html = preg_replace('~\[/?(color|size|center|left|right|list|\*|hr|table|tr|td|th|s)(=[^\]]*)?\]~i', '', $html);

        return nl2br($html);
    }
}
