<?php
require_once __DIR__ . '/../_auth.php';
requireAdmin();

use Wruczek\TSWebsite\Config;

$returnTo = $_POST['return_to'] ?? '../config.php';
if (!in_array($returnTo, ['../config.php', '../faq.php', '../general.php'], true)) {
    $returnTo = '../config.php';
}

function redirect(string $msg, string $type = 'success'): void {
    global $returnTo;
    header('Location: ' . $returnTo . '?flash=' . urlencode($msg) . '&type=' . $type);
    exit;
}

$posted = $_POST['config'] ?? [];
if (!is_array($posted)) {
    redirect(__a('ADMIN_MSG_BAD_DATA'), 'danger');
}

// Load all known config types from DB
$db   = \Wruczek\TSWebsite\Utils\DatabaseUtils::i()->getDb();
$rows = $db->select('config', ['identifier', 'type']);
$types = [];
foreach ($rows as $row) {
    $types[$row['identifier']] = strtolower($row['type']);
}

$errors = [];

foreach ($types as $key => $type) {
    if ($type === 'bool') {
        // Checkboxes are only posted when checked
        $value = isset($posted[$key]) ? 'true' : 'false';
    } else {
        $value = $posted[$key] ?? null;
        if ($value === null) continue; // not in form
        $value = trim($value);
    }

    // Validate JSON
    if ($type === 'json' && $value !== '') {
        json_decode($value);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $errors[] = __a('ADMIN_MSG_BAD_JSON', [$key]) . ' ' . json_last_error_msg();
            continue;
        }
    }

    // Validate INT
    if ($type === 'int' && !is_numeric($value)) {
        $errors[] = __a('ADMIN_MSG_NOT_A_NUMBER', [$key]);
        continue;
    }

    try {
        Config::i()->setValue($key, $value);
    } catch (\Exception $e) {
        $errors[] = __a('ADMIN_MSG_SAVE_FAILED', [$key]) . ' ' . $e->getMessage();
    }
}

if ($errors) {
    redirect(implode(' | ', $errors), 'danger');
}

redirect(__a('ADMIN_MSG_CONFIG_SAVED'));
