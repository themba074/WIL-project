<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/database.php';

function escapePropertyHtml(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$propertyId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$property = false;
$propertyImages = [];
if ($propertyId !== false && $propertyId !== null) {
    try {
        $statement = databaseConnection()->prepare(
            "SELECT title, location, price, listing_type, type, description
             FROM properties
             WHERE id = :id AND status = 'published'
             LIMIT 1"
        );
        $statement->execute(['id' => $propertyId]);
        $property = $statement->fetch();
        if ($property) {
            $imageStatement = databaseConnection()->prepare(
                'SELECT id FROM property_images WHERE property_id = :id ORDER BY position, id'
            );
            $imageStatement->execute(['id' => $propertyId]);
            $propertyImages = $imageStatement->fetchAll(PDO::FETCH_COLUMN);
        }
    } catch (PDOException $exception) {
        error_log('RealHome property detail query failed: ' . $exception->getMessage());
        http_response_code(500);
    }
}

if (!$property) {
    if (http_response_code() !== 500) {
        http_response_code(404);
    }
    $pageTitle = http_response_code() === 500 ? 'Listing unavailable' : 'Listing not found';
} else {
    $pageTitle = (string) $property['title'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= escapePropertyHtml($pageTitle) ?> - RealHome</title>
  <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="assets/css/main.css" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/refresh.css?v=4">
</head>
<body>
  <header class="header d-flex align-items-center">
    <div class="container d-flex align-items-center justify-content-between">
      <a class="logo" href="index.html"><img src="assets/img/2024-10-27.png" alt=""><h1 class="sitename">Real<span>Home</span></h1></a>
      <nav><a href="properties.html">Properties</a> <a href="contact.html">Contact</a></nav>
    </div>
  </header>
  <main class="container py-5">
    <?php if ($property): ?>
      <nav aria-label="breadcrumb" class="mb-4"><a href="properties.html">Properties</a> / <?= escapePropertyHtml((string) $property['title']) ?></nav>
      <div class="row gy-4">
        <div class="col-lg-7">
            <?php if ($propertyImages !== []): ?>
              <div class="d-flex flex-wrap gap-2">
                <?php foreach ($propertyImages as $imageId): ?>
                  <img src="property-image.php?id=<?= (int) $imageId ?>" alt="Photo for <?= escapePropertyHtml((string) $property['title']) ?>" class="img-fluid rounded" style="max-height:360px;object-fit:cover">
                <?php endforeach; ?>
              </div>
            <?php else: ?>
              <div class="property-placeholder rounded d-flex align-items-center justify-content-center" style="min-height:320px;background:#eef3f5" aria-hidden="true">
                <i class="bi bi-house-door" style="font-size:5rem;color:#32aac5"></i>
              </div>
            <?php endif; ?>
        </div>
        <div class="col-lg-5">
          <h1><?= escapePropertyHtml((string) $property['title']) ?></h1>
          <p class="text-muted"><?= escapePropertyHtml((string) $property['location']) ?></p>
          <p class="h3">$<?= escapePropertyHtml(number_format((float) $property['price'], 2)) ?></p>
          <p><strong><?= escapePropertyHtml(ucfirst((string) $property['listing_type'])) ?></strong> · <?= escapePropertyHtml(ucfirst((string) $property['type'])) ?></p>
          <h2 class="h5 mt-4">Description</h2>
          <p><?= nl2br(escapePropertyHtml((string) $property['description'])) ?></p>
          <a class="btn btn-primary" href="contact.html?property_id=<?= (int)$propertyId ?>">Enquire about this listing</a>
        </div>
      </div>
    <?php else: ?>
      <div class="alert alert-warning" role="status">
        <h1 class="h3"><?= escapePropertyHtml($pageTitle) ?></h1>
        <p>This listing is unavailable or has not been published.</p>
        <a href="properties.html">Return to properties</a>
      </div>
    <?php endif; ?>
  </main>
</body>
</html>
