<?php
/**
 * Shared admin layout helpers.
 * Call adminHeader($title) and adminFooter() in each page.
 */

use Wruczek\TSWebsite\Auth;
use Wruczek\TSWebsite\I18n;

/**
 * Translate a string in the admin domain and return it.
 */
// Language switcher — same cookie as installer/frontend
if (!empty($_GET['lang'])) {
    $requestedLang = preg_replace('/[^a-zA-Z0-9\-_]/', '', $_GET['lang']);
    if ($requestedLang !== '') {
        setcookie('tswebsite_language', $requestedLang, time() + 60 * 60 * 24 * 90, '/');
        $_COOKIE['tswebsite_language'] = $requestedLang;
        \Wruczek\TSWebsite\I18n::detectLocale();
    }
}

const ADMIN_LANG_NAMES = [
    'en'    => 'English',     'en-us' => 'English (US)',
    'de'    => 'Deutsch',     'pl'    => 'Polski',
    'ru'    => 'Русский',     'fr'    => 'Français',
    'es'    => 'Español',     'it'    => 'Italiano',
    'nl'    => 'Nederlands',  'cs'    => 'Čeština',
    'hu'    => 'Magyar',      'pt-br' => 'Português (Brasil)',
    'pt-pt' => 'Português (Portugal)',
    'tr'    => 'Türkçe',      'sv'    => 'svenska',
    'nb'    => 'norsk (bokmål)', 'da'  => 'Dansk',
    'uk'    => 'Українська',  'be'    => 'Беларуская',
    'bs'    => 'Босански',    'el'    => 'Ελληνικά',
    'bg'    => 'български',   'zh-cn' => '简体中文',
    'ar'    => 'العربية',
];

if (!function_exists('__a')) {
    function __a(string $msgid, array $args = []): string {
        return I18n::t($msgid, 'admin', $args);
    }
}

function adminHeader(string $title, string $activeNav = ''): void {
    $nav = [
        'news'     => ['href' => 'news.php',      'label' => '<i class="fas fa-newspaper"></i> '     . htmlspecialchars(__a('ADMIN_NAV_NEWS'))],
        'games'    => ['href' => 'games.php',     'label' => '<i class="fas fa-dice-d20"></i> '      . htmlspecialchars(__a('ADMIN_NAV_GAMES'))],
        'polls'    => ['href' => 'polls.php',     'label' => '<i class="fas fa-poll"></i> '          . htmlspecialchars(__a('ADMIN_NAV_POLLS'))],
        'faq'      => ['href' => 'faq.php',       'label' => '<i class="fas fa-question-circle"></i> ' . htmlspecialchars(__a('ADMIN_NAV_FAQ'))],
        'rules'    => ['href' => 'rules-edit.php', 'label' => '<i class="fas fa-book"></i> '          . htmlspecialchars(__a('ADMIN_NAV_RULES'))],
        'assigner' => ['href' => 'assigner.php',  'label' => '<i class="fas fa-gamepad"></i> '       . htmlspecialchars(__a('ADMIN_NAV_ASSIGNER'))],
        'config'   => ['href' => 'config.php',    'label' => '<i class="fas fa-cog"></i> '           . htmlspecialchars(__a('ADMIN_NAV_CONFIG'))],
        'themes'   => ['href' => 'themes.php',   'label' => '<i class="fas fa-palette"></i> Themes'],
    ];
    if (!isAdmin()) {
        $nav = array_intersect_key($nav, array_flip(['news', 'games', 'polls', 'faq']));
    }
    $version = defined('__TSWEBSITE_VERSION') ? __TSWEBSITE_VERSION : '';
    $lang = I18n::getLocale();
    ?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($lang) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title) ?> — Admin</title>
    <link rel="stylesheet" href="../lib/bootstrap/4.6.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="../lib/font-awesome/5.15.3/css/all.min.css">
    <link rel="stylesheet" href="css/admin.css?v=<?= filemtime(__DIR__ . '/css/admin.css') ?>">
</head>
<body class="admin-body">

<nav class="navbar navbar-expand-md navbar-dark bg-dark admin-navbar">
    <a class="navbar-brand" href="index.php">
        <i class="fas fa-shield-alt"></i> <?= htmlspecialchars(__a('ADMIN_NAV_BRAND')) ?>
    </a>
    <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#adminNav">
        <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="adminNav">
        <ul class="navbar-nav mr-auto">
            <?php foreach ($nav as $key => $item): ?>
            <li class="nav-item<?= $activeNav === $key ? ' active' : '' ?>" data-tour="nav-<?= $key ?>">
                <a class="nav-link" href="<?= $item['href'] ?>"><?= $item['label'] ?></a>
            </li>
            <?php endforeach; ?>
        </ul>
        <ul class="navbar-nav ml-auto">
            <?php
                $adminLocales = \Wruczek\TSWebsite\I18n::availableLocales('admin');
                $adminCurrentLocale = \Wruczek\TSWebsite\I18n::getLocale();
                $adminCurrentPage = basename($_SERVER['PHP_SELF']);
                if (count($adminLocales) > 1): ?>
            <li class="nav-item dropdown" data-tour="language">
                <button class="btn btn-sm btn-outline-secondary dropdown-toggle admin-lang-btn"
                        data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    <i class="fas fa-language"></i>
                    <?= htmlspecialchars(ADMIN_LANG_NAMES[$adminCurrentLocale] ?? strtoupper($adminCurrentLocale)) ?>
                </button>
                <div class="dropdown-menu dropdown-menu-right">
                    <?php foreach ($adminLocales as $locale): ?>
                    <a class="dropdown-item<?= $locale === $adminCurrentLocale ? ' active' : '' ?>"
                       href="<?= htmlspecialchars($adminCurrentPage) ?>?lang=<?= urlencode($locale) ?>">
                        <?= htmlspecialchars(ADMIN_LANG_NAMES[$locale] ?? strtoupper($locale)) ?>
                    </a>
                    <?php endforeach; ?>
                </div>
            </li>
            <?php endif; ?>
            <li class="nav-item">
                <button type="button" class="btn btn-sm btn-outline-info mx-2 mt-1" id="admin-tour-start" data-tour="tour" hidden>
                    <i class="fas fa-route"></i> <?= htmlspecialchars(__a('ADMIN_TOUR_BUTTON')) ?>
                </button>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="../" data-tour="website">
                    <i class="fas fa-external-link-alt"></i> <?= htmlspecialchars(__a('ADMIN_NAV_GOTO_WEBSITE')) ?>
                </a>
            </li>
            <li class="nav-item">
                <span class="nav-link text-muted">
                    <i class="fas fa-user"></i> <?= htmlspecialchars(Auth::getNickname() ?? '') ?>
                </span>
            </li>
        </ul>
    </div>
</nav>

<div class="admin-container container-fluid py-4">
    <h4 class="admin-page-title mb-4"><?= htmlspecialchars($title) ?></h4>
    <?php
}

/**
 * Guided tour of a page: what to point at and what to say. Elements which are not on the
 * page (for example menu entries an editor does not have) are skipped by js/tour.js.
 */
function adminTour(string $page): ?array {
    // page => [data-tour value or "" for no element, text key]
    $pages = [
        'index.php' => [['', 'WELCOME'], ['nav-news', 'NEWS'], ['nav-games', 'GAMES'], ['card-games', 'CARD_GAMES'],
            ['nav-faq', 'FAQ'], ['nav-rules', 'RULES'], ['nav-assigner', 'ASSIGNER'], ['nav-config', 'CONFIG'],
            ['nav-themes', 'THEMES'], ['language', 'LANGUAGE'], ['website', 'WEBSITE'], ['tour', 'AGAIN']],
        'games.php' => [['game-new', 'GAME_NEW'], ['game-list', 'GAME_LIST']],
        'games-edit.php' => [['game-texts', 'GAME_TEXTS'], ['game-cover', 'GAME_COVER'], ['game-channels', 'GAME_CHANNELS'],
            ['game-create-channel', 'GAME_CREATE_CHANNEL'], ['game-save', 'GAME_SAVE']],
    ];

    if (!isset($pages[$page])) return null;

    return [
        'page' => $page,
        // the dashboard tour starts by itself on the first visit
        'auto' => $page === 'index.php',
        'labels' => ['next' => __a('ADMIN_TOUR_NEXT'), 'back' => __a('ADMIN_TOUR_BACK'),
            'skip' => __a('ADMIN_TOUR_SKIP'), 'done' => __a('ADMIN_TOUR_DONE')],
        'steps' => array_map(fn(array $step) => [
            'target' => $step[0],
            'title' => __a("ADMIN_TOUR_{$step[1]}_TITLE"),
            'text' => __a("ADMIN_TOUR_{$step[1]}_TEXT"),
        ], $pages[$page]),
    ];
}

/** @return array list of [selector, text], rules of the page before the general ones */
function adminHelp(string $page): array {
    $all = require __DIR__ . '/_help.php';
    $help = [];
    foreach (($all[$page] ?? []) + $all['*'] as $selector => $key) {
        $help[] = [$selector, __a("ADMIN_HELP_$key")];
    }
    return $help;
}

function adminFooter(): void {
    ?>
</div><!-- /.admin-container -->

<script src="../lib/jquery/3.6.0/jquery.min.js"></script>
<script src="../lib/bootstrap/4.6.0/js/bootstrap.bundle.min.js"></script>
<script type="application/json" id="admin-help"><?= json_encode(adminHelp(basename($_SERVER['SCRIPT_NAME'])), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="js/help.js?v=<?= filemtime(__DIR__ . '/js/help.js') ?>"></script>
<?php if ($tour = adminTour(basename($_SERVER['SCRIPT_NAME']))): ?>
<script type="application/json" id="admin-tour"><?= json_encode($tour, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="js/tour.js?v=<?= filemtime(__DIR__ . '/js/tour.js') ?>"></script>
<?php endif; ?>
</body>
</html>
<?php
}

function flashMessage(string $type, string $msg): void {
    echo '<div class="alert alert-' . htmlspecialchars($type) . ' alert-dismissible fade show" role="alert">'
        . htmlspecialchars($msg)
        . '<button type="button" class="close" data-dismiss="alert"><span>&times;</span></button></div>';
}
