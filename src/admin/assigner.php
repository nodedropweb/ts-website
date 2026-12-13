<?php
require_once __DIR__ . '/_auth.php';
require_once __DIR__ . '/_layout.php';

requireAdmin();

use Wruczek\TSWebsite\CacheManager;
use Wruczek\TSWebsite\Utils\CsrfUtils;
use Wruczek\TSWebsite\Utils\DatabaseUtils;

$flash     = $_GET['flash'] ?? null;
$flashType = $_GET['type']  ?? 'success';

// Load server groups from TS3 cache
$serverGroups = CacheManager::i()->getServerGroupList() ?? [];
$serverGroups = array_filter($serverGroups, fn($g) => ((int)($g['sgid'] ?? 0)) > 1 && ((int)($g['type'] ?? 0)) !== 0);

$db  = DatabaseUtils::i()->getDb();

// Load current assignerconfig
$raw = $db->get('config', 'value', ['identifier' => 'assignerconfig']);
$categories = [];
if ($raw) {
    $decoded = json_decode($raw, true);
    if (is_array($decoded)) $categories = $decoded;
}

// Load assigner_cooldown_seconds
$cooldown = (int)($db->get('config', 'value', ['identifier' => 'assigner_cooldown_seconds']) ?? 0);

// Load assigner_required_sgids
$rawReq = $db->get('config', 'value', ['identifier' => 'assigner_required_sgids']);
$requiredSgids = [];
if ($rawReq) {
    $dec = json_decode($rawReq, true);
    if (is_array($dec)) $requiredSgids = array_map('intval', $dec);
}

// FA icons
$faIcons = [
    'fas fa-globe'        => __a('ADMIN_ICON_GLOBE'),       'fas fa-gamepad'      => __a('ADMIN_ICON_CONTROLLER'),
    'fas fa-flag'         => __a('ADMIN_ICON_FLAG'),        'fas fa-star'         => __a('ADMIN_ICON_STAR'),
    'fas fa-music'        => __a('ADMIN_ICON_MUSIC'),         'fas fa-trophy'       => __a('ADMIN_ICON_TROPHY'),
    'fas fa-shield-alt'   => __a('ADMIN_ICON_SHIELD'),        'fas fa-crown'        => __a('ADMIN_ICON_CROWN'),
    'fas fa-heart'        => __a('ADMIN_ICON_HEART'),          'fas fa-bolt'         => __a('ADMIN_ICON_LIGHTNING'),
    'fas fa-fire'         => __a('ADMIN_ICON_FIRE'),         'fas fa-users'        => __a('ADMIN_ICON_GROUP'),
    'fas fa-user'         => __a('ADMIN_ICON_PERSON'),        'fas fa-language'     => __a('ADMIN_ICON_LANGUAGE'),
    'fas fa-microphone'   => __a('ADMIN_ICON_MICROPHONE'),      'fas fa-headphones'   => __a('ADMIN_ICON_HEADPHONES'),
    'fas fa-paint-brush'  => __a('ADMIN_ICON_BRUSH'),        'fas fa-code'         => __a('ADMIN_ICON_CODE'),
    'fas fa-wrench'       => __a('ADMIN_ICON_TOOL'),      'fas fa-graduation-cap' => __a('ADMIN_ICON_GRADUATION'),
    'fas fa-dumbbell'     => __a('ADMIN_ICON_DUMBBELL'),        'fas fa-dragon'       => __a('ADMIN_ICON_DRAGON'),
    'fas fa-robot'        => __a('ADMIN_ICON_ROBOT'),       'fas fa-cat'          => __a('ADMIN_ICON_CAT'),
    'fas fa-dog'          => __a('ADMIN_ICON_DOG'),          'fas fa-cross'        => __a('ADMIN_ICON_CROSS'),
];

adminHeader(__a('ADMIN_ASSIGNER_TITLE'), 'assigner');
?>

<?php if ($flash): ?>
<div class="alert alert-<?= htmlspecialchars($flashType) ?> alert-dismissible fade show">
    <?= htmlspecialchars($flash) ?>
    <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
</div>
<?php endif; ?>

<?php if (empty($serverGroups)): ?>
<div class="alert alert-warning">
    <i class="fas fa-exclamation-triangle"></i>
    <?= htmlspecialchars(__a('ADMIN_ASSIGNER_NO_GROUPS_WARNING')) ?>
</div>
<?php endif; ?>

<p class="text-muted"><?= htmlspecialchars(__a('ADMIN_ASSIGNER_DESCRIPTION')) ?></p>

<div class="card mb-4">
    <div class="card-header"><?= htmlspecialchars(__a('ADMIN_ASSIGNER_GENERAL')) ?></div>
    <div class="card-body">
        <div class="form-row">
            <div class="col-md-4">
                <div class="form-group">
                    <label><?= htmlspecialchars(__a('ADMIN_ASSIGNER_COOLDOWN_LABEL')) ?>
                        <small class="text-muted d-block"><?= htmlspecialchars(__a('ADMIN_ASSIGNER_COOLDOWN_HINT')) ?></small>
                    </label>
                    <input type="number" class="form-control" id="input-cooldown"
                           value="<?= $cooldown ?>" min="0">
                </div>
            </div>
            <div class="col-md-8">
                <div class="form-group">
                    <label><?= htmlspecialchars(__a('ADMIN_ASSIGNER_REQUIRED_GROUPS_LABEL')) ?>
                        <small class="text-muted d-block"><?= htmlspecialchars(__a('ADMIN_ASSIGNER_REQUIRED_GROUPS_HINT')) ?></small>
                    </label>
                    <?php if (empty($serverGroups)): ?>
                        <p class="text-muted small"><?= htmlspecialchars(__a('ADMIN_ASSIGNER_JS_NO_GROUPS')) ?></p>
                    <?php else: ?>
                    <div class="d-flex flex-wrap" style="gap:.5rem">
                        <?php foreach ($serverGroups as $g): ?>
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input req-sgid-checkbox"
                                   id="req_<?= (int)$g['sgid'] ?>" value="<?= (int)$g['sgid'] ?>"
                                   <?= in_array((int)$g['sgid'], $requiredSgids, true) ? 'checked' : '' ?>>
                            <label class="custom-control-label" for="req_<?= (int)$g['sgid'] ?>">
                                <?= htmlspecialchars((string)$g['name']) ?>
                                <span class="text-muted small">(#<?= (int)$g['sgid'] ?>)</span>
                            </label>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="mb-3 d-flex justify-content-between">
    <button type="button" class="btn btn-primary" id="btn-add-category">
        <i class="fas fa-plus"></i> <?= htmlspecialchars(__a('ADMIN_ASSIGNER_ADD_CATEGORY')) ?>
    </button>
    <button type="button" class="btn btn-success" id="btn-save">
        <i class="fas fa-save"></i> <?= htmlspecialchars(__a('ADMIN_BTN_SAVE')) ?>
    </button>
</div>

<div id="categories-container"></div>

<div class="text-right mt-3">
    <button type="button" class="btn btn-success btn-lg" id="btn-save-bottom">
        <i class="fas fa-save"></i> <?= htmlspecialchars(__a('ADMIN_BTN_SAVE')) ?>
    </button>
</div>

<script>
const ALL_SERVER_GROUPS = <?= json_encode(array_values(array_map(fn($g) => [
    'sgid' => (int)$g['sgid'],
    'name' => (string)$g['name'],
], $serverGroups)), JSON_UNESCAPED_UNICODE) ?>;

const FA_ICONS = <?= json_encode($faIcons, JSON_UNESCAPED_UNICODE) ?>;
const CSRF_TOKEN = <?= json_encode(CsrfUtils::getToken()) ?>;
const INITIAL_CATEGORIES = <?= json_encode($categories, JSON_UNESCAPED_UNICODE) ?>;

const I18N = {
    moveUp:        <?= json_encode(__a('ADMIN_ASSIGNER_JS_MOVE_UP')) ?>,
    moveDown:      <?= json_encode(__a('ADMIN_ASSIGNER_JS_MOVE_DOWN')) ?>,
    newCategory:   <?= json_encode(__a('ADMIN_ASSIGNER_JS_NEW_CATEGORY')) ?>,
    namePlaceholder: <?= json_encode(__a('ADMIN_ASSIGNER_JS_NAME_PLACEHOLDER')) ?>,
    nameLabel:     <?= json_encode(__a('ADMIN_ASSIGNER_JS_NAME_LABEL')) ?>,
    maxLabel:      <?= json_encode(__a('ADMIN_ASSIGNER_JS_MAX_LABEL')) ?>,
    iconLabel:     <?= json_encode(__a('ADMIN_ASSIGNER_JS_ICON_LABEL')) ?>,
    groupsLabel:   <?= json_encode(__a('ADMIN_ASSIGNER_JS_GROUPS_LABEL')) ?>,
    noGroups:      <?= json_encode(__a('ADMIN_ASSIGNER_JS_NO_GROUPS')) ?>,
    saveError:     <?= json_encode(__a('ADMIN_ASSIGNER_JS_SAVE_ERROR')) ?>,
    saved:         <?= json_encode(__a('ADMIN_ASSIGNER_SAVED')) ?>,
};

// Render icon picker HTML
function renderIconPicker(selectedIcon) {
    let html = '<div class="icon-picker d-flex flex-wrap" style="gap:.4rem;max-height:120px;overflow-y:auto">';
    for (const [icon, label] of Object.entries(FA_ICONS)) {
        const active = icon === selectedIcon ? ' active' : '';
        html += `<button type="button" class="btn btn-sm btn-outline-secondary icon-pick-btn${active}"
                    data-icon="${icon}" title="${label}" style="width:36px;height:36px;padding:0">
                    <i class="${icon}"></i></button>`;
    }
    html += '</div>';
    return html;
}

// Render group checkboxes
function renderGroupCheckboxes(selectedGroups, idx) {
    if (ALL_SERVER_GROUPS.length === 0) {
        return '<p class="text-muted small">' + I18N.noGroups + '</p>';
    }
    let html = '<div class="group-list row">';
    for (const g of ALL_SERVER_GROUPS) {
        const checked = selectedGroups.includes(g.sgid) ? ' checked' : '';
        html += `<div class="col-md-4 col-sm-6">
            <div class="custom-control custom-checkbox">
                <input type="checkbox" class="custom-control-input group-checkbox"
                    id="grp_${idx}_${g.sgid}" value="${g.sgid}"${checked}>
                <label class="custom-control-label" for="grp_${idx}_${g.sgid}">
                    ${g.name} <span class="text-muted small">(#${g.sgid})</span>
                </label>
            </div>
        </div>`;
    }
    html += '</div>';
    return html;
}

// Build a category card
function buildCard(cat, idx) {
    const name  = cat.name  || '';
    const icon  = cat.icon  || 'fas fa-star';
    const max   = cat.max   || 1;
    const groups = cat.groups || [];

    const div = document.createElement('div');
    div.className = 'card mb-3 category-card';
    div.innerHTML = `
        <div class="card-header d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center">
                <i class="${icon} mr-2 cat-icon-preview" style="font-size:1.2rem"></i>
                <strong class="cat-name-preview">${name || I18N.newCategory}</strong>
            </div>
            <div>
                <button type="button" class="btn btn-sm btn-outline-secondary btn-up" title="${I18N.moveUp}"><i class="fas fa-arrow-up"></i></button>
                <button type="button" class="btn btn-sm btn-outline-secondary btn-down" title="${I18N.moveDown}"><i class="fas fa-arrow-down"></i></button>
                <button type="button" class="btn btn-sm btn-outline-danger btn-remove"><i class="fas fa-trash"></i></button>
            </div>
        </div>
        <div class="card-body">
            <div class="form-row mb-3">
                <div class="col-md-5">
                    <label>${I18N.nameLabel}</label>
                    <input type="text" class="form-control cat-name" value="${name}" placeholder="${I18N.namePlaceholder}">
                </div>
                <div class="col-md-2">
                    <label>${I18N.maxLabel}</label>
                    <input type="number" class="form-control cat-max" value="${max}" min="1" max="50">
                </div>
                <div class="col-md-5">
                    <label>${I18N.iconLabel} <span class="cat-icon-display text-muted small">(${icon})</span></label>
                    <input type="hidden" class="cat-icon-value" value="${icon}">
                    ${renderIconPicker(icon)}
                </div>
            </div>
            <label>${I18N.groupsLabel}</label>
            ${renderGroupCheckboxes(groups, idx)}
        </div>`;

    // Events
    div.querySelector('.btn-remove').addEventListener('click', () => div.remove());
    div.querySelector('.btn-up').addEventListener('click', () => {
        const prev = div.previousElementSibling;
        if (prev) div.parentNode.insertBefore(div, prev);
    });
    div.querySelector('.btn-down').addEventListener('click', () => {
        const next = div.nextElementSibling;
        if (next) next.after(div);
    });

    const nameInput   = div.querySelector('.cat-name');
    const namePreview = div.querySelector('.cat-name-preview');
    nameInput.addEventListener('input', () => {
        namePreview.textContent = nameInput.value || I18N.newCategory;
    });

    div.querySelectorAll('.icon-pick-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const ic = btn.dataset.icon;
            div.querySelector('.cat-icon-value').value = ic;
            div.querySelector('.cat-icon-preview').className = ic + ' mr-2 cat-icon-preview';
            div.querySelector('.cat-icon-display').textContent = '(' + ic + ')';
            div.querySelectorAll('.icon-pick-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
        });
    });

    return div;
}

// Load initial categories
const container = document.getElementById('categories-container');
INITIAL_CATEGORIES.forEach((cat, i) => container.appendChild(buildCard(cat, i)));

// Add new category
document.getElementById('btn-add-category').addEventListener('click', () => {
    const card = buildCard({}, Date.now());
    container.appendChild(card);
    card.scrollIntoView({behavior: 'smooth'});
});

// Save
function doSave() {
    const cards = container.querySelectorAll('.category-card');
    const result = [];
    cards.forEach(card => {
        const name   = card.querySelector('.cat-name').value.trim();
        const icon   = card.querySelector('.cat-icon-value').value.trim();
        const max    = parseInt(card.querySelector('.cat-max').value) || 1;
        const groups = [...card.querySelectorAll('.group-checkbox:checked')].map(cb => parseInt(cb.value));
        if (name) result.push({name, icon, max, groups});
    });

    const cooldown   = parseInt(document.getElementById('input-cooldown').value) || 0;
    const reqSgids   = [...document.querySelectorAll('.req-sgid-checkbox:checked')].map(cb => parseInt(cb.value));

    fetch('api/config.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: new URLSearchParams({
            'csrf-token': CSRF_TOKEN,
            'config[assignerconfig]':          JSON.stringify(result),
            'config[assigner_cooldown_seconds]': String(cooldown),
            'config[assigner_required_sgids]':   JSON.stringify(reqSgids),
        })
    }).then(() => {
        window.location = 'assigner.php?flash=' + encodeURIComponent(I18N.saved) + '&type=success';
    }).catch(() => alert(I18N.saveError));
}

document.getElementById('btn-save').addEventListener('click', doSave);
document.getElementById('btn-save-bottom').addEventListener('click', doSave);
</script>

<?php adminFooter(); ?>
