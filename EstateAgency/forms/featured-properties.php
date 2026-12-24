<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    exit;
}
try {
    require_once dirname(__DIR__) . '/includes/database.php';
    $statement = databaseConnection()->query(
        "SELECT p.id, p.legacy_number, p.title, p.location, p.price, p.listing_type,
                (SELECT id FROM property_images WHERE property_id=p.id ORDER BY position,id LIMIT 1) AS image_id
         FROM properties p WHERE p.status='published' AND p.legacy_number IN (1,2,3)
         ORDER BY p.legacy_number"
    );
    echo json_encode($statement->fetchAll(), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
} catch (PDOException $exception) {
    error_log('RealHome featured listings failed: ' . $exception->getMessage());
    http_response_code(503);
    echo '[]';
}
