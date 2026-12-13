<?php
require_once __DIR__ . '/_auth.php';
require_once __DIR__ . '/_layout.php';

requireEditor();

use Wruczek\TSWebsite\GameStore;
use Wruczek\TSWebsite\Utils\CsrfUtils;

GameStore::i()->ensureTable();
$games = GameStore::i()->getAll();

adminHeader(__a('ADMIN_NAV_GAMES'), 'games');

if (isset($_GET['flash'])) {
    flashMessage(($_GET['type'] ?? '') === 'danger' ? 'danger' : 'success', (string) $_GET['flash']);
}
?>

<div class="mb-3">
    <a href="games-edit.php" class="btn btn-primary" data-tour="game-new"><i class="fas fa-plus"></i> <?= htmlspecialchars(__a('ADMIN_GAMES_NEW')) ?></a>
</div>

<div class="card" data-tour="game-list">
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th><?= htmlspecialchars(__a('ADMIN_GAMES_SORT')) ?></th>
                    <th><?= htmlspecialchars(__a('ADMIN_GAMES_NAME')) ?></th>
                    <th><?= htmlspecialchars(__a('ADMIN_GAMES_GENRE')) ?></th>
                    <th class="text-right"><?= htmlspecialchars(__a('ADMIN_TABLE_ACTIONS')) ?></th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$games): ?>
                <tr><td colspan="4" class="text-center text-muted py-4"><?= htmlspecialchars(__a('ADMIN_GAMES_EMPTY')) ?></td></tr>
            <?php endif; ?>
            <?php foreach ($games as $game): ?>
                <tr>
                    <td class="text-muted"><?= (int) $game['sort'] ?></td>
                    <td>
                        <i class="fas fa-fw <?= htmlspecialchars($game['icon']) ?>" style="color: <?= htmlspecialchars($game['accent']) ?>"></i>
                        <?= htmlspecialchars($game['title']) ?>
                        <?php if (!$game['visible']): ?><span class="badge badge-secondary"><?= htmlspecialchars(__a('ADMIN_GAMES_HIDDEN')) ?></span><?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($game['genre']) ?></td>
                    <td class="text-right">
                        <a href="games-edit.php?id=<?= (int) $game['gameid'] ?>" class="btn btn-sm btn-outline-secondary" title="<?= htmlspecialchars(__a('ADMIN_GAMES_EDIT')) ?>"><i class="fas fa-edit"></i></a>
                        <form method="post" action="api/games.php" style="display:inline"
                              onsubmit="return confirm(<?= htmlspecialchars(json_encode(__a('ADMIN_GAMES_CONFIRM_DELETE'))) ?>)">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $game['gameid'] ?>">
                            <input type="hidden" name="csrf-token" value="<?= htmlspecialchars(CsrfUtils::getToken()) ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php adminFooter(); ?>
