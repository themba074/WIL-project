<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/session.php';
startRealHomeSession();
header('Cache-Control: no-store, private');

$userId = filter_var($_SESSION['user']['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$userId) {
    header('Location: register_login.html?auth=required');
    exit;
}
$_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));

function escapeNotification(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

try {
    $db = databaseConnection();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!isValidCsrfToken($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            exit('Your session expired. Reload the page and try again.');
        }
        $notificationId = filter_var($_POST['notification_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $page = filter_var($_POST['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000]]);
        if (!$notificationId || !$page) {
            http_response_code(400);
            exit('Invalid request.');
        }
        $statement = $db->prepare('UPDATE review_notifications SET read_at=COALESCE(read_at, CURRENT_TIMESTAMP) WHERE id=? AND user_id=?');
        $statement->execute([$notificationId, $userId]);
        header('Location: notifications.php?page=' . $page);
        exit;
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        http_response_code(405);
        header('Allow: GET, POST');
        exit('Method not allowed.');
    }
    $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000]]);
    if (!$page) {
        http_response_code(400);
        exit('Invalid page.');
    }
    $statement = $db->prepare(
        'SELECT n.id, n.created_at, n.read_at, r.decision, p.title
         FROM review_notifications n
         INNER JOIN property_reviews r ON r.id = n.review_id
         INNER JOIN properties p ON p.id = r.property_id
         WHERE n.user_id = :user_id ORDER BY n.created_at DESC, n.id DESC LIMIT 51 OFFSET :offset'
    );
    $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $statement->bindValue(':offset', ($page - 1) * 50, PDO::PARAM_INT);
    $statement->execute();
    $notifications = $statement->fetchAll();
    $hasMore = count($notifications) > 50;
    if ($hasMore) array_pop($notifications);
} catch (PDOException $exception) {
    error_log('RealHome notifications failed: ' . $exception->getMessage());
    http_response_code(503);
    exit('Notifications are temporarily unavailable.');
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Review notifications - RealHome</title>
  <link rel="stylesheet" href="assets/vendor/bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="assets/css/main.css">
  <link rel="stylesheet" href="assets/css/refresh.css?v=2">
</head>
<body>
<main class="container py-4">
  <a href="my-listings.php">My listings</a>
  <h1>Review notifications</h1>
  <?php if ($notifications === []): ?><p>No notifications on this page.</p><?php endif; ?>
  <?php foreach ($notifications as $notification): ?>
    <article class="card p-3 mb-3">
      <h2 class="h5"><?= escapeNotification((string) $notification['title']) ?></h2>
      <p><?= escapeNotification(ucfirst((string) $notification['decision'])) ?> · <?= escapeNotification((string) $notification['created_at']) ?> · <?= $notification['read_at'] === null ? 'Unread' : 'Read' ?></p>
      <?php if ($notification['read_at'] === null): ?>
        <form method="post">
          <input type="hidden" name="csrf_token" value="<?= escapeNotification((string) $_SESSION['csrf_token']) ?>">
          <input type="hidden" name="notification_id" value="<?= (int) $notification['id'] ?>">
          <input type="hidden" name="page" value="<?= (int) $page ?>">
          <button class="btn btn-outline-primary" type="submit">Mark as read</button>
        </form>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
  <nav aria-label="Notification pages" class="d-flex gap-3">
    <?php if ($page > 1): ?><a href="?page=<?= (int) $page - 1 ?>">Previous</a><?php endif; ?>
    <?php if ($hasMore): ?><a href="?page=<?= (int) $page + 1 ?>">Next</a><?php endif; ?>
  </nav>
</main>
</body>
</html>
