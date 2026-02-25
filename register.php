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
    header('Location: ' . $basePath .
        '/?register=open');
    exit;
}

$name = trim($_POST['name'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$email = strtolower(trim($_POST['email'] ?? ''));
$password = $_POST['password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';
$csrf = $_POST['csrf_token'] ?? '';
$oldRegisterPayload = [
    'name' => $name,
    'phone' => $phone,
    'email' => $email,
    'password' => $password,
    'confirm_password' => $confirmPassword,
];

// CSRF check
if (
    empty($csrf) || empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $csrf)
) {
    $_SESSION['old_register'] = $oldRegisterPayload;
    header('Location: ' . $basePath .
        '/?register=csrf');
    exit;
}

// basic validation
$name = strip_tags($name);
$phone = strip_tags($phone);
if (
    $name === '' || $phone === '' || $email === '' ||
    $password === '' || $confirmPassword === ''
) {
    $_SESSION['old_register'] = $oldRegisterPayload;
    header('Location: ' . $basePath .
        '/?register=missing');
    exit;
}

if (mb_strlen($name) < 2 || mb_strlen($name) > 255) {
    $_SESSION['old_register'] = $oldRegisterPayload;
    header('Location: ' . $basePath .
        '/?register=invalid_name');
    exit;
}

if (!preg_match('/^[0-9+\\-()\\s]{7,20}$/', $phone)) {
    $_SESSION['old_register'] = $oldRegisterPayload;
    header('Location: ' . $basePath .
        '/?register=invalid_phone');
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['old_register'] = $oldRegisterPayload;
    header('Location: ' . $basePath .
        '/?register=invalid_email');
    exit;
}

if (
    strlen($password) < 8
    || !preg_match('/[A-Z]/', $password)
    || !preg_match('/[a-z]/', $password)
    || !preg_match(
        '/[^A-Za-z0-9]/',
        $password
    )
) {
    $_SESSION['old_register'] = $oldRegisterPayload;
    header('Location: ' . $basePath .
        '/?register=weak_password');
    exit;
}
if ($password !== $confirmPassword) {
    $_SESSION['old_register'] = $oldRegisterPayload;
    header('Location: ' . $basePath .
        '/?register=password_mismatch');
    exit;
}

$stmt = $pdo->prepare('SELECT user_id FROM Users 
WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
if ($stmt->fetch()) {
    $_SESSION['old_register'] = $oldRegisterPayload;
    header('Location: ' . $basePath .
        '/?register=exists');
    exit;
}

$hash = password_hash(
    $password,
    PASSWORD_DEFAULT
);
$role = 'student';
try {
    $stmt = $pdo->prepare('INSERT INTO Users 
    (full_name, phone, email, password, role) VALUES
     (?, ?, ?, ?, ?)');
    $stmt->execute([
        $name,
        $phone,
        $email,
        $hash,
        $role
    ]);
    $id = $pdo->lastInsertId();
} catch (PDOException $e) {
    error_log('Registration insert failed: ' .
        $e->getMessage());
    $_SESSION['old_register'] = $oldRegisterPayload;
    header('Location: ' . $basePath .
        '/?register=error');
    exit;
}

// clear persisted form values
if (isset($_SESSION['old_register']))
    unset($_SESSION['old_register']);

// redirect to login modal with success message
header('Location: ' . $basePath .
    '/?login=open&register=success');
exit;
