<?php
require_once __DIR__ . '/../_auth.php';
requireEditor();

use Wruczek\TSWebsite\Utils\DatabaseUtils;

$db     = DatabaseUtils::i()->getDb();
$action = $_POST['action'] ?? '';

function redirect(string $msg, string $type = 'success'): void {
    header('Location: ../faq.php?flash=' . urlencode($msg) . '&type=' . $type);
    exit;
}

switch ($action) {

    case 'create':
        $question = trim($_POST['question'] ?? '');
        $answer   = trim($_POST['answer']   ?? '');
        if (!$question || !$answer) {
            redirect(__a('ADMIN_MSG_FAQ_EMPTY'), 'danger');
        }
        $db->insert('faq', [
            'langid'     => 1,
            'question'   => $question,
            'answer'     => $answer,
            'lastmodify' => date('Y-m-d H:i:s'),
        ]);
        redirect(__a('ADMIN_MSG_FAQ_CREATED'));
        break;

    case 'edit':
        $id       = (int)($_POST['id']       ?? 0);
        $question = trim($_POST['question'] ?? '');
        $answer   = trim($_POST['answer']   ?? '');
        if (!$id || !$question || !$answer) {
            redirect(__a('ADMIN_MSG_BAD_INPUT'), 'danger');
        }
        $db->update('faq', [
            'question'   => $question,
            'answer'     => $answer,
            'lastmodify' => date('Y-m-d H:i:s'),
        ], ['faqid' => $id]);
        redirect(__a('ADMIN_MSG_FAQ_SAVED'));
        break;

    case 'delete':
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) redirect(__a('ADMIN_MSG_BAD_ID'), 'danger');
        $db->delete('faq', ['faqid' => $id]);
        redirect(__a('ADMIN_MSG_FAQ_DELETED'));
        break;

    default:
        redirect(__a('ADMIN_MSG_UNKNOWN_ACTION'), 'danger');
}
