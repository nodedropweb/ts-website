<?php

namespace Wruczek\TSWebsite;

use Medoo\Medoo;
use Wruczek\TSWebsite\Utils\DatabaseUtils;
use Wruczek\TSWebsite\Utils\SingletonTait;

/**
 * Polls: editors ask, everybody who is logged in with TeamSpeak votes once.
 * Results show numbers only, never who voted for what.
 */
class Polls {

    use SingletonTait;

    public const MAX_OPTIONS = 12;

    private Medoo $db;

    private function __construct() {
        $this->db = DatabaseUtils::i()->getDb();
        $this->createTables();
    }

    private function createTables(): void {
        $p = Config::i()->getDatabaseConfig()['prefix'] ?? '';
        $end = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

        $this->db->pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}polls` (
            `pollid` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            `question` VARCHAR(255) NOT NULL,
            `multiple` TINYINT(1) NOT NULL DEFAULT 0,
            `created` INT UNSIGNED NOT NULL,
            `closes` INT UNSIGNED DEFAULT NULL
        ) $end");
        $this->db->pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}poll_options` (
            `optionid` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            `pollid` INT UNSIGNED NOT NULL,
            `label` VARCHAR(120) NOT NULL,
            KEY `pollid` (`pollid`)
        ) $end");
        $this->db->pdo->exec("CREATE TABLE IF NOT EXISTS `{$p}poll_votes` (
            `pollid` INT UNSIGNED NOT NULL,
            `cldbid` INT UNSIGNED NOT NULL,
            `optionid` INT UNSIGNED NOT NULL,
            PRIMARY KEY (`pollid`, `cldbid`, `optionid`)
        ) $end");
    }

    /**
     * @param string[] $labels
     * @return int|null ID of the new poll, null when the question or the choices are missing
     */
    public function create(string $question, array $labels, bool $multiple, ?int $closes): ?int {
        $question = mb_substr(trim($question), 0, 255);
        $labels = array_values(array_unique(array_filter(array_map(fn($label) => mb_substr(trim($label), 0, 120), $labels), 'strlen')));

        if ($question === '' || count($labels) < 2 || count($labels) > self::MAX_OPTIONS) return null;

        $this->db->insert('polls', ['question' => $question, 'multiple' => (int) $multiple, 'created' => time(), 'closes' => $closes]);
        $id = (int) $this->db->id();

        foreach ($labels as $label) {
            $this->db->insert('poll_options', ['pollid' => $id, 'label' => $label]);
        }

        return $id;
    }

    /** Ends a poll now, or opens it again without an end */
    public function setOpen(int $pollId, bool $open): void {
        $this->db->update('polls', ['closes' => $open ? null : time()], ['pollid' => $pollId]);
    }

    public function delete(int $pollId): void {
        foreach (['poll_votes', 'poll_options', 'polls'] as $table) {
            $this->db->delete($table, ['pollid' => $pollId]);
        }
    }

    public function exists(): bool {
        return $this->db->count('polls') > 0;
    }

    /**
     * Replaces the vote of a person. Refused when the poll is over or the choice
     * does not fit to it.
     */
    public function vote(int $pollId, int $cldbid, array $optionIds): bool {
        $poll = $this->db->get('polls', '*', ['pollid' => $pollId]);
        if (!$poll || !$this->isOpen($poll)) return false;

        $valid = array_map('intval', $this->db->select('poll_options', 'optionid', ['pollid' => $pollId]));
        $chosen = array_values(array_unique(array_intersect(array_map('intval', $optionIds), $valid)));

        if (!$chosen || (!$poll['multiple'] && count($chosen) > 1)) return false;

        $this->db->pdo->beginTransaction();
        $this->db->delete('poll_votes', ['pollid' => $pollId, 'cldbid' => $cldbid]);
        foreach ($chosen as $optionId) {
            $this->db->insert('poll_votes', ['pollid' => $pollId, 'cldbid' => $cldbid, 'optionid' => $optionId]);
        }
        $this->db->pdo->commit();

        return true;
    }

    /**
     * Open polls first, then the newest
     *
     * @return array polls with open, voters (number of people), mine (chosen option IDs)
     *               and options [optionid, label, votes]
     */
    public function getAll(?int $cldbid = null): array {
        $polls = $this->db->select('polls', '*', ['ORDER' => ['created' => 'DESC', 'pollid' => 'DESC']]);

        foreach ($polls as &$poll) {
            $votes = $this->db->select('poll_votes', ['cldbid', 'optionid'], ['pollid' => $poll['pollid']]);
            $counted = array_count_values(array_map('intval', array_column($votes, 'optionid')));

            $poll['open'] = $this->isOpen($poll);
            $poll['voters'] = count(array_unique(array_column($votes, 'cldbid')));
            $poll['mine'] = [];
            foreach ($votes as $vote) {
                if ($cldbid !== null && (int) $vote['cldbid'] === $cldbid) $poll['mine'][] = (int) $vote['optionid'];
            }

            $poll['options'] = [];
            foreach ($this->db->select('poll_options', '*', ['pollid' => $poll['pollid'], 'ORDER' => ['optionid' => 'ASC']]) as $option) {
                $option['votes'] = $counted[(int) $option['optionid']] ?? 0;
                $poll['options'][] = $option;
            }
        }
        unset($poll);

        usort($polls, static fn(array $a, array $b) => [$b['open'], $b['created']] <=> [$a['open'], $a['created']]);
        return $polls;
    }

    private function isOpen(array $poll): bool {
        return $poll['closes'] === null || (int) $poll['closes'] > time();
    }

    public static function timezone(): \DateTimeZone {
        return new \DateTimeZone(Config::get('stats_timezone') ?: 'Europe/Berlin');
    }

    public static function formatTime(int $time, string $format): string {
        return (new \DateTimeImmutable("@$time"))->setTimezone(self::timezone())->format($format);
    }
}
