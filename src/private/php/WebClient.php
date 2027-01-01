<?php

namespace Wruczek\TSWebsite;

use PlanetTeamSpeak\TeamSpeak3Framework\Exception\TeamSpeak3Exception;
use Wruczek\TSWebsite\Utils\TeamSpeakUtils;

/**
 * Channel list and video on one page. Every channel has its own video room, and the page
 * follows the person: the room is always the one of the channel they are in on TeamSpeak.
 */
class WebClient {

    /** The page asks this often, in seconds */
    public const REFRESH_SECONDS = 4;

    /** The page leaves the room of a channel by itself a few seconds after the person did. After this time the server does it. */
    private const STAY_SECONDS = 15;

    /** Same people as in the video room */
    public static function mayUse(?int $cldbid): bool {
        return VideoRoom::mayJoin($cldbid);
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

    /**
     * Moves the person to another channel on TeamSpeak, if they could enter it themselves.
     * The account of the website may move everybody everywhere, so this has to be checked here.
     *
     * @return string|null null when it worked, otherwise OFFLINE, UNKNOWN, PASSWORD, FULL, POWER or FAILED
     */
    public static function move(int $cldbid, int $cid): ?string {
        $current = self::getChannelOf($cldbid, 0);

        if ($current === null) {
            return "OFFLINE";
        }

        if ($current["id"] === $cid) {
            return null;
        }

        if (!isset(CacheManager::i()->getChannelList()[$cid]) || in_array($cid, Config::get("viewer_hidden_channel_ids"), true)) {
            return "UNKNOWN";
        }

        try {
            $server = TeamSpeakUtils::i()->getTSNodeServer();
            $channel = new TeamSpeakChannel($cid);
            $info = $server->request("channelinfo cid=$cid")->toList(); // the channel list may be a minute old
            $limit = (int) (string) $info["channel_maxclients"];

            if ($channel->isSpacer()) {
                return "UNKNOWN";
            }

            if ((int) (string) $info["channel_flag_password"] === 1) {
                return "PASSWORD";
            }

            if ($limit >= 0 && count($channel->getChannelMembers()) >= $limit) {
                return "FULL";
            }

            $needed = $server->channelPermList($cid, true)["i_channel_needed_join_power"]["permvalue"] ?? 0;
            $kind = (int) (string) $info["channel_flag_permanent"] === 1 ? "permanent"
                : ((int) (string) $info["channel_flag_semi_permanent"] === 1 ? "semi_permanent" : "temporary");

            if (self::getPermission($cldbid, $cid, "i_channel_join_power") < (int) (string) $needed
                || self::getPermission($cldbid, $cid, "b_channel_join_$kind") !== 1
                || self::getPermission($cldbid, $current["id"], "b_client_is_sticky") === 1) { // may not leave the channel
                return "POWER";
            }

            $server->clientMove((int) (string) CacheManager::i()->getClient($cldbid)["clid"], $cid);
        } catch (TeamSpeak3Exception $e) {
            TeamSpeakUtils::i()->addExceptionToExceptionsList($e);
            return "FAILED";
        }

        return null;
    }

    /** Value of a permission the person has in this channel, 0 without one */
    private static function getPermission(int $cldbid, int $cid, string $name): int {
        $server = TeamSpeakUtils::i()->getTSNodeServer();
        $permid = (int) (string) $server->request("permidgetbyname permsid=$name")->toList()["permid"];
        $answer = (string) $server->request("permoverview cid=$cid cldbid=$cldbid permid=$permid")->toString();
        $entries = [];

        foreach (explode("|", $answer) as $entry) {
            if (preg_match('/\bt=(\d) .*\bv=(-?\d+) n=(\d) s=(\d)/', $entry, $match)) {
                $entries[] = array_map("intval", array_slice($match, 1));
            }
        }

        return self::resolvePermission($entries);
    }

    /**
     * Same order as TeamSpeak: the highest server group counts (the lowest if a group is negated), then the person,
     * the channel, the channel group and the person in the channel each replace it, unless "skip" protects the value.
     *
     * @param array $entries List of [type, value, negated, skip], types from 0 (server group) to 4 (person in the channel)
     */
    public static function resolvePermission(array $entries): int {
        $groups = array_filter($entries, static fn(array $entry) => $entry[0] === 0);
        $negated = array_filter($groups, static fn(array $entry) => $entry[2] === 1);
        $power = 0;
        $skip = false;

        if ($groups) {
            $power = $negated ? min(array_column($negated, 1)) : max(array_column($groups, 1));
            $skip = in_array(1, array_column($groups, 3), true);
        }

        usort($entries, static fn(array $a, array $b) => $a[0] <=> $b[0]);

        foreach ($entries as [$type, $value, , $skips]) {
            if ($type === 1) {
                $power = $value;
                $skip = $skip || $skips === 1;
            } else if ($type > 1 && !$skip) {
                $power = $value;
            }
        }

        return $power;
    }

    /**
     * How many people are in the video rooms, for the viewer, which everybody can see. Who they are and what they
     * show stays in the web client. Every visitor asks for this, so the media server is asked every few seconds only.
     *
     * @return array [channel ID => number of people]
     */
    public static function getVideoCounts(): array {
        if (!VideoRoom::isConfigured()) {
            return [];
        }

        return (new FileCache(__CACHE_DIR, "videocounts"))->refreshIfExpired("counts", static fn() => array_map("count", self::getVisibleActivity(null)), 5);
    }

    /** Who is in the video rooms, without the channels the viewer keeps secret */
    private static function getVisibleActivity(?int $ownChannel): array {
        $activity = self::removeStrangers(VideoRoom::getChannelActivity());
        $channels = CacheManager::i()->getChannelList();
        $hidden = Config::get("viewer_hidden_channel_ids");

        return array_filter($activity, static fn(int $cid) => $cid === $ownChannel
            || (isset($channels[$cid]) && !in_array($cid, $hidden, true) && !ViewerRenderer::hidesMembers($channels[$cid])), ARRAY_FILTER_USE_KEY);
    }

    /**
     * Ends the connection of everybody who is in the room of a channel without being in this channel on TeamSpeak,
     * or who lost the server group. Every open page asks for the state, so a room with viewers is checked all the time.
     */
    private static function removeStrangers(array $activity): array {
        try {
            $cache = new FileCache(__CACHE_DIR, "videostrangers");
            $known = $since = $cache->retrieve("since") ?? []; // kept after the removal, so coming back does not start a new waiting time

            foreach ($since as $key => $time) {
                [$cid, $cldbid] = array_map("intval", explode("-", $key));
                if ($time < time() - 3600 || self::belongsTo($cldbid, $cid)) unset($since[$key]);
            }

            foreach ($activity as $cid => $people) {
                foreach (array_keys($people) as $cldbid) {
                    if (self::belongsTo($cldbid, $cid)) continue;
                    $since["$cid-$cldbid"] ??= time();
                    if ($since["$cid-$cldbid"] > time() - self::STAY_SECONDS) continue;

                    // the list may be a few seconds old and the person just came back
                    CacheManager::i()->getFreshClientList(0);
                    if (self::belongsTo($cldbid, $cid)) {
                        unset($since["$cid-$cldbid"]);
                        continue;
                    }

                    VideoRoom::removeFromChannel($cid, $cldbid);
                    unset($activity[$cid][$cldbid]);
                }
            }

            if ($since !== $known) $cache->store("since", $since, 3600);
        } catch (\Exception $ignored) {
            // somebody else is writing the file right now, the next request checks again
        }

        return array_filter($activity);
    }

    /** Whether the person is in the channel and may use the video rooms. Without an answer from TeamSpeak nobody is removed. */
    private static function belongsTo(int $cldbid, int $cid): bool {
        $clients = CacheManager::i()->getClientList();

        if ($clients === null) {
            return true;
        }

        foreach ($clients as $client) {
            if ((int) (string) $client["client_type"] === 0 && (int) (string) $client["client_database_id"] === $cldbid && (int) (string) $client["cid"] === $cid) {
                return VideoRoom::mayJoinWithGroups($cldbid, array_map("intval", explode(",", (string) $client["client_servergroups"])));
            }
        }

        return false;
    }

    /** Everything that changes on the page, null when TeamSpeak does not answer */
    public static function getState(int $cldbid, int $maxAge = self::REFRESH_SECONDS - 1): ?array {
        $channel = self::getChannelOf($cldbid, $maxAge);
        $viewer = new ViewerRenderer("img/ts-icons", Config::get("viewer_hidden_channel_ids"));

        if (!$viewer->checkRequiredData()) {
            return null;
        }

        return [
            "channel" => $channel,
            "html" => $viewer->renderViewer(),
            "video" => (object) self::getVisibleActivity($channel["id"] ?? null),
        ];
    }
}
