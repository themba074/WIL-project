<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    exit;
}
try {
    require_once dirname(__DIR__) . '/includes/database.php';
    $rows = databaseConnection()->query('SELECT id, legacy_number, status FROM properties WHERE legacy_number IS NOT NULL')->fetchAll();
    $mapping = [];
    foreach ($rows as $row) $mapping[(int) $row['legacy_number']] = $row['status'] === 'published' ? (int) $row['id'] : null;
    echo json_encode((object) $mapping);
} catch (PDOException $exception) {
    error_log('Legacy listing lookup failed: ' . $exception->getMessage());
    http_response_code(503);
    echo '{}';
}
