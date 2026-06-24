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

// Check authorization (Admin and Operator roles)
if ($user_role !== 'admin' && $user_role !== 'operator') {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Forbidden']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Return list of gates
    $res = $conn->query("SELECT * FROM gates ORDER BY id ASC");
    $gates = [];
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $gates[] = $row;
        }
    }
    echo json_encode($gates);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'toggle_gate') {
        $gate_id = intval($_POST['gate_id'] ?? 0);
        if ($gate_id <= 0) {
            echo json_encode(['success' => false, 'error' => 'Invalid gate ID']);
            exit;
        }
        
        $g_res = $conn->query("SELECT status FROM gates WHERE id = {$gate_id} LIMIT 1");
        $g = $g_res->fetch_assoc();
        $new_status = ($g['status'] === 'open') ? 'closed' : 'open';
        
        $conn->query("UPDATE gates SET status = '{$new_status}' WHERE id = {$gate_id}");
        echo json_encode(['success' => true, 'status' => $new_status]);
        exit;
    } elseif ($action === 'scan_anpr') {
        $gate_id = intval($_POST['gate_id'] ?? 0);
        $plate = strtoupper(trim($conn->real_escape_string($_POST['plate'] ?? '')));
        
        if ($gate_id <= 0 || empty($plate)) {
            echo json_encode(['success' => false, 'error' => 'Gate and plate are required.']);
            exit;
        }
        
        // Find gate type
        $g_res = $conn->query("SELECT type, name FROM gates WHERE id = {$gate_id} LIMIT 1");
        if (!$g_res || $g_res->num_rows === 0) {
            echo json_encode(['success' => false, 'error' => 'Gate not found']);
            exit;
        }
        $gate = $g_res->fetch_assoc();
        $gate_type = $gate['type'];
        
        if ($gate_type === 'entry') {
            // Find active reservation matching this vehicle plate
            $query = "SELECT r.*, v.plate, u.name as user_name, s.slot_name
                      FROM reservations r
                      JOIN vehicles v ON r.vehicle_id = v.id
                      JOIN users u ON r.user_id = u.id
                      JOIN parking_slots s ON r.slot_id = s.id
                      WHERE v.plate = '{$plate}' AND r.status = 'active' AND r.checked_in_at IS NULL
                      LIMIT 1";
            $res = $conn->query($query);
            
            if ($res && $res->num_rows > 0) {
                $booking = $res->fetch_assoc();
                $booking_id = $booking['id'];
                $now = date('Y-m-d H:i:s');
                
                // Update check-in time
                $conn->query("UPDATE reservations SET checked_in_at = '{$now}' WHERE id = {$booking_id}");
                // Open entry barrier
                $conn->query("UPDATE gates SET status = 'open' WHERE id = {$gate_id}");
                
                // Insert check-in notification
                $conn->query("INSERT INTO notifications (user_id, title, message, type) VALUES ({$booking['user_id']}, 'Checked In', 'Vehicle {$plate} entered the lot at Slot {$booking['slot_name']}.', 'booking')");
                
                echo json_encode([
                    'success' => true,
                    'message' => "Valid booking found for {$booking['user_name']}. Slot: {$booking['slot_name']}. Gate Opened!",
                    'booking' => $booking
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'error' => "No active reservation found for plate: {$plate} (Check-in pending)."
                ]);
            }
            exit;
        } elseif ($gate_type === 'exit') {
            // Find active checked-in reservation matching this vehicle plate
            $query = "SELECT r.*, v.plate, u.name as user_name, s.slot_name, s.id as slot_id, p.status as payment_status
                      FROM reservations r
                      JOIN vehicles v ON r.vehicle_id = v.id
                      JOIN users u ON r.user_id = u.id
                      JOIN parking_slots s ON r.slot_id = s.id
                      LEFT JOIN payments p ON r.id = p.reservation_id
                      WHERE v.plate = '{$plate}' AND r.status = 'active' AND r.checked_in_at IS NULL LIMIT 0"; 
            
            // Wait, we need to match where r.status = 'active' and r.checked_in_at is NOT null and r.checked_out_at IS null
            $query = "SELECT r.*, v.plate, u.name as user_name, s.slot_name, s.id as slot_id, p.status as payment_status
                      FROM reservations r
                      JOIN vehicles v ON r.vehicle_id = v.id
                      JOIN users u ON r.user_id = u.id
                      JOIN parking_slots s ON r.slot_id = s.id
                      LEFT JOIN payments p ON r.id = p.reservation_id
                      WHERE v.plate = '{$plate}' AND r.status = 'active' AND r.checked_in_at IS NOT NULL AND r.checked_out_at IS NULL
                      LIMIT 1";
            $res = $conn->query($query);
            
            if ($res && $res->num_rows > 0) {
                $booking = $res->fetch_assoc();
                $booking_id = $booking['id'];
                $slot_id = $booking['slot_id'];
                
                // Check if payment is paid
                if ($booking['payment_status'] !== 'paid') {
                    echo json_encode([
                        'success' => false,
                        'error' => "Payment is PENDING for vehicle {$plate}. Amount: $" . number_format($booking['cost'], 2) . ". Please make payment to exit.",
                        'booking' => $booking
                    ]);
                    exit;
                }
                
                $now = date('Y-m-d H:i:s');
                
                // Complete reservation, mark slots free, log exit
                $conn->query("UPDATE reservations SET checked_out_at = '{$now}', status = 'completed' WHERE id = {$booking_id}");
                $conn->query("UPDATE parking_slots SET is_occupied = 0 WHERE id = {$slot_id}");
                $conn->query("UPDATE sensors SET last_value = 'free' WHERE slot_id = {$slot_id}");
                
                // Complete EV Session if any
                $conn->query("UPDATE ev_sessions SET status = 'completed', kwh_consumed = 12.50 WHERE reservation_id = {$booking_id}");
                
                // Open exit barrier
                $conn->query("UPDATE gates SET status = 'open' WHERE id = {$gate_id}");
                
                // Exit notification
                $conn->query("INSERT INTO notifications (user_id, title, message, type) VALUES ({$booking['user_id']}, 'Checked Out', 'Vehicle {$plate} exited the lot. Thank you for parking with us!', 'booking')");
                
                echo json_encode([
                    'success' => true,
                    'message' => "Payment verified. Vehicle {$plate} exited. Gate Opened!",
                    'booking' => $booking
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'error' => "No active checked-in reservation found for plate: {$plate}."
                ]);
            }
            exit;
        }
    }
}

http_response_code(400);
echo json_encode(['success' => false, 'error' => 'Invalid action']);
