<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/database.php';
require_once dirname(__DIR__) . '/includes/session.php';
startRealHomeSession();
header('Content-Type: application/json');
header('Cache-Control: private, no-store');
$user = $_SESSION['user']['id'] ?? null;
if (!$user) { http_response_code(401); exit; }
try {
    $db = databaseConnection();
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $query = $db->prepare("SELECT p.id,p.title,p.location,p.price,
            (SELECT id FROM property_images WHERE property_id=p.id ORDER BY position LIMIT 1) AS image_id
            FROM properties p JOIN user_favorites f ON p.id=f.property_id
            WHERE f.user_id=? AND p.status='published' ORDER BY f.created_at DESC");
        $query->execute([$user]);
        echo json_encode($query->fetchAll(PDO::FETCH_ASSOC), JSON_THROW_ON_ERROR);
        exit;
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Allow: GET, POST'); http_response_code(405); exit; }
    if (!isValidCsrfToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) { http_response_code(403); exit; }
    $data = json_decode(file_get_contents('php://input'), true);
    $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
    if (!$id || !in_array($data['action'] ?? null, ['add','remove'], true)) { http_response_code(400); exit; }
    if ($data['action'] === 'add') {
        $stmt = $db->prepare("INSERT INTO user_favorites (user_id,property_id)
            SELECT ?,id FROM properties WHERE id=? AND status='published'
            ON DUPLICATE KEY UPDATE property_id=user_favorites.property_id");
    } else {
        $stmt = $db->prepare('DELETE FROM user_favorites WHERE user_id=? AND property_id=?');
    }
    $stmt->execute([$user,$id]);
    if ($data['action'] === 'add' && $stmt->rowCount() === 0) {
        $exists = $db->prepare("SELECT 1 FROM properties WHERE id=? AND status='published'");
        $exists->execute([$id]);
        if (!$exists->fetchColumn()) { http_response_code(404); exit; }
    }
    echo '{"saved":true}';
} catch (Throwable $error) {
    error_log('Favorites request failed: ' . $error->getMessage());
    http_response_code(500);
}
