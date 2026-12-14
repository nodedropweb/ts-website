<?php
require_once __DIR__ . '/_auth.php';
require_once __DIR__ . '/_layout.php';

requireEditor();

use Wruczek\TSWebsite\Polls;
use Wruczek\TSWebsite\Utils\CsrfUtils;

$polls = Polls::i()->getAll();
$token = htmlspecialchars(CsrfUtils::getToken());
$text = static fn(string $id, array $args = []) => htmlspecialchars(__a($id, $args));

adminHeader(__a('ADMIN_NAV_POLLS'), 'polls');

if (isset($_GET['flash'])) {
    flashMessage(($_GET['type'] ?? '') === 'danger' ? 'danger' : 'success', (string) $_GET['flash']);
}
?>

<div class="card mb-4">
    <div class="card-header"><?= $text('ADMIN_POLLS_NEW') ?></div>
    <div class="card-body">
        <form method="post" action="api/polls.php">
            <input type="hidden" name="action" value="create">
            <input type="hidden" name="csrf-token" value="<?= $token ?>">
            <div class="form-group">
                <label for="poll-question"><?= $text('ADMIN_POLLS_QUESTION') ?></label>
                <input id="poll-question" name="question" class="form-control" maxlength="255" required>
            </div>
            <div class="form-group">
                <label for="poll-options"><?= $text('ADMIN_POLLS_OPTIONS') ?></label>
                <textarea id="poll-options" name="options" class="form-control" rows="5" required></textarea>
                <small class="form-text text-muted"><?= $text('ADMIN_POLLS_OPTIONS_HINT', [Polls::MAX_OPTIONS]) ?></small>
            </div>
            <div class="form-group">
                <label for="poll-closes"><?= $text('ADMIN_POLLS_CLOSES') ?></label>
                <input id="poll-closes" type="datetime-local" name="closes" class="form-control col-md-4">
                <small class="form-text text-muted"><?= $text('ADMIN_POLLS_CLOSES_HINT', [Polls::timezone()->getName()]) ?></small>
            </div>
            <div class="form-check mb-3">
                <input type="checkbox" class="form-check-input" id="poll-multiple" name="multiple" value="1">
                <label class="form-check-label" for="poll-multiple"><?= $text('ADMIN_POLLS_MULTIPLE') ?></label>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-plus"></i> <?= $text('ADMIN_POLLS_CREATE') ?></button>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th><?= $text('ADMIN_POLLS_QUESTION') ?></th>
                    <th><?= $text('ADMIN_POLLS_RESULT') ?></th>
                    <th class="text-right"><?= $text('ADMIN_TABLE_ACTIONS') ?></th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$polls): ?>
                <tr><td colspan="3" class="text-center text-muted py-4"><?= $text('ADMIN_POLLS_EMPTY') ?></td></tr>
            <?php endif; ?>
            <?php foreach ($polls as $poll): ?>
                <tr>
                    <td>
                        <?= htmlspecialchars($poll['question']) ?>
                        <?php if (!$poll['open']): ?><span class="badge badge-secondary"><?= $text('ADMIN_POLLS_CLOSED') ?></span><?php endif; ?>
                    </td>
                    <td class="small">
                        <?php foreach ($poll['options'] as $option): ?>
                            <?= htmlspecialchars($option['label']) ?>: <?= (int) $option['votes'] ?><br>
                        <?php endforeach; ?>
                    </td>
                    <td class="text-right text-nowrap">
                        <?php foreach ([[$poll['open'] ? 'close' : 'open', $poll['open'] ? 'fa-stop' : 'fa-play', 'secondary', $poll['open'] ? 'ADMIN_POLLS_CLOSE' : 'ADMIN_POLLS_REOPEN'], ['delete', 'fa-trash', 'danger', 'ADMIN_POLLS_DELETE']] as [$action, $icon, $color, $label]): ?>
                        <form method="post" action="api/polls.php" style="display:inline"
                              <?php if ($action === 'delete'): ?>onsubmit="return confirm(<?= htmlspecialchars(json_encode(__a('ADMIN_POLLS_CONFIRM_DELETE'))) ?>)"<?php endif; ?>>
                            <input type="hidden" name="action" value="<?= $action ?>">
                            <input type="hidden" name="id" value="<?= (int) $poll['pollid'] ?>">
                            <input type="hidden" name="csrf-token" value="<?= $token ?>">
                            <button type="submit" class="btn btn-sm btn-outline-<?= $color ?>" title="<?= $text($label) ?>" aria-label="<?= $text($label) ?>"><i class="fas <?= $icon ?>"></i></button>
                        </form>
                        <?php endforeach; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php adminFooter(); ?>
