<?php
/**
 * TS-Website installer. Runs only while private/INSTALLER_LOCK does not exist.
 * Steps: 1 requirements, 2 database, 3 TeamSpeak, 4 website, 5 done (with guide)
 */

require_once __DIR__ . "/../private/php/constants.php";
require_once __PRIVATE_DIR . "/php/I18n.php";

use PlanetTeamSpeak\TeamSpeak3Framework\TeamSpeak3;
use Wruczek\TSWebsite\I18n;

session_name("tswebsite_installer");
session_start();

if (!empty($_GET['lang']) && preg_match('/^[a-z-]{2,5}$/', $_GET['lang'])) {
    setcookie('tswebsite_language', $_GET['lang'], time() + 60 * 60 * 24 * 90, '/');
    $_COOKIE['tswebsite_language'] = $_GET['lang'];
}
I18n::detectLocale('de');

function t(string $key, array $args = []): string {
    return I18n::t($key, 'installer', $args);
}

function h($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES);
}

// the final page is shown once to the browser which finished the installation
$justFinished = !empty($_SESSION['done']);

if (!$justFinished && is_file(__INSTALLER_LOCK_FILE) && filesize(__INSTALLER_LOCK_FILE) > 1) {
    http_response_code(403);
    die(h(t('SETUP_LOCKED')));
}

if (!is_file(__PRIVATE_DIR . '/vendor/autoload.php')) {
    die('Please run <code>composer install</code> in the web directory first.');
}
require_once __PRIVATE_DIR . '/vendor/autoload.php';

// not part of the download
if (!is_dir(__CACHE_DIR)) {
    @mkdir(__CACHE_DIR, 0775);
}

$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$errors = [];

// ── Helpers ──────────────────────────────────────────────────────────────────
function requirements(): array {
    $list = [[t('SETUP_REQ_PHP'), PHP_VERSION_ID >= 80400, PHP_VERSION]];
    foreach (['mbstring', 'json', 'pdo_mysql', 'mysqli', 'curl'] as $extension) {
        $list[] = ["PHP: $extension", extension_loaded($extension), ''];
    }
    foreach (['private' => __PRIVATE_DIR, 'private/cache' => __CACHE_DIR] as $name => $dir) {
        $list[] = [t('SETUP_REQ_WRITABLE', [$name]), is_writable($dir), ''];
    }
    return $list;
}

function db(array $c): mysqli {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $db = new mysqli($c['host'], $c['username'], $c['password'], $c['database'], (int) $c['port']);
    $db->set_charset('utf8mb4');
    return $db;
}

function connectionFromConfig(): array {
    $c = require __CONFIG_FILE;
    return [db($c), $c['prefix']];
}

function runSqlFile(mysqli $db, string $file, string $prefix): void {
    $db->multi_query(str_replace('DBPREFIX', $prefix, file_get_contents($file)));
    do { if ($result = $db->store_result()) $result->free(); } while ($db->next_result());
}

function saveSetting(mysqli $db, string $prefix, string $key, string $value, string $type = 'STRING'): void {
    $exists = $db->prepare("SELECT 1 FROM {$prefix}config WHERE identifier = ?");
    $exists->execute([$key]);
    if ($exists->get_result()->num_rows) {
        $db->prepare("UPDATE {$prefix}config SET value = ? WHERE identifier = ?")->execute([$value, $key]);
    } else {
        $db->prepare("INSERT INTO {$prefix}config (identifier, type, value) VALUES (?, ?, ?)")->execute([$key, $type, $value]);
    }
}

function redirectToStep(int $step): never {
    header("Location: index.php?step=$step");
    exit;
}

// ── Form handling ────────────────────────────────────────────────────────────
$done = $_SESSION['done'] ?? null;
$allOk = !in_array(false, array_column(requirements(), 1), true);
$step = $done ? 5 : max(1, min(4, (int) ($_GET['step'] ?? 1)));
if ($step > 1 && !$allOk) $step = 1;
// steps 3 and 4 only for the browser which set up the database
if (($step === 3 || $step === 4) && empty($_SESSION['database'])) $step = 2;

$input = static fn(string $name, string $default = '') => trim((string) ($_POST[$name] ?? $default));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$done) {
    if (!hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''))) {
        $errors[] = t('SETUP_ERR_SESSION');
    } elseif ($step === 2) {
        $config = [
            'type' => 'mysql', 'host' => $input('host'), 'port' => $input('port', '3306'), 'database' => $input('database'),
            'username' => $input('username'), 'password' => (string) ($_POST['password'] ?? ''),
            'prefix' => $input('prefix', 'tsw_'), 'charset' => 'utf8mb4',
        ];
        if (!preg_match('/^[A-Za-z0-9_]{1,20}$/', $config['prefix'])) {
            $errors[] = t('SETUP_ERR_PREFIX');
        } else {
            try {
                $db = db($config);
                $like = $db->real_escape_string(addcslashes($config['prefix'], '_%'));
                $exists = $db->query("SHOW TABLES LIKE '$like%'")->num_rows > 0;

                if ($exists && empty($_POST['keep'])) {
                    $errors[] = t('SETUP_ERR_TABLES_EXIST');
                } else {
                    if (!$exists) {
                        runSqlFile($db, __DIR__ . '/dbinstall_mysql.sql', $config['prefix']);
                        runSqlFile($db, __DIR__ . '/dbinstall_mysql_lang.sql', $config['prefix']);
                    }
                    $code = "<?php\n// created by the installer\nreturn " . var_export($config, true) . ";\n";
                    if (file_put_contents(__CONFIG_FILE, $code) === false) {
                        $errors[] = t('SETUP_ERR_WRITE', ['private/dbconfig.php']);
                    } else {
                        @chmod(__CONFIG_FILE, 0640);
                        $_SESSION['database'] = true;
                        redirectToStep(3);
                    }
                }
            } catch (mysqli_sql_exception $e) {
                $errors[] = t('SETUP_ERR_DB') . ' ' . $e->getMessage();
            }
        }
    } elseif ($step === 3) {
        $query = [
            'query_hostname' => $input('query_hostname'), 'query_port' => $input('query_port', '10011'),
            'query_username' => $input('query_username'), 'query_password' => (string) ($_POST['query_password'] ?? ''),
            'tsserver_port' => $input('tsserver_port', '9987'), 'query_displayip' => $input('query_displayip'),
            'query_nickname' => $input('query_nickname', 'TS-website'),
        ];
        if (empty($_POST['skip'])) {
            try {
                TeamSpeak3::factory(sprintf('serverquery://%s:%s@%s:%d/?server_port=%d&blocking=0&timeout=5',
                    rawurlencode($query['query_username']), rawurlencode($query['query_password']),
                    $query['query_hostname'], $query['query_port'], $query['tsserver_port']))->serverGetSelected()->getInfo();
            } catch (\Throwable $e) {
                $errors[] = t('SETUP_ERR_TS') . ' ' . str_replace($query['query_password'] ?: "\0", '***', $e->getMessage());
            }
        }
        if (!$errors) {
            [$db, $prefix] = connectionFromConfig();
            foreach ($query as $key => $value) saveSetting($db, $prefix, $key, $value);
            redirectToStep(4);
        }
    } elseif ($step === 4) {
        $title = $input('website_title');
        $url = rtrim($input('baseurl'), '/');
        $timezone = $input('timezone', 'Europe/Berlin');
        if ($title === '' || !preg_match('#^https?://#', $url) || !in_array($timezone, timezone_identifiers_list(), true)) {
            $errors[] = t('SETUP_ERR_SITE');
        } else {
            [$db, $prefix] = connectionFromConfig();
            foreach (['website_title' => $title, 'nav_brand' => $title, 'baseurl' => $url, 'timezone' => $timezone] as $key => $value) {
                saveSetting($db, $prefix, $key, $value);
            }

            // games which are already there (kept tables) stay as they are
            if (!$db->query("SHOW TABLES LIKE '" . $db->real_escape_string(addcslashes($prefix . 'games', '_%')) . "'")->num_rows) {
                runSqlFile($db, __PRIVATE_DIR . '/sql/games.sql', $prefix);
                if (empty($_POST['example_games'])) {
                    $db->query("DELETE FROM {$prefix}games");
                } else {
                    // the artwork of the example games is not part of every download
                    foreach ($db->query("SELECT gameid, cover FROM {$prefix}games WHERE cover <> ''")->fetch_all(MYSQLI_ASSOC) as $game) {
                        if (!is_file(__BASE_DIR . '/' . $game['cover'])) {
                            $db->query("UPDATE {$prefix}games SET cover = '' WHERE gameid = " . (int) $game['gameid']);
                        }
                    }
                }
            }

            $admins = $db->query("SELECT value FROM {$prefix}config WHERE identifier = 'admin_cldbids'")->fetch_row();
            if (!json_decode($admins[0] ?? '[]', true) && is_file(__PRIVATE_DIR . '/SETUP_LOCK')) {
                unlink(__PRIVATE_DIR . '/SETUP_LOCK');
            }

            $token = bin2hex(random_bytes(12));
            $written = file_put_contents(__PRIVATE_DIR . '/SETUP_TOKEN', $token) !== false
                && file_put_contents(__INSTALLER_LOCK_FILE, 'Installed on ' . date('Y-m-d H:i:s')) !== false;
            if (!$written) {
                $errors[] = t('SETUP_ERR_WRITE', ['private/']);
            } else {
                @chmod(__PRIVATE_DIR . '/SETUP_TOKEN', 0640);
                $_SESSION['done'] = ['token' => $token, 'url' => $url];
                redirectToStep(5);
            }
        }
    }
}

// ── Page ─────────────────────────────────────────────────────────────────────
function field(string $name, string $label, string $default = '', string $type = 'text', string $hint = ''): void {
    $value = $type === 'password' ? '' : (string) ($_POST[$name] ?? $default);
    echo '<div class="form-group"><label for="f-' . $name . '">' . h(t($label)) . '</label>'
        . '<input class="form-control" id="f-' . $name . '" type="' . $type . '" name="' . $name . '" value="' . h($value) . '">'
        . ($hint ? '<small class="form-text text-muted">' . h(t($hint)) . '</small>' : '') . '</div>';
}

function check(string $name, string $label, bool $checked = false): void {
    $on = $_SERVER['REQUEST_METHOD'] === 'POST' ? !empty($_POST[$name]) : $checked;
    echo '<div class="custom-control custom-checkbox mb-3"><input type="checkbox" class="custom-control-input" id="f-' . $name
        . '" name="' . $name . '" value="1"' . ($on ? ' checked' : '') . '><label class="custom-control-label" for="f-' . $name . '">'
        . h(t($label)) . '</label></div>';
}

$titles = [1 => 'SETUP_STEP_REQUIREMENTS', 2 => 'SETUP_STEP_DATABASE', 3 => 'SETUP_STEP_TEAMSPEAK', 4 => 'SETUP_STEP_WEBSITE', 5 => 'SETUP_STEP_DONE'];
$guessUrl = (!empty($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost')
    . rtrim(dirname($_SERVER['SCRIPT_NAME'], 2), '/');
?>
<!DOCTYPE html>
<html lang="<?= h(I18n::getLocale()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= h(t($titles[$step])) ?> — TS-Website</title>
    <link rel="stylesheet" href="../lib/bootstrap/4.6.0/css/bootstrap.min.css">
</head>
<body class="bg-light">
<div class="container py-4" style="max-width: 46rem">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">TS-Website <?= h(__TSWEBSITE_VERSION) ?></h1>
        <span><a href="?step=<?= $step ?>&amp;lang=de">Deutsch</a> | <a href="?step=<?= $step ?>&amp;lang=en">English</a></span>
    </div>
    <ul class="nav nav-pills nav-fill mb-3 small">
        <?php foreach ($titles as $number => $title): ?>
        <li class="nav-item"><span class="nav-link<?= $number === $step ? ' active' : ' disabled' ?>"><?= $number ?>. <?= h(t($title)) ?></span></li>
        <?php endforeach; ?>
    </ul>

    <?php foreach ($errors as $error): ?><div class="alert alert-danger" role="alert"><?= h($error) ?></div><?php endforeach; ?>

    <div class="card"><div class="card-body">
    <?php if ($step === 1): ?>
        <table class="table table-sm">
            <?php foreach (requirements() as [$label, $ok, $detail]): ?>
            <tr><td><?= h($label) ?> <span class="text-muted"><?= h($detail) ?></span></td>
                <td class="text-right"><span class="badge badge-<?= $ok ? 'success' : 'danger' ?>"><?= h(t($ok ? 'SETUP_OK' : 'SETUP_MISSING')) ?></span></td></tr>
            <?php endforeach; ?>
        </table>
        <?php if ($allOk): ?><a class="btn btn-primary" href="?step=2"><?= h(t('SETUP_NEXT')) ?></a>
        <?php else: ?><a class="btn btn-secondary" href="?step=1"><?= h(t('SETUP_AGAIN')) ?></a><?php endif; ?>

    <?php elseif ($step < 5): ?>
        <form method="post" action="?step=<?= $step ?>">
            <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
            <?php if ($step === 2) {
                echo '<p>' . h(t('SETUP_DB_INTRO')) . '</p>';
                field('host', 'SETUP_DB_HOST', '127.0.0.1');
                field('port', 'SETUP_DB_PORT', '3306', 'number');
                field('database', 'SETUP_DB_NAME', 'ts_website');
                field('username', 'SETUP_DB_USER');
                field('password', 'SETUP_DB_PASSWORD', '', 'password');
                field('prefix', 'SETUP_DB_PREFIX', 'tsw_');
                check('keep', 'SETUP_DB_KEEP');
            } elseif ($step === 3) {
                echo '<p>' . h(t('SETUP_TS_INTRO')) . '</p>';
                field('query_hostname', 'SETUP_TS_HOST', '127.0.0.1');
                field('query_port', 'SETUP_TS_QUERYPORT', '10011', 'number');
                field('query_username', 'SETUP_TS_USER', '', 'text', 'SETUP_TS_USER_HINT');
                field('query_password', 'SETUP_TS_PASSWORD', '', 'password');
                field('tsserver_port', 'SETUP_TS_VOICEPORT', '9987', 'number');
                field('query_displayip', 'SETUP_TS_ADDRESS', $_SERVER['HTTP_HOST'] ?? '', 'text', 'SETUP_TS_ADDRESS_HINT');
                field('query_nickname', 'SETUP_TS_NICKNAME', 'TS-website');
                check('skip', 'SETUP_TS_SKIP');
            } else {
                field('website_title', 'SETUP_SITE_TITLE');
                field('baseurl', 'SETUP_SITE_URL', $guessUrl, 'url');
                field('timezone', 'SETUP_SITE_TIMEZONE', 'Europe/Berlin');
                check('example_games', 'SETUP_SITE_GAMES', true);
            } ?>
            <button class="btn btn-primary"><?= h(t('SETUP_NEXT')) ?></button>
        </form>

    <?php else: ?>
        <div class="alert alert-success"><?= h(t('SETUP_DONE')) ?></div>

        <h2 class="h5"><?= h(t('SETUP_GUIDE_LOGIN_TITLE')) ?></h2>
        <p class="mb-1"><?= h(t('SETUP_GUIDE_CODE')) ?></p>
        <p><code class="h5 user-select-all"><?= h($done['token']) ?></code></p>
        <ol>
            <li><?= h(t('SETUP_GUIDE_LOGIN_1')) ?></li>
            <li><?= h(t('SETUP_GUIDE_LOGIN_2')) ?> <a href="../admin/setup.php" target="_blank"><?= h($done['url']) ?>/admin/setup.php</a></li>
            <li><?= h(t('SETUP_GUIDE_LOGIN_3')) ?> <code><?= h($done['url']) ?>/admin/</code></li>
        </ol>

        <?php foreach (['ROLES', 'GAMES', 'NEWS', 'FAQ', 'LEGAL'] as $topic): ?>
            <h2 class="h5 mt-4"><?= h(t("SETUP_GUIDE_{$topic}_TITLE")) ?></h2>
            <p><?= h(t("SETUP_GUIDE_{$topic}")) ?></p>
        <?php endforeach; ?>

        <h2 class="h5 mt-4"><?= h(t('SETUP_GUIDE_CLI_TITLE')) ?></h2>
        <p><?= h(t('SETUP_GUIDE_CLI')) ?></p>
        <pre class="bg-dark text-light p-3 rounded">php tsw.phar list
php tsw.phar status
php tsw.phar admin:online
php tsw.phar admin:add 42 --role=editor
php tsw.phar config:set website_title "TeamSpeak"
php tsw.phar backup</pre>
        <a class="btn btn-primary" href="../"><?= h(t('SETUP_TO_WEBSITE')) ?></a>
    <?php endif; ?>
    </div></div>
</div>
</body>
</html>
