<?php
require_once __DIR__ . '/_auth.php';
require_once __DIR__ . '/_layout.php';

requireAdmin();

use Wruczek\TSWebsite\Auth;
use Wruczek\TSWebsite\CacheManager;
use Wruczek\TSWebsite\Config;
use Wruczek\TSWebsite\Roles;
use Wruczek\TSWebsite\Utils\CsrfUtils;
use Wruczek\TSWebsite\VideoRoom;

$roleNames = [Roles::ADMIN => __a('ADMIN_ROLE_ADMIN'), Roles::EDITOR => __a('ADMIN_ROLE_EDITOR')];

$redirect = static function (string $msgid, string $type = 'success'): never {
    header('Location: admins.php?' . http_build_query(['flash' => __a($msgid), 'type' => $type]));
    exit;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $cldbid = (int) ($_POST['cldbid'] ?? 0);
    $role = isset($roleNames[$_POST['role'] ?? '']) ? $_POST['role'] : null;

    if ($action === 'set' && $cldbid > 0 && $role !== null) {
        // nobody can lock themselves out
        if ($cldbid === Auth::getCldbid() && $role !== Roles::ADMIN) $redirect('ADMIN_ROLES_ERR_SELF', 'danger');
        Roles::setPersonRole($cldbid, $role);
        $redirect('ADMIN_ROLES_SAVED');
    }

    if ($action === 'remove' && $cldbid > 0) {
        if ($cldbid === Auth::getCldbid()) $redirect('ADMIN_ROLES_ERR_SELF', 'danger');
        Roles::setPersonRole($cldbid, null);
        $redirect('ADMIN_ROLES_SAVED');
    }

    if ($action === 'groups') {
        $before = array_combine(Roles::ALL, array_map([Roles::class, 'getGroups'], Roles::ALL));
        foreach (Roles::ALL as $each) Roles::setGroups($each, (array) ($_POST['groups'][$each] ?? []));

        // the own access may have depended on a group
        if (Roles::of(Auth::getCldbid()) !== Roles::ADMIN) {
            foreach ($before as $each => $sgids) Roles::setGroups($each, $sgids);
            $redirect('ADMIN_ROLES_ERR_SELF', 'danger');
        }
        $redirect('ADMIN_ROLES_SAVED');
    }

    if ($action === 'video') {
        VideoRoom::setGroups((array) ($_POST['video'] ?? []));
        $redirect('ADMIN_ROLES_SAVED');
    }

    $redirect('ADMIN_ROLES_ERR_INPUT', 'danger');
}

$people = [];
foreach (Roles::ALL as $each) {
    foreach (Roles::getPeople($each) as $cldbid) $people[$cldbid] ??= $each;
}

$nicknames = [];
$online = [];
foreach (CacheManager::i()->getClientList() ?? [] as $client) {
    if ((int) $client['client_type'] !== 0) continue;
    $id = (int) $client['client_database_id'];
    $nicknames[$id] = (string) $client['client_nickname'];
    if (!isset($people[$id])) $online[$id] = $nicknames[$id];
}

// regular server groups without the default group, which every guest has
$defaultGroup = (int) (CacheManager::i()->getServerInfo()['virtualserver_default_server_group'] ?? 0);
$serverGroups = [];
foreach (CacheManager::i()->getServerGroupList() ?? [] as $sgid => $group) {
    if ((int) $group['type'] === 1 && (int) $sgid !== $defaultGroup) $serverGroups[(int) $sgid] = (string) $group['name'];
}

adminHeader(__a('ADMIN_ROLES_TITLE'), 'config');

if (isset($_GET['flash'])) {
    flashMessage(($_GET['type'] ?? '') === 'danger' ? 'danger' : 'success', (string) $_GET['flash']);
}

$csrf = '<input type="hidden" name="csrf-token" value="' . htmlspecialchars(CsrfUtils::getToken()) . '">';
?>

<p class="text-muted"><?= htmlspecialchars(__a('ADMIN_ROLES_INTRO')) ?></p>

<div class="row">
    <div class="col-lg-7">
        <div class="card mb-4">
            <div class="card-header"><?= htmlspecialchars(__a('ADMIN_ROLES_PEOPLE')) ?></div>
            <table class="table mb-0">
                <?php foreach ($people as $cldbid => $role): ?>
                <tr>
                    <td><?= htmlspecialchars($nicknames[$cldbid] ?? '') ?> <code>ID <?= (int) $cldbid ?></code></td>
                    <td><span class="badge badge-<?= $role === Roles::ADMIN ? 'warning' : 'info' ?>"><?= htmlspecialchars($roleNames[$role]) ?></span></td>
                    <td class="text-right">
                        <?php if ($cldbid !== Auth::getCldbid()): ?>
                        <form method="post" style="display:inline" onsubmit="return confirm(<?= htmlspecialchars(json_encode(__a('ADMIN_ROLES_CONFIRM_REMOVE'))) ?>)">
                            <?= $csrf ?>
                            <input type="hidden" name="action" value="remove">
                            <input type="hidden" name="cldbid" value="<?= (int) $cldbid ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>

    <div class="col-lg-5">
        <form method="post" class="card mb-4">
            <div class="card-header"><?= htmlspecialchars(__a('ADMIN_ROLES_ADD')) ?></div>
            <div class="card-body">
                <?= $csrf ?>
                <input type="hidden" name="action" value="set">
                <div class="form-group">
                    <label for="role-cldbid"><?= htmlspecialchars(__a('ADMIN_ADMINS_CLDBID_LABEL')) ?></label>
                    <input type="number" class="form-control" id="role-cldbid" name="cldbid" min="1" required>
                </div>
                <?php if ($online): ?>
                <div class="form-group">
                    <label><?= htmlspecialchars(__a('ADMIN_ADMINS_ONLINE_LABEL')) ?></label>
                    <?php foreach ($online as $id => $nickname): ?>
                    <button type="button" class="btn btn-sm btn-outline-secondary btn-block text-left mb-1"
                            onclick="document.getElementById('role-cldbid').value=<?= (int) $id ?>">
                        <?= htmlspecialchars($nickname) ?> <span class="float-right text-muted">ID: <?= (int) $id ?></span>
                    </button>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                <div class="form-group">
                    <label for="role-name"><?= htmlspecialchars(__a('ADMIN_ROLES_ROLE')) ?></label>
                    <select class="form-control" id="role-name" name="role">
                        <option value="editor"><?= htmlspecialchars($roleNames[Roles::EDITOR]) ?></option>
                        <option value="admin"><?= htmlspecialchars($roleNames[Roles::ADMIN]) ?></option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary btn-block"><i class="fas fa-plus"></i> <?= htmlspecialchars(__a('ADMIN_BTN_ADD')) ?></button>
            </div>
        </form>
    </div>
</div>

<form method="post" class="card mb-4">
    <div class="card-header"><?= htmlspecialchars(__a('ADMIN_ROLES_GROUPS')) ?></div>
    <div class="card-body">
        <?= $csrf ?>
        <input type="hidden" name="action" value="groups">
        <?php if (!$serverGroups): ?>
            <p class="mb-0"><?= htmlspecialchars(__a('ADMIN_ROLES_GROUPS_OFFLINE')) ?></p>
        <?php else: ?>
        <div class="row">
            <?php foreach (Roles::ALL as $role): $selected = Roles::getGroups($role); ?>
            <div class="col-md-6">
                <h5><?= htmlspecialchars($roleNames[$role]) ?></h5>
                <?php foreach ($serverGroups as $sgid => $name): ?>
                <div class="custom-control custom-checkbox">
                    <input type="checkbox" class="custom-control-input" id="group-<?= $role ?>-<?= $sgid ?>" name="groups[<?= $role ?>][]" value="<?= $sgid ?>"<?= in_array($sgid, $selected, true) ? ' checked' : '' ?>>
                    <label class="custom-control-label" for="group-<?= $role ?>-<?= $sgid ?>"><?= htmlspecialchars($name) ?></label>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <button type="submit" class="btn btn-primary mt-3"><i class="fas fa-save"></i> <?= htmlspecialchars(__a('ADMIN_BTN_SAVE')) ?></button>
        <?php endif; ?>
    </div>
</form>

<?php if ($serverGroups && VideoRoom::isConfigured()): $selected = VideoRoom::getGroups(); ?>
<form method="post" class="card mb-4" id="video">
    <div class="card-header"><?= htmlspecialchars(__a('ADMIN_ROLES_VIDEO')) ?></div>
    <div class="card-body">
        <?= $csrf ?>
        <input type="hidden" name="action" value="video">
        <p><?= htmlspecialchars(__a('ADMIN_ROLES_VIDEO_TEXT')) ?></p>
        <?php foreach ($serverGroups as $sgid => $name): ?>
        <div class="custom-control custom-checkbox">
            <input type="checkbox" class="custom-control-input" id="group-video-<?= $sgid ?>" name="video[]" value="<?= $sgid ?>"<?= in_array($sgid, $selected, true) ? ' checked' : '' ?>>
            <label class="custom-control-label" for="group-video-<?= $sgid ?>"><?= htmlspecialchars($name) ?></label>
        </div>
        <?php endforeach; ?>
        <button type="submit" class="btn btn-primary mt-3"><i class="fas fa-save"></i> <?= htmlspecialchars(__a('ADMIN_BTN_SAVE')) ?></button>
    </div>
</form>
<?php endif; ?>

<?php adminFooter(); ?>
