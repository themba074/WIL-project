<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/session.php';
startRealHomeSession();

$actorId = filter_var($_SESSION['user']['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($actorId === false || $actorId === null) {
    header('Location: register_login.html?auth=required');
    exit;
}

function escapeAdminHtml(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$statusMessages = [
    'updated' => ['success', 'The account role was updated.'],
    'invalid' => ['warning', 'That role change is not allowed.'],
    'expired' => ['warning', 'Your session expired. Reload the page and try again.'],
    'unavailable' => ['danger', 'Account administration is temporarily unavailable.'],
];
$feedback = $statusMessages[(string) ($_GET['status'] ?? '')] ?? null;
$users = [];
$loadError = false;
try {
    $pdo = databaseConnection();
    $actorCheck = $pdo->prepare('SELECT role FROM users WHERE id = :id LIMIT 1');
    $actorCheck->execute(['id' => $actorId]);
    if ($actorCheck->fetchColumn() !== 'admin') {
        unset($_SESSION['user']);
        header('Location: register_login.html?auth=admin_required');
        exit;
    }
    $users = $pdo->query(
        "SELECT id, username, email, role, created_at FROM users WHERE role <> 'admin' ORDER BY username, id"
    )->fetchAll();
} catch (PDOException $exception) {
    error_log('RealHome admin account list failed: ' . $exception->getMessage());
    $loadError = true;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Account Administration - RealHome</title>
  <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/css/main.css" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/refresh.css?v=2">
</head>
<body>
  <main class="container py-5">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
      <div>
        <h1>Account Administration</h1>
        <p class="mb-0">Signed in as <?= escapeAdminHtml((string) ($_SESSION['user']['username'] ?? 'administrator')) ?>. Manage listing review access.</p>
      </div>
      <div class="d-flex gap-2 flex-wrap">
        <a class="btn btn-outline-primary" href="agent-directory.php">Manage agent profiles</a>
        <a class="btn btn-outline-primary" href="enquiries.php">View enquiries</a>
      </div>
    </div>
    <?php if ($feedback !== null): ?>
      <div class="alert alert-<?= escapeAdminHtml($feedback[0]) ?>" role="status"><?= escapeAdminHtml($feedback[1]) ?></div>
    <?php endif; ?>
    <?php if ($loadError): ?>
      <div class="alert alert-danger" role="alert">Account administration is temporarily unavailable.</div>
    <?php elseif ($users === []): ?>
      <div class="alert alert-info" role="status">There are no non-administrator accounts to manage.</div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-striped align-middle">
          <thead><tr><th>Username</th><th>Email</th><th>Current role</th><th>Registered</th><th>Action</th></tr></thead>
          <tbody>
          <?php foreach ($users as $user): ?>
            <tr>
              <td><?= escapeAdminHtml((string) $user['username']) ?></td>
              <td><?= escapeAdminHtml((string) $user['email']) ?></td>
              <td><?= escapeAdminHtml(ucfirst((string) $user['role'])) ?></td>
              <td><?= escapeAdminHtml((string) $user['created_at']) ?></td>
              <td>
                <form action="forms/update-user-role.php" method="post" class="d-flex flex-wrap gap-2">
                  <input type="hidden" name="csrf_token" value="<?= escapeAdminHtml((string) $_SESSION['csrf_token']) ?>">
                  <input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>">
                  <?php if ($user['role'] === 'agent'): ?>
                    <button class="btn btn-sm btn-outline-danger" type="submit" name="role" value="buyer_seller">Remove agent access</button>
                  <?php else: ?>
                    <button class="btn btn-sm btn-primary" type="submit" name="role" value="agent">Grant agent access</button>
                  <?php endif; ?>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </main>
</body>
</html>
