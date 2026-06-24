<?php
require_once __DIR__ . '/../inc/db.php';
session_start();
header('Content-Type: application/json');

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

$user_role = $_SESSION['role'] ?? '';
$action = $_POST['action'] ?? $_GET['action'] ?? '';

// Check permission: Admin and Operator roles can view/manage IoT devices
if ($user_role !== 'admin' && $user_role !== 'operator') {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Forbidden']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Return all sensors with slot details
    $query = "SELECT s.*, ps.slot_name, ps.type as slot_type, ps.floor_name, ps.is_occupied 
              FROM sensors s
              JOIN parking_slots ps ON s.slot_id = ps.id
              ORDER BY s.id ASC";
    $res = $conn->query($query);
    $sensors = [];
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $sensors[] = $row;
        }
    }
    echo json_encode($sensors);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'simulate_occupancy') {
        $sensor_id = intval($_POST['sensor_id'] ?? 0);
        $value = $conn->real_escape_string($_POST['value'] ?? 'free'); // 'occupied' or 'free'
        
        if ($sensor_id <= 0 || ($value !== 'occupied' && $value !== 'free')) {
            echo json_encode(['success' => false, 'error' => 'Invalid arguments']);
            exit;
        }
        
        // Find slot_id
        $s_res = $conn->query("SELECT slot_id FROM sensors WHERE id = {$sensor_id} LIMIT 1");
        if (!$s_res || $s_res->num_rows === 0) {
            echo json_encode(['success' => false, 'error' => 'Sensor not found']);
            exit;
        }
        $sensor = $s_res->fetch_assoc();
        $slot_id = $sensor['slot_id'];
        
        $is_occupied = ($value === 'occupied') ? 1 : 0;
        
        // Perform update
        $conn->query("UPDATE sensors SET last_value = '{$value}', battery_level = IF(battery_level > 2, battery_level - 1, 100) WHERE id = {$sensor_id}");
        $conn->query("UPDATE parking_slots SET is_occupied = {$is_occupied} WHERE id = {$slot_id}");
        
        echo json_encode(['success' => true]);
        exit;
    } elseif ($action === 'toggle_health') {
        // Toggle sensor hardware status between active/inactive
        $sensor_id = intval($_POST['sensor_id'] ?? 0);
        
        if ($sensor_id <= 0) {
            echo json_encode(['success' => false, 'error' => 'Invalid sensor ID']);
            exit;
        }
        
        $s_res = $conn->query("SELECT status FROM sensors WHERE id = {$sensor_id} LIMIT 1");
        if (!$s_res || $s_res->num_rows === 0) {
            echo json_encode(['success' => false, 'error' => 'Sensor not found']);
            exit;
        }
        $sensor = $s_res->fetch_assoc();
        $new_status = ($sensor['status'] === 'active') ? 'inactive' : 'active';
        
        $conn->query("UPDATE sensors SET status = '{$new_status}' WHERE id = {$sensor_id}");
        
        // Log system notification
        $notify_msg = "IoT Sensor #{$sensor_id} hardware state changed to: {$new_status}";
        $conn->query("INSERT INTO notifications (user_id, title, message, type) VALUES ({$_SESSION['user_id']}, 'IoT Device Alert', '{$notify_msg}', 'security')");
        
        echo json_encode(['success' => true, 'status' => $new_status]);
        exit;
    }
}

http_response_code(400);
echo json_encode(['success' => false, 'error' => 'Invalid action']);
