<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    echo json_encode(['error' => 'Method not allowed.']);
    exit;
}

try {
    require_once dirname(__DIR__) . '/includes/database.php';
    $query = databaseConnection()->query(
        "SELECT p.display_name, p.biography
         FROM agent_profiles p INNER JOIN users u ON u.id = p.user_id
         WHERE u.role = 'agent' ORDER BY p.display_name, p.user_id"
    );
    echo json_encode($query->fetchAll(), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
} catch (PDOException $exception) {
    error_log('RealHome public agent directory failed: ' . $exception->getMessage());
    http_response_code(503);
    echo json_encode(['error' => 'The agent directory is temporarily unavailable.']);
}
