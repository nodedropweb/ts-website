<?php

namespace Wruczek\TSWebsite;

/**
 * Access to the video room (webcam and screen sharing). The media goes through a LiveKit
 * server, this class only hands out short-lived tokens for it.
 *
 * Talking stays in TeamSpeak: the tokens do not allow a microphone.
 */
class VideoRoom {

    public const ROOM = "main";

    /** Only shown here, the limit itself is max_participants in bin/install-livekit.sh */
    public const MAX_PEOPLE = 8;

    /** Written by bin/install-livekit.sh: {"url": "wss://…", "key": "…", "secret": "…"} */
    private const CONFIG_FILE = __PRIVATE_DIR . "/livekit.json";

    /** Address of LiveKit on this server for asking who is in which room, "api" in the config file overrides it */
    private const API_URL = "http://127.0.0.1:7880";

    /** Only has to last from the click on "join" to the connection, LiveKit renews it afterwards */
    private const TOKEN_SECONDS = 120;

    /** Config key with the IDs of the server groups which may join, set on admin/admins.php */
    private const GROUPS_KEY = "video_sgids";

    public static function getGroups(): array {
        $ids = Config::get(self::GROUPS_KEY, []);
        return is_array($ids) ? array_values(array_map("intval", $ids)) : [];
    }

    public static function setGroups(array $sgids): void {
        Roles::saveIds(self::GROUPS_KEY, $sgids);
    }

    /** Admins of the website always may, everybody else needs one of the server groups */
    public static function mayJoin(?int $cldbid): bool {
        if ($cldbid === null || $cldbid <= 0) {
            return false;
        }

        return Roles::of($cldbid) === Roles::ADMIN
            || (self::getGroups() && array_intersect(Roles::getServerGroupsOf($cldbid), self::getGroups()));
    }

    /** Same question with server groups which are already known */
    public static function mayJoinWithGroups(int $cldbid, array $sgids): bool {
        return in_array($cldbid, Roles::getPeople(Roles::ADMIN), true)
            || array_intersect($sgids, self::getGroups())
            || array_intersect($sgids, Roles::getGroups(Roles::ADMIN));
    }

    public static function isConfigured(): bool {
        return self::getConfig() !== null;
    }

    public static function getUrl(): ?string {
        return self::getConfig()["url"] ?? null;
    }

    /** One connection per person: joining again replaces the older one */
    public static function createToken(int $cldbid, string $nickname, string $room = self::ROOM): string {
        $config = self::getConfig();

        if ($config === null) {
            throw new \RuntimeException("LiveKit is not configured");
        }

        return self::sign($config, [
            "sub" => "ts-$cldbid",
            "name" => $nickname,
            "video" => [
                "roomJoin" => true,
                "room" => $room,
                "canSubscribe" => true,
                "canPublish" => true,
                "canPublishData" => false,
                "canPublishSources" => ["camera", "screen_share", "screen_share_audio"],
            ],
        ]);
    }

    /** Every TeamSpeak channel has its own room, used by the web client */
    public static function channelRoom(int $cid): string {
        return "channel-$cid";
    }

    /**
     * Who is in the rooms of the channels and what they are showing:
     * [channel ID => [client database ID => ["camera" => bool, "screen" => bool]]]
     */
    public static function getChannelActivity(): array {
        $activity = [];

        foreach (self::callApi("ListRooms", ["roomList" => true])["rooms"] ?? [] as $room) {
            if (!preg_match('/^channel-(\d+)$/', (string) ($room["name"] ?? ""), $match)) {
                continue;
            }

            $answer = self::callApi("ListParticipants", ["roomAdmin" => true, "room" => $room["name"]], ["room" => $room["name"]]);

            foreach ($answer["participants"] ?? [] as $person) {
                if (!preg_match('/^ts-(\d+)$/', (string) ($person["identity"] ?? ""), $id)) {
                    continue;
                }

                $active = array_column(array_filter($person["tracks"] ?? [], static fn(array $track) => empty($track["muted"])), "source");
                $activity[(int) $match[1]][(int) $id[1]] = [
                    "camera" => in_array("CAMERA", $active, true),
                    "screen" => in_array("SCREEN_SHARE", $active, true),
                ];
            }
        }

        return $activity;
    }

    /** Ends the connection of a person to the room of a channel */
    public static function removeFromChannel(int $cid, int $cldbid): void {
        $room = self::channelRoom($cid);
        self::callApi("RemoveParticipant", ["roomAdmin" => true, "room" => $room], ["room" => $room, "identity" => "ts-$cldbid"]);
    }

    /** Settings and texts for js/video.js */
    public static function getPageConfig(): array {
        $texts = [];
        foreach (["CONNECTING", "CONNECTED", "RECONNECTING", "DISCONNECTED", "REPLACED", "FAILED", "DENIED", "NO_CAMERA",
            "SHARE_FAILED", "TOO_MANY_SCREENS", "SCREEN_OF", "YOU", "CAMERA_ON", "CAMERA_OFF", "SCREEN_ON", "SCREEN_OFF",
            "PIN", "UNPIN", "FULLSCREEN", "COUNT", "NOT_ON_TEAMSPEAK"] as $id) {
            $texts[$id] = __get("VIDEO_$id");
        }

        return ["maxPeople" => self::MAX_PEOPLE, "text" => $texts];
    }

    /** @return array|null Answer of LiveKit, null when it does not answer */
    private static function callApi(string $method, array $rights, array $data = []): ?array {
        $config = self::getConfig();

        if ($config === null) {
            return null;
        }

        $json = @file_get_contents(($config["api"] ?? self::API_URL) . "/twirp/livekit.RoomService/$method", false, stream_context_create(["http" => [
            "method" => "POST",
            "timeout" => 2,
            "header" => ["Content-Type: application/json", "Authorization: Bearer " . self::sign($config, ["video" => $rights])],
            "content" => json_encode((object) $data),
        ]]));

        $answer = json_decode((string) $json, true);
        return is_array($answer) ? $answer : null;
    }

    private static function sign(array $config, array $payload): string {
        $now = time();
        $payload += [
            "iss" => $config["key"],
            "nbf" => $now - 10, // clocks may differ a little
            "exp" => $now + self::TOKEN_SECONDS,
        ];

        $encode = static fn(string $data) => rtrim(strtr(base64_encode($data), "+/", "-_"), "=");
        $body = $encode(json_encode(["alg" => "HS256", "typ" => "JWT"]))
            . "." . $encode(json_encode($payload, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE));

        return $body . "." . $encode(hash_hmac("sha256", $body, $config["secret"], true));
    }

    private static function getConfig(): ?array {
        static $config = false;

        if ($config === false) {
            $json = is_readable(self::CONFIG_FILE) ? file_get_contents(self::CONFIG_FILE) : "";
            $data = json_decode((string) $json, true);
            $config = !empty($data["url"]) && !empty($data["key"]) && !empty($data["secret"]) ? $data : null;
        }

        return $config;
    }
}
