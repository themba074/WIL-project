<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/property-images.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    echo json_encode(['status' => 'error']);
    exit;
}

try {
    $db = databaseConnection();
    $db->query('SELECT 1')->fetchColumn();
    $uploadDirectory = propertyImageDirectory();
    clearstatcache(true, $uploadDirectory);
    if (!is_dir($uploadDirectory) || !is_readable($uploadDirectory) || !is_writable($uploadDirectory)) {
        throw new RuntimeException('Property upload directory is unavailable.');
    }
    echo json_encode(['status' => 'ok']);
} catch (Throwable $exception) {
    error_log('RealHome health check failed: ' . $exception->getMessage());
    http_response_code(503);
    echo json_encode(['status' => 'unavailable']);
}
