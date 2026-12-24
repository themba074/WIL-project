<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once dirname(__DIR__) . '/includes/database.php';
require_once dirname(__DIR__) . '/includes/property-images.php';

$options = getopt('', ['owner:', 'apply']);
if (empty($options['owner'])) {
    fwrite(STDERR, "Usage: php database/import-legacy.php --owner=ADMIN_USERNAME [--apply]\n");
    exit(1);
}
$db = databaseConnection();
$ownerQuery = $db->prepare("SELECT id FROM users WHERE username = ? AND role = 'admin'");
$ownerQuery->execute([$options['owner']]);
$owner = $ownerQuery->fetchColumn();
if (!$owner) {
    fwrite(STDERR, "The owner must be an existing administrator.\n");
    exit(1);
}
$root = realpath(dirname(__DIR__));
$legacyRoot = dirname($root) . '/legacy-listings';
$assetRoot = realpath($legacyRoot . '/assets/img/properties');
$storedImages = [];

try {
    $listings = [];
    for ($number = 1; $number <= 10; $number++) {
        $html = file_get_contents($legacyRoot . '/property' . $number . '.html');
        $document = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8">' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $xpath = new DOMXPath($document);
        $title = trim($xpath->evaluate('string(//*[contains(concat(" ",normalize-space(@class)," ")," portfolio-description ")]/h2[1])'));
        if ($number === 9) $title = '7850 Torreyson Dr, Los Angeles, CA';
        $paragraphs = [];
        foreach ($xpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," portfolio-description ")]/p') as $paragraph) {
            $text = trim(preg_replace('/\s+/u', ' ', $paragraph->textContent));
            if ($number === 3) $text = str_ireplace('Bel Air mansion', 'mansion', $text);
            if ($text !== '') $paragraphs[] = $text;
        }
        $fields = [];
        foreach ($xpath->query('//li[strong]') as $item) {
            $label = trim($xpath->evaluate('string(strong[1])', $item));
            $fields[$label] = trim(substr(trim($item->textContent), strlen($label)));
        }
        foreach (['Area:', 'Beds:', 'Baths:', 'Garages:'] as $label) {
            if (!empty($fields[$label])) $paragraphs[] = $label . ' ' . $fields[$label];
        }
        $price = str_replace([',', '$', ' '], '', $fields['Price:'] ?? '');
        $location = $number === 3 ? '312 Venice Blvd, Los Angeles, CA' : ($fields['Location:'] ?? '');
        $type = strtolower($fields['Property Type:'] ?? '');
        $listingType = strtolower($fields['Status:'] ?? '');
        if ($title === '' || $location === '' || !is_numeric($price) || (float) $price <= 0
            || !in_array($type, ['house', 'apartment', 'condo', 'land'], true)
            || !in_array($listingType, ['sale', 'rent'], true) || $paragraphs === []) {
            throw new RuntimeException("Listing $number has missing or unsupported fields.");
        }
        $imagePaths = [];
        foreach ($xpath->query('//div[contains(concat(" ",normalize-space(@class)," ")," swiper-slide ")]/img') as $image) {
            $relative = str_replace('\\', '/', $image->getAttribute('src'));
            $path = realpath($legacyRoot . '/' . $relative);
            if (!$path || !str_starts_with($path, $assetRoot . DIRECTORY_SEPARATOR) || !is_file($path)) {
                throw new RuntimeException("Listing $number has an unavailable image.");
            }
            $imagePaths[$path] = $path;
        }
        if ($imagePaths === []) throw new RuntimeException("Listing $number has no images.");
        $listings[] = compact('number', 'title', 'location', 'price', 'type', 'listingType', 'paragraphs', 'imagePaths');
    }
    foreach ($listings as $listing) {
        printf("%d: %s | %s | %s | %d images\n", $listing['number'], $listing['title'], $listing['location'], $listing['price'], count($listing['imagePaths']));
    }
    if (!isset($options['apply'])) {
        echo "Preview only. Run again with --apply to import published listings.\n";
        exit;
    }
    $directory = propertyImageDirectory();
    if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) throw new RuntimeException('Cannot create upload directory.');
    $db->beginTransaction();
    $exists = $db->query('SELECT COUNT(*) FROM properties WHERE legacy_number IS NOT NULL')->fetchColumn();
    if ((int) $exists !== 0) throw new RuntimeException('Legacy records already exist. Import stopped to prevent duplicates.');
    $insert = $db->prepare("INSERT INTO properties (title,location,price,listing_type,description,type,status,submitted_by,legacy_number) VALUES (?,?,?,?,?,?,'published',?,?)");
    $imageInsert = $db->prepare('INSERT INTO property_images (property_id,storage_name,mime_type,file_size,position) VALUES (?,?,?,?,?)');
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    foreach ($listings as $listing) {
        $insert->execute([$listing['title'], $listing['location'], $listing['price'], $listing['listingType'], implode("\n\n", $listing['paragraphs']), $listing['type'], $owner, $listing['number']]);
        $propertyId = (int) $db->lastInsertId();
        foreach (array_values($listing['imagePaths']) as $position => $source) {
            $mime = $finfo->file($source);
            if (!isset($types[$mime]) || @getimagesize($source) === false) throw new RuntimeException('An image is invalid.');
            $name = bin2hex(random_bytes(18)) . '.' . $types[$mime];
            if (!copy($source, $directory . DIRECTORY_SEPARATOR . $name)) throw new RuntimeException('Cannot copy image.');
            $storedImages[] = ['storage_name' => $name];
            $imageInsert->execute([$propertyId, $name, $mime, filesize($source), $position]);
        }
    }
    $db->commit();
    echo "Imported 10 published listings.\n";
} catch (Throwable $exception) {
    if ($db->inTransaction()) $db->rollBack();
    deleteStoredPropertyImages($storedImages);
    fwrite(STDERR, 'Import failed: ' . $exception->getMessage() . "\n");
    exit(1);
}
