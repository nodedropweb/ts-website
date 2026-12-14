<?php

namespace Wruczek\TSWebsite;

use Medoo\Medoo;
use Wruczek\TSWebsite\Utils\DatabaseUtils;
use Wruczek\TSWebsite\Utils\ImageUpload;
use Wruczek\TSWebsite\Utils\SingletonTait;

/**
 * Games played by the community, shown on the home page and on games.php
 */
class GameStore {

    use SingletonTait;

    private const DEFAULT_ACCENT = '#3fb8af';
    private const DEFAULT_ICON = 'fa-gamepad';

    /** Texts which can be translated. The title is a name and stays as it is. */
    public const TRANSLATABLE = ['genre' => 80, 'groupsize' => 80, 'tagline' => 255, 'description' => 0];

    private Medoo $db;

    private function __construct() {
        $this->db = DatabaseUtils::i()->getDb();
    }

    /**
     * Returns all games visible on the website. Returns an empty list when the
     * table does not exist yet (website updated from a version without games).
     * The texts are in the language of the visitor, as far as translated.
     */
    public function getVisible(): array {
        try {
            $games = $this->db->select('games', '*', ['visible' => 1, 'ORDER' => ['sort' => 'ASC', 'title' => 'ASC']]) ?? [];
            return array_map(fn(array $game) => $this->localize($game, I18n::getLocale()), $games);
        } catch (\PDOException $e) {
            if ($e->getCode() === '42S02') return [];
            throw $e;
        }
    }

    public function getAll(): array {
        return $this->db->select('games', '*', ['ORDER' => ['sort' => 'ASC', 'title' => 'ASC']]) ?? [];
    }

    public function get(int $id): ?array {
        return $this->db->get('games', '*', ['gameid' => $id]) ?: null;
    }

    public function save(?int $id, array $input): int {
        $website = trim($input['website'] ?? '');
        $accent = $input['accent'] ?? '';
        $icon = trim($input['icon'] ?? '');

        $data = [
            'title'       => mb_substr(trim($input['title'] ?? ''), 0, 120),
            'genre'       => mb_substr(trim($input['genre'] ?? ''), 0, 80),
            'groupsize'   => mb_substr(trim($input['groupsize'] ?? ''), 0, 80),
            'tagline'     => mb_substr(trim($input['tagline'] ?? ''), 0, 255),
            'description' => trim($input['description'] ?? ''),
            'accent'      => preg_match('/^#[0-9a-f]{6}$/i', $accent) ? $accent : self::DEFAULT_ACCENT,
            'icon'        => preg_match('/^fa-[a-z0-9-]{1,36}$/', $icon) ? $icon : self::DEFAULT_ICON,
            'website'     => preg_match('#^https?://#i', $website) ? mb_substr($website, 0, 255) : '',
            'sort'        => (int) ($input['sort'] ?? 0),
            'visible'     => empty($input['visible']) ? 0 : 1,
        ];

        // only set when the form could list the channels, so an offline
        // TeamSpeak server does not wipe the stored selection
        if (!empty($input['channels_present'])) {
            $data['channels'] = implode(',', $this->parseChannels($input['channels'] ?? []));
            $data['excluded_channels'] = implode(',', $this->parseChannels($input['excluded_channels'] ?? []));
        }

        if (isset($input['catch_all'])) {
            $data['catch_all'] = empty($input['catch_all']) ? 0 : 1;
        }

        if (isset($input['cover'])) {
            $data['cover'] = $input['cover'];
        }

        if ($id !== null) {
            // The slug stays unchanged, so existing links keep working
            $this->db->update('games', $data, ['gameid' => $id]);
        } else {
            $data['slug'] = $this->createSlug($data['title']);
            $this->db->insert('games', $data);
            $id = (int) $this->db->id();
        }

        return $id;
    }

    public function assignChannels(int $id, array $channelIds): void {
        $this->db->update('games', ['channels' => implode(',', $this->parseChannels($channelIds))], ['gameid' => $id]);
    }

    /** Language the game texts are written in, without translation */
    public function contentLanguage(): string {
        return strtolower((string) Config::get('content_language', 'de'));
    }

    /** @return array [locale => [field => text]] */
    public function getTranslations(array $game): array {
        return json_decode((string) ($game['translations'] ?? ''), true) ?: [];
    }

    /**
     * Replaces the texts of a game by those of a language. Every field falls back on its
     * own: language (pt-br, then pt) → English → original. Speakers of the language the
     * game is written in always get the original.
     */
    public function localize(array $game, string $locale): array {
        $locale = strtolower($locale);
        $short = explode('-', $locale)[0];

        if ($locale === $this->contentLanguage() || $short === $this->contentLanguage()) {
            return $game;
        }

        $translations = $this->getTranslations($game);

        foreach (array_keys(self::TRANSLATABLE) as $field) {
            foreach ([$locale, $short, 'en'] as $candidate) {
                if (($translations[$candidate][$field] ?? '') !== '') {
                    $game[$field] = $translations[$candidate][$field];
                    break;
                }
            }
        }

        return $game;
    }

    /** Saves the texts of one language. All fields empty removes the translation. */
    public function saveTranslation(int $id, string $locale, array $input): void {
        $game = $this->get($id);
        $locale = strtolower($locale);

        if ($game === null || $locale === $this->contentLanguage() || !in_array($locale, I18n::availableLocales(), true)) {
            throw new \InvalidArgumentException('Unknown game or language');
        }

        $texts = [];
        foreach (self::TRANSLATABLE as $field => $length) {
            $text = trim((string) ($input[$field] ?? ''));
            // the editor leaves empty paragraphs behind
            if ($field === 'description' && trim(str_replace('&nbsp;', '', strip_tags($text, '<img><iframe>'))) === '') $text = '';
            if ($text !== '') $texts[$field] = $length ? mb_substr($text, 0, $length) : $text;
        }

        $translations = $this->getTranslations($game);
        unset($translations[$locale]);
        if ($texts) $translations[$locale] = $texts;

        $this->db->update('games', ['translations' => $translations ? json_encode($translations, JSON_UNESCAPED_UNICODE) : null], ['gameid' => $id]);
    }

    public function delete(int $id): void {
        $game = $this->get($id);
        $this->db->delete('games', ['gameid' => $id]);

        // otherwise a new game with the same name would inherit the old screenshots
        foreach ($game ? $this->getScreenshots($game['slug']) : [] as $shot) {
            $this->deleteScreenshot($game, $shot['name']);
        }
    }

    /** @param string|array|null $value Comma separated list or array of channel IDs */
    public function parseChannels($value): array {
        $ids = is_array($value) ? $value : explode(',', (string) $value);

        return array_values(array_unique(array_filter(array_map('intval', $ids), static fn(int $id) => $id > 0)));
    }

    /** Channels of a game: assigned ones and those named like it, as [cid => true] */
    private function getGameChannels(array $game, array $channels): array {
        $ids = array_fill_keys($this->parseChannels($game['channels'] ?? ''), true);

        foreach ($channels as $cid => $channel) {
            if ($this->isChannelNamedAfter((string) ($channel['channel_name'] ?? ''), (string) ($game['title'] ?? ''))) {
                $ids[$cid] = true;
            }
        }

        return $ids;
    }

    /**
     * True when the channel is named like the game. Case, punctuation, spacer
     * tags and decorations are ignored: "║ Dune Awakening" is "Dune: Awakening".
     */
    public function isChannelNamedAfter(string $channelName, string $title): bool {
        $normalize = static function (string $name): string {
            $name = preg_replace('/^\[[lcr*]?spacer[^\]]*\]/i', '', $name);
            return preg_replace('/[^\p{L}\p{N}]+/u', '', mb_strtolower($name)) ?? '';
        };

        $title = $normalize($title);

        return $title !== '' && $normalize($channelName) === $title;
    }

    /**
     * Number of people currently sitting in the channels of a game (assigned in
     * the admin panel or named like the game), including their sub channels.
     * A "catch all" game also gets everybody in channels which belong to no game,
     * except for its excluded channels and their sub channels.
     * Games without anybody are left out.
     *
     * @return array [slug => number of people]
     */
    public function getNowPlaying(array $games): array {
        $clients = CacheManager::i()->getClientList();
        $channels = CacheManager::i()->getChannelList();

        if ($clients === null || $channels === null) {
            return [];
        }

        $nowPlaying = [];
        foreach ($this->matchGames($games, $clients, $channels) as $slugs) {
            foreach ($slugs as $slug) {
                $nowPlaying[$slug] = ($nowPlaying[$slug] ?? 0) + 1;
            }
        }

        return $nowPlaying;
    }

    /**
     * The games each connected person is playing, judged by the channel they are in.
     * ServerQuery clients are left out.
     *
     * @return array [key of the client in $clients => list of game slugs]
     */
    public function matchGames(array $games, array $clients, array $channels): array {
        // channels of hidden games belong to a game as well
        $claimed = [];
        foreach ($games ? $this->getAll() : [] as $game) {
            $claimed += $this->getGameChannels($game, $channels);
        }

        $rules = [];
        foreach ($games as $game) {
            $rules[$game['slug']] = [
                $this->getGameChannels($game, $channels),
                !empty($game['catch_all']),
                $claimed + array_flip($this->parseChannels($game['excluded_channels'] ?? '')),
            ];
        }

        $matches = [];
        foreach ($clients as $key => $client) {
            if ((int) $client['client_type'] !== 0) continue;

            // the channel of this person and all of its parents
            $path = [];
            for ($cid = (int) $client['cid']; $cid > 0 && !isset($path[$cid]); $cid = (int) ($channels[$cid]['pid'] ?? 0)) {
                $path[$cid] = true;
            }

            $matches[$key] = [];
            foreach ($rules as $slug => [$assigned, $catchAll, $blocked]) {
                if (array_intersect_key($path, $assigned) !== [] || ($catchAll && array_intersect_key($path, $blocked) === [])) {
                    $matches[$key][] = $slug;
                }
            }
        }

        return $matches;
    }

    /** Screenshots are plain files in img/games/<slug>/, named shot-*, with optional thumb-* previews */
    public function getScreenshots(string $slug): array {
        $dir = $this->imageDir($slug);
        $shots = [];

        foreach (glob(__BASE_DIR . "/$dir/shot-*.{jpg,png,gif,webp}", GLOB_BRACE) ?: [] as $file) {
            $name = basename($file);
            $thumb = 'thumb-' . substr($name, 5);
            $shots[] = [
                'name'  => $name,
                'full'  => "$dir/$name",
                'thumb' => is_file(__BASE_DIR . "/$dir/$thumb") ? "$dir/$thumb" : "$dir/$name",
            ];
        }

        return $shots;
    }

    /** @param array $file Single entry of $_FILES */
    public function addScreenshot(array $game, array $file): void {
        ImageUpload::store($file, $this->imageDir($game['slug']), 'shot-' . time() . '-');
    }

    public function deleteScreenshot(array $game, string $name): void {
        // only names returned by getScreenshots() are accepted, so no path can be smuggled in
        foreach ($this->getScreenshots($game['slug']) as $shot) {
            if ($shot['name'] === $name) {
                unlink(__BASE_DIR . '/' . $shot['full']);
                if ($shot['thumb'] !== $shot['full']) unlink(__BASE_DIR . '/' . $shot['thumb']);
            }
        }
    }

    /** Wide header image. A title image uploaded in the admin panel takes precedence. */
    public function getHeroImage(array $game): string {
        $dir = $this->imageDir($game['slug']);
        $bundled = $game['cover'] === '' || $game['cover'] === "$dir/cover.jpg";

        return $bundled && is_file(__BASE_DIR . "/$dir/hero.jpg") ? "$dir/hero.jpg" : $game['cover'];
    }

    /** Image for link previews, sized 1200x630 for the bundled games */
    public function getShareImage(array $game): string {
        $dir = $this->imageDir($game['slug']);
        $hero = $this->getHeroImage($game);

        return $hero === "$dir/hero.jpg" && is_file(__BASE_DIR . "/$dir/og.jpg") ? "$dir/og.jpg" : $hero;
    }

    private function imageDir(string $slug): string {
        return 'img/games/' . basename($slug);
    }

    /** Creates the table and the default games on websites installed before this feature existed */
    public function ensureTable(): void {
        if ($this->db->query("SHOW TABLES LIKE " . $this->db->quote($this->tableName()))->fetchColumn() !== false) {
            $this->ensureChannelsColumn();
            return;
        }

        $sql = file_get_contents(__DIR__ . '/../sql/games.sql');
        $prefix = substr($this->tableName(), 0, -strlen('games'));
        $this->db->pdo->exec(str_replace('DBPREFIX', $prefix, $sql));
        $this->ensureChannelsColumn();

        // the artwork of the default games is not part of every installation
        foreach ($this->getAll() as $game) {
            if ($game['cover'] !== '' && !is_file(__BASE_DIR . '/' . $game['cover'])) {
                $this->db->update('games', ['cover' => ''], ['gameid' => $game['gameid']]);
            }
        }
    }

    /** Added after the games feature, so older tables do not have it yet */
    private function ensureChannelsColumn(): void {
        $table = $this->tableName();

        if ($this->db->query("SHOW COLUMNS FROM `$table` LIKE 'channels'")->fetchColumn() === false) {
            $this->db->pdo->exec("ALTER TABLE `$table` ADD COLUMN `channels` VARCHAR(1000) NOT NULL DEFAULT ''");
        }

        if ($this->db->query("SHOW COLUMNS FROM `$table` LIKE 'catch_all'")->fetchColumn() === false) {
            $this->db->pdo->exec("ALTER TABLE `$table` ADD COLUMN `catch_all` TINYINT(1) NOT NULL DEFAULT 0");
        }

        if ($this->db->query("SHOW COLUMNS FROM `$table` LIKE 'excluded_channels'")->fetchColumn() === false) {
            $this->db->pdo->exec("ALTER TABLE `$table` ADD COLUMN `excluded_channels` VARCHAR(1000) NOT NULL DEFAULT ''");
        }

        if ($this->db->query("SHOW COLUMNS FROM `$table` LIKE 'translations'")->fetchColumn() === false) {
            $this->db->pdo->exec("ALTER TABLE `$table` ADD COLUMN `translations` MEDIUMTEXT DEFAULT NULL");
        }
    }

    private function tableName(): string {
        return (Config::i()->getDatabaseConfig()['prefix'] ?? '') . 'games';
    }

    private function createSlug(string $title): string {
        $slug = strtr(mb_strtolower($title), ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss']);
        $slug = trim(preg_replace('/[^a-z0-9]+/', '-', $slug), '-') ?: 'game';
        $slug = substr($slug, 0, 70);

        $unique = $slug;
        for ($i = 2; $this->db->has('games', ['slug' => $unique]); $i++) {
            $unique = "$slug-$i";
        }

        return $unique;
    }
}
