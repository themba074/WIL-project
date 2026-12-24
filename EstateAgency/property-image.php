<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/property-images.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    exit;
}
$imageId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($imageId === false || $imageId === null) {
    http_response_code(404);
    exit;
}

try {
    $statement = databaseConnection()->prepare(
        'SELECT i.storage_name, i.mime_type, p.status
         FROM property_images i INNER JOIN properties p ON p.id = i.property_id
         WHERE i.id = :id LIMIT 1'
    );
    $statement->execute(['id' => $imageId]);
    $image = $statement->fetch();
} catch (PDOException $exception) {
    error_log('RealHome property image lookup failed: ' . $exception->getMessage());
    http_response_code(500);
    exit;
}

if (!$image) {
    http_response_code(404);
    exit;
}
startRealHomeSession();
$isPublished = $image['status'] === 'published';
$isAgent = false;
if (!$isPublished && !empty($_SESSION['user']['id'])) {
    try {
        $roleQuery = databaseConnection()->prepare('SELECT role FROM users WHERE id = ?');
        $roleQuery->execute([(int) $_SESSION['user']['id']]);
        $isAgent = $roleQuery->fetchColumn() === 'agent';
    } catch (PDOException $exception) {
        error_log('RealHome image access check failed: ' . $exception->getMessage());
        http_response_code(503);
        exit;
    }
}
if (!$isPublished && !$isAgent) {
    http_response_code(404);
    exit;
}

$allowedMimeTypes = ['image/jpeg', 'image/png', 'image/webp'];
$storageName = basename((string) $image['storage_name']);
$path = propertyImageDirectory() . DIRECTORY_SEPARATOR . $storageName;
if (!in_array($image['mime_type'], $allowedMimeTypes, true) || !is_file($path)) {
    http_response_code(404);
    exit;
}
header('Content-Type: ' . $image['mime_type']);
header('Content-Length: ' . (string) filesize($path));
header('X-Content-Type-Options: nosniff');
// Recheck publication status on every request, including after a listing is withdrawn.
header('Cache-Control: no-store, private');
readfile($path);
