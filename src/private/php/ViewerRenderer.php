<?php

namespace Wruczek\TSWebsite;

use PlanetTeamSpeak\TeamSpeak3Framework\TeamSpeak3;
use Wruczek\TSWebsite\Utils\Utils;

class ViewerRenderer {

    private $imgPath;
    private $resultHtml;

    private $serverInfo;
    private $channelList;
    private $clientList;
    private $serverGroupList;
    private $channelGroupList;

    private $renderQueryClients = false;

    private $hiddenChannelIds;

    /** [channel ID => number of people in its video room] */
    private $videoCounts;

    public function __construct(string $imgPath, array $hiddenChannelIds = [], array $videoCounts = []) {
        $this->imgPath = $imgPath;
        $this->hiddenChannelIds = $hiddenChannelIds;
        $this->videoCounts = $videoCounts;

        $cm = CacheManager::i();
        $this->serverInfo = $cm->getServerInfo();
        $this->channelList = $cm->getChannelList();
        $this->clientList = $cm->getClientList();
        $this->serverGroupList = $cm->getServerGroupList();
        $this->channelGroupList = $cm->getChannelGroupList();
    }

    /**
     * Checks if we have successfully loaded all required data from cache.
     * Loading data from CacheManager might fail for example when the server is offline,
     * or when we dont have required permissions to check for a specific item.
     * @return bool true on success, false otherwise
     */
    public function checkRequiredData(): bool {
        return isset($this->channelList, $this->clientList, $this->serverGroupList, $this->channelGroupList);
    }

    private function add(string $html, string ...$args): void {
        foreach ($args as $i => $iValue) {
            // Prevent argument placeholder injection
            $iValue = str_replace(["{", "}"], ["&#123;", "&#125;"], $iValue);

            $html = str_ireplace('{' . $i . '}', $iValue, $html);
        }

        $this->resultHtml .= $html;
    }

    public function renderViewer(): string {
        if (!$this->checkRequiredData()) {
            throw new \Exception("Failed to load required data from the cache. " .
                "Is the server online? Do we have enough permissions?");
        }

        $suffixIcons = "";

        if ($icon = $this->serverInfo["virtualserver_icon_id"]) {
            $suffixIcons = $this->getIcon($icon, __get("VIEWER_SERVER_ICON"));
        }

        $html = <<<EOD
<div class="channel-container is-server">
    <div class="channel" data-channelid="0" tabindex="0">
        <span class="channel-name">{0}{1}</span>
        <span class="channel-icons">{2}</span>
    </div>
</div>

EOD;

        $this->add(
            $html,
            $this->getIcon("server_green.svg"),
            Utils::escape($this->serverInfo["virtualserver_name"]),
            $suffixIcons
        );

        foreach ($this->sortByChannelOrder($this->channelList, 0) as $channel) {
            $this->renderChannel(new TeamSpeakChannel($channel));
        }

        return $this->resultHtml;
    }

    /**
     * Returns channels with the given parent ID, sorted by channel_order (TS3 linked-list).
     * channel_order=0 means "first child"; otherwise it's the ID of the preceding sibling.
     */
    private function sortByChannelOrder(array $allChannels, int $parentId): array {
        // Collect siblings (same parent)
        $siblings = [];
        foreach ($allChannels as $cid => $ch) {
            if ((int)(string)$ch['pid'] === $parentId) {
                $siblings[(int)(string)$cid] = $ch;
            }
        }
        if (empty($siblings)) return [];

        // Follow the linked list: start with channel_order=0, then find successor
        $ordered = [];
        $prevId  = 0;
        $max     = count($siblings) + 1;
        while (count($ordered) < count($siblings) && $max-- > 0) {
            foreach ($siblings as $cid => $ch) {
                if ((int)(string)$ch['channel_order'] === $prevId && !isset($ordered[$cid])) {
                    $ordered[$cid] = $ch;
                    $prevId = $cid;
                    break;
                }
            }
        }
        // Append any remaining (safety net for broken order chains)
        foreach ($siblings as $cid => $ch) {
            if (!isset($ordered[$cid])) $ordered[$cid] = $ch;
        }
        return $ordered;
    }

    public function getIcon($name, ?string $tooltip = null, $alt = "Icon"): string {
        $nameStr = (string) $name;
        if (!is_numeric($nameStr)) {
            $path = "{$this->imgPath}/$nameStr";
        } else {
            $path = "api/geticon.php?iconid=" . (int)$nameStr;
        }

        $ttip = $tooltip ? ' data-toggle="tooltip" title="' . Utils::escape($tooltip) . '"' : "";
        return '<img class="icon" src="' . $path . '" alt="' . Utils::escape($alt) . '"' . $ttip . '>';
    }

    /** Who is in such a channel is not shown on the website */
    public static function hidesMembers(array $channelInfo): bool {
        return (int) (string) $channelInfo["channel_needed_subscribe_power"] >= 75;
    }

    public function renderChannel(TeamSpeakChannel $channel): void {
        // Completely excluded via admin config → skip entirely
        if (in_array($channel->getId(), $this->hiddenChannelIds, true)) {
            return;
        }

        $hasParent = $channel->getParentId();

        // Hidden due to subscribe power → show with locked icon, no members
        $isHidden = self::hidesMembers($channel->getInfo());

        $channelDisplayName = $channel->getDisplayName();
        $channelClasses = $hasParent ? "has-parent" : "no-parent";
        $channelIcon = "";
        $suffixIcons = "";
        $strip = "";

        // If this channel is occupied
        if (!$isHidden && $channel->isOccupied(false, $this->renderQueryClients)) {
            $channelClasses .= " is-occupied";
        } else if (!$isHidden && $channel->isOccupied(true, $this->renderQueryClients)) {
            $channelClasses .= " occupied-childs";
        } else {
            $channelClasses .= " not-occupied";
        }

        if ($channel->isSpacer()) {
            $channelClasses .= " is-spacer";

            switch($channel->getSpacerAlign()) {
                case TeamSpeak3::SPACER_ALIGN_REPEAT:
                    $channelClasses .= " spacer-repeat";
                    $channelDisplayName = str_repeat($channelDisplayName, 200);
                    break;
                case TeamSpeak3::SPACER_ALIGN_CENTER:
                    $channelClasses .= " spacer-center";
                    break;
                case TeamSpeak3::SPACER_ALIGN_RIGHT:
                    $channelClasses .= " spacer-right";
                    break;
                case TeamSpeak3::SPACER_ALIGN_LEFT:
                    $channelClasses .= " spacer-left";
                    break;
            }
        } else {
            $channelIcon = $this->getChannelIcon($channel, $isHidden);
            $suffixIcons = ($isHidden ? "" : $this->getVideoBadge($channel)) . $this->getChannelSuffixIcons($channel);

            if (!$isHidden && !$channel->hasPassword()) {
                $suffixIcons .= $this->getChannelInfoButton($channel);
                $strip = ChannelDetails::stripUrl($channel->getId());

                if ($strip !== "") {
                    $channelClasses .= " has-strip";
                }
            }
        }

        $html = <<<EOD
<div class="channel-container {0}">
    <div class="channel" data-channelid="{1}"{2}>
        <span class="channel-name">{3}{4}</span>
        <span class="channel-icons">{5}</span>
    </div>

EOD;

        $this->add(
            $html,
            $channelClasses,
            $channel->getId(),
            ($channel->isSpacer() ? "" : ' tabindex="0"')
                . ($strip === "" ? "" : ' style="background-image: url(' . Utils::escape($strip) . ')"'),
            $channelIcon,
            Utils::escape($channelDisplayName),
            $suffixIcons
        );

        if (!$isHidden) {
            foreach ($channel->getChannelMembers($this->renderQueryClients) as $member) {
                $this->renderClient($member);
            }
        }

        foreach ($channel->getChildChannels() as $member) {
            $this->renderChannel($member);
        }

        $this->add('</div>' . PHP_EOL . PHP_EOL);
    }

    public function renderClient(array $client): void {
        $isQuery = (bool) $client["client_type"];

        $clientSGIDs = explode(",", $client["client_servergroups"]);
        $clientServerGroups = [];

        $beforeName = [];
        $afterName = [];

        if (isset($client["client_away_message"])) {
            $afterName[] = "[{$client["client_away_message"]}]";
        }

        foreach ($this->serverGroupList as $servergroup) {
            $groupid = $servergroup["sgid"];

            if (in_array($groupid, $clientSGIDs)) {
                $clientServerGroups[$groupid] = $servergroup;

                if ($servergroup["namemode"] === TeamSpeak3::GROUP_NAMEMODE_BEFORE) {
                    $beforeName[] = "[{$servergroup["name"]}]";
                }

                if ($servergroup["namemode"] === TeamSpeak3::GROUP_NAMEMODE_BEHIND) {
                    $afterName[] = "[{$servergroup["name"]}]";
                }
            }
        }

        $clientIcon = $this->getClientIcon($client);
        // only the address: the picture is shown in the popover, never in the channel tree
        $avatar = $isQuery ? "" : ClientAvatar::url((int) (string) $client["client_database_id"]);
        $suffixIcons = $this->getClientSuffixIcons($client, $clientServerGroups, 0);

        $html = <<<EOD
<div class="client-container{0}" data-clientdbid="{1}"{5} tabindex="0">
    <span class="client-name">{2}{3}</span>
    <span class="client-icons">{4}</span>
</div>

EOD;

        $clientName = implode(" ", $beforeName);           // prefix groups
        $clientName .= " {$client["client_nickname"]} ";   // nickname
        $clientName .= implode(" ", $afterName);           // suffix groups
        $clientName = Utils::escape(trim($clientName));    // trim and sanitize

        $this->add(
            $html,
            $isQuery ? " is-query" : "",
            $client["client_database_id"],
            $clientIcon,
            $clientName,
            $suffixIcons,
            $avatar === "" ? "" : ' data-avatar="' . Utils::escape($avatar) . '"'
        );
    }

    private function getChannelIcon(TeamSpeakChannel $channel, bool $isHidden): string {
        $subscribed = $isHidden ? "" : "_subscribed";
        $unsub = $isHidden ? __get("VIEWER_CHANNEL_UNSUB1") : "";

        if ($channel->isDefaultChannel()) {
            return $this->getIcon("channel_default.svg", __get("VIEWER_DEFAULT_CHANNEL"));
        }

        if ($channel->isFullyOccupied()) {
            return $this->getIcon("channel_red{$subscribed}.svg", __get("VIEWER_CHANNEL_OCCUPIED") . $unsub);
        }

        if ($channel->hasPassword()) {
            return $this->getIcon("channel_yellow{$subscribed}.svg", __get("VIEWER_CHANNEL_PASSWORD") . $unsub);
        }

        return $this->getIcon("channel_green{$subscribed}.svg", $isHidden ? __get("VIEWER_CHANNEL_UNSUB2") : null);
    }

    /** Leads to the web client, which opens the video room of the channel the person is in */
    private function getVideoBadge(TeamSpeakChannel $channel): string {
        $count = $this->videoCounts[$channel->getId()] ?? 0;

        if ($count < 1) {
            return "";
        }

        $text = Utils::escape(($count === 1 ? __get("WEBCLIENT_ONE") : __get("WEBCLIENT_SEVERAL", [$count])) . " " . __get("VIEWER_VIDEO_LINK"));
        return '<a class="wc-badge" href="webclient" title="' . $text . '" aria-label="' . $text . '">'
            . '<i class="fas fa-video" aria-hidden="true"></i><b aria-hidden="true">' . $count . '</b></a>';
    }

    private function getChannelInfoButton(TeamSpeakChannel $channel): string {
        return '<button type="button" class="channel-info-btn" data-cid="' . $channel->getId() . '"'
            . ' data-name="' . Utils::escape($channel->getDisplayName()) . '"'
            . ' title="' . Utils::escape(__get("VIEWER_CHANNEL_INFO")) . '"'
            . ' aria-label="' . Utils::escape(__get("VIEWER_CHANNEL_INFO")) . '">'
            . '<i class="fas fa-info-circle" aria-hidden="true"></i></button>';
    }

    private function getChannelSuffixIcons(TeamSpeakChannel $channel): string {
        $info = $channel->getInfo();
        $html = "";

        if($channel->isDefaultChannel()) {
            $html .= $this->getIcon("default.svg", __get("VIEWER_DEFAULT_CHANNEL"));
        }

        if($info["channel_flag_password"]) {
            $html .= $this->getIcon("channel_private.svg", __get("VIEWER_CHANNEL_PASSWORD"));
        }

        $codec = $info["channel_codec"];
        if($codec === TeamSpeak3::CODEC_CELT_MONO || $codec === TeamSpeak3::CODEC_OPUS_MUSIC) {
            $html .= $this->getIcon("music.svg", __get("VIEWER_CHANNEL_MUSIC_CODED"));
        }

        if($info["channel_needed_talk_power"]) {
            $html .= $this->getIcon("moderated.svg", __get("VIEWER_CHANNEL_MODERATED"));
        }

        if($info["channel_icon_id"]) {
            $html .= $this->getIcon($info["channel_icon_id"], __get("VIEWER_CHANNEL_ICON"));
        }

        return $html;
    }

    public function getClientIcon(array $client): string {
        if($client["client_type"]) {
            return $this->getIcon("server_query.svg");
        }

        if($client["client_away"]) {
            if ($client["client_away_message"] !== null) {
                $awayTooltip = Utils::escape($client["client_away_message"]);
            } else {
                $awayTooltip = __get("VIEWER_CLIENT_AWAY");
            }

            return $this->getIcon("away.svg", $awayTooltip);
        }

        if(!$client["client_output_hardware"]) {
            return $this->getIcon("hardware_output_muted.svg", __get("VIEWER_CLIENT_OUTPUT_DISABLED"));
        }

        if($client["client_output_muted"]) {
            return $this->getIcon("output_muted.svg", __get("VIEWER_CLIENT_OUTPUT_MUTED"));
        }

        if(!$client["client_input_hardware"]) {
            return $this->getIcon("hardware_input_muted.svg", __get("VIEWER_CLIENT_MIC_DISABLED"));
        }

        if($client["client_input_muted"]) {
            return $this->getIcon("input_muted.svg", __get("VIEWER_CLIENT_MIC_MUTED"));
        }

        if($client["client_is_channel_commander"]) {
            return $this->getIcon("player_commander_off.svg", __get("VIEWER_CLIENT_COMMANDER"));
        }

        return $this->getIcon("player_off.svg");
    }

    public function getClientSuffixIcons(array $client, array $groups, int $neededTalkPower): string {
        $html = "";

        if($client["client_is_priority_speaker"]) {
            $html .= $this->getIcon("capture.svg", __get("VIEWER_CLIENT_PRIORITY_SPEAKER"));
        }

        if($client["client_is_channel_commander"]) {
            $html .= $this->getIcon("channel_commander.svg", __get("VIEWER_CLIENT_COMMANDER"));
        }

        if($client["client_is_talker"]) {
            $html .= $this->getIcon("talk_power_grant.svg", __get("VIEWER_CLIENT_TALK_POWER_GRANTED"));
        }  else if($neededTalkPower && $neededTalkPower > $client["client_talk_power"]) {
            $html .= $this->getIcon("input_muted.svg", __get("VIEWER_CLIENT_TALK_POWER_INSUFFICIENT"));
        }

        foreach ($groups as $group) {
            if ($group["iconid"]) {
                $icon = $group["iconid"];
            } else {
                $icon = "broken_image.svg";
                continue;
                // If the group does not have an icon, we skip this group.
                // However, you can comment out the above "continue" statement
                // to show the group with a "broken-image" icons.
            }

            $html .= $this->getIcon($icon, Utils::escape($group["name"]));
        }

        if($client["client_icon_id"]) {
            $html .= $this->getIcon($client["client_icon_id"], __get("VIEWER_CLIENT_ICON"));
        }

        if($client["client_country"]) {
            $country = $client["client_country"];
            $countryLower = strtolower($country);
            $html .= '<i class="icon-flag famfamfam-flags ' . $countryLower . '" ' .
                        'data-toggle="tooltip" title="' . $country . '" aria-hidden="true"></i>';
        }

        return $html;
    }
}
