<?php
// admin/archive_user.php - mark a user as archived in users/data/users.json
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json');

if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$email = $_POST['email'] ?? '';
if (!$email) {
    echo json_encode(['success' => false, 'error' => 'Missing email']);
    exit;
}

$usersFile = __DIR__ . '/../users/data/users.json';
if (!file_exists($usersFile)) {
    echo json_encode(['success' => false, 'error' => 'Users file not found']);
    exit;
}

$raw = file_get_contents($usersFile);
$users = json_decode($raw, true) ?: [];

if (!isset($users[$email])) {
    echo json_encode(['success' => false, 'error' => 'User not found']);
    exit;
}

$users[$email]['archived'] = true;

$tmp = $usersFile . '.tmp';
if (file_put_contents($tmp, json_encode($users, JSON_PRETTY_PRINT)) === false) {
    echo json_encode(['success' => false, 'error' => 'Failed to write file']);
    exit;
}

if (!rename($tmp, $usersFile)) {
    echo json_encode(['success' => false, 'error' => 'Failed to update users file']);
    exit;
}

echo json_encode(['success' => true]);
