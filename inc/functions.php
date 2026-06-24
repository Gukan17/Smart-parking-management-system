<?php
session_start();
require_once __DIR__ . '/db.php';

function current_user() {
    if (!empty($_SESSION['user_id'])) {
        global $conn;
        $id = intval($_SESSION['user_id']);
        $res = $conn->query("SELECT id,name,email,role FROM users WHERE id={$id}");
        return $res ? $res->fetch_assoc() : null;
    }
    return null;
}

function require_role($role) {
    $u = current_user();
    if (!$u || $u['role'] !== $role) {
        header('Location: /parking/index.php');
        exit;
    }
}

?>
