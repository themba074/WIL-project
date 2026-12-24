<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/session.php';
startRealHomeSession();
header('Cache-Control: no-store, private');

$actorId = filter_var($_SESSION['user']['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$actorId) {
    header('Location: register_login.html?auth=required');
    exit;
}

try {
    $db = databaseConnection();
    $role = $db->prepare('SELECT role FROM users WHERE id = ?');
    $role->execute([$actorId]);
    if ($role->fetchColumn() !== 'admin') {
        http_response_code(403);
        exit('Administrator access is required.');
    }
    $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000]]);
    if ($page === false) {
        http_response_code(400);
        exit('Invalid page.');
    }
    $query = $db->prepare(
        'SELECT m.name, m.email, m.subject, m.message, m.created_at, p.title AS property_title
         FROM contact_messages m LEFT JOIN properties p ON p.id = m.property_id
         ORDER BY m.created_at DESC, m.id DESC LIMIT 51 OFFSET ?'
    );
    $query->bindValue(1, ($page - 1) * 50, PDO::PARAM_INT);
    $query->execute();
    $messages = $query->fetchAll();
    $hasMore = count($messages) > 50;
    if ($hasMore) {
        array_pop($messages);
    }
} catch (PDOException $exception) {
    error_log('RealHome enquiries failed: ' . $exception->getMessage());
    http_response_code(503);
    exit('Enquiries are temporarily unavailable.');
}

function escapeEnquiry(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Enquiries - RealHome</title>
  <link rel="stylesheet" href="assets/vendor/bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="assets/css/main.css">
  <link rel="stylesheet" href="assets/css/refresh.css?v=4">
</head>
<body>
<main class="container py-5">
  <a href="admin_dashboard.php">Account administration</a>
  <h1>Enquiries</h1>
  <p>Page <?= (int) $page ?></p>
  <?php if ($messages === []): ?><p>No enquiries have been received yet.</p><?php endif; ?>
  <?php foreach ($messages as $message): ?>
    <article class="card p-3 mb-3">
      <h2 class="h5"><?= escapeEnquiry((string) $message['subject']) ?></h2>
      <p><?= escapeEnquiry((string) $message['name']) ?> · <?= escapeEnquiry((string) $message['email']) ?> · <?= escapeEnquiry((string) $message['created_at']) ?></p>
      <?php if ($message['property_title'] !== null): ?><p>Listing: <?= escapeEnquiry((string) $message['property_title']) ?></p><?php endif; ?>
      <p><?= nl2br(escapeEnquiry((string) $message['message'])) ?></p>
    </article>
  <?php endforeach; ?>
  <nav aria-label="Enquiry pages" class="d-flex gap-3">
    <?php if ($page > 1): ?><a href="?page=<?= (int) $page - 1 ?>">Previous</a><?php endif; ?>
    <?php if ($hasMore): ?><a href="?page=<?= (int) $page + 1 ?>">Next</a><?php endif; ?>
  </nav>
</main>
</body>
</html>
