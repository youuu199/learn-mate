<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// determine base path for redirects (supports subfolder deployments)
$basePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
if ($basePath === '/') $basePath = '';
if ($basePath === '\\') $basePath = '';

// Unset all session variables and destroy session
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params['path'], $params['domain'],
        $params['secure'], $params['httponly']
    );
}
session_destroy();

header('Location: ' . $basePath . '/');
exit;
