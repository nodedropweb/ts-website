<?php
require_once __DIR__ . '/_auth.php';
require_once __DIR__ . '/_layout.php';

use Wruczek\TSWebsite\Auth;
use Wruczek\TSWebsite\Config;
use Wruczek\TSWebsite\Utils\DatabaseUtils;

requireEditor();

$newsCount = (new \Wruczek\TSWebsite\News\DefaultNewsStore())->getNewsCount();
$faqCount  = DatabaseUtils::i()->getDb()->count('faq');
$siteTitle = Config::get('website_title', 'TS-Website');
\Wruczek\TSWebsite\GameStore::i()->ensureTable();
$gameCount = count(\Wruczek\TSWebsite\GameStore::i()->getAll());

adminHeader('Dashboard', '');
?>

<div class="row">
    <div class="col-md-4 mb-3">
        <div class="card h-100" data-tour="card-games">
            <div class="card-body text-center">
                <i class="fas fa-dice-d20 fa-2x mb-2 text-success"></i>
                <h5 class="card-title"><?= htmlspecialchars(__a('ADMIN_NAV_GAMES')) ?></h5>
                <p class="display-4"><?= $gameCount ?></p>
                <a href="games.php" class="btn btn-success btn-sm"><?= htmlspecialchars(__a('ADMIN_BTN_MANAGE')) ?></a>
                <a href="games-edit.php" class="btn btn-outline-success btn-sm"><i class="fas fa-plus"></i> <?= htmlspecialchars(__a('ADMIN_GAMES_NEW')) ?></a>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="card h-100">
            <div class="card-body text-center">
                <i class="fas fa-newspaper fa-2x mb-2 text-primary"></i>
                <h5 class="card-title"><?= htmlspecialchars(__a('ADMIN_NAV_NEWS')) ?></h5>
                <p class="display-4"><?= $newsCount ?></p>
                <a href="news.php" class="btn btn-primary btn-sm"><?= htmlspecialchars(__a('ADMIN_BTN_MANAGE')) ?></a>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="card h-100">
            <div class="card-body text-center">
                <i class="fas fa-question-circle fa-2x mb-2 text-info"></i>
                <h5 class="card-title"><?= htmlspecialchars(__a('ADMIN_NAV_FAQ')) ?></h5>
                <p class="display-4"><?= $faqCount ?></p>
                <a href="faq.php" class="btn btn-info btn-sm"><?= htmlspecialchars(__a('ADMIN_BTN_MANAGE')) ?></a>
            </div>
        </div>
    </div>
    <?php if (isAdmin()): ?>
    <div class="col-md-4 mb-3">
        <div class="card h-100">
            <div class="card-body text-center">
                <i class="fas fa-cog fa-2x mb-2 text-warning"></i>
                <h5 class="card-title"><?= htmlspecialchars(__a('ADMIN_NAV_CONFIG')) ?></h5>
                <p class="text-muted small"><?= htmlspecialchars($siteTitle) ?></p>
                <a href="config.php" class="btn btn-warning btn-sm"><?= htmlspecialchars(__a('ADMIN_BTN_EDIT_SECTION')) ?></a>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php adminFooter(); ?>