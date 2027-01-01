<?php
/**
 * TSW — TS-Website CLI Tool
 * Executed as phar://tsw.phar/main.php
 */

define('TSW_VERSION', '4.0.0');

// ── Paths ─────────────────────────────────────────────────────────────────────
define('SQL_MAIN', 'phar://tsw.phar/sql/dbinstall_mysql.sql');
define('SQL_LANG', 'phar://tsw.phar/sql/dbinstall_mysql_lang.sql');

$GLOBALS['PROJECT_ROOT'] = dirname(Phar::running(false));

function root(): string    { return $GLOBALS['PROJECT_ROOT']; }
function priv(): string    { return root() . '/src/private'; }
function cfg(): string     { return priv() . '/dbconfig.php'; }
function lock(): string    { return priv() . '/INSTALLER_LOCK'; }
function cache(): string   { return priv() . '/cache'; }
function profile(): string { return root() . '/.reset-profile.json'; }
function autoload(): string { return priv() . '/vendor/autoload.php'; }

// ── Language ──────────────────────────────────────────────────────────────────
function detectLang(): string {
    global $argv;
    foreach ($argv as $arg) {
        if ($arg === '--lang=de' || $arg === '--lang=DE') return 'de';
        if ($arg === '--lang=en' || $arg === '--lang=EN') return 'en';
    }
    $env = getenv('TSW_LANG');
    if ($env && strtolower($env) === 'de') return 'de';
    return 'en';
}

$GLOBALS['_lang'] = detectLang();

function t(string $en, string $de): string {
    return $GLOBALS['_lang'] === 'de' ? $de : $en;
}

// ── ANSI output ───────────────────────────────────────────────────────────────
function ok(string $s): void  { echo "\033[32m  ✓  $s\033[0m\n"; }
function err(string $s): void { echo "\033[31m  ✗  $s\033[0m\n"; exit(1); }
function act(string $s): void { echo "\033[33m  →  $s\033[0m\n"; }
function inf(string $s): void { echo "\033[90m     $s\033[0m\n"; }
function hdr(string $s): void { echo "\n\033[1;36m$s\033[0m\n"; }
function ask(string $prompt, string $default = ''): string {
    $hint = $default !== '' ? " \033[90m[$default]\033[0m" : '';
    echo "\033[97m     $prompt$hint: \033[0m";
    $in = trim(fgets(STDIN));
    return $in !== '' ? $in : $default;
}
function bold(string $s): string   { return "\033[1m$s\033[0m"; }
function cyan(string $s): string   { return "\033[36m$s\033[0m"; }
function green(string $s): string  { return "\033[32m$s\033[0m"; }
function gray(string $s): string   { return "\033[90m$s\033[0m"; }
function yellow(string $s): string { return "\033[33m$s\033[0m"; }

// Delete a file that may be owned by www-data (written by Apache/installer).
// Strategy: unlink() → chmod(0666)+unlink() → shell sudo rm → hard error.
function tryDelete(string $path): void {
    if (!file_exists($path)) {
        inf(t('Not present: ' . basename($path), 'Nicht vorhanden: ' . basename($path)));
        return;
    }
    // 1. direct unlink
    if (@unlink($path)) {
        ok(t('Deleted: ' . basename($path), 'Geloescht: ' . basename($path)));
        return;
    }
    // 2. loosen permissions first, then retry
    @chmod($path, 0666);
    if (@unlink($path)) {
        ok(t('Deleted (after chmod): ' . basename($path), 'Geloescht (nach chmod): ' . basename($path)));
        return;
    }
    // 3. try sudo rm -f (works if user has passwordless sudo or is already root)
    $escaped = escapeshellarg($path);
    exec("sudo rm -f $escaped 2>/dev/null", $out, $rc);
    if ($rc === 0 && !file_exists($path)) {
        ok(t('Deleted (via sudo): ' . basename($path), 'Geloescht (via sudo): ' . basename($path)));
        return;
    }
    // 4. give up with a clear, actionable message
    $info = function_exists('posix_getpwuid') && file_exists($path)
        ? (posix_getpwuid((int) fileowner($path))['name'] ?? '?')
        : 'www-data';
    err(t(
        'Cannot delete ' . basename($path) . " (owned by $info). Run as root:  sudo php tsw.phar reset --clean",
        'Kann ' . basename($path) . " nicht loeschen (Eigentuemer: $info). Als root ausfuehren:  sudo php tsw.phar reset --clean"
    ));
}

// ── Commands ──────────────────────────────────────────────────────────────────
/** name => [handler, arguments, english, german] */
function commands(): array {
    return [
        'status'       => ['cmdStatus',      '', 'Show the state of the installation', 'Zustand der Installation anzeigen'],
        'cache:clear'  => ['cmdClearCache',  '', 'Clear all caches', 'Alle Caches leeren'],
        'config:list'  => ['cmdConfigList',  '[filter]', 'List settings (passwords hidden)', 'Einstellungen auflisten (Passwörter verdeckt)'],
        'config:get'   => ['cmdConfigGet',   '<key>', 'Show one setting', 'Eine Einstellung anzeigen'],
        'config:set'   => ['cmdConfigSet',   '<key> [value]', 'Change a setting; without value it is asked (hidden for passwords)', 'Einstellung ändern; ohne Wert wird gefragt (Passwörter verdeckt)'],
        'admin:list'   => ['cmdAdminList',   '', 'Who has access to the admin panel', 'Wer Zugriff aufs Admin-Interface hat'],
        'admin:online' => ['cmdAdminOnline', '', 'People online on TeamSpeak with their ID', 'Wer gerade auf TeamSpeak ist, mit ID'],
        'admin:add'    => ['cmdAdminAdd',    '<id> [--role=admin|editor]', 'Give a person a role (default: editor)', 'Person eine Rolle geben (Standard: editor)'],
        'admin:remove' => ['cmdAdminRemove', '<id>', 'Remove a person\'s access', 'Zugriff einer Person entfernen'],
        'admin:group'  => ['cmdAdminGroup',  '<admin|editor> [sgid...]', 'Set the server groups of a role (none: clear)', 'Servergruppen einer Rolle setzen (keine: leeren)'],
        'lang:add'     => ['cmdLangAdd',     '<code> <name> [english name]', 'Add a new language, e.g. fi Suomi Finnish', 'Neue Sprache anlegen, z. B. fi Suomi Finnish'],
        'setup:token'  => ['cmdSetupToken',  '', 'One-time code to register the first admin in the browser', 'Einmal-Code für den ersten Admin im Browser'],
        'backup'       => ['cmdBackup',      '[--without-media]', 'Save database, settings, uploads and downloads', 'Datenbank, Einstellungen, Uploads und Downloads sichern'],
        'restore'      => ['cmdRestore',     '<file> [--yes]', 'Restore a backup', 'Sicherung zurückspielen'],
        'save'         => ['cmdSave',        '', 'Save connection data as a profile', 'Verbindungsdaten als Profil speichern'],
        'install'      => ['cmdInstall',     '[--yes]', 'Install from the profile (replaces the database)', 'Aus dem Profil installieren (ersetzt die Datenbank)'],
        'reset'        => ['cmdReset',       '[--clean] [--yes]', 'Empty the database (backup first); --clean: back to the installer', 'Datenbank leeren (vorher Sicherung); --clean: zurück zum Installer'],
    ];
}

function showHelp(?string $command = null): void {
    $all = commands();
    echo "\n  " . bold('TS-Website CLI') . '  ' . gray('v' . TSW_VERSION) . "\n\n";

    if ($command !== null && isset($all[$command])) {
        [, $args, $en, $de] = $all[$command];
        echo '  php tsw.phar ' . green($command) . ' ' . yellow($args) . "\n  " . t($en, $de) . "\n\n";
        return;
    }

    echo '  ' . bold(t('Usage:', 'Nutzung:')) . ' php tsw.phar ' . yellow(t('<command>', '<befehl>')) . "\n\n";
    foreach ($all as $name => [, $args, $en, $de]) {
        echo '  ' . green(str_pad($name, 14)) . gray(t($en, $de)) . "\n";
    }
    echo "\n  " . gray(t('help <command> shows the arguments. --lang=de for German.', 'help <befehl> zeigt die Argumente. --lang=en für Englisch.')) . "\n\n";
}

// ── Entry point ───────────────────────────────────────────────────────────────
$params = [];
$options = [];
foreach (array_slice($argv, 1) as $arg) {
    if (str_starts_with($arg, '--')) {
        [$key, $value] = explode('=', substr($arg, 2), 2) + [1 => true];
        $options[$key] = $value;
    } else {
        $params[] = $arg;
    }
}
$GLOBALS['params'] = $params;
$GLOBALS['options'] = $options;
$clean = isset($options['clean']);

$cmd = array_shift($GLOBALS['params']);
if ($cmd === 'clear-cache') $cmd = 'cache:clear';

if (isset($options['version'])) { echo 'tsw ' . TSW_VERSION . "\n"; exit(0); }
if ($cmd === null || $cmd === 'help' || $cmd === 'list' || isset($options['help'])) {
    showHelp($cmd === 'help' ? ($GLOBALS['params'][0] ?? null) : (isset($options['help']) ? $cmd : null));
    exit(0);
}
if (!isset(commands()[$cmd])) {
    echo yellow('  ' . t('Unknown command: ', 'Unbekannter Befehl: ')) . bold($cmd) . "\n  php tsw.phar list\n";
    exit(1);
}
if (function_exists('posix_getuid') && posix_getuid() === 0 && file_exists(cache()) && fileowner(cache()) !== 0) {
    inf(t('Running as root: new cache files may not be writable for the web server.',
          'Als root gestartet: neue Cache-Dateien sind für den Webserver evtl. nicht beschreibbar.'));
}

(commands()[$cmd][0])();
exit(0);

// ── Helpers of the new commands ───────────────────────────────────────────────
function param(int $index, string $name): string {
    return $GLOBALS['params'][$index] ?? err(t("Missing argument <$name>", "Argument <$name> fehlt"));
}

function option(string $name) {
    return $GLOBALS['options'][$name] ?? null;
}

/** Loads the website, so its own classes can be used */
function app(): void {
    if (defined('__BASE_DIR')) return;
    if (!file_exists(cfg()) || !file_exists(lock())) err(t('Not installed: run the installer or "restore" first', 'Nicht installiert: erst den Installer oder "restore" ausführen'));
    $_SERVER += ['REQUEST_METHOD' => 'GET', 'REMOTE_ADDR' => '127.0.0.1', 'REQUEST_URI' => '/', 'SCRIPT_NAME' => '/index.php'];
    require_once priv() . '/php/load.php';
}

function confirm(string $question): void {
    if (option('yes')) return;
    if (!stream_isatty(STDIN)) err(t('Needs confirmation, run with --yes', 'Braucht eine Bestätigung, mit --yes aufrufen'));
    $yes = t('yes', 'ja');
    if (strtolower(ask("$question " . t("Type \"$yes\" to continue", "Zum Fortfahren \"$yes\" eingeben"))) !== $yes) {
        err(t('Cancelled, nothing changed', 'Abgebrochen, nichts geändert'));
    }
}

/** Before tables get dropped: ask and take a backup */
function protectExistingData(array $db): void {
    $pdo = connectDb($db);
    if (!tables($pdo, $db['prefix'] ?? 'tsw_')) return;
    confirm(t('This deletes all data of the website.', 'Das löscht alle Daten der Website.'));
    createBackup($db, false);
}

function tables(PDO $pdo, string $prefix): array {
    $like = $pdo->quote(addcslashes($prefix, '_%') . '%');
    return $pdo->query("SHOW TABLES LIKE $like")->fetchAll(PDO::FETCH_COLUMN);
}

function isSecret(string $key): bool {
    return (bool) preg_match('/pass|secret|token|apikey|api_key/i', $key);
}

// ── Settings ──────────────────────────────────────────────────────────────────
function cmdConfigList(): void {
    app();
    $filter = $GLOBALS['params'][0] ?? '';
    $all = \Wruczek\TSWebsite\Config::i()->getConfig();
    ksort($all);
    foreach ($all as $key => $value) {
        if ($filter !== '' && stripos($key, $filter) === false) continue;
        $text = isSecret($key) ? '********' : (is_array($value) ? json_encode($value) : var_export($value, true));
        echo '  ' . str_pad($key, 34) . mb_strimwidth(str_replace("\n", ' ', $text), 0, 90, '…') . "\n";
    }
}

function cmdConfigGet(): void {
    app();
    $key = param(0, 'key');
    $value = \Wruczek\TSWebsite\Config::get($key);
    if ($value === null) err(t("Unknown setting: $key", "Unbekannte Einstellung: $key"));
    echo (isSecret($key) ? '********' : (is_string($value) ? $value : json_encode($value))) . "\n";
}

function cmdConfigSet(): void {
    app();
    $key = param(0, 'key');
    $config = \Wruczek\TSWebsite\Config::i();
    $old = $config->getValue($key);
    if ($old === null) err(t("Unknown setting: $key (see config:list)", "Unbekannte Einstellung: $key (siehe config:list)"));

    $value = $GLOBALS['params'][1] ?? null;
    if ($value === null) {
        $hidden = isSecret($key) && stream_isatty(STDIN);
        if ($hidden) shell_exec('stty -echo');
        $value = ask($key);
        if ($hidden) { shell_exec('stty echo'); echo "\n"; }
    }

    // keep the type of the setting
    $typed = match (true) {
        is_bool($old)  => filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE),
        is_int($old)   => filter_var($value, FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE),
        is_float($old) => filter_var($value, FILTER_VALIDATE_FLOAT, FILTER_NULL_ON_FAILURE),
        is_array($old) => is_array($json = json_decode($value, true)) ? $json : null,
        default        => $value,
    };
    if ($typed === null) err(t('Value does not fit the type of this setting', 'Der Wert passt nicht zum Typ dieser Einstellung'));

    $config->setValue($key, $typed);
    ok(t("$key saved", "$key gespeichert"));
    clearCacheFiles();
}

// ── Roles ─────────────────────────────────────────────────────────────────────
function cmdAdminList(): void {
    app();
    foreach (\Wruczek\TSWebsite\Roles::ALL as $role) {
        hdr($role);
        inf(t('People (ID): ', 'Personen (ID): ') . (implode(', ', \Wruczek\TSWebsite\Roles::getPeople($role)) ?: '-'));
        inf(t('Server groups: ', 'Servergruppen: ') . (implode(', ', \Wruczek\TSWebsite\Roles::getGroups($role)) ?: '-'));
    }
    echo "\n";
}

function cmdAdminOnline(): void {
    app();
    $clients = \Wruczek\TSWebsite\CacheManager::i()->getClientList();
    if ($clients === null) err(t('TeamSpeak is not reachable', 'TeamSpeak ist nicht erreichbar'));
    foreach ($clients as $client) {
        if ((int) $client['client_type'] !== 0) continue;
        echo '  ID ' . str_pad((string) $client['client_database_id'], 8) . $client['client_nickname'] . "\n";
    }
}

function personId(): int {
    $id = filter_var(param(0, 'id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $id ?: err(t('The ID is a positive number, see admin:online', 'Die ID ist eine positive Zahl, siehe admin:online'));
}

function cmdAdminAdd(): void {
    app();
    $role = option('role') ?? 'editor';
    if (!in_array($role, \Wruczek\TSWebsite\Roles::ALL, true)) err('--role=admin|editor');
    \Wruczek\TSWebsite\Roles::setPersonRole($id = personId(), $role);
    ok("ID $id: $role");
}

function cmdAdminRemove(): void {
    app();
    $id = personId();
    $admins = \Wruczek\TSWebsite\Roles::getPeople('admin');
    if ($admins === [$id] && !\Wruczek\TSWebsite\Roles::getGroups('admin')) {
        confirm(t('This is the only admin.', 'Das ist der einzige Admin.'));
    }
    \Wruczek\TSWebsite\Roles::setPersonRole($id, null);
    ok(t("ID $id has no personal access any more", "ID $id hat keinen persönlichen Zugriff mehr"));
}

function cmdAdminGroup(): void {
    app();
    $role = param(0, 'role');
    if (!in_array($role, \Wruczek\TSWebsite\Roles::ALL, true)) err(t('Role is admin or editor', 'Rolle ist admin oder editor'));
    \Wruczek\TSWebsite\Roles::setGroups($role, array_slice($GLOBALS['params'], 1));
    ok($role . ': ' . (implode(', ', \Wruczek\TSWebsite\Roles::getGroups($role)) ?: '-'));
}

function cmdSetupToken(): void {
    $token = bin2hex(random_bytes(12));
    $file = priv() . '/SETUP_TOKEN';
    if (file_put_contents($file, $token) === false) err(t('Cannot write ', 'Kann nicht schreiben: ') . $file);
    chmod($file, 0640);
    if (function_exists('posix_getuid') && posix_getuid() === 0) { chown($file, fileowner(priv())); chgrp($file, filegroup(priv())); }
    ok(t('One-time code: ', 'Einmal-Code: ') . $token);
    inf(t('Enter it on /admin/setup.php', 'Auf /admin/setup.php eingeben'));
    if (file_exists(priv() . '/SETUP_LOCK')) {
        inf(t('The setup page is locked (an admin exists). Use admin:add instead.', 'Die Setup-Seite ist gesperrt (es gibt schon einen Admin). Nutze stattdessen admin:add.'));
    }
}

// ── Languages ────────────────────────────────────────────────────────────────
/** A language needs a folder with the texts and a row in the database (for the menu) */
function cmdLangAdd(): void {
    $code = param(0, 'code');
    if (!preg_match('/^[a-z]{2,3}(-[a-z]{2,4})?$/i', $code)) err(t('The code looks like "fi" or "pt-br"', 'Der Code sieht so aus wie "fi" oder "pt-br"'));
    $name = param(1, 'name');
    $english = $GLOBALS['params'][2] ?? $name;
    if (!file_exists(cfg())) err(t('Not installed: dbconfig.php is missing', 'Nicht installiert: dbconfig.php fehlt'));

    // 1. copy the English texts, an existing translation is never overwritten
    $english_dir = priv() . '/locales/en';
    $dir = priv() . '/locales/' . strtolower($code);
    if (!is_dir($dir) && !mkdir($dir, 0755)) err(t('Cannot create ', 'Kann nicht anlegen: ') . $dir);
    foreach (glob("$english_dir/*.po") as $file) {
        $target = "$dir/" . basename($file);
        if (file_exists($target)) continue;
        if (!copy($file, $target)) err(t('Cannot write ', 'Kann nicht schreiben: ') . $target);
    }
    ok(t('Texts to translate: ', 'Zu übersetzende Texte: ') . $dir);

    // 2. show it in the language menu
    $db = require cfg();
    $pdo = connectDb($db);
    $table = ($db['prefix'] ?? 'tsw_') . 'languages';
    $exists = $pdo->prepare("SELECT 1 FROM `$table` WHERE LOWER(langcode) = LOWER(?)");
    $exists->execute([$code]);
    if (!$exists->fetchColumn()) {
        $id = 1 + (int) $pdo->query("SELECT MAX(langid) FROM `$table`")->fetchColumn();
        $pdo->prepare("INSERT INTO `$table` (langid, englishname, nativename, langcode, isdefault) VALUES (?, ?, ?, ?, 0)")
            ->execute([$id, $english, $name, $code]);
        ok(t('Added to the language menu', 'Im Sprachmenü eingetragen'));
    } else {
        inf(t('Already in the language menu', 'Steht schon im Sprachmenü'));
    }
    clearCacheFiles();
}

// ── Backup ────────────────────────────────────────────────────────────────────
/** Paths below the project which belong to the content of the website */
function contentPaths(bool $media): array {
    $paths = ['src/private/dbconfig.php', 'src/private/livekit.json', 'src/private/sql/datenschutz.html', 'src/private/push-vapid.pem',
              'src/img/og.png', 'src/img/themes', 'src/img/icons', 'src/img/pwa'];
    if ($media) array_push($paths, 'src/uploads', 'src/downloads', 'src/img/games');
    return array_values(array_filter($paths, static fn(string $p) => file_exists(root() . "/$p")));
}

function createBackup(array $db, bool $media): string {
    $dir = root() . '/backups'; // outside of the web root
    if (!is_dir($dir) && !mkdir($dir, 0700)) err(t('Cannot create ', 'Kann nicht anlegen: ') . $dir);

    $pdo = connectDb($db);
    $sql = "SET FOREIGN_KEY_CHECKS=0;\n";
    foreach (tables($pdo, $db['prefix'] ?? 'tsw_') as $table) {
        $create = $pdo->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_NUM)[1];
        $sql .= "DROP TABLE IF EXISTS `$table`;\n$create;\n";
        foreach ($pdo->query("SELECT * FROM `$table`", PDO::FETCH_ASSOC) as $row) {
            $values = array_map(static fn($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), array_values($row));
            $sql .= "INSERT INTO `$table` (`" . implode('`,`', array_keys($row)) . '`) VALUES (' . implode(',', $values) . ");\n";
        }
    }
    $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";

    $old = umask(0077); // contains passwords
    file_put_contents("$dir/database.sql", $sql);
    $file = "$dir/backup-" . date('Y-m-d_His') . '.tar.gz';
    $command = 'tar czf ' . escapeshellarg($file) . ' -C ' . escapeshellarg($dir) . ' database.sql -C ' . escapeshellarg(root());
    foreach (contentPaths($media) as $path) $command .= ' ' . escapeshellarg($path);
    passthru($command, $status);
    unlink("$dir/database.sql");
    umask($old);

    if ($status !== 0) err(t('Backup failed', 'Sicherung fehlgeschlagen'));
    ok(t('Backup: ', 'Sicherung: ') . $file);
    return $file;
}

function cmdBackup(): void {
    if (!file_exists(cfg())) err(t('Not installed: dbconfig.php is missing', 'Nicht installiert: dbconfig.php fehlt'));
    createBackup(require cfg(), !option('without-media'));
}

function cmdRestore(): void {
    $file = realpath(param(0, 'file')) ?: err(t('File not found', 'Datei nicht gefunden'));
    confirm(t('This overwrites database and files with the backup. Only restore backups you made yourself.',
              'Das überschreibt Datenbank und Dateien mit der Sicherung. Spiele nur selbst erstellte Sicherungen ein.'));

    $tmp = sys_get_temp_dir() . '/tsw-restore-' . bin2hex(random_bytes(6));
    mkdir($tmp, 0700);
    passthru('tar xzf ' . escapeshellarg($file) . ' -C ' . escapeshellarg($tmp), $status);
    if ($status !== 0 || !is_file("$tmp/database.sql")) err(t('Not a backup of this tool', 'Keine Sicherung dieses Werkzeugs'));

    $db = require (file_exists(cfg()) ? cfg() : "$tmp/src/private/dbconfig.php");
    runSql($db, file_get_contents("$tmp/database.sql"), 'database.sql');
    // the access data of this server stays
    foreach (['src/private/dbconfig.php', 'src/private/livekit.json'] as $own) {
        if (file_exists(root() . "/$own") && is_file("$tmp/$own")) unlink("$tmp/$own");
    }
    if (is_dir("$tmp/src")) passthru('cp -a ' . escapeshellarg("$tmp/src/.") . ' ' . escapeshellarg(root() . '/src'), $status);
    exec('rm -rf ' . escapeshellarg($tmp));
    if ($status !== 0) err(t('Files could not be copied', 'Dateien konnten nicht kopiert werden'));
    if (!file_exists(lock())) file_put_contents(lock(), 'Restored on ' . date('Y-m-d H:i:s'));
    clearCacheFiles();
    ok(t('Backup restored', 'Sicherung zurückgespielt'));
}

function runSql(array $db, string $sql, string $name): void {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    try {
        $mysqli = new \mysqli($db['host'], $db['username'], $db['password'], $db['database'], (int) ($db['port'] ?? 3306));
        $mysqli->set_charset('utf8mb4');
        $mysqli->multi_query($sql);
        do { if ($result = $mysqli->store_result()) $result->free(); } while ($mysqli->next_result());
        $mysqli->close();
    } catch (\mysqli_sql_exception $e) {
        err(t('SQL error in ', 'SQL-Fehler in ') . "$name: " . $e->getMessage());
    }
}

// ════════════════════════════════════════════════════════════════════════════
// SAVE
// ════════════════════════════════════════════════════════════════════════════
function cmdSave(): void {
    hdr(t('Save profile', 'Profil speichern'));

    if (file_exists(cfg())) {
        $db = require cfg();
        act(t('dbconfig.php read', 'dbconfig.php gelesen'));
    } else {
        echo "\n  " . yellow(t("dbconfig.php not found — enter database credentials:","dbconfig.php nicht gefunden — Datenbankdaten eingeben:")) . "\n";
        $db = [
            'type'     => 'mysql',
            'host'     => ask(t('DB host',     'DB-Host'),           '127.0.0.1'),
            'username' => ask(t('DB user',     'DB-Benutzername')),
            'password' => ask(t('DB password', 'DB-Passwort')),
            'database' => ask(t('DB name',     'DB-Name'),            'ts_website'),
            'prefix'   => ask(t('Table prefix','Tabellen-Prefix'),    'tsw_'),
            'port'     => ask(t('DB port',     'DB-Port'),            '3306'),
            'charset'  => 'utf8mb4',
        ];
    }

    act(t('Connecting to database...', 'Datenbankverbindung herstellen...'));
    $pdo    = connectDb($db);
    $prefix = $db['prefix'] ?? 'tsw_';
    ok(t('Connected to ', 'Verbunden mit ') . $db['database'] . '@' . $db['host']);

    $queryKeys = ['query_hostname','query_port','query_username','query_password',
                  'query_displayip','query_nickname','tsserver_port'];
    $query = [];
    try {
        $in   = implode("','", $queryKeys);
        $rows = $pdo->query("SELECT identifier, value FROM {$prefix}config WHERE identifier IN ('$in')")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) $query[$r['identifier']] = $r['value'];
        if (count($query) > 0) {
            act(t('Query settings read from DB', 'Query-Einstellungen aus DB gelesen'));
        }
    } catch (\Exception $e) {
        inf(t('Query settings not readable: ', 'Query-Einstellungen nicht lesbar: ') . $e->getMessage());
    }

    $defaults = ['query_hostname'=>'127.0.0.1','query_port'=>'10011','query_username'=>'',
                 'query_password'=>'','query_displayip'=>'','query_nickname'=>'TS-website','tsserver_port'=>'9987'];
    foreach ($defaults as $k => $d) {
        if (empty($query[$k])) $query[$k] = ask('TS ' . str_replace(['query_','_'], ['',''], $k), $d);
    }

    $roleKeys = ['admin_cldbids', 'editor_cldbids', 'admin_sgids', 'editor_sgids'];
    $siteKeys = ['baseurl','website_title','nav_brand','timezone','usingcloudflare', ...$roleKeys];
    $site = [];
    try {
        $in   = implode("','", $siteKeys);
        $rows = $pdo->query("SELECT identifier, value FROM {$prefix}config WHERE identifier IN ('$in')")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) $site[$r['identifier']] = $r['value'];
    } catch (\Exception $e) {}

    $siteD = ['baseurl'=>'http://localhost','website_title'=>$query['query_displayip'] ?? 'TS-Website',
              'nav_brand'=>$query['query_displayip'] ?? 'TS-Website','timezone'=>'Europe/Berlin','usingcloudflare'=>'false', 'admin_cldbids' => '[]'];
    foreach ($roleKeys as $k) $site[$k] ??= '[]';
    foreach ($siteD as $k => $d) {
        if (empty($site[$k])) $site[$k] = ask("Site $k", $d);
    }

    $profile = ['db' => $db, 'query' => $query, 'site' => $site];
    file_put_contents(profile(), json_encode($profile, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    ok(t('Profile saved: ', 'Profil gespeichert: ') . profile());
    inf('DB:    ' . $db['username'] . '@' . $db['host'] . '/' . $db['database']);
    inf('Query: ' . ($query['query_username'] ?? '?') . '@' . ($query['query_hostname'] ?? '?') . ':' . ($query['query_port'] ?? '?'));
    inf('Site:  ' . ($site['baseurl'] ?? '?') . ' | ' . ($site['website_title'] ?? '?'));
}

// ════════════════════════════════════════════════════════════════════════════
// INSTALL
// ════════════════════════════════════════════════════════════════════════════
function cmdInstall(): void {
    hdr(t('Installation from profile', 'Installation aus Profil'));

    $profile = loadProfile();
    $db      = $profile['db'];
    $query   = $profile['query'] ?? [];
    $site    = $profile['site']  ?? [];
    $prefix  = $db['prefix'] ?? 'tsw_';

    protectExistingData($db);

    act(t('Writing dbconfig.php...', 'dbconfig.php schreiben...'));
    writeDbConfig($db);
    ok(t('dbconfig.php created', 'dbconfig.php erstellt'));

    act(t('Connecting to database...', 'Datenbankverbindung herstellen...'));
    $pdo = connectDb($db);
    ok(t('Connected', 'Verbunden'));

    dropAndRecreate($pdo, $prefix);

    if (!empty($query)) {
        act(t('Writing TeamSpeak connection data...', 'TeamSpeak-Verbindungsdaten schreiben...'));
        foreach ($query as $k => $v) $pdo->prepare("UPDATE {$prefix}config SET value=? WHERE identifier=?")->execute([$v,$k]);
        ok(t('Query settings written', 'Query-Einstellungen geschrieben'));
    }
    if (!empty($site)) {
        act(t('Writing website settings...', 'Website-Einstellungen schreiben...'));
        foreach ($site as $k => $v) saveSetting($pdo, $prefix, $k, $v);
        ok(t('Website settings written', 'Website-Einstellungen geschrieben'));
    }

    act(t('Setting installer lock...', 'Installer-Lock setzen...'));
    if (@file_put_contents(lock(), t('Installed via tsw CLI on ','Installiert via tsw CLI am ') . date('d.m.Y H:i:s')) === false)
        err(t('Could not write INSTALLER_LOCK — run as root', 'Konnte INSTALLER_LOCK nicht schreiben — als root ausfuehren'));
    ok(t('INSTALLER_LOCK set', 'INSTALLER_LOCK gesetzt'));

    createGames($db);
    clearCacheFiles();

    if (file_exists(autoload())) {
        act(t('Syncing server icons...', 'Server-Icons synchronisieren...'));
        try {
            app();
            \Wruczek\TSWebsite\ServerIconCache::syncIcons();
            ok(t('Icons synced', 'Icons synchronisiert'));
        } catch (\Throwable $e) {
            inf(t('Skipped: ', 'Uebersprungen: ') . $e->getMessage());
        }
    }

    hdr(t('Installation complete ✓', 'Installation abgeschlossen ✓'));
    inf('→ ' . ($site['baseurl'] ?? 'http://localhost') . '/       ' . t('Website ready', 'Website direkt nutzbar'));
    inf('→ ' . ($site['baseurl'] ?? 'http://localhost') . '/admin/ Admin panel');
    echo "\n";
}

// ════════════════════════════════════════════════════════════════════════════
// RESET
// ════════════════════════════════════════════════════════════════════════════
function cmdReset(): void {
    global $clean;
    hdr($clean ? t('Full reset (--clean)', 'Vollstaendiger Reset (--clean)') : t('Reset', 'Zuruecksetzen'));

    $profile = loadProfile();
    $db      = $profile['db'];
    $query   = $profile['query'] ?? [];
    $site    = $profile['site']  ?? [];
    $prefix  = $db['prefix'] ?? 'tsw_';

    protectExistingData($db);

    act(t('Connecting to database...', 'Datenbankverbindung herstellen...'));
    $pdo = connectDb($db);
    ok(t('Connected', 'Verbunden'));

    dropAndRecreate($pdo, $prefix);

    foreach (array_merge($query, $site) as $k => $v) saveSetting($pdo, $prefix, $k, $v);
    ok(t('Connection and site settings restored', 'Verbindungs- und Site-Einstellungen wiederhergestellt'));

    if ($clean) {
        act(t('Deleting locks...', 'Sperrdateien loeschen...'));
        tryDelete(lock());
        tryDelete(priv() . '/SETUP_LOCK');
        tryDelete(priv() . '/SETUP_TOKEN');

        act(t('Deleting dbconfig.php...', 'dbconfig.php loeschen...'));
        tryDelete(cfg());
    } else {
        act(t('Restoring dbconfig.php...', 'dbconfig.php wiederherstellen...'));
        writeDbConfig($db);
        ok(t('dbconfig.php restored', 'dbconfig.php wiederhergestellt'));
    }

    if (!$clean) createGames($db);
    clearCacheFiles();

    hdr(t('Reset complete', 'Reset abgeschlossen'));
    if ($clean) {
        inf(t('→ http://localhost/installer/   Installer from step 1',
              '→ http://localhost/installer/   Installer ab Schritt 1'));
    } else {
        inf(t('The website is installed and empty.', 'Die Website ist installiert und leer.'));
    }
    echo "\n";
}

// ── Status ────────────────────────────────────────────────────────────────────
function cmdStatus(): void {
    hdr(t('Current status', 'Aktueller Status'));

    $chk = function(string $label, bool $ok, string $detail = ''): void {
        $icon  = $ok ? "\033[32m✓\033[0m" : "\033[31m✗\033[0m";
        $extra = $detail ? "  \033[90m($detail)\033[0m" : '';
        echo "  $icon  $label$extra\n";
    };

    $chk(t('dbconfig.php present',   'dbconfig.php vorhanden'),   file_exists(cfg()));
    $chk(t('INSTALLER_LOCK present', 'INSTALLER_LOCK vorhanden'), file_exists(lock()));

    $pOk = file_exists(profile());
    $chk(t('Reset profile present', 'Reset-Profil vorhanden'), $pOk,
         $pOk ? t('last modified: ','zuletzt: ') . date('d.m.Y H:i', filemtime(profile())) : '');
    if ($pOk) {
        $p = json_decode(file_get_contents(profile()), true);
        inf(t('Sections: ', 'Abschnitte: ') . implode(', ', array_keys($p)));
    }

    if (file_exists(cfg())) {
        try {
            $db     = require cfg();
            $pdo    = connectDb($db);
            $prefix = $db['prefix'] ?? 'tsw_';
            $tables = $pdo->query("SHOW TABLES LIKE '" . str_replace('_','\\_',$prefix) . "%'")->fetchAll(PDO::FETCH_COLUMN);
            $chk(t('DB tables','DB-Tabellen') . ' (' . count($tables) . ')', count($tables) > 0, implode(', ', $tables));
        } catch (\Exception $e) {
            $chk(t('DB connection', 'DB-Verbindung'), false, $e->getMessage());
        }
    } else {
        $chk(t('Check DB tables', 'DB-Tabellen pruefen'), false, t('dbconfig.php missing', 'dbconfig.php fehlt'));
    }
    echo "\n";
}

// ── Clear Cache ───────────────────────────────────────────────────────────────
function cmdClearCache(): void {
    hdr(t('Clear cache', 'Cache leeren'));
    clearCacheFiles();
    ok(t('Cache cleared successfully', 'Cache erfolgreich geleert'));
}

// ── Helper functions ──────────────────────────────────────────────────────────
function loadProfile(): array {
    if (!file_exists(profile()))
        err(t('No profile found — run first: php tsw.phar save', 'Kein Profil — bitte zuerst: php tsw.phar save'));
    return json_decode(file_get_contents(profile()), true);
}

function connectDb(array $db): PDO {
    $GLOBALS['_db'] = $db;
    $dsn = 'mysql:host=' . $db['host'] . ';port=' . ($db['port']??3306) . ';dbname=' . $db['database'] . ';charset=' . ($db['charset']??'utf8mb4');
    try {
        return new PDO($dsn, $db['username'], $db['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    } catch (\PDOException $e) {
        err(t('DB connection failed: ', 'DB-Verbindung fehlgeschlagen: ') . $e->getMessage());
    }
}

function dropAndRecreate(PDO $pdo, string $prefix): void {
    act(t("Dropping tables with prefix '$prefix'...", "Tabellen mit Prefix '$prefix' loeschen..."));
    $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
    $tables = $pdo->query("SHOW TABLES LIKE '" . str_replace('_','\\_',$prefix) . "%'")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $tbl) { $pdo->exec("DROP TABLE `$tbl`"); inf(t("Dropped: ","Geloescht: ") . $tbl); }
    $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
    ok(count($tables) . t(' tables dropped', ' Tabellen geloescht'));

    $db = $GLOBALS['_db'];
    foreach ([SQL_MAIN, SQL_LANG] as $sqlFile) {
        act(t('Running SQL: ', 'SQL ausfuehren: ') . basename($sqlFile) . '...');
        $sql = file_get_contents($sqlFile);
        if ($sql === false) err(t("SQL file not readable: ","SQL-Datei nicht lesbar: ") . $sqlFile);
        $sql = str_replace('DBPREFIX', $prefix, $sql);
        $mysqli = new \mysqli($db['host'], $db['username'], $db['password'], $db['database'], (int)($db['port']??3306));
        if ($mysqli->connect_error) err('mysqli: ' . $mysqli->connect_error);
        $mysqli->set_charset('utf8mb4');
        if (!$mysqli->multi_query($sql)) err(t('SQL error in ','SQL-Fehler in ') . basename($sqlFile) . ': ' . $mysqli->error);
        do { if ($r = $mysqli->store_result()) $r->free(); } while ($mysqli->next_result());
        $mysqli->close();
        ok(basename($sqlFile) . t(' executed', ' ausgefuehrt'));
    }
}

function writeDbConfig(array $db): void {
    $lines = '';
    foreach ($db as $k => $v) $lines .= sprintf("    '%s' => '%s',\n", addcslashes($k,"'"), addcslashes($v,"'"));
    $code = "<?php\n/* TS-website database config — generated by tsw CLI on " . date('d-m-Y H:i:s') . " */\nreturn [\n" . rtrim($lines,",\n") . "\n];\n";
    if (@file_put_contents(cfg(), $code) === false)
        err(t('Could not write dbconfig.php — run as root', 'Konnte dbconfig.php nicht schreiben — als root ausfuehren'));
}

function clearCacheFiles(): void {
    act(t('Clearing cache...', 'Cache leeren...'));
    $n = 0; $skip = 0;
    foreach (array_merge(glob(cache().'/*.cache.php')??[], glob(cache().'/templates/*.php')?:[]) as $f) {
        @unlink($f) ? $n++ : $skip++;
    }
    if ($skip) inf("$skip " . t('files skipped (permissions)', 'Dateien uebersprungen (Rechte)'));
    ok("$n " . t('cache files deleted', 'Cache-Dateien geloescht'));
}

function saveSetting(PDO $pdo, string $prefix, string $key, string $value): void {
    $type = preg_match('/_(cldbids|sgids)$/', $key) ? 'JSON' : 'STRING';
    $exists = $pdo->prepare("SELECT 1 FROM {$prefix}config WHERE identifier = ?");
    $exists->execute([$key]);
    $sql = $exists->fetchColumn()
        ? "UPDATE {$prefix}config SET value = ? WHERE identifier = ?"
        : "INSERT INTO {$prefix}config (value, identifier, type, user_editable) VALUES (?, ?, '$type', 0)";
    $pdo->prepare($sql)->execute([$value, $key]);
}

function createGames(array $db): void {
    $file = priv() . '/sql/games.sql';
    if (!is_file($file)) return;
    runSql($db, str_replace('DBPREFIX', $db['prefix'] ?? 'tsw_', file_get_contents($file)), 'games.sql');

    // the artwork of the example games is not part of every installation
    $pdo = connectDb($db);
    $table = ($db['prefix'] ?? 'tsw_') . 'games';
    foreach ($pdo->query("SELECT gameid, cover FROM `$table` WHERE cover <> ''")->fetchAll(PDO::FETCH_ASSOC) as $game) {
        if (!is_file(root() . '/src/' . $game['cover'])) {
            $pdo->prepare("UPDATE `$table` SET cover = '' WHERE gameid = ?")->execute([$game['gameid']]);
        }
    }
    ok(t('Games table ready', 'Spieletabelle angelegt'));
}
