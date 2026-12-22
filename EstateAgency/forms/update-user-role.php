<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/database.php';
require_once dirname(__DIR__) . '/includes/session.php';
startRealHomeSession();

function redirectToAdmin(string $status): void
{
    header('Location: ../admin_dashboard.php?status=' . rawurlencode($status));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Method not allowed.');
}
$actorId = filter_var($_SESSION['user']['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($actorId === false || $actorId === null || !isValidCsrfToken($_POST['csrf_token'] ?? null)) {
    redirectToAdmin('expired');
}
$targetId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$newRole = (string) ($_POST['role'] ?? '');
if ($targetId === false || $targetId === null || $targetId === $actorId
    || !in_array($newRole, ['agent', 'buyer_seller'], true)) {
    redirectToAdmin('invalid');
}

try {
    $pdo = databaseConnection();
    $pdo->beginTransaction();
    $actorCheck = $pdo->prepare('SELECT role FROM users WHERE id = :id FOR UPDATE');
    $actorCheck->execute(['id' => $actorId]);
    if ($actorCheck->fetchColumn() !== 'admin') {
        $pdo->rollBack();
        unset($_SESSION['user']);
        header('Location: ../register_login.html?auth=admin_required');
        exit;
    }

    $targetCheck = $pdo->prepare('SELECT role FROM users WHERE id = :id FOR UPDATE');
    $targetCheck->execute(['id' => $targetId]);
    $oldRole = $targetCheck->fetchColumn();
    if (!in_array($oldRole, ['buyer_seller', 'agent'], true) || $oldRole === $newRole) {
        $pdo->rollBack();
        redirectToAdmin('invalid');
    }

    $update = $pdo->prepare('UPDATE users SET role = :role WHERE id = :id');
    $update->execute(['role' => $newRole, 'id' => $targetId]);
    $audit = $pdo->prepare(
        'INSERT INTO user_role_changes (user_id, changed_by, old_role, new_role)
         VALUES (:user_id, :changed_by, :old_role, :new_role)'
    );
    $audit->execute([
        'user_id' => $targetId,
        'changed_by' => $actorId,
        'old_role' => $oldRole,
        'new_role' => $newRole,
    ]);
    $pdo->commit();
    redirectToAdmin('updated');
} catch (PDOException $exception) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('RealHome account role update failed: ' . $exception->getMessage());
    redirectToAdmin('unavailable');
}
