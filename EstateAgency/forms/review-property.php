<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/database.php';
require_once dirname(__DIR__) . '/includes/session.php';
startRealHomeSession();

function redirectToReview(string $status): void
{
    header('Location: ../agent_dashboard.php?review=' . rawurlencode($status));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Method not allowed.');
}

if (empty($_SESSION['user']['id'])) {
    http_response_code(403);
    exit('Agent access is required.');
}

if (!isValidCsrfToken($_POST['csrf_token'] ?? null)) {
    redirectToReview('expired');
}

$propertyId = filter_var($_POST['property_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$decision = (string) ($_POST['decision'] ?? '');
$newStatus = ['approve' => 'published', 'reject' => 'rejected'][$decision] ?? null;
if ($propertyId === false || $propertyId === null || $newStatus === null) {
    redirectToReview('invalid');
}

try {
    $statement = databaseConnection()->prepare(
        "UPDATE properties
         SET status = :status, reviewed_by = :reviewed_by, reviewed_at = CURRENT_TIMESTAMP
         WHERE id = :id AND status = 'pending'
           AND EXISTS (SELECT 1 FROM users WHERE id = :actor_id AND role = 'agent')"
    );
    $statement->execute([
        'status' => $newStatus,
        'reviewed_by' => (int) $_SESSION['user']['id'],
        'actor_id' => (int) $_SESSION['user']['id'],
        'id' => $propertyId,
    ]);
    redirectToReview($statement->rowCount() === 1 ? 'updated' : 'not-pending');
} catch (PDOException $exception) {
    error_log('RealHome property review failed: ' . $exception->getMessage());
    redirectToReview('unavailable');
}
