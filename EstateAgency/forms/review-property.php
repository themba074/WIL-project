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
$decision = $_POST['decision'] ?? '';
if (!is_string($decision)) redirectToReview('invalid');
$newStatus = ['approve' => 'published', 'reject' => 'rejected'][$decision] ?? null;
if ($propertyId === false || $propertyId === null || $newStatus === null) {
    redirectToReview('invalid');
}
$reason = null;
if ($decision === 'reject') {
    $submittedReason = $_POST['reason'] ?? null;
    if (!is_string($submittedReason)) redirectToReview('invalid-reason');
    $reason = trim($submittedReason);
    if (strlen($reason) > 4000) redirectToReview('invalid-reason');
    $characters = preg_match_all('/./us', $reason);
    if ($characters === false || $characters < 1 || $characters > 1000) {
        redirectToReview('invalid-reason');
    }
}

try {
    $db = databaseConnection();
    $db->beginTransaction();
    $statement = $db->prepare(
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
    if ($statement->rowCount() !== 1) {
        $db->rollBack();
        redirectToReview('not-pending');
    }
    $history = $db->prepare(
        'INSERT INTO property_reviews (property_id, reviewer_id, decision, reason, reviewed_at)
         SELECT id, reviewed_by, :decision, :reason, reviewed_at FROM properties WHERE id = :id'
    );
    $history->execute(['decision' => $decision === 'approve' ? 'approved' : 'rejected', 'reason' => $reason, 'id' => $propertyId]);
    $reviewId = (int) $db->lastInsertId();
    $notification = $db->prepare(
        'INSERT INTO review_notifications (user_id, review_id) SELECT submitted_by, :review_id FROM properties WHERE id = :property_id'
    );
    $notification->execute(['review_id' => $reviewId, 'property_id' => $propertyId]);
    $db->commit();
    redirectToReview('updated');
} catch (PDOException $exception) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('RealHome property review failed: ' . $exception->getMessage());
    redirectToReview('unavailable');
}
