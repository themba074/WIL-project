<?php
declare(strict_types=1);

require_once __DIR__ . '/database.php';

function startRealHomeSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    loadLocalEnvironment();
    $secureSetting = getenv('REALHOME_SESSION_SECURE');
    if ($secureSetting !== false && !in_array($secureSetting, ['', '0', '1'], true)) {
        error_log('Invalid REALHOME_SESSION_SECURE setting; expected 0 or 1.');
        http_response_code(500);
        exit;
    }
    $secureCookie = $secureSetting === '1' || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

    session_set_cookie_params([
        'httponly' => true,
        'secure' => $secureCookie,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function isValidCsrfToken(mixed $submittedToken): bool
{
    return is_string($submittedToken)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $submittedToken);
}
