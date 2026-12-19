<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/session.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
startRealHomeSession();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

echo json_encode(['token' => $_SESSION['csrf_token']]);
