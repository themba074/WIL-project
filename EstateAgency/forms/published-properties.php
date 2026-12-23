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
    $connection = databaseConnection();
    $offset = filter_var($_GET['offset'] ?? 0, FILTER_VALIDATE_INT, ['options'=>['min_range'=>0]]);
    if ($offset === false) { http_response_code(400); exit; }
    $statement = $connection->prepare(
        "SELECT id, title, location, price, listing_type, type, description
         FROM properties
         WHERE status = 'published'
         ORDER BY created_at DESC, id DESC
         LIMIT 24 OFFSET ?"
    );
    $statement->bindValue(1, $offset, PDO::PARAM_INT);
    $statement->execute();
    $properties = $statement->fetchAll();
    if ($properties !== []) {
        $ids = array_map(static fn (array $property): int => (int) $property['id'], $properties);
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $imageStatement = $connection->prepare(
            "SELECT id, property_id FROM property_images WHERE property_id IN ($marks) ORDER BY position, id"
        );
        $imageStatement->execute($ids);
        $imagesByProperty = [];
        foreach ($imageStatement->fetchAll() as $image) {
            $imagesByProperty[(int) $image['property_id']][] = ['url' => 'property-image.php?id=' . (int) $image['id']];
        }
        foreach ($properties as &$property) {
            $property['images'] = $imagesByProperty[(int) $property['id']] ?? [];
        }
        unset($property);
    }
    echo json_encode($properties, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
} catch (PDOException $exception) {
    error_log('RealHome published listings query failed: ' . $exception->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Published listings are temporarily unavailable.']);
}
