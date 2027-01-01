<?php

namespace Wruczek\TSWebsite;

/**
 * Channel list and video on one page. Every channel has its own video room, and the page
 * follows the person: the room is always the one of the channel they are in on TeamSpeak.
 */
class WebClient {

    /** The page asks this often, in seconds */
    public const REFRESH_SECONDS = 4;

    /** Only admins for now */
    public static function mayUse(?int $cldbid): bool {
        return Roles::of($cldbid) === Roles::ADMIN;
    }

    /**
     * @param int $maxAge Seconds the answer may be old, 0 asks TeamSpeak
     * @return array|null ["id" => int, "name" => string], null when the person is not on TeamSpeak
     */
    public static function getChannelOf(int $cldbid, int $maxAge): ?array {
        CacheManager::i()->getFreshClientList($maxAge);
        $client = CacheManager::i()->getClient($cldbid);

        if ($client === null || (int) (string) $client["client_type"] !== 0) {
            return null;
        }

        $cid = (int) (string) $client["cid"];
        $name = (string) (CacheManager::i()->getChannelList()[$cid]["channel_name"] ?? "");

        // without the lines many channel names are decorated with
        return ["id" => $cid, "name" => trim(preg_replace('/[\x{2500}-\x{257F}]+/u', "", $name)) ?: "#$cid"];
    }

    /** Everything that changes on the page, null when TeamSpeak does not answer */
    public static function getState(int $cldbid): ?array {
        $channel = self::getChannelOf($cldbid, self::REFRESH_SECONDS - 1);
        $viewer = new ViewerRenderer("img/ts-icons", Config::get("viewer_hidden_channel_ids"));

        if (!$viewer->checkRequiredData()) {
            return null;
        }

        return [
            "channel" => $channel,
            "html" => $viewer->renderViewer(),
            "video" => (object) VideoRoom::getChannelActivity(),
        ];
    }
}
