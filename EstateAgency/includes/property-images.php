<?php
declare(strict_types=1);

const MAX_PROPERTY_IMAGES = 5;
const MAX_PROPERTY_IMAGE_BYTES = 5 * 1024 * 1024;

final class PropertyImageUploadException extends RuntimeException
{
    public string $status;

    public function __construct(string $status)
    {
        parent::__construct($status);
        $this->status = $status;
    }
}

function propertyImageDirectory(): string
{
    $configuredPath = getenv('REALHOME_UPLOAD_DIR');
    if ($configuredPath !== false && trim($configuredPath) !== '') {
        return rtrim($configuredPath, '/\\');
    }

    return dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'private_uploads';
}

/**
 * Validate every uploaded image before moving any file. Returns metadata for
 * safely named files that are ready to be inserted into property_images.
 *
 * @return array<int, array{storage_name: string, mime_type: string, file_size: int, position: int}>
 */
function storePropertyImages(?array $files): array
{
    if ($files === null || !isset($files['name']) || !is_array($files['name'])) {
        return [];
    }

    if (count($files['name']) > MAX_PROPERTY_IMAGES) {
        throw new PropertyImageUploadException('image-count');
    }

    $allowedTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
    $validated = [];

    foreach ($files['name'] as $index => $_originalName) {
        $error = (int) ($files['error'][$index] ?? UPLOAD_ERR_NO_FILE);
        if ($error === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            throw new PropertyImageUploadException('image-size');
        }
        if ($error !== UPLOAD_ERR_OK) {
            throw new PropertyImageUploadException('image-invalid');
        }

        $temporaryPath = (string) ($files['tmp_name'][$index] ?? '');
        $reportedSize = (int) ($files['size'][$index] ?? 0);
        if ($temporaryPath === '' || !is_uploaded_file($temporaryPath) || $reportedSize < 1) {
            throw new PropertyImageUploadException('image-invalid');
        }
        if ($reportedSize > MAX_PROPERTY_IMAGE_BYTES) {
            throw new PropertyImageUploadException('image-size');
        }

        $mimeType = $fileInfo->file($temporaryPath);
        $imageDetails = @getimagesize($temporaryPath);
        if (!is_string($mimeType) || !isset($allowedTypes[$mimeType])
            || $imageDetails === false
            || ($imageDetails['mime'] ?? '') !== $mimeType
            || $imageDetails[0] > 10000 || $imageDetails[1] > 10000
            || ($imageDetails[0] * $imageDetails[1]) > 40000000) {
            throw new PropertyImageUploadException('image-invalid');
        }

        $storageName = bin2hex(random_bytes(18)) . '.' . $allowedTypes[$mimeType];
        $validated[] = [
            'temporary_path' => $temporaryPath,
            'storage_name' => $storageName,
            'mime_type' => $mimeType,
            'file_size' => $reportedSize,
            'position' => count($validated),
        ];
    }

    if ($validated === []) {
        return [];
    }

    $directory = propertyImageDirectory();
    if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
        throw new RuntimeException('Unable to create the property image directory.');
    }

    $stored = [];
    try {
        foreach ($validated as $image) {
            $destination = $directory . DIRECTORY_SEPARATOR . $image['storage_name'];
            if (!move_uploaded_file($image['temporary_path'], $destination)) {
                throw new RuntimeException('Unable to store a property image.');
            }
            $stored[] = [
                'storage_name' => $image['storage_name'],
                'mime_type' => $image['mime_type'],
                'file_size' => $image['file_size'],
                'position' => $image['position'],
            ];
        }
    } catch (Throwable $exception) {
        deleteStoredPropertyImages($stored);
        throw $exception;
    }

    return $stored;
}

/** @param array<int, array{storage_name: string}> $images */
function deleteStoredPropertyImages(array $images): bool
{
    $directory = propertyImageDirectory();
    $success = true;
    foreach ($images as $image) {
        $path = $directory . DIRECTORY_SEPARATOR . basename($image['storage_name']);
        if (is_file($path) && !@unlink($path)) {
            error_log('RealHome could not remove property image: ' . basename($image['storage_name']));
            $success = false;
        }
    }
    return $success;
}
