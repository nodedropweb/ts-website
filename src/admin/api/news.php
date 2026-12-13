<?php
require_once __DIR__ . '/../_auth.php';
requireEditor();

use Wruczek\TSWebsite\News\DefaultNewsStore;

$store  = new DefaultNewsStore();
$action = $_POST['action'] ?? '';

function redirect(string $msg, string $type = 'success'): void {
    header('Location: ../news.php?flash=' . urlencode($msg) . '&type=' . $type);
    exit;
}

switch ($action) {

    case 'create':
        $title   = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');
        if (!$title || !$content) {
            redirect(__a('ADMIN_MSG_NEWS_EMPTY'), 'danger');
        }
        $store->addNews($title, $content);
        redirect(__a('ADMIN_MSG_NEWS_CREATED'));
        break;

    case 'edit':
        $id      = (int)($_POST['id'] ?? 0);
        $title   = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');
        if (!$id || !$title || !$content) {
            redirect(__a('ADMIN_MSG_BAD_INPUT'), 'danger');
        }
        // Update "added" to now so the frontend shows the correct "last updated" time.
        // We don't use the "edited" column — the pencil icon is removed from the template.
        $store->editNews($id, $title, $content, time(), null);
        redirect(__a('ADMIN_MSG_NEWS_SAVED'));
        break;

    case 'delete':
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) redirect(__a('ADMIN_MSG_BAD_ID'), 'danger');
        // Medoo delete
        \Wruczek\TSWebsite\Utils\DatabaseUtils::i()->getDb()->delete('news', ['newsid' => $id]);
        redirect(__a('ADMIN_MSG_NEWS_DELETED'));
        break;

    default:
        redirect(__a('ADMIN_MSG_UNKNOWN_ACTION'), 'danger');
}
