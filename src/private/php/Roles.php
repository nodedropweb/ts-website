<?php

namespace Wruczek\TSWebsite;

use Wruczek\PhpFileCache\PhpFileCache;
use Wruczek\TSWebsite\Utils\DatabaseUtils;
use Wruczek\TSWebsite\Utils\TeamSpeakUtils;

/**
 * Who may do what in the admin panel.
 *
 * admin:  everything
 * editor: news, FAQ, games and polls
 *
 * A role is given to single people (client database ID) or to TeamSpeak server groups.
 */
class Roles {

    public const ADMIN = 'admin';
    public const EDITOR = 'editor';
    public const ALL = [self::ADMIN, self::EDITOR];

    /** Server groups are asked from TeamSpeak at most this often per person */
    private const GROUP_CACHE_SECONDS = 60;

    private static array $resolved = [];

    /** @return string|null Role of the person, null without access */
    public static function of(?int $cldbid): ?string {
        if ($cldbid === null || $cldbid <= 0) {
            return null;
        }

        if (!array_key_exists($cldbid, self::$resolved)) {
            self::$resolved[$cldbid] = self::resolve($cldbid);
        }

        return self::$resolved[$cldbid];
    }

    /** IDs of the people who have the role personally */
    public static function getPeople(string $role): array {
        return self::getIds($role . '_cldbids');
    }

    /** IDs of the server groups which have the role */
    public static function getGroups(string $role): array {
        return self::getIds($role . '_sgids');
    }

    /** Gives the person this role (and no other one), null removes the access */
    public static function setPersonRole(int $cldbid, ?string $role): void {
        foreach (self::ALL as $each) {
            $people = array_diff(self::getPeople($each), [$cldbid]);

            if ($each === $role) {
                $people[] = $cldbid;
            }

            self::saveIds($each . '_cldbids', $people);
        }
    }

    public static function setGroups(string $role, array $sgids): void {
        self::saveIds($role . '_sgids', $sgids);
    }

    private static function resolve(int $cldbid): ?string {
        foreach (self::ALL as $role) {
            if (in_array($cldbid, self::getPeople($role), true)) {
                // an admin by name needs no look at the server groups
                if ($role === self::ADMIN) return $role;
                return self::fromGroups($cldbid) === self::ADMIN ? self::ADMIN : $role;
            }
        }

        return self::fromGroups($cldbid);
    }

    private static function fromGroups(int $cldbid): ?string {
        if (!self::getGroups(self::ADMIN) && !self::getGroups(self::EDITOR)) {
            return null;
        }

        $groups = self::getServerGroupsOf($cldbid);

        foreach (self::ALL as $role) {
            if (array_intersect($groups, self::getGroups($role))) {
                return $role;
            }
        }

        return null;
    }

    /** IDs of the server groups the person has on TeamSpeak, empty when TeamSpeak does not answer */
    public static function getServerGroupsOf(int $cldbid): array {
        return (new PhpFileCache(__CACHE_DIR, 'rolegroups'))->refreshIfExpired("g_$cldbid", static function () use ($cldbid) {
            try {
                if (TeamSpeakUtils::i()->checkTSConnection()) {
                    return array_map('intval', array_keys(TeamSpeakUtils::i()->getTSNodeServer()->clientGetServerGroupsByDbid((string) $cldbid)));
                }
            } catch (\Exception $e) {
                TeamSpeakUtils::i()->addExceptionToExceptionsList($e);
            }

            return []; // without an answer from TeamSpeak nobody gets access through a group
        }, self::GROUP_CACHE_SECONDS) ?? [];
    }

    private static function getIds(string $key): array {
        $ids = Config::get($key, []);
        return is_array($ids) ? array_values(array_map('intval', $ids)) : [];
    }

    /** Stores a list of IDs in the config table */
    public static function saveIds(string $key, array $ids): void {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn(int $id) => $id > 0)));
        $db = DatabaseUtils::i()->getDb();
        $data = ['type' => 'JSON', 'value' => json_encode($ids), 'user_editable' => 0];

        if ($db->has('config', ['identifier' => $key])) {
            $db->update('config', $data, ['identifier' => $key]);
        } else {
            $db->insert('config', $data + ['identifier' => $key]);
        }

        Config::i()->clearConfigCache();
        self::$resolved = [];
    }
}
