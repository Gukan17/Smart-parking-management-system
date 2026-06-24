<?php
require_once __DIR__ . '/../inc/db.php';
session_start();
header('Content-Type: application/json');

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

$user_id = intval($_SESSION['user_id']);
$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Get notifications
    $res = $conn->query("SELECT * FROM notifications WHERE user_id = {$user_id} ORDER BY id DESC LIMIT 15");
    $notifications = [];
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $notifications[] = $row;
        }
    }
    echo json_encode(['success' => true, 'notifications' => $notifications]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'mark_read') {
        $conn->query("UPDATE notifications SET is_read = 1 WHERE user_id = {$user_id}");
        echo json_encode(['success' => true]);
        exit;
    }
}

http_response_code(400);
echo json_encode(['success' => false, 'error' => 'Invalid action']);
