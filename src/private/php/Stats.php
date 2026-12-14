<?php

namespace Wruczek\TSWebsite;

use Medoo\Medoo;
use Wruczek\TSWebsite\Utils\DatabaseUtils;
use Wruczek\TSWebsite\Utils\SingletonTait;

/**
 * Online statistics. Everybody is counted without a name. Who opts in is
 * recorded with name in addition, and can delete all of it at any time.
 */
class Stats {

    use SingletonTait;

    /** Seconds between two counts, must match the cron job */
    public const INTERVAL = 300;
    /** Days after which data is deleted */
    public const KEEP_NAMED = 180;
    public const KEEP_COUNTS = 730;
    /** Days the pages look back */
    public const DAYS_HEATMAP = 56;
    public const DAYS_RECENT = 28;

    private Medoo $db;
    private \DateTimeZone $timezone;
    private string $prefix;

    private function __construct() {
        $this->db = DatabaseUtils::i()->getDb();
        $this->prefix = Config::i()->getDatabaseConfig()['prefix'] ?? '';
        $this->createTables();
        $this->timezone = new \DateTimeZone(Config::get('stats_timezone') ?: 'Europe/Berlin');
    }

    /** @return array [weekday 1-7, hour 0-23] in the time zone of the community */
    private function slot(int $time): array {
        $date = (new \DateTimeImmutable("@$time"))->setTimezone($this->timezone);
        return [(int) $date->format('N'), (int) $date->format('G')];
    }

    public function getTimezone(): string {
        return $this->timezone->getName();
    }

    private function createTables(): void {
        $p = $this->prefix;
        $end = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

        $this->db->pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}stats_samples` (
            `taken` INT UNSIGNED NOT NULL PRIMARY KEY,
            `online` SMALLINT UNSIGNED NOT NULL
        ) $end");
        $this->db->pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}stats_games` (
            `taken` INT UNSIGNED NOT NULL,
            `gameid` INT NOT NULL,
            `players` SMALLINT UNSIGNED NOT NULL,
            PRIMARY KEY (`taken`, `gameid`)
        ) $end");
        $this->db->pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}stats_members` (
            `cldbid` INT UNSIGNED NOT NULL PRIMARY KEY,
            `nickname` VARCHAR(64) NOT NULL,
            `since` INT UNSIGNED NOT NULL
        ) $end");
        $this->db->pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}stats_member_samples` (
            `cldbid` INT UNSIGNED NOT NULL,
            `taken` INT UNSIGNED NOT NULL,
            `gameid` INT DEFAULT NULL,
            PRIMARY KEY (`cldbid`, `taken`),
            KEY `taken` (`taken`)
        ) $end");
    }

    /** @return bool false when the TeamSpeak server could not be asked */
    public function record(?int $now = null): bool {
        $clients = CacheManager::i()->getClientList();
        $channels = CacheManager::i()->getChannelList();

        if ($clients === null || $channels === null) return false;

        $now = intdiv($now ?? time(), self::INTERVAL) * self::INTERVAL;
        $games = GameStore::i()->getVisible();
        $ids = array_column($games, 'gameid', 'slug');

        // one entry per person, even when connected more than once
        $people = [];
        foreach (GameStore::i()->matchGames($games, $clients, $channels) as $key => $slugs) {
            $cldbid = (int) (string) $clients[$key]['client_database_id'];
            $people[$cldbid] ??= ['nickname' => (string) $clients[$key]['client_nickname'], 'game' => null];
            $people[$cldbid]['game'] ??= isset($slugs[0]) ? (int) $ids[$slugs[0]] : null;
        }

        $this->db->pdo->beginTransaction();

        foreach (['stats_samples', 'stats_games', 'stats_member_samples'] as $table) {
            $this->db->delete($table, ['taken' => $now]);
        }

        $this->db->insert('stats_samples', ['taken' => $now, 'online' => count($people)]);

        foreach (array_count_values(array_filter(array_column($people, 'game'))) as $gameid => $players) {
            $this->db->insert('stats_games', ['taken' => $now, 'gameid' => $gameid, 'players' => $players]);
        }

        foreach ($this->db->select('stats_members', 'cldbid') as $cldbid) {
            $person = $people[(int) $cldbid] ?? null;
            if ($person === null) continue;

            $this->db->insert('stats_member_samples', ['cldbid' => $cldbid, 'taken' => $now, 'gameid' => $person['game']]);
            $this->db->update('stats_members', ['nickname' => mb_substr($person['nickname'], 0, 64)], ['cldbid' => $cldbid]);
        }

        $this->db->delete('stats_member_samples', ['taken[<]' => $now - self::KEEP_NAMED * 86400]);
        $this->db->delete('stats_samples', ['taken[<]' => $now - self::KEEP_COUNTS * 86400]);
        $this->db->delete('stats_games', ['taken[<]' => $now - self::KEEP_COUNTS * 86400]);

        $this->db->pdo->commit();
        return true;
    }

    public function isMember(int $cldbid): bool {
        return $this->db->has('stats_members', ['cldbid' => $cldbid]);
    }

    public function join(int $cldbid, string $nickname): void {
        if ($this->isMember($cldbid)) return;
        $this->db->insert('stats_members', ['cldbid' => $cldbid, 'nickname' => mb_substr($nickname, 0, 64), 'since' => time()]);
    }

    /** Stops the recording and deletes everything stored with this name */
    public function leave(int $cldbid): void {
        $this->db->delete('stats_member_samples', ['cldbid' => $cldbid]);
        $this->db->delete('stats_members', ['cldbid' => $cldbid]);
    }

    /** Time of the first count, null when nothing is recorded yet */
    public function since(): ?int {
        $first = $this->db->min('stats_samples', 'taken');
        return $first === null ? null : (int) $first;
    }

    /** @return array [weekday 1-7][hour 0-23] => average number online, missing when never counted */
    public function getHeatmap(): array {
        $sum = $count = [];
        foreach ($this->db->select('stats_samples', ['taken', 'online'], ['taken[>]' => time() - self::DAYS_HEATMAP * 86400]) as $row) {
            [$day, $hour] = $this->slot((int) $row['taken']);
            $sum[$day][$hour] = ($sum[$day][$hour] ?? 0) + $row['online'];
            $count[$day][$hour] = ($count[$day][$hour] ?? 0) + 1;
        }

        foreach ($sum as $day => $hours) {
            foreach ($hours as $hour => $total) {
                $sum[$day][$hour] = $total / $count[$day][$hour];
            }
        }

        return $sum;
    }

    /** @return array list of [title, hours] of the most played games, hours of all players added up */
    public function getTopGames(int $limit = 8): array {
        $players = [];
        foreach ($this->db->select('stats_games', ['gameid', 'players'], ['taken[>]' => time() - self::DAYS_RECENT * 86400]) as $row) {
            $players[$row['gameid']] = ($players[$row['gameid']] ?? 0) + $row['players'];
        }
        arsort($players);
        $titles = array_column(GameStore::i()->getVisible(), 'title', 'gameid');

        $top = [];
        foreach ($players as $gameid => $count) {
            if (isset($titles[$gameid])) $top[] = ['title' => $titles[$gameid], 'hours' => $count * self::INTERVAL / 3600];
        }

        return array_slice($top, 0, $limit);
    }

    /**
     * The people who opted in, the most active first
     *
     * @return array list of [cldbid, nickname, hours, game, peak => [day, hour]|null, heatmap => [day][hour] => share 0-1]
     */
    public function getMembers(): array {
        $titles = array_column(GameStore::i()->getVisible(), 'title', 'gameid');
        $members = [];

        foreach ($this->db->select('stats_members', '*') as $member) {
            $slots = $games = [];
            $samples = $this->db->select('stats_member_samples', ['taken', 'gameid'], [
                'cldbid' => $member['cldbid'], 'taken[>]' => time() - self::DAYS_RECENT * 86400,
            ]);

            foreach ($samples as $row) {
                [$day, $hour] = $this->slot((int) $row['taken']);
                $slots["$day-$hour"] = ($slots["$day-$hour"] ?? 0) + 1;
                if ($row['gameid'] !== null) $games[$row['gameid']] = ($games[$row['gameid']] ?? 0) + 1;
            }

            arsort($slots);
            arsort($games);

            $heatmap = [];
            $max = $slots ? reset($slots) : 0;
            foreach ($slots as $slot => $count) {
                [$day, $hour] = explode('-', $slot);
                $heatmap[$day][$hour] = $count / $max;
            }

            $peak = $slots ? array_map('intval', explode('-', array_key_first($slots))) : null;

            $members[] = [
                'cldbid' => (int) $member['cldbid'],
                'nickname' => $member['nickname'],
                'hours' => count($samples) * self::INTERVAL / 3600,
                'game' => $games ? ($titles[array_key_first($games)] ?? null) : null,
                'peak' => $peak,
                'heatmap' => $heatmap,
            ];
        }

        usort($members, static fn(array $a, array $b) => [$b['hours'], $a['nickname']] <=> [$a['hours'], $b['nickname']]);
        return $members;
    }
}
