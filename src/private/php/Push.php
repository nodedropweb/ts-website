<?php

namespace Wruczek\TSWebsite;

use Medoo\Medoo;
use Wruczek\TSWebsite\Utils\DatabaseUtils;
use Wruczek\TSWebsite\Utils\SingletonTait;

/**
 * Notifications in the browser: who wants to hear about which game, and when to tell them.
 */
class Push {

    use SingletonTait;

    private const MAX_DEVICES = 10;
    /** So many people have to be up for a game before the others hear of it, once a day */
    private const ENOUGH_INTEREST = 2;
    /** Seconds between two "somebody is playing" messages about the same game */
    private const PLAYING_PAUSE = 6 * 3600;

    private Medoo $db;

    private function __construct() {
        $this->db = DatabaseUtils::i()->getDb();
        $p = Config::i()->getDatabaseConfig()['prefix'] ?? '';
        $end = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

        $this->db->pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}push_devices` (
            `hash` CHAR(64) NOT NULL PRIMARY KEY,
            `cldbid` INT UNSIGNED NOT NULL,
            `endpoint` VARCHAR(1000) NOT NULL,
            `p256dh` VARCHAR(100) NOT NULL,
            `auth` VARCHAR(40) NOT NULL,
            `locale` VARCHAR(10) NOT NULL,
            `created` INT UNSIGNED NOT NULL,
            KEY `cldbid` (`cldbid`)
        ) $end");
        $this->db->pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}push_games` (
            `cldbid` INT UNSIGNED NOT NULL,
            `gameid` INT NOT NULL,
            PRIMARY KEY (`cldbid`, `gameid`)
        ) $end");
        $this->db->pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}push_state` (
            `gameid` INT NOT NULL PRIMARY KEY,
            `playing` TINYINT(1) NOT NULL DEFAULT 0,
            `playing_told` INT UNSIGNED NOT NULL DEFAULT 0,
            `interest_told` CHAR(10) NOT NULL DEFAULT ''
        ) $end");
    }

    /** Short notes to find out why a notification does not arrive. No names, IDs or addresses. */
    public static function log(string $text): void {
        $file = __CACHE_DIR . '/push.log';
        if (is_file($file) && filesize($file) > 100_000) unlink($file);
        file_put_contents($file, date('Y-m-d H:i:s') . ' ' . mb_substr(preg_replace('/[^\x20-\x7e]/', ' ', $text), 0, 300) . "\n", FILE_APPEND);
    }

    public function subscribe(int $cldbid, string $endpoint, string $p256dh, string $auth, string $locale): bool {
        if (!WebPush::isAllowedEndpoint($endpoint)
            || strlen(WebPush::decode($p256dh)) !== 65 || strlen(WebPush::decode($auth)) !== 16
            || strlen($p256dh) > 100 || strlen($auth) > 40) {
            self::log('subscription refused, push service ' . parse_url($endpoint, PHP_URL_HOST));
            return false;
        }

        $hash = hash('sha256', $endpoint);
        $this->db->delete('push_devices', ['hash' => $hash]);
        $this->db->insert('push_devices', [
            'hash' => $hash, 'cldbid' => $cldbid, 'endpoint' => $endpoint,
            'p256dh' => $p256dh, 'auth' => $auth, 'locale' => mb_substr($locale, 0, 10), 'created' => time(),
        ]);

        $old = array_slice($this->db->select('push_devices', 'hash', ['cldbid' => $cldbid, 'ORDER' => ['created' => 'DESC']]), self::MAX_DEVICES);
        if ($old) $this->db->delete('push_devices', ['hash' => $old]);

        return true;
    }

    public function unsubscribe(int $cldbid, string $endpoint): void {
        $this->db->delete('push_devices', ['hash' => hash('sha256', $endpoint), 'cldbid' => $cldbid]);
    }

    public function countDevices(int $cldbid): int {
        return $this->db->count('push_devices', ['cldbid' => $cldbid]);
    }

    /** @return int[] */
    public function getGames(int $cldbid): array {
        return array_map('intval', $this->db->select('push_games', 'gameid', ['cldbid' => $cldbid]));
    }

    public function setGames(int $cldbid, array $gameIds): void {
        $valid = array_map('intval', array_column(GameStore::i()->getVisible(), 'gameid'));
        $this->db->delete('push_games', ['cldbid' => $cldbid]);

        foreach (array_unique(array_intersect(array_map('intval', $gameIds), $valid)) as $gameId) {
            $this->db->insert('push_games', ['cldbid' => $cldbid, 'gameid' => $gameId]);
        }
    }

    /** Sends a test message to all devices of a person, returns how many took it */
    public function sendTest(int $cldbid): int {
        return $this->send($this->db->select('push_devices', '*', ['cldbid' => $cldbid]), 'PUSH_TEST_TITLE', 'PUSH_TEST_TEXT', [], 'benachrichtigungen', 'test');
    }

    /** Call after somebody said to be up for a game */
    public function checkInterest(int $gameId): void {
        $game = GameStore::i()->get($gameId);
        $keen = Interest::i()->getToday()[$gameId] ?? [];
        $day = Polls::formatTime(time(), 'Y-m-d');

        if (!$game || !$game['visible'] || count($keen) < self::ENOUGH_INTEREST || $this->state($gameId)['interest_told'] === $day) return;

        $this->db->update('push_state', ['interest_told' => $day], ['gameid' => $gameId]);
        $this->tell($game, array_keys($keen), 'PUSH_INTEREST_TEXT', [count($keen)]);
    }

    /** Call regularly: tells when a game goes from nobody to somebody */
    public function checkPlaying(): void {
        $clients = CacheManager::i()->getClientList();
        $channels = CacheManager::i()->getChannelList();
        if ($clients === null || $channels === null) return;

        $games = GameStore::i()->getVisible();
        $players = [];
        foreach (GameStore::i()->matchGames($games, $clients, $channels) as $key => $slugs) {
            foreach ($slugs as $slug) {
                $players[$slug][] = (int) (string) $clients[$key]['client_database_id'];
            }
        }

        foreach ($games as $game) {
            $state = $this->state((int) $game['gameid']);
            $now = $players[$game['slug']] ?? [];
            $news = $now && !$state['playing'] && time() - $state['playing_told'] >= self::PLAYING_PAUSE;

            $this->db->update('push_state', ['playing' => $now ? 1 : 0] + ($news ? ['playing_told' => time()] : []), ['gameid' => $game['gameid']]);

            if ($news) $this->tell($game, $now, 'PUSH_PLAYING_TEXT', []);
        }
    }

    private function state(int $gameId): array {
        if (!$this->db->has('push_state', ['gameid' => $gameId])) {
            $this->db->insert('push_state', ['gameid' => $gameId]);
        }

        return $this->db->get('push_state', '*', ['gameid' => $gameId]);
    }

    /** Message about a game to everybody who chose it, except those who take part already */
    private function tell(array $game, array $except, string $textKey, array $args): void {
        $cldbids = array_diff(array_map('intval', $this->db->select('push_games', 'cldbid', ['gameid' => $game['gameid']])), array_map('intval', $except));
        if (!$cldbids) return;

        $devices = $this->db->select('push_devices', '*', ['cldbid' => array_values($cldbids)]);
        $this->send($devices, $game['title'], $textKey, $args, "spiele/{$game['slug']}", "game-{$game['gameid']}");
    }

    /** $title is a text key or the name of a game. Devices which are gone are forgotten. */
    private function send(array $devices, string $title, string $textKey, array $args, string $url, string $tag): int {
        $subject = rtrim((string) Config::get('baseurl'), '/');
        $locale = I18n::getLocale();
        $delivered = 0;

        foreach ($devices as $device) {
            I18n::setLocale($device['locale']);
            $message = [
                'title' => str_starts_with($title, 'PUSH_') ? I18n::t($title) : $title,
                'body' => I18n::t($textKey, 'frontend', $args),
                'url' => $url,
                'tag' => $tag,
            ];

            try {
                $status = WebPush::send($device['endpoint'], $device['p256dh'], $device['auth'], $message, $subject);
            } catch (\Throwable $e) {
                self::log('send failed: ' . $e->getMessage());
                continue;
            }

            self::log("sent to " . parse_url($device['endpoint'], PHP_URL_HOST) . ": status $status");

            if ($status === 404 || $status === 410) {
                $this->db->delete('push_devices', ['hash' => $device['hash']]);
            } elseif ($status >= 200 && $status < 300) {
                $delivered++;
            }
        }

        I18n::setLocale($locale);
        return $delivered;
    }
}
