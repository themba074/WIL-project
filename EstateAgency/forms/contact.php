<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
require_once dirname(__DIR__) . '/includes/session.php';
startRealHomeSession();

function respond(int $statusCode, array $payload): void
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    respond(405, ['status' => 'error', 'message' => 'Invalid request method.']);
}

if (!isValidCsrfToken($_POST['csrf_token'] ?? null)) {
    respond(403, ['status' => 'error', 'message' => 'Your form session expired. Reload the page and try again.']);
}

$name = trim((string) ($_POST['name'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));
$subject = trim((string) ($_POST['subject'] ?? ''));
$message = trim((string) ($_POST['message'] ?? ''));

if ($name === '' || strlen($name) > 120
    || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254
    || $subject === '' || strlen($subject) > 200
    || $message === '' || strlen($message) > 10000) {
    respond(422, ['status' => 'error', 'message' => 'Please check the form fields and try again.']);
}

try {
    require_once dirname(__DIR__) . '/includes/database.php';
    $statement = databaseConnection()->prepare(
        "INSERT INTO contact_messages (name,email,subject,message,property_id)
         SELECT :name,:email,:subject,:message,p.id FROM (SELECT 1) base
         LEFT JOIN properties p ON p.id=:property AND p.status='published'
         WHERE :general=1 OR p.id IS NOT NULL"
    );
    $statement->execute([
        'name' => $name,
        'email' => $email,
        'property' => (int)($_POST['property_id'] ?? 0),
        'general' => isset($_POST['property_id']) ? 0 : 1,
        'subject' => $subject,
        'message' => $message,
    ]);
    if (!$statement->rowCount()) respond(422, ['status'=>'error','message'=>'This listing is unavailable.']);
    respond(200, ['status' => 'success', 'message' => 'Your message has been received.']);
} catch (PDOException $exception) {
    error_log('RealHome contact submission failed: ' . $exception->getMessage());
    respond(500, ['status' => 'error', 'message' => 'We could not save your message right now. Please try again later.']);
}
