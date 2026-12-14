<?php
require_once __DIR__ . '/../_auth.php';
requireEditor();

use Wruczek\TSWebsite\Polls;

function redirect(string $msgid, string $type = 'success'): never {
    header('Location: ../polls.php?' . http_build_query(['flash' => __a($msgid), 'type' => $type]));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

$id = (int) ($_POST['id'] ?? 0);

switch ($_POST['action'] ?? '') {
    case 'create':
        $closes = null;
        if (trim($_POST['closes'] ?? '') !== '') {
            $date = \DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $_POST['closes'], Polls::timezone());
            if (!$date) redirect('ADMIN_POLLS_ERR_INPUT', 'danger');
            $closes = $date->getTimestamp();
        }

        $created = Polls::i()->create((string) ($_POST['question'] ?? ''), preg_split('/\R/', (string) ($_POST['options'] ?? '')), !empty($_POST['multiple']), $closes);
        redirect($created ? 'ADMIN_POLLS_SAVED' : 'ADMIN_POLLS_ERR_INPUT', $created ? 'success' : 'danger');

    case 'close':
    case 'open':
        Polls::i()->setOpen($id, $_POST['action'] === 'open');
        redirect('ADMIN_POLLS_UPDATED');

    case 'delete':
        Polls::i()->delete($id);
        redirect('ADMIN_POLLS_DELETED');

    default:
        http_response_code(400);
}
