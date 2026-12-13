<?php
require_once __DIR__ . '/_auth.php';
requireEditor();

use Wruczek\TSWebsite\Utils\ImageUpload;

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

try {
    echo json_encode(['success' => true, 'url' => '/' . ImageUpload::store($_FILES['image'] ?? [])]);
} catch (\RuntimeException $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
