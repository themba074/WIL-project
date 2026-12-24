<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/review-history.php';
startRealHomeSession();

try {
    $roleQuery = databaseConnection()->prepare('SELECT role FROM users WHERE id = ?');
    $roleQuery->execute([(int) ($_SESSION['user']['id'] ?? 0)]);
    $currentRole = $roleQuery->fetchColumn();
} catch (PDOException $exception) {
    error_log('RealHome agent access check failed: ' . $exception->getMessage());
    http_response_code(503);
    exit('The review queue is temporarily unavailable.');
}
if ($currentRole !== 'agent') {
    header('Location: register_login.html?auth=agent_required');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function escapeHtml(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$statusMessages = [
    'updated' => ['success', 'The property review was saved.'],
    'not-pending' => ['warning', 'That listing is no longer waiting for review.'],
    'invalid' => ['danger', 'The review request was not valid.'],
    'invalid-reason' => ['danger', 'Enter a rejection reason of 1 to 1000 characters.'],
    'expired' => ['warning', 'Your session expired. Reload the page and try again.'],
    'unavailable' => ['danger', 'The review could not be saved. Please try again later.'],
];
$feedback = $statusMessages[(string) ($_GET['review'] ?? '')] ?? null;
$properties = [];
$reviewHistory = [];
$loadError = false;

try {
    $statement = databaseConnection()->query(
        "SELECT p.id, p.title, p.location, p.price, p.listing_type, p.type, p.description, p.created_at,
                u.username AS submitter
         FROM properties p
         INNER JOIN users u ON u.id = p.submitted_by
         WHERE p.status = 'pending'
         ORDER BY p.created_at ASC, p.id ASC"
    );
    $properties = $statement->fetchAll();
    $reviewHistory = reviewHistoryForListings(databaseConnection(), $properties);
    if ($properties !== []) {
        $ids = array_map(static fn (array $property): int => (int) $property['id'], $properties);
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $imageStatement = databaseConnection()->prepare(
            "SELECT id, property_id FROM property_images WHERE property_id IN ($marks) ORDER BY position, id"
        );
        $imageStatement->execute($ids);
        $imagesByProperty = [];
        foreach ($imageStatement->fetchAll() as $image) {
            $imagesByProperty[(int) $image['property_id']][] = (int) $image['id'];
        }
        foreach ($properties as &$property) {
            $property['image_ids'] = $imagesByProperty[(int) $property['id']] ?? [];
        }
        unset($property);
    }
} catch (PDOException $exception) {
    error_log('RealHome agent queue failed: ' . $exception->getMessage());
    $loadError = true;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Listing Review - RealHome</title>
  <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="assets/css/main.css" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/refresh.css?v=4">
</head>
<body>
  <header class="header d-flex align-items-center">
    <div class="container d-flex align-items-center justify-content-between">
      <a class="logo" href="index.html"><img src="assets/img/2024-10-27.png" alt=""><h1 class="sitename">Real<span>Home</span></h1></a>
      <nav><a href="properties.html">Public Listings</a></nav>
    </div>
  </header>
  <main class="container py-5">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
      <div>
        <h1>Listing Review</h1>
        <p class="mb-0">Signed in as <?= escapeHtml((string) $_SESSION['user']['username']) ?>. Approve a listing to publish it.</p>
      </div>
      <a class="btn btn-outline-primary" href="properties.html">View public listings</a>
    </div>

    <?php if ($feedback !== null): ?>
      <div class="alert alert-<?= escapeHtml($feedback[0]) ?>" role="status"><?= escapeHtml($feedback[1]) ?></div>
    <?php endif; ?>

    <?php if ($loadError): ?>
      <div class="alert alert-danger" role="alert">The review queue is temporarily unavailable.</div>
    <?php elseif ($properties === []): ?>
      <div class="alert alert-info" role="status">There are no listings waiting for review.</div>
    <?php else: ?>
      <div class="row gy-4">
        <?php foreach ($properties as $property): ?>
          <div class="col-lg-6">
            <article class="card h-100">
              <div class="card-body">
                <?php if ($property['image_ids'] !== []): ?>
                  <div class="d-flex flex-wrap gap-2 mb-3">
                    <?php foreach ($property['image_ids'] as $imageId): ?>
                      <img src="property-image.php?id=<?= (int) $imageId ?>" alt="Photo for <?= escapeHtml((string) $property['title']) ?>" style="width:140px;height:100px;object-fit:cover;border-radius:6px">
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
                <div class="d-flex justify-content-between gap-3">
                  <h2 class="h4"><?= escapeHtml((string) $property['title']) ?></h2>
                  <span class="badge text-bg-warning align-self-start">Pending</span>
                </div>
                <p class="text-muted mb-2">
                  <?= escapeHtml((string) $property['location']) ?> ·
                  $<?= escapeHtml(number_format((float) $property['price'], 2)) ?> ·
                  <?= escapeHtml(ucfirst((string) $property['listing_type'])) ?> ·
                  <?= escapeHtml(ucfirst((string) $property['type'])) ?>
                </p>
                <p><?= nl2br(escapeHtml((string) $property['description'])) ?></p>
                <details class="mb-3">
                  <summary>Review history</summary>
                  <?php $reviews = $reviewHistory[(int) $property['id']] ?? []; ?>
                  <?php if ($reviews === []): ?><p>No recorded reviews.</p><?php else: ?>
                    <ul>
                      <?php foreach ($reviews as $review): ?>
                        <li>
                          <?= escapeHtml(ucfirst((string) $review['decision'])) ?> by <?= escapeHtml((string) $review['reviewer']) ?> on <?= escapeHtml((string) $review['reviewed_at']) ?>
                          <?php if ($review['reason'] !== null && $review['reason'] !== ''): ?>
                            <p>Reason: <?= nl2br(escapeHtml((string) $review['reason'])) ?></p>
                          <?php endif; ?>
                        </li>
                      <?php endforeach; ?>
                    </ul>
                  <?php endif; ?>
                </details>
                <p class="small text-muted">Submitted by <?= escapeHtml((string) $property['submitter']) ?> on <?= escapeHtml((string) $property['created_at']) ?></p>
                <form action="forms/review-property.php" method="post">
                  <input type="hidden" name="csrf_token" value="<?= escapeHtml((string) $_SESSION['csrf_token']) ?>">
                  <input type="hidden" name="property_id" value="<?= (int) $property['id'] ?>">
                  <label class="form-label" for="reason-<?= (int) $property['id'] ?>">Rejection reason (required when rejecting, visible to the owner)</label>
                  <textarea class="form-control mb-3" id="reason-<?= (int) $property['id'] ?>" name="reason" maxlength="1000" rows="3"></textarea>
                  <div class="d-flex flex-wrap gap-2">
                    <button class="btn btn-primary" type="submit" name="decision" value="approve">Approve and publish</button>
                    <button class="btn btn-outline-danger" type="submit" name="decision" value="reject">Reject</button>
                  </div>
                </form>
              </div>
            </article>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </main>
</body>
</html>
