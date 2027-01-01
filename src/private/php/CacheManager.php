<?php

namespace Wruczek\TSWebsite;

use PlanetTeamSpeak\TeamSpeak3Framework\Exception\TeamSpeak3Exception as TeamSpeak3_Exception;
use Wruczek\PhpFileCache\PhpFileCache;
use Wruczek\TSWebsite\Utils\SingletonTait;
use Wruczek\TSWebsite\Utils\TeamSpeakUtils;

class CacheManager {

    use SingletonTait;

    private $cache;

    private $serverInfo;
    private $banList;
    private $clientList;
    private $clientsByDbid;
    private $channelList;
    private $serverGroupList;
    private $channelGroupList;

    private function __construct() {
        $this->cache = new PhpFileCache(__CACHE_DIR, "cachemanager");
    }

    private function tsNodeObjectToArray(array $object, bool $extendInfo = false): array {
        $data = [];

        foreach ($object as $obj) {
            $data[$obj->getId()] = $obj->getInfo($extendInfo);
        }

        return $data;
    }

    public function getServerInfo(bool $meta = false) {
        if ($this->serverInfo) {
            return $this->serverInfo;
        }

        return $this->serverInfo = $this->cache->refreshIfExpired("serverinfo", function () {
            if(TeamSpeakUtils::i()->checkTSConnection()) {
                try {
                    return TeamSpeakUtils::i()->getTSNodeServer()->getInfo();
                } catch (TeamSpeak3_Exception $e) {
                    TeamSpeakUtils::i()->addExceptionToExceptionsList($e);
                }
            }

            return null;
        }, Config::get("cache_serverinfo"), $meta);
    }

    public function clearServerInfo(): void {
        $this->cache->eraseKey("serverinfo");
    }

    public function getBanList(bool $meta = false) {
        if ($this->banList) {
            return $this->banList;
        }

        return $this->banList = $this->cache->refreshIfExpired("banlist", function () {
            if(TeamSpeakUtils::i()->checkTSConnection()) {
                try {
                    return TeamSpeakUtils::i()->getTSNodeServer()->banList();
                } catch (TeamSpeak3_Exception $e) {
                    if ($e->getCode() === 1281) { // database empty result set
                        return [];
                    }

                    TeamSpeakUtils::i()->addExceptionToExceptionsList($e);
                }
            }

            return null;
        }, Config::get("cache_banlist"), $meta);
    }

    public function clearBanList(): void {
        $this->cache->eraseKey("banlist");
    }

    public function getClientList(bool $meta = false) {
        if ($this->clientList) {
            return $this->clientList;
        }

        return $this->clientList = $this->cache->refreshIfExpired("clientlist", function () {
            if(TeamSpeakUtils::i()->checkTSConnection()) {
                try {
                    return $this->tsNodeObjectToArray(TeamSpeakUtils::i()->getTSNodeServer()->clientList());
                } catch (TeamSpeak3_Exception $e) {
                    TeamSpeakUtils::i()->addExceptionToExceptionsList($e);
                }
            }

            return null;
        }, Config::get("cache_clientlist"), $meta); // Lower cache time because of login system
    }

    /**
     * Client list which is at most $maxAge seconds old, for pages which follow people from channel to channel.
     * The rest of this request uses it as well. It has its own cache file, so frequent updates do not touch the others.
     */
    public function getFreshClientList(int $maxAge) {
        $clients = null;

        try {
            $cache = new PhpFileCache(__CACHE_DIR, "freshclients");
            $clients = $maxAge > 0 ? $cache->retrieve("clientlist") : null;
        } catch (\Exception $ignored) {
            // somebody else is writing the file right now
        }

        if ($clients === null && TeamSpeakUtils::i()->checkTSConnection()) {
            try {
                $clients = $this->tsNodeObjectToArray(TeamSpeakUtils::i()->getTSNodeServer()->clientList());
            } catch (TeamSpeak3_Exception $e) {
                TeamSpeakUtils::i()->addExceptionToExceptionsList($e);
            }

            try {
                if ($clients !== null) (new PhpFileCache(__CACHE_DIR, "freshclients"))->store("clientlist", $clients, max($maxAge, 3));
            } catch (\Exception $ignored) {
            }
        }

        $this->clientsByDbid = null;
        return $this->clientList = $clients;
    }

    public function clearClientList(): void {
        $this->cache->eraseKey("clientlist");
    }

    public function getClient(int $cldbid) {
        $clients = $this->getClientList();

        if ($clients === null) {
            return null;
        }

        // Cache the DBID map for the current request
        if ($this->clientsByDbid === null) {
            $dbidMap = [];
            foreach ($clients as $client) {
                if (isset($client["client_database_id"])) {
                    $id = (int) $client["client_database_id"];
                    $type = (int) ($client["client_type"] ?? 0);

                    // If multiple clients have the same DBID (e.g. human + query),
                    // prioritize the human client (Type 0)
                    if (!isset($dbidMap[$id]) || $type === 0) {
                        $dbidMap[$id] = $client;
                    }
                }
            }
            $this->clientsByDbid = $dbidMap;
        }

        return $this->clientsByDbid[$cldbid] ?? null;
    }

    public function getChannelList(bool $meta = false) {
        if ($this->channelList) {
            return $this->channelList;
        }

        return $this->channelList = $this->cache->refreshIfExpired("channellist", function () {
            if(TeamSpeakUtils::i()->checkTSConnection()) {
                try {
                    return $this->tsNodeObjectToArray(TeamSpeakUtils::i()->getTSNodeServer()->channelList());
                } catch (TeamSpeak3_Exception $e) {
                    TeamSpeakUtils::i()->addExceptionToExceptionsList($e);
                }
            }

            return null;
        }, Config::get("cache_channelist"), $meta);
    }

    public function clearChannelList(): void {
        $this->cache->eraseKey("channellist");
    }

    public function getServerGroupList(bool $meta = false) {
        if ($this->serverGroupList) {
            return $this->serverGroupList;
        }

        return $this->serverGroupList = $this->cache->refreshIfExpired("servergrouplist", function () {
            if(TeamSpeakUtils::i()->checkTSConnection()) {
                try {
                    return $this->tsNodeObjectToArray(TeamSpeakUtils::i()->getTSNodeServer()->serverGroupList());
                } catch (TeamSpeak3_Exception $e) {
                    TeamSpeakUtils::i()->addExceptionToExceptionsList($e);
                }
            }

            return null;
        }, Config::get("cache_servergroups"), $meta);
    }

    public function clearServerGroupList(): void {
        $this->cache->eraseKey("servergrouplist");
    }

    public function getChannelGroupList(bool $meta = false) {
        if ($this->channelGroupList) {
            return $this->channelGroupList;
        }

        return $this->channelGroupList = $this->cache->refreshIfExpired("channelgrouplist", function () {
            if(TeamSpeakUtils::i()->checkTSConnection()) {
                try {
                    return $this->tsNodeObjectToArray(TeamSpeakUtils::i()->getTSNodeServer()->channelGroupList());
                } catch (TeamSpeak3_Exception $e) {
                    TeamSpeakUtils::i()->addExceptionToExceptionsList($e);
                }
            }

            return null;
        }, Config::get("cache_channelgroups"), $meta);
    }

    public function clearChannelGroupList(): void {
        $this->cache->eraseKey("channelgrouplist");
    }
}
