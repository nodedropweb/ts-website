<?php

namespace Wruczek\TSWebsite;

use Wruczek\TSWebsite\Utils\TeamSpeakUtils;

/**
 * TeamSpeak channel of a game: creates it and keeps its pictures and description up to date.
 */
class GameChannels {

    private const NAME_PREFIX = '║ ';

    /**
     * Draws the pictures of a game and writes banner and description to its channels.
     * A channel is only changed when it has neither a banner nor a description yet,
     * or when the banner is the one of this game, so texts written by hand stay.
     *
     * @param bool $create Create a channel when the game has none
     * @param string $baseUrl Public address of the website, without a slash at the end
     * @throws \Exception when the pictures cannot be written or the TeamSpeak server refuses
     */
    public static function sync(int $gameId, bool $create, string $baseUrl): void {
        $store = GameStore::i();
        $game = $store->get($gameId);

        if ($game === null) return;

        $channelIds = $store->parseChannels($game['channels'] ?? '');

        // games without a channel need no pictures
        if (!$create && !$channelIds) return;

        (new ChannelArt())->game($game);

        $server = TeamSpeakUtils::i()->checkTSConnection() ? TeamSpeakUtils::i()->getTSNodeServer() : null;

        if ($server === null) {
            throw new \RuntimeException('The TeamSpeak server cannot be reached');
        }

        $server->channelListReset();

        if ($create && !array_intersect($channelIds, array_keys($server->channelList()))) {
            $channelIds = [self::findOrCreate($server, $game)];
            $store->assignChannels($gameId, $channelIds);
        }

        $banner = "$baseUrl/img/channel-banners/{$game['slug']}.jpg";

        foreach ($channelIds as $cid) {
            if (!isset($server->channelList()[$cid])) continue;

            $channel = $server->channelGetById($cid);
            $info = $channel->getInfo(true);
            $current = (string) ($info['channel_banner_gfx_url'] ?? '');
            $isOurs = explode('?', $current)[0] === $banner;

            if (!$isOurs && ($current !== '' || trim((string) ($info['channel_description'] ?? '')) !== '')) {
                continue;
            }

            $channel->modify([
                // the version makes TeamSpeak clients load a new picture
                'channel_banner_gfx_url' => "$banner?v=" . time(),
                'channel_banner_mode' => 2,
                'channel_description' => self::description($game, $baseUrl),
            ]);
            ChannelDetails::clear($cid);
        }

        CacheManager::i()->clearChannelList();
    }

    /** New channels go to the end of the channel which holds most of the other game channels */
    private static function findOrCreate($server, array $game): int {
        $channels = $server->channelList();
        $parents = [];

        foreach (GameStore::i()->getAll() as $other) {
            foreach (GameStore::i()->parseChannels($other['channels'] ?? '') as $cid) {
                if (isset($channels[$cid])) $parents[] = (int) (string) $channels[$cid]['pid'];
            }
        }

        $counted = array_count_values($parents);
        arsort($counted);
        $parent = (int) (array_key_first($counted) ?? 0);

        $siblings = [];
        foreach ($channels as $cid => $channel) {
            if ((int) (string) $channel['pid'] !== $parent) continue;

            if (GameStore::i()->isChannelNamedAfter(str_replace(['║', '╔', '╝'], '', (string) $channel['channel_name']), $game['title'])) {
                return (int) $cid;
            }
            $siblings[(int) $cid] = (int) (string) $channel['channel_order'];
        }

        // the last sibling is the one no other sibling follows
        $last = array_key_last(array_diff_key($siblings, array_flip($siblings)));

        $properties = [
            'channel_name' => mb_substr(self::NAME_PREFIX . $game['title'], 0, 40),
            'channel_flag_permanent' => 1,
            'channel_order' => $last ?? 0,
        ];
        if ($parent > 0) $properties['cpid'] = $parent;

        return $server->channelCreate($properties);
    }

    private static function description(array $game, string $baseUrl): string {
        $slug = $game['slug'];
        $lines = [];

        if (is_file(__BASE_DIR . "/img/channel-banners/$slug-cover.jpg")) {
            $lines[] = "[img]$baseUrl/img/channel-banners/$slug-cover.jpg[/img]";
        }

        $lines[] = "[b]{$game['title']}[/b]";
        if ($game['tagline'] !== '') $lines[] = $game['tagline'];

        $facts = implode(' · ', array_filter([$game['genre'], $game['groupsize']]));
        if ($facts !== '') array_push($lines, '', $facts);

        if ($game['visible']) $lines[] = "[url=$baseUrl/spiele/$slug]Mehr zum Spiel[/url]";

        return implode("\n", $lines);
    }
}
