<?php
require_once __DIR__ . '/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$basePath = rtrim(str_replace(
    '\\',
    '/',
    dirname($_SERVER['SCRIPT_NAME'] ?? '')
), '/');
if ($basePath === '/')
    $basePath = '';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $basePath . '/?login=open');
    exit;
}

$email = strtolower(trim($_POST['email'] ?? ''));
$password = $_POST['password'] ?? '';
$csrf = $_POST['csrf_token'] ?? '';
$oldLoginPayload = [
    'email' => $email,
    'password' => $password,
];

// CSRF check
if (
    empty($csrf) || empty($_SESSION['csrf_token']) ||
    !hash_equals(
        $_SESSION['csrf_token'],
        $csrf
    )
) {
    $_SESSION['old_login'] = $oldLoginPayload;
    header('Location: ' . $basePath . '/?login=csrf');
    exit;
}

if ($email === '' || $password === '') {
    $_SESSION['old_login'] = $oldLoginPayload;
    header('Location: ' . $basePath . '/?login=missing');
    exit;
}

// validate email format
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['old_login'] = $oldLoginPayload;
    header('Location: ' . $basePath . '/?login=invalid');
    exit;
}

// simple rate-limiting per session
$key = 'login_attempts_' . ($email ?: 'anon');
$attempts = $_SESSION[$key]['count'] ?? 0;
$last = $_SESSION[$key]['last'] ?? 0;
$lockoutWindow = 15 * 60; // 15 minutes
$maxAttempts = 5;
if (
    $attempts >= $maxAttempts && (time() - $last) <
    $lockoutWindow
) {
    $_SESSION['old_login'] = $oldLoginPayload;
    header('Location: ' . $basePath .
        '/?login=locked');
    exit;
}

$stmt = $pdo->prepare('SELECT user_id, 
full_name, email, password, role FROM Users WHERE
 email = ? LIMIT 1');
$stmt->execute([$email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    // increment attempts
    $_SESSION[$key] = [
        'count' => ($attempts + 1),
        'last' => time()
    ];
    $_SESSION['old_login'] = $oldLoginPayload;
    header('Location: ' . $basePath .
        '/?login=invalid');
    exit;
}

if (
    !password_verify($password, $user
    ['password'])
) {
    // increment attempts
    $_SESSION[$key] = [
        'count' => ($attempts + 1),
        'last' => time()
    ];
    $_SESSION['old_login'] = $oldLoginPayload;
    header('Location: ' . $basePath .
        '/?login=wrong_password');
    exit;
}

// determine role (if column exists)
$role = isset($user['role']) ? strtolower((string) 
    $user['role']) : 'student';

// login
session_regenerate_id(true);
$_SESSION['user'] = [
    'id' => $user['user_id'],
    'name' =>
        $user['full_name'],
    'email' => $user['email'],
    'role' =>
        $role
];
$_SESSION['flash_success'] = 'Login successful.';

// reset attempts on successful login
if (isset($_SESSION[$key]))
    unset($_SESSION[$key]);

// redirect by role to keep dashboards separated
if ($role === 'admin') {
    $destination = $basePath . '/admin/';
} elseif ($role === 'teacher') {
    $destination = $basePath . '/teacher/';
} else {
    $destination = $basePath . '/index.php';
}

header('Location: ' . $destination);
exit;
