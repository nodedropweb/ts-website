<?php
/** Texts of one game in one further language */
require_once __DIR__ . '/_auth.php';
require_once __DIR__ . '/_layout.php';
require_once __DIR__ . '/_editor.php';

requireEditor();

use Wruczek\TSWebsite\GameStore;
use Wruczek\TSWebsite\I18n;
use Wruczek\TSWebsite\Utils\CsrfUtils;
use Wruczek\TSWebsite\Utils\Language\LanguageUtils;

GameStore::i()->ensureTable();

$game = GameStore::i()->get((int) ($_GET['id'] ?? 0));
// not "lang": that parameter switches the language of the admin area (_layout.php)
$code = strtolower((string) ($_GET['to'] ?? ''));

if (!$game || $code === GameStore::i()->contentLanguage() || !in_array($code, I18n::availableLocales(), true)) {
    header('Location: games.php');
    exit;
}

$language = LanguageUtils::i()->getLanguageByCode($code);
$texts = GameStore::i()->getTranslations($game)[$code] ?? [];

adminHeader($game['title'] . ' · ' . ($language ? $language->getLanguageNameNative() : $code), 'games');

if (isset($_GET['flash'])) {
    flashMessage(($_GET['type'] ?? '') === 'success' ? 'success' : 'danger', (string) $_GET['flash']);
}
?>

<div class="mb-3">
    <a href="games-edit.php?id=<?= (int) $game['gameid'] ?>" class="btn btn-sm btn-outline-secondary"><i class="fas fa-arrow-left"></i> <?= htmlspecialchars(__a('ADMIN_BTN_BACK')) ?></a>
</div>

<p class="text-muted"><?= htmlspecialchars(__a('ADMIN_GAMES_TRANSLATE_HINT')) ?></p>

<form method="post" action="api/games.php" class="card mb-3">
    <input type="hidden" name="action" value="translate">
    <input type="hidden" name="id" value="<?= (int) $game['gameid'] ?>">
    <input type="hidden" name="lang" value="<?= htmlspecialchars($code) ?>">
    <input type="hidden" name="csrf-token" value="<?= htmlspecialchars(CsrfUtils::getToken()) ?>">
    <div class="card-body">
        <?php foreach (['genre' => 'ADMIN_GAMES_GENRE', 'groupsize' => 'ADMIN_GAMES_GROUPSIZE', 'tagline' => 'ADMIN_GAMES_TAGLINE'] as $field => $label): ?>
            <div class="form-group">
                <label for="game-<?= $field ?>"><?= htmlspecialchars(__a($label)) ?></label>
                <input type="text" class="form-control" id="game-<?= $field ?>" name="<?= $field ?>" maxlength="<?= GameStore::TRANSLATABLE[$field] ?>" value="<?= htmlspecialchars($texts[$field] ?? '') ?>">
                <small class="form-text text-muted"><?= htmlspecialchars((string) $game[$field]) ?></small>
            </div>
        <?php endforeach; ?>
        <label><?= htmlspecialchars(__a('ADMIN_GAMES_DESCRIPTION')) ?></label>
        <?php renderEditor('description', (string) ($texts['description'] ?? ''), 'game-description'); ?>
        <details class="mt-3">
            <summary><?= htmlspecialchars(__a('ADMIN_GAMES_ORIGINAL')) ?></summary>
            <div class="mt-2"><?= $game['description'] /* HTML, written by editors and shown like this on the website */ ?></div>
        </details>
    </div>
    <div class="card-footer text-right">
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> <?= htmlspecialchars(__a('ADMIN_BTN_SAVE')) ?></button>
    </div>
</form>

<?php adminFooter(); ?>
