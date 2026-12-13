<?php
require_once __DIR__ . '/_auth.php';

requireAdmin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$uploadDir = __DIR__ . '/../uploads/';

if (!is_dir($uploadDir)) {
    echo json_encode(['success' => true, 'message' => __a('ADMIN_MSG_NO_UPLOADS')]);
    exit;
}

$files = array_diff(scandir($uploadDir), array('.', '..'));
$deletedCount = 0;

foreach ($files as $file) {
    $filePath = $uploadDir . '/' . $file;
    if ($file[0] !== '.' && is_file($filePath)) {
        unlink($filePath);
        $deletedCount++;
    }
}

echo json_encode([
    'success' => true,
    'message' => __a('ADMIN_MSG_IMAGES_DELETED', [$deletedCount])
]);
