<?php
require_once __DIR__ . '/_auth.php';
require_once __DIR__ . '/_layout.php';

requireEditor();

use Wruczek\TSWebsite\News\DefaultNewsStore;
use Wruczek\TSWebsite\Utils\CsrfUtils;

$store = new DefaultNewsStore();
$flash = $_GET['flash'] ?? null;
$flashType = $_GET['type'] ?? 'success';

adminHeader(__a('ADMIN_NEWS_TITLE'), 'news');

if ($flash): ?>
<div class="alert alert-<?= htmlspecialchars($flashType) ?> alert-dismissible fade show">
    <?= htmlspecialchars($flash) ?>
    <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
</div>
<?php endif; ?>

<div class="mb-3">
    <a href="news-edit.php" class="btn btn-primary">
        <i class="fas fa-plus"></i> <?= htmlspecialchars(__a('ADMIN_NEWS_NEW_BTN')) ?>
    </a>
</div>

<div class="card">
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th><?= htmlspecialchars(__a('ADMIN_TABLE_ID')) ?></th>
                    <th><?= htmlspecialchars(__a('ADMIN_TABLE_TITLE')) ?></th>
                    <th><?= htmlspecialchars(__a('ADMIN_TABLE_CREATED')) ?></th>
                    <th><?= htmlspecialchars(__a('ADMIN_TABLE_EDITED')) ?></th>
                    <th class="text-right"><?= htmlspecialchars(__a('ADMIN_TABLE_ACTIONS')) ?></th>
                </tr>
            </thead>
            <tbody>
            <?php
            $newsList = $store->getNewsList(100);
            if (empty($newsList)): ?>
                <tr><td colspan="5" class="text-center text-muted py-4"><?= htmlspecialchars(__a('ADMIN_NEWS_EMPTY')) ?></td></tr>
            <?php else:
                foreach ($newsList as $news): ?>
                <tr>
                    <td class="text-muted"><?= $news['newsId'] ?></td>
                    <td><?= htmlspecialchars($news['title']) ?></td>
                    <?php
                        $addedTs = is_int($news['added']) ? $news['added'] : strtotime($news['added'] ?? '');
                        $editedTs = $news['edited'] && !str_starts_with((string)$news['edited'], '0000')
                            ? (is_int($news['edited']) ? $news['edited'] : strtotime($news['edited']))
                            : false;
                    ?>
                    <td><?= $addedTs > 0 ? date('d.m.Y H:i', $addedTs) : '—' ?></td>
                    <td><?= $editedTs > 0 ? date('d.m.Y H:i', $editedTs) : '—' ?></td>
                    <td class="text-right">
                        <a href="news-edit.php?id=<?= $news['newsId'] ?>" class="btn btn-sm btn-outline-secondary">
                            <i class="fas fa-edit"></i>
                        </a>
                        <form method="post" action="api/news.php" style="display:inline"
                              onsubmit="return confirm(<?= json_encode(__a('ADMIN_NEWS_CONFIRM_DELETE')) ?>)">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $news['newsId'] ?>">
                            <input type="hidden" name="csrf-token" value="<?= htmlspecialchars(CsrfUtils::getToken()) ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php adminFooter(); ?>
