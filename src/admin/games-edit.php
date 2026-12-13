<?php
require_once __DIR__ . '/_auth.php';
require_once __DIR__ . '/_layout.php';
require_once __DIR__ . '/_editor.php';

requireEditor();

use Wruczek\TSWebsite\CacheManager;
use Wruczek\TSWebsite\GameStore;
use Wruczek\TSWebsite\I18n;
use Wruczek\TSWebsite\Utils\Language\LanguageUtils;
use Wruczek\TSWebsite\Utils\CsrfUtils;

GameStore::i()->ensureTable();

$id   = isset($_GET['id']) ? (int) $_GET['id'] : null;
$game = $id ? GameStore::i()->get($id) : null;

if ($id && !$game) {
    header('Location: games.php');
    exit;
}

$value = static fn(string $key, string $default = ''): string => htmlspecialchars((string) ($game[$key] ?? $default));

$textField = static function (string $name, string $labelKey, int $maxLength, bool $required = false) use ($value): void { ?>
    <div class="form-group">
        <label for="game-<?= $name ?>"><?= htmlspecialchars(__a($labelKey)) ?></label>
        <input type="text" class="form-control" id="game-<?= $name ?>" name="<?= $name ?>" maxlength="<?= $maxLength ?>" value="<?= $value($name) ?>"<?= $required ? ' required' : '' ?>>
    </div>
<?php };

$channels = CacheManager::i()->getChannelList();
$assigned = GameStore::i()->parseChannels($game['channels'] ?? '');
$excluded = GameStore::i()->parseChannels($game['excluded_channels'] ?? '');

$channelPicker = static function (string $field, array $checked, bool $markNamed) use ($channels, $game): void { ?>
    <div style="max-height: 320px; overflow-y: auto">
    <?php foreach ($channels as $cid => $channel):
        $depth = 0;
        for ($pid = (int) $channel['pid']; $pid > 0 && $depth < 10; $pid = (int) ($channels[$pid]['pid'] ?? 0)) $depth++;
        $name = preg_replace('/^\[[lcr*]?spacer[^\]]*\]/i', '', (string) $channel['channel_name']);
        $inputId = "game-$field-" . (int) $cid;
    ?>
        <div class="custom-control custom-checkbox" style="margin-left: <?= $depth * 1.5 ?>rem">
            <input type="checkbox" class="custom-control-input" id="<?= $inputId ?>" name="<?= $field ?>[]" value="<?= (int) $cid ?>"<?= in_array((int) $cid, $checked, true) ? ' checked' : '' ?>>
            <label class="custom-control-label" for="<?= $inputId ?>"><?= htmlspecialchars($name) ?>
                <?php if ($markNamed && GameStore::i()->isChannelNamedAfter((string) $channel['channel_name'], $game['title'])): ?>
                    <span class="badge badge-success"><?= htmlspecialchars(__a('ADMIN_GAMES_CHANNELS_AUTO')) ?></span>
                <?php endif; ?>
            </label>
        </div>
    <?php endforeach; ?>
    </div>
<?php };

adminHeader(__a($game ? 'ADMIN_GAMES_EDIT' : 'ADMIN_GAMES_NEW'), 'games');

if (isset($_GET['flash'])) {
    flashMessage(($_GET['type'] ?? '') === 'success' ? 'success' : 'danger', (string) $_GET['flash']);
}
?>

<div class="mb-3">
    <a href="games.php" class="btn btn-sm btn-outline-secondary"><i class="fas fa-arrow-left"></i> <?= htmlspecialchars(__a('ADMIN_BTN_BACK')) ?></a>
</div>

<form method="post" action="api/games.php" enctype="multipart/form-data">
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= $game ? (int) $game['gameid'] : '' ?>">
    <input type="hidden" name="csrf-token" value="<?= htmlspecialchars(CsrfUtils::getToken()) ?>">

    <div class="row">
        <div class="col-lg-8">
            <div class="card mb-3" data-tour="game-texts">
                <div class="card-body">
                    <?php
                    $textField('title', 'ADMIN_GAMES_NAME', 120, true);
                    $textField('tagline', 'ADMIN_GAMES_TAGLINE', 255);
                    ?>
                    <label><?= htmlspecialchars(__a('ADMIN_GAMES_DESCRIPTION')) ?></label>
                    <?php renderEditor('description', (string) ($game['description'] ?? ''), 'game-description'); ?>
                </div>
            </div>
            <div class="card mb-3" data-tour="game-channels">
                <div class="card-header"><?= htmlspecialchars(__a('ADMIN_GAMES_CHANNELS')) ?></div>
                <div class="card-body">
                    <p class="text-muted small"><?= htmlspecialchars(__a('ADMIN_GAMES_CHANNELS_HINT')) ?></p>
                    <div class="custom-control custom-checkbox mb-3">
                        <input type="hidden" name="catch_all" value="0">
                        <input type="checkbox" class="custom-control-input" id="game-catch-all" name="catch_all" value="1"<?= !empty($game['catch_all']) ? ' checked' : '' ?>>
                        <label class="custom-control-label" for="game-catch-all"><?= htmlspecialchars(__a('ADMIN_GAMES_CATCH_ALL')) ?></label>
                    </div>
                    <div class="custom-control custom-checkbox mb-3" data-tour="game-create-channel">
                        <input type="checkbox" class="custom-control-input" id="game-create-channel" name="create_channel" value="1"<?= $game ? '' : ' checked' ?>>
                        <label class="custom-control-label" for="game-create-channel"><?= htmlspecialchars(__a('ADMIN_GAMES_CREATE_CHANNEL')) ?></label>
                    </div>
                    <?php if ($channels === null): ?>
                        <p class="mb-0"><?= htmlspecialchars(__a('ADMIN_GAMES_CHANNELS_OFFLINE')) ?></p>
                    <?php else: ?>
                        <input type="hidden" name="channels_present" value="1">
                        <?php $channelPicker('channels', $assigned, (bool) $game); ?>
                        <details class="mt-3"<?= $excluded ? ' open' : '' ?>>
                            <summary><?= htmlspecialchars(__a('ADMIN_GAMES_EXCLUDED')) ?></summary>
                            <p class="text-muted small mt-2"><?= htmlspecialchars(__a('ADMIN_GAMES_EXCLUDED_HINT')) ?></p>
                            <?php $channelPicker('excluded_channels', $excluded, false); ?>
                        </details>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-body">
                    <?php
                    $textField('genre', 'ADMIN_GAMES_GENRE', 80);
                    $textField('groupsize', 'ADMIN_GAMES_GROUPSIZE', 80);
                    ?>
                    <div class="form-group">
                        <label for="game-website"><?= htmlspecialchars(__a('ADMIN_GAMES_WEBSITE')) ?></label>
                        <input type="url" class="form-control" id="game-website" name="website" maxlength="255" placeholder="https://" value="<?= $value('website') ?>">
                    </div>
                    <div class="form-group" data-tour="game-cover">
                        <label for="game-cover"><?= htmlspecialchars(__a('ADMIN_GAMES_COVER')) ?></label>
                        <?php if (!empty($game['cover'])): ?>
                            <img src="../<?= $value('cover') ?>" alt="" class="img-fluid rounded mb-2">
                            <div class="custom-control custom-checkbox mb-2">
                                <input type="checkbox" class="custom-control-input" id="game-remove-cover" name="remove_cover" value="1">
                                <label class="custom-control-label" for="game-remove-cover"><?= htmlspecialchars(__a('ADMIN_GAMES_COVER_REMOVE')) ?></label>
                            </div>
                        <?php endif; ?>
                        <input type="file" class="form-control-file" id="game-cover" name="cover" accept="image/jpeg,image/png,image/gif,image/webp">
                        <small class="form-text text-muted"><?= htmlspecialchars(__a('ADMIN_GAMES_COVER_HINT')) ?></small>
                    </div>
                    <?php $textField('icon', 'ADMIN_GAMES_ICON', 40); ?>
                    <div class="form-row">
                        <div class="form-group col-6">
                            <label for="game-accent"><?= htmlspecialchars(__a('ADMIN_GAMES_ACCENT')) ?></label>
                            <input type="color" class="form-control" id="game-accent" name="accent" value="<?= $value('accent', '#3fb8af') ?>">
                        </div>
                        <div class="form-group col-6">
                            <label for="game-sort"><?= htmlspecialchars(__a('ADMIN_GAMES_SORT')) ?></label>
                            <input type="number" class="form-control" id="game-sort" name="sort" value="<?= $value('sort', '100') ?>">
                        </div>
                    </div>
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="game-visible" name="visible" value="1"<?= ($game['visible'] ?? 1) ? ' checked' : '' ?>>
                        <label class="custom-control-label" for="game-visible"><?= htmlspecialchars(__a('ADMIN_GAMES_VISIBLE')) ?></label>
                    </div>
                </div>
                <div class="card-footer text-right">
                    <button type="submit" class="btn btn-primary" data-tour="game-save"><i class="fas fa-save"></i> <?= htmlspecialchars(__a('ADMIN_BTN_SAVE')) ?></button>
                </div>
            </div>
        </div>
    </div>
</form>

<?php if ($game): ?>
<div class="card mb-3">
    <div class="card-header"><i class="fas fa-language"></i> <?= htmlspecialchars(__a('ADMIN_GAMES_TRANSLATIONS')) ?></div>
    <div class="card-body">
        <p class="text-muted small"><?= htmlspecialchars(__a('ADMIN_GAMES_TRANSLATIONS_HINT', [GameStore::i()->contentLanguage()])) ?></p>
        <?php $done = GameStore::i()->getTranslations($game);
        foreach (LanguageUtils::i()->getLanguages() as $language):
            $code = strtolower($language->getLanguageCode());
            if ($code === GameStore::i()->contentLanguage() || !in_array($code, I18n::availableLocales(), true)) continue; ?>
            <a class="btn btn-sm mb-1 <?= isset($done[$code]) ? 'btn-success' : 'btn-outline-secondary' ?>" href="games-translate.php?id=<?= (int) $game['gameid'] ?>&amp;lang=<?= htmlspecialchars($code) ?>"><?= htmlspecialchars($language->getLanguageNameNative()) ?><?= isset($done[$code]) ? ' ✓' : '' ?></a>
        <?php endforeach; ?>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header"><?= htmlspecialchars(__a('ADMIN_GAMES_SHOTS')) ?></div>
    <div class="card-body">
        <div class="row">
            <?php foreach (GameStore::i()->getScreenshots($game['slug']) as $shot): ?>
                <form method="post" action="api/games.php" class="col-6 col-md-3 mb-3">
                    <input type="hidden" name="action" value="shot_delete">
                    <input type="hidden" name="id" value="<?= (int) $game['gameid'] ?>">
                    <input type="hidden" name="name" value="<?= htmlspecialchars($shot['name']) ?>">
                    <input type="hidden" name="csrf-token" value="<?= htmlspecialchars(CsrfUtils::getToken()) ?>">
                    <img src="../<?= htmlspecialchars($shot['thumb']) ?>" alt="" class="img-fluid rounded mb-1">
                    <button type="submit" class="btn btn-sm btn-outline-danger btn-block"><i class="fas fa-trash"></i></button>
                </form>
            <?php endforeach; ?>
        </div>
        <form method="post" action="api/games.php" enctype="multipart/form-data">
            <input type="hidden" name="action" value="shots_add">
            <input type="hidden" name="id" value="<?= (int) $game['gameid'] ?>">
            <input type="hidden" name="csrf-token" value="<?= htmlspecialchars(CsrfUtils::getToken()) ?>">
            <input type="file" class="form-control-file mb-2" name="shots[]" multiple required accept="image/jpeg,image/png,image/gif,image/webp">
            <button type="submit" class="btn btn-primary"><i class="fas fa-upload"></i> <?= htmlspecialchars(__a('ADMIN_GAMES_SHOTS_UPLOAD')) ?></button>
        </form>
    </div>
</div>
<?php endif; ?>

<?php adminFooter(); ?>
