<?php

namespace Wruczek\TSWebsite;

use Medoo\Medoo;
use Wruczek\TSWebsite\Utils\DatabaseUtils;
use Wruczek\TSWebsite\Utils\SingletonTait;

/**
 * "Who is up for it?": logged in people mark a game they would like to play today.
 * A mark is valid until midnight.
 */
class Interest {

    use SingletonTait;

    private Medoo $db;
    private ?array $today = null;

    private function __construct() {
        $this->db = DatabaseUtils::i()->getDb();
        $p = Config::i()->getDatabaseConfig()['prefix'] ?? '';

        $this->db->pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}interest` (
            `day` CHAR(10) NOT NULL,
            `gameid` INT NOT NULL,
            `cldbid` INT UNSIGNED NOT NULL,
            `nickname` VARCHAR(64) NOT NULL,
            `created` INT UNSIGNED NOT NULL,
            PRIMARY KEY (`day`, `gameid`, `cldbid`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    private function day(): string {
        return Polls::formatTime(time(), 'Y-m-d');
    }

    /** Deletes the marks of earlier days */
    public function purge(): void {
        $this->db->delete('interest', ['day[!]' => $this->day()]);
    }

    /** Sets the mark, or takes it back */
    public function toggle(int $gameId, int $cldbid, string $nickname): void {
        $this->purge();
        $key = ['day' => $this->day(), 'gameid' => $gameId, 'cldbid' => $cldbid];

        if ($this->db->has('interest', $key)) {
            $this->db->delete('interest', $key);
        } else {
            $this->db->insert('interest', $key + ['nickname' => mb_substr($nickname, 0, 64), 'created' => time()]);
        }

        $this->today = null;
    }

    /** @return array [gameid => [cldbid => nickname]] of today, the first to join comes first */
    public function getToday(): array {
        if ($this->today === null) {
            $this->today = [];
            foreach ($this->db->select('interest', '*', ['day' => $this->day(), 'ORDER' => ['created' => 'ASC']]) as $row) {
                $this->today[(int) $row['gameid']][(int) $row['cldbid']] = $row['nickname'];
            }
        }

        return $this->today;
    }
}
