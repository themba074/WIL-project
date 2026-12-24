<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/listing-validation.php';
require_once __DIR__ . '/includes/property-images.php';
require_once __DIR__ . '/includes/review-history.php';
startRealHomeSession();
header('Cache-Control: no-store, private');

$userId = filter_var($_SESSION['user']['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$userId) {
    header('Location: register_login.html?auth=required');
    exit;
}
$_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
$messages = [
    'saved' => ['success', 'Your pending listing was updated.'],
    'submitted' => ['success', 'Your changes were submitted for review. The listing is hidden until approved.'],
    'resubmitted' => ['success', 'Your rejected listing was resubmitted for review. It remains hidden until approved.'],
    'withdrawn' => ['success', 'Your pending listing was withdrawn.'],
    'invalid' => ['danger', 'Please check all fields and try again.'],
    'unavailable' => ['warning', 'The listing could not be changed. It may no longer be in the expected status.'],
    'error' => ['danger', 'The listing could not be saved. Please try again later.'],
    'images-saved' => ['success', 'Your listing photos were replaced.'],
    'images-submitted' => ['success', 'Your new photos were submitted for review. The listing is hidden until approved.'],
    'images-cleanup' => ['warning', 'Your photos were replaced, but some old files need administrator cleanup.'],
    'images-cleanup-published' => ['warning', 'Your new photos were submitted for review, but some old files need administrator cleanup. The listing is hidden until approved.'],
    'image-count' => ['danger', 'Choose no more than five photos.'],
    'image-size' => ['danger', 'Each photo must be 5 MB or smaller.'],
    'image-invalid' => ['danger', 'Choose at least one valid JPEG, PNG, or WebP photo.'],
];
function listingRedirect(string $status): void
{
    header('Location: my-listings.php?status=' . rawurlencode($status));
    exit;
}
function esc(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

try {
    $db = databaseConnection();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!isValidCsrfToken($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            exit('Your form session expired. Reload the page and try again.');
        }
        $propertyId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $action = $_POST['action'] ?? '';
        if (!$propertyId || !is_string($action)) listingRedirect('invalid');
        if ($action === 'replace_images') {
            $expectedStatus = $_POST['expected_status'] ?? null;
            if (!is_string($expectedStatus) || !in_array($expectedStatus, ['pending', 'published'], true)) listingRedirect('invalid');
            $newImages = [];
            $commitAttempted = false;
            try {
                $db->beginTransaction();
                $lock = $db->prepare('SELECT status FROM properties WHERE id=? AND submitted_by=? FOR UPDATE');
                $lock->execute([$propertyId, $userId]);
                if ($lock->fetchColumn() !== $expectedStatus) {
                    $db->rollBack();
                    listingRedirect('unavailable');
                }
                $newImages = storePropertyImages($_FILES['images'] ?? null);
                if ($newImages === []) throw new PropertyImageUploadException('image-invalid');
                $oldQuery = $db->prepare('SELECT storage_name FROM property_images WHERE property_id=?');
                $oldQuery->execute([$propertyId]);
                $oldImages = $oldQuery->fetchAll();
                $db->prepare('DELETE FROM property_images WHERE property_id=?')->execute([$propertyId]);
                $insertImage = $db->prepare('INSERT INTO property_images (property_id, storage_name, mime_type, file_size, position) VALUES (?, ?, ?, ?, ?)');
                foreach ($newImages as $image) {
                    $insertImage->execute([$propertyId, $image['storage_name'], $image['mime_type'], $image['file_size'], $image['position']]);
                }
                if ($expectedStatus === 'published') {
                    $update = $db->prepare("UPDATE properties SET status='pending', reviewed_by=NULL, reviewed_at=NULL WHERE id=? AND submitted_by=? AND status='published'");
                    $update->execute([$propertyId, $userId]);
                    if ($update->rowCount() !== 1) throw new RuntimeException('Listing status changed.');
                }
                $commitAttempted = true;
                $db->commit();
            } catch (Throwable $exception) {
                $rolledBack = false;
                if ($db->inTransaction()) {
                    $db->rollBack();
                    $rolledBack = true;
                }
                if (!$commitAttempted || $rolledBack) {
                    deleteStoredPropertyImages($newImages);
                } else {
                    error_log('RealHome image replacement commit outcome is uncertain; retain new files for administrator inspection.');
                }
                if ($exception instanceof PropertyImageUploadException) listingRedirect($exception->status);
                error_log('RealHome image replacement failed: ' . $exception->getMessage());
                listingRedirect('error');
            }
            if (!deleteStoredPropertyImages($oldImages)) listingRedirect($expectedStatus === 'published' ? 'images-cleanup-published' : 'images-cleanup');
            listingRedirect($expectedStatus === 'published' ? 'images-submitted' : 'images-saved');
        }
        if ($action === 'withdraw') {
            $update = $db->prepare("UPDATE properties SET status='withdrawn' WHERE id=? AND submitted_by=? AND status='pending'");
            $update->execute([$propertyId, $userId]);
            listingRedirect($update->rowCount() === 1 ? 'withdrawn' : 'unavailable');
        }
        if ($action === 'edit_pending') {
            $description = is_string($_POST['description'] ?? null) ? trim($_POST['description']) : '';
            if ($description === '' || strlen($description) > 10000) listingRedirect('invalid');
            $update = $db->prepare("UPDATE properties SET description=? WHERE id=? AND submitted_by=? AND status='pending'");
            $update->execute([$description, $propertyId, $userId]);
            // MySQL may report zero rows for an unchanged description.
            if ($update->rowCount() === 0) {
                $check = $db->prepare("SELECT 1 FROM properties WHERE id=? AND submitted_by=? AND status='pending'");
                $check->execute([$propertyId, $userId]);
                if (!$check->fetchColumn()) listingRedirect('unavailable');
            }
            listingRedirect('saved');
        }
        if (in_array($action, ['edit_published', 'resubmit_rejected'], true)) {
            $details = validatedListingDetails($_POST);
            if ($details === null) listingRedirect('invalid');
            $expectedStatus = $action === 'edit_published' ? 'published' : 'rejected';
            $update = $db->prepare(
                "UPDATE properties SET title=:title, location=:location, price=:price,
                    listing_type=:listing_type, type=:type, description=:description,
                    status='pending', reviewed_by=NULL, reviewed_at=NULL
                 WHERE id=:id AND submitted_by=:owner AND status=:expected_status"
            );
            $update->execute($details + ['id' => $propertyId, 'owner' => $userId, 'expected_status' => $expectedStatus]);
            listingRedirect($update->rowCount() === 1 ? ($expectedStatus === 'rejected' ? 'resubmitted' : 'submitted') : 'unavailable');
        }
        listingRedirect('invalid');
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        header('Allow: GET, POST');
        http_response_code(405);
        exit('Method not allowed.');
    }
    $statement = $db->prepare('SELECT id,title,location,price,listing_type,type,status,description FROM properties WHERE submitted_by=? ORDER BY id DESC');
    $statement->execute([$userId]);
    $rows = $statement->fetchAll();
    $reviewHistory = reviewHistoryForListings($db, $rows);
} catch (PDOException $exception) {
    error_log('RealHome listing management failed: ' . $exception->getMessage());
    if ($_SERVER['REQUEST_METHOD'] === 'POST') listingRedirect('error');
    http_response_code(503);
    exit('Your listings are temporarily unavailable.');
}
$feedback = $messages[(string) ($_GET['status'] ?? '')] ?? null;
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>My listings - RealHome</title>
  <link rel="stylesheet" href="assets/vendor/bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="assets/css/main.css">
  <link rel="stylesheet" href="assets/css/refresh.css?v=2">
</head>
<body>
<main class="container py-4">
  <a href="listproperty.html">Submit a property</a>
  <a class="ms-3" href="notifications.php">Review notifications</a>
  <h1>My listings</h1>
  <?php if ($feedback): ?><div class="alert alert-<?= esc($feedback[0]) ?>" role="status"><?= esc($feedback[1]) ?></div><?php endif; ?>
  <?php if ($rows === []): ?><p>You have no submissions yet.</p><?php endif; ?>
  <?php foreach ($rows as $row): ?>
    <article class="card p-3 mb-3">
      <h2 class="h4"><?= esc((string) $row['title']) ?></h2>
      <p>Status: <?= esc(ucfirst((string) $row['status'])) ?></p>
      <details class="mb-3">
        <summary>Review history</summary>
        <?php $reviews = $reviewHistory[(int) $row['id']] ?? []; ?>
        <?php if ($reviews === []): ?><p>No recorded reviews.</p><?php else: ?>
          <ul>
            <?php foreach ($reviews as $review): ?>
              <li>
                <?= esc(ucfirst((string) $review['decision'])) ?> by <?= esc((string) $review['reviewer']) ?> on <?= esc((string) $review['reviewed_at']) ?>
                <?php if ($review['reason'] !== null && $review['reason'] !== ''): ?>
                  <p>Reason: <?= nl2br(esc((string) $review['reason'])) ?></p>
                <?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </details>
      <?php if ($row['status'] === 'pending'): ?>
        <form method="post">
          <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
          <input type="hidden" name="csrf_token" value="<?= esc($_SESSION['csrf_token']) ?>">
          <label class="form-label" for="description-<?= (int) $row['id'] ?>">Description</label>
          <textarea class="form-control mb-3" id="description-<?= (int) $row['id'] ?>" name="description" maxlength="10000" required><?= esc((string) $row['description']) ?></textarea>
          <button class="btn btn-primary" name="action" value="edit_pending">Save description</button>
          <button class="btn btn-outline-secondary" name="action" value="withdraw" formnovalidate>Withdraw submission</button>
        </form>
      <?php elseif (in_array($row['status'], ['published', 'rejected'], true)): ?>
        <details>
          <summary><?= $row['status'] === 'rejected' ? 'Edit and resubmit rejected listing' : 'Edit published listing' ?></summary>
          <p class="mt-2"><?= $row['status'] === 'rejected' ? 'Resubmitting sends this listing back for agent review. It remains hidden until approved.' : 'Saving changes removes this listing from public view until an agent approves it again.' ?> Its images and favorites remain saved.</p>
          <form method="post" class="row g-3">
            <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
            <input type="hidden" name="csrf_token" value="<?= esc($_SESSION['csrf_token']) ?>">
            <div class="col-md-6"><label class="form-label" for="title-<?= (int) $row['id'] ?>">Title</label><input class="form-control" id="title-<?= (int) $row['id'] ?>" name="title" maxlength="180" required value="<?= esc((string) $row['title']) ?>"></div>
            <div class="col-md-6"><label class="form-label" for="location-<?= (int) $row['id'] ?>">Location</label><input class="form-control" id="location-<?= (int) $row['id'] ?>" name="location" maxlength="255" required value="<?= esc((string) $row['location']) ?>"></div>
            <div class="col-md-4"><label class="form-label" for="price-<?= (int) $row['id'] ?>">Price ($)</label><input class="form-control" id="price-<?= (int) $row['id'] ?>" type="number" name="price" min="0.01" max="9999999999.99" step="0.01" required value="<?= esc((string) $row['price']) ?>"></div>
            <div class="col-md-4"><label class="form-label" for="type-<?= (int) $row['id'] ?>">Property type</label><select class="form-select" id="type-<?= (int) $row['id'] ?>" name="type" required><?php foreach (['house', 'apartment', 'condo', 'land'] as $type): ?><option value="<?= esc($type) ?>" <?= $row['type'] === $type ? 'selected' : '' ?>><?= esc(ucfirst($type)) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-4"><label class="form-label" for="listing-type-<?= (int) $row['id'] ?>">Listing type</label><select class="form-select" id="listing-type-<?= (int) $row['id'] ?>" name="listing_type" required><?php foreach (['sale' => 'For sale', 'rent' => 'For rent'] as $value => $label): ?><option value="<?= esc($value) ?>" <?= $row['listing_type'] === $value ? 'selected' : '' ?>><?= esc($label) ?></option><?php endforeach; ?></select></div>
            <div class="col-12"><label class="form-label" for="published-description-<?= (int) $row['id'] ?>">Description</label><textarea class="form-control" id="published-description-<?= (int) $row['id'] ?>" name="description" maxlength="10000" required><?= esc((string) $row['description']) ?></textarea></div>
            <div class="col-12"><button class="btn btn-primary" name="action" value="<?= $row['status'] === 'rejected' ? 'resubmit_rejected' : 'edit_published' ?>"><?= $row['status'] === 'rejected' ? 'Resubmit for review' : 'Submit changes for review' ?></button></div>
          </form>
        </details>
      <?php endif; ?>
      <?php if (in_array($row['status'], ['pending', 'published'], true)): ?>
        <details class="mt-3">
          <summary>Replace all photos</summary>
          <p class="mt-2">Choose one to five JPEG, PNG, or WebP photos, up to 5 MB each. The existing photos will be replaced.</p>
          <?php if ($row['status'] === 'published'): ?><p>Replacing photos hides this listing until an agent approves it again.</p><?php endif; ?>
          <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
            <input type="hidden" name="csrf_token" value="<?= esc($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="action" value="replace_images">
            <input type="hidden" name="expected_status" value="<?= esc((string) $row['status']) ?>">
            <label class="form-label" for="images-<?= (int) $row['id'] ?>">New photos</label>
            <input class="form-control mb-3" id="images-<?= (int) $row['id'] ?>" type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple required>
            <button class="btn btn-primary" type="submit">Replace photos</button>
          </form>
        </details>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
</main>
</body>
</html>
