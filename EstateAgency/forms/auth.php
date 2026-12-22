<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/database.php';
require_once dirname(__DIR__) . '/includes/session.php';
startRealHomeSession();

function redirectToLogin(string $status): void
{
    header('Location: ../register_login.html?auth=' . rawurlencode($status));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Method not allowed.');
}

if (!isValidCsrfToken($_POST['csrf_token'] ?? null)) {
    redirectToLogin('expired');
}

$action = $_POST['action'] ?? '';
$username = trim((string) ($_POST['username'] ?? ''));
$password = (string) ($_POST['password'] ?? '');

if (!in_array($action, ['login', 'register'], true)) {
    redirectToLogin('invalid');
}

if ($action === 'register') {
    $email = trim((string) ($_POST['email'] ?? ''));
    if (!preg_match('/^[\p{L}\p{N}_.-]{3,80}$/u', $username)
        || !filter_var($email, FILTER_VALIDATE_EMAIL)
        || strlen($email) > 254
        || strlen($password) < 10
        || strlen($password) > 4096) {
        redirectToLogin('invalid');
    }

    try {
        $pdo = databaseConnection();
        $statement = $pdo->prepare(
            'INSERT INTO users (username, email, password_hash, role) VALUES (:username, :email, :password_hash, :role)'
        );
        $statement->execute([
            'username' => $username,
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role' => 'buyer_seller',
        ]);
        redirectToLogin('registered');
    } catch (PDOException $exception) {
        if ($exception->getCode() === '23000') {
            redirectToLogin('exists');
        }
        error_log('RealHome registration failed: ' . $exception->getMessage());
        redirectToLogin('unavailable');
    }
}

if ($username === '' || $password === '') {
    redirectToLogin('invalid');
}

try {
    $statement = databaseConnection()->prepare(
        'SELECT id, username, email, password_hash, role FROM users WHERE username = :username LIMIT 1'
    );
    $statement->execute(['username' => $username]);
    $user = $statement->fetch();
} catch (PDOException $exception) {
    error_log('RealHome login failed: ' . $exception->getMessage());
    redirectToLogin('unavailable');
}

if (!$user || !password_verify($password, $user['password_hash'])) {
    redirectToLogin('invalid');
}

session_regenerate_id(true);
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
$_SESSION['user'] = [
    'id' => (int) $user['id'],
    'username' => $user['username'],
    'email' => $user['email'],
    'role' => $user['role'],
];

try {
    $pdo = databaseConnection();
    $pdo->beginTransaction();
    $legacyFavorites = json_decode((string) ($_POST['favorites'] ?? '[]'), true);
    if (is_array($legacyFavorites)) {
        $ids = array_unique(array_filter(array_map(static function ($favorite): ?int {
            if (!is_array($favorite)) return null;
            $link = (string) ($favorite['link'] ?? '');
            if (preg_match('/property\.php\?id=(\d+)/', $link, $match)) return (int) $match[1];
            if (preg_match('/property(\d+)\.html/', $link, $match)) return (int) $match[1];
            return null;
        }, $legacyFavorites)));
        if ($ids !== []) {
            $marks = implode(',', array_fill(0, count($ids), '?'));
            $valid = $pdo->prepare("SELECT id FROM properties WHERE id IN ($marks)");
            $valid->execute(array_values($ids));
            $insert = $pdo->prepare('INSERT IGNORE INTO user_favorites (user_id, property_id) VALUES (?, ?)');
            foreach ($valid->fetchAll(PDO::FETCH_COLUMN) as $id) $insert->execute([(int) $user['id'], $id]);
        }
    }
    $pdo->commit();
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log('RealHome legacy favorites merge failed: ' . $exception->getMessage());
}

header('Location: ../index.html?login=success');
exit;
