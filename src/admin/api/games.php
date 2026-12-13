<?php
require_once __DIR__ . '/../_auth.php';
requireEditor();

use Wruczek\TSWebsite\GameChannels;
use Wruczek\TSWebsite\GameStore;
use Wruczek\TSWebsite\Utils\ImageUpload;

function redirect(string $page, string $msgid, string $type = 'success', array $params = []): never {
    $params += ['flash' => __a($msgid), 'type' => $type];
    header("Location: ../$page?" . http_build_query($params));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

$id = (int) ($_POST['id'] ?? 0) ?: null;
$idParam = $id ? ['id' => $id] : [];

switch ($_POST['action'] ?? '') {
    case 'save':
        $input = $_POST;
        unset($input['cover']); // only accepted as an upload

        if (trim($input['title'] ?? '') === '') {
            redirect('games-edit.php', 'ADMIN_GAMES_ERR_TITLE', 'danger', $idParam);
        }

        if (!empty($_POST['remove_cover'])) {
            $input['cover'] = '';
        }

        if (($_FILES['cover']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                $input['cover'] = ImageUpload::store($_FILES['cover']);
            } catch (\RuntimeException $e) {
                redirect('games-edit.php', $e->getMessage(), 'danger', $idParam);
            }
        }

        $gameId = GameStore::i()->save($id, $input);

        // the game is saved; a problem with the TeamSpeak server only leads to a warning
        try {
            $base = 'https://' . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['SCRIPT_NAME'], 3), '/');
            GameChannels::sync($gameId, !empty($_POST['create_channel']), $base);
        } catch (\Throwable $e) {
            error_log('game channel: ' . $e->getMessage());
            redirect('games-edit.php', 'ADMIN_GAMES_CHANNEL_FAILED', 'danger', ['id' => $gameId]);
        }

        redirect('games.php', 'ADMIN_GAMES_SAVED');

    case 'translate':
        $locale = (string) ($_POST['lang'] ?? '');
        try {
            GameStore::i()->saveTranslation((int) $id, $locale, $_POST);
        } catch (\InvalidArgumentException $e) {
            redirect('games.php', 'ADMIN_MSG_BAD_INPUT', 'danger');
        }
        redirect('games-translate.php', 'ADMIN_GAMES_SAVED', 'success', $idParam + ['lang' => $locale]);

    case 'shots_add':
        $game = $id ? GameStore::i()->get($id) : null;
        if (!$game) redirect('games.php', 'ADMIN_GAMES_ERR_TITLE', 'danger');

        $files = $_FILES['shots'] ?? [];
        foreach ((array) ($files['tmp_name'] ?? []) as $i => $tmpName) {
            if ($files['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
            try {
                GameStore::i()->addScreenshot($game, ['tmp_name' => $tmpName, 'error' => $files['error'][$i]]);
            } catch (\RuntimeException $e) {
                redirect('games-edit.php', $e->getMessage(), 'danger', $idParam);
            }
        }
        redirect('games-edit.php', 'ADMIN_GAMES_SAVED', 'success', $idParam);

    case 'shot_delete':
        $game = $id ? GameStore::i()->get($id) : null;
        if ($game) GameStore::i()->deleteScreenshot($game, (string) ($_POST['name'] ?? ''));
        redirect('games-edit.php', 'ADMIN_GAMES_SAVED', 'success', $idParam);

    case 'delete':
        if ($id) GameStore::i()->delete($id);
        redirect('games.php', 'ADMIN_GAMES_DELETED');
}

http_response_code(400);
