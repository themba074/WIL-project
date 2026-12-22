<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed.']);
    exit;
}

try {
    require_once dirname(__DIR__) . '/includes/database.php';
    $statement = databaseConnection()->query(
        "SELECT id, title, location, price, listing_type, type, description
         FROM properties
         WHERE status = 'published'
         ORDER BY created_at DESC, id DESC
         LIMIT 100"
    );
    echo json_encode($statement->fetchAll(), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
} catch (PDOException $exception) {
    error_log('RealHome published listings query failed: ' . $exception->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Published listings are temporarily unavailable.']);
}
