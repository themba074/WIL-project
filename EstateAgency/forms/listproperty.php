<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/database.php';
require_once dirname(__DIR__) . '/includes/session.php';
require_once dirname(__DIR__) . '/includes/property-images.php';
startRealHomeSession();

function redirectToListing(string $status): void
{
    header('Location: ../listproperty.html?submission=' . rawurlencode($status));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Method not allowed.');
}

if (empty($_SESSION['user']['id'])) {
    header('Location: ../register_login.html?auth=required');
    exit;
}

if (!isValidCsrfToken($_POST['csrf_token'] ?? null)) {
    redirectToListing('invalid');
}

$title = trim((string) ($_POST['title'] ?? ''));
$location = trim((string) ($_POST['location'] ?? ''));
$description = trim((string) ($_POST['description'] ?? ''));
$type = (string) ($_POST['type'] ?? '');
$listingType = (string) ($_POST['listing_type'] ?? '');
$price = filter_var($_POST['price'] ?? null, FILTER_VALIDATE_FLOAT);
$allowedTypes = ['house', 'apartment', 'condo', 'land'];

if ($title === '' || strlen($title) > 180
    || $location === '' || strlen($location) > 255
    || $description === '' || strlen($description) > 10000
    || !in_array($type, $allowedTypes, true)
    || !in_array($listingType, ['sale', 'rent'], true)
    || $price === false || $price <= 0 || $price > 9999999999.99) {
    redirectToListing('invalid');
}

try {
    $storedImages = storePropertyImages($_FILES['images'] ?? null);
    $connection = databaseConnection();
    $connection->beginTransaction();
    $statement = $connection->prepare(
        'INSERT INTO properties (title, location, price, listing_type, description, type, status, submitted_by)
         VALUES (:title, :location, :price, :listing_type, :description, :type, :status, :submitted_by)'
    );
    $statement->execute([
        'title' => $title,
        'location' => $location,
        'price' => number_format((float) $price, 2, '.', ''),
        'listing_type' => $listingType,
        'description' => $description,
        'type' => $type,
        'status' => 'pending',
        'submitted_by' => (int) $_SESSION['user']['id'],
    ]);
    $propertyId = (int) $connection->lastInsertId();
    if ($storedImages !== []) {
        $imageStatement = $connection->prepare(
            'INSERT INTO property_images (property_id, storage_name, mime_type, file_size, position)
             VALUES (:property_id, :storage_name, :mime_type, :file_size, :position)'
        );
        foreach ($storedImages as $image) {
            $imageStatement->execute([
                'property_id' => $propertyId,
                'storage_name' => $image['storage_name'],
                'mime_type' => $image['mime_type'],
                'file_size' => $image['file_size'],
                'position' => $image['position'],
            ]);
        }
    }
    $connection->commit();
    redirectToListing('received');
} catch (PropertyImageUploadException $exception) {
    redirectToListing($exception->status);
} catch (Throwable $exception) {
    if (isset($connection) && $connection->inTransaction()) {
        $connection->rollBack();
    }
    if (isset($storedImages)) {
        deleteStoredPropertyImages($storedImages);
    }
    error_log('RealHome property submission failed: ' . $exception->getMessage());
    redirectToListing('unavailable');
}
