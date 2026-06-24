<?php
require_once __DIR__ . '/../inc/db.php';
session_start();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $lot_id = isset($_GET['lot_id']) ? intval($_GET['lot_id']) : 1;
    
    // Fetch slots with joined lot names and sensor statuses
    $query = "SELECT ps.*, pl.name as lot_name, s.type as sensor_type, s.status as sensor_status, s.battery_level, s.last_value as sensor_reading
              FROM parking_slots ps 
              JOIN parking_lots pl ON ps.lot_id = pl.id 
              LEFT JOIN sensors s ON ps.id = s.slot_id
              WHERE ps.lot_id = {$lot_id}
              ORDER BY ps.floor_name ASC, ps.slot_name ASC";
              
    $res = $conn->query($query);
    $rows = [];
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            $rows[] = $r;
        }
    }
    echo json_encode($rows);
    exit;
}

// Admin slot management
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check role authorization (admin only)
    if (empty($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Unauthorized']);
        exit;
    }
    
    // Resolve role check
    $user_id = intval($_SESSION['user_id']);
    $u_res = $conn->query("SELECT role FROM users WHERE id = {$user_id} LIMIT 1");
    $u = $u_res->fetch_assoc();
    if (!$u || $u['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Forbidden']);
        exit;
    }

    $action = $_POST['action'] ?? 'create';

    if ($action === 'create') {
        $lot_id = intval($_POST['lot_id'] ?? 1);
        $slot_name = $conn->real_escape_string($_POST['slot_name'] ?? '');
        $floor_name = $conn->real_escape_string($_POST['floor_name'] ?? 'Ground Floor');
        $type = $conn->real_escape_string($_POST['type'] ?? 'car');
        $hourly_rate = floatval($_POST['hourly_rate'] ?? 10.00);

        if (empty($slot_name)) {
            echo json_encode(['success' => false, 'error' => 'Slot name is required.']);
            exit;
        }

        // Insert new slot
        $stmt = $conn->prepare("INSERT INTO parking_slots (lot_id, slot_name, floor_name, type, hourly_rate) VALUES (?,?,?,?,?)");
        $stmt->bind_param('isssd', $lot_id, $slot_name, $floor_name, $type, $hourly_rate);
        if ($stmt->execute()) {
            $new_slot_id = $conn->insert_id;
            
            // Automatically insert a corresponding simulated sensor
            $sensor_type = ($type === 'ev') ? 'camera' : 'ultrasonic';
            $conn->query("INSERT INTO sensors (slot_id, type, status, battery_level, last_value) VALUES ({$new_slot_id}, '{$sensor_type}', 'active', 100, 'free')");
            
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => $stmt->error]);
        }
        exit;
    } elseif ($action === 'delete') {
        $slot_id = intval($_POST['slot_id'] ?? 0);
        if ($slot_id > 0) {
            $stmt = $conn->prepare("DELETE FROM parking_slots WHERE id = ?");
            $stmt->bind_param('i', $slot_id);
            if ($stmt->execute()) {
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false, 'error' => $stmt->error]);
            }
        } else {
            echo json_encode(['success' => false, 'error' => 'Invalid slot ID']);
        }
        exit;
    }
}

http_response_code(405);
echo json_encode(['success'=>false,'error'=>'Method not allowed']);

