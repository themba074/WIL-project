<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/database.php';
require_once dirname(__DIR__) . '/includes/session.php';
startRealHomeSession();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
$userId = filter_var($_SESSION['user']['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($userId === false || $userId === null) { http_response_code(401); echo '{"error":"Sign in required."}'; exit; }
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $query = databaseConnection()->prepare("SELECT p.id, p.title, p.location, p.price, p.listing_type, p.type, p.status FROM user_favorites f JOIN properties p ON p.id=f.property_id WHERE f.user_id=:user_id ORDER BY f.created_at DESC");
    $query->execute(['user_id' => $userId]);
    $rows = $query->fetchAll();
    foreach ($rows as &$row) { $row['link'] = $row['status'] === 'published' ? 'property.php?id=' . (int)$row['id'] : null; }
    unset($row);
    echo json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); header('Allow: GET, POST'); exit; }
if (!isValidCsrfToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) { http_response_code(403); echo '{"error":"Invalid request."}'; exit; }
$payload = json_decode((string) file_get_contents('php://input'), true);
$ids = is_array($payload['ids'] ?? null) ? array_unique(array_filter(array_map(static fn($id) => filter_var($id, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]), $payload['ids']))) : [];
if (count($ids) > 100) { http_response_code(400); echo '{"error":"Too many favorites."}'; exit; }
try {
    $pdo = databaseConnection(); $pdo->beginTransaction();
    $del = $pdo->prepare('DELETE FROM user_favorites WHERE user_id=:user_id'); $del->execute(['user_id'=>$userId]);
    if ($ids !== []) {
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $valid = $pdo->prepare("SELECT id FROM properties WHERE id IN ($marks)"); $valid->execute(array_values($ids));
        $insert = $pdo->prepare('INSERT INTO user_favorites (user_id, property_id) VALUES (?, ?)');
        foreach ($valid->fetchAll(PDO::FETCH_COLUMN) as $id) $insert->execute([$userId, $id]);
    }
    $pdo->commit(); echo '{"saved":true}';
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log('RealHome favorites sync failed: ' . $exception->getMessage()); http_response_code(500); echo '{"error":"Favorites unavailable."}';
}
