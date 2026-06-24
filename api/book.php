<?php
require_once __DIR__ . '/../inc/db.php';
session_start();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Return booking history for current user
    if (empty($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Not logged in']);
        exit;
    }
    
    $user_id = intval($_SESSION['user_id']);
    
    // Check if query is for a single booking or active booking
    if (isset($_GET['active'])) {
        $res = $conn->query("SELECT r.*, s.slot_name, s.floor_name, s.type as slot_type, pl.name as lot_name 
                             FROM reservations r 
                             JOIN parking_slots s ON r.slot_id = s.id 
                             JOIN parking_lots pl ON s.lot_id = pl.id
                             WHERE r.user_id = {$user_id} AND r.status = 'active'
                             ORDER BY r.id DESC LIMIT 1");
        $booking = $res ? $res->fetch_assoc() : null;
        
        // If EV slot, also fetch EV session info
        if ($booking && $booking['slot_type'] === 'ev') {
            $ev_res = $conn->query("SELECT * FROM ev_sessions WHERE reservation_id = {$booking['id']} LIMIT 1");
            if ($ev_res) {
                $booking['ev_session'] = $ev_res->fetch_assoc();
            }
        }
        
        echo json_encode(['success' => true, 'booking' => $booking]);
        exit;
    }
    
    $res = $conn->query("SELECT r.*, s.slot_name, s.type as slot_type, pl.name as lot_name, p.status as payment_status, p.method as payment_method 
                         FROM reservations r 
                         JOIN parking_slots s ON r.slot_id = s.id 
                         JOIN parking_lots pl ON s.lot_id = pl.id
                         LEFT JOIN payments p ON r.id = p.reservation_id
                         WHERE r.user_id = {$user_id} 
                         ORDER BY r.id DESC");
                         
    $bookings = [];
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $bookings[] = $row;
        }
    }
    echo json_encode($bookings);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'POST only']);
    exit;
}

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

$user_id = intval($_SESSION['user_id']);
$action = $_POST['action'] ?? 'book';

if ($action === 'book') {
    $slot_id = intval($_POST['slot_id']);
    $duration_hours = intval($_POST['duration_hours'] ?? 2);
    $vehicle_plate = strtoupper(trim($conn->real_escape_string($_POST['plate'] ?? '')));
    $vehicle_id = isset($_POST['vehicle_id']) ? intval($_POST['vehicle_id']) : null;
    
    if ($duration_hours < 1 || $duration_hours > 24) {
        echo json_encode(['success' => false, 'error' => 'Invalid duration (1-24 hours)']);
        exit;
    }

    // Check slot availability
    $r = $conn->query("SELECT * FROM parking_slots WHERE id = {$slot_id} LIMIT 1");
    if (!$r || $r->num_rows === 0) {
        echo json_encode(['success' => false, 'error' => 'Slot not found']);
        exit;
    }
    $slot = $r->fetch_assoc();
    if ($slot['is_occupied']) {
        echo json_encode(['success' => false, 'error' => 'Slot is already occupied']);
        exit;
    }

    // Handle vehicle registration/selection
    if (empty($vehicle_id) && !empty($vehicle_plate)) {
        // Find or create vehicle
        $v_check = $conn->query("SELECT id FROM vehicles WHERE plate = '{$vehicle_plate}' AND user_id = {$user_id} LIMIT 1");
        if ($v_check && $v_check->num_rows > 0) {
            $v_row = $v_check->fetch_assoc();
            $vehicle_id = $v_row['id'];
        } else {
            $v_type = ($slot['type'] === 'bike') ? 'bike' : 'car';
            $stmt = $conn->prepare("INSERT INTO vehicles (user_id, plate, type) VALUES (?, ?, ?)");
            $stmt->bind_param('iss', $user_id, $vehicle_plate, $v_type);
            $stmt->execute();
            $vehicle_id = $conn->insert_id;
        }
    }

    // Calculate dates
    $start_dt = new DateTime();
    $end_dt = clone $start_dt;
    $end_dt->modify("+{$duration_hours} hours");
    
    $start_str = $start_dt->format('Y-m-d H:i:s');
    $end_str = $end_dt->format('Y-m-d H:i:s');

    // DYNAMIC PRICING ENGINE
    $hourly_rate = floatval($slot['hourly_rate']);
    $base_cost = $hourly_rate * $duration_hours;
    
    // Peak Surges (8am-11am and 5pm-8pm represent rush hours: +30% surge)
    $start_hour = intval($start_dt->format('H'));
    $is_peak = ($start_hour >= 8 && $start_hour <= 11) || ($start_hour >= 17 && $start_hour <= 20);
    $surge_multiplier = $is_peak ? 1.30 : 1.00;
    
    $surge_cost = $base_cost * $surge_multiplier;
    
    // EV Charging option
    $charging_cost = 0.00;
    $request_charging = isset($_POST['request_charging']) && $_POST['request_charging'] == 1 && $slot['type'] === 'ev';
    if ($request_charging) {
        $charging_cost = 5.00 * $duration_hours; // $5 flat rate per hour for power consumption
    }
    
    $subtotal = $surge_cost + $charging_cost;
    
    // Membership discounts (20% off total for active members)
    $discount = 0.00;
    $m_check = $conn->query("SELECT id FROM memberships WHERE user_id = {$user_id} AND status = 'active' AND end_date >= CURDATE() LIMIT 1");
    if ($m_check && $m_check->num_rows > 0) {
        $discount = $subtotal * 0.20;
    }
    
    $final_cost = max(0.00, $subtotal - $discount);

    // Create reservation
    $stmt = $conn->prepare("INSERT INTO reservations (user_id, slot_id, vehicle_id, start_time, end_time, cost, status) VALUES (?,?,?,?,?,?,'active')");
    $stmt->bind_param('iiissd', $user_id, $slot_id, $vehicle_id, $start_str, $end_str, $final_cost);
    
    if ($stmt->execute()) {
        $reservation_id = $conn->insert_id;
        
        // Update parking slot to show occupied (simulating reservation reserve)
        $conn->query("UPDATE parking_slots SET is_occupied = 1 WHERE id = {$slot_id}");
        
        // Update sensor values to match occupied state
        $conn->query("UPDATE sensors SET last_value = 'occupied' WHERE slot_id = {$slot_id}");
        
        // Create payment entry as pending
        $p_stmt = $conn->prepare("INSERT INTO payments (reservation_id, amount, status) VALUES (?, ?, 'pending')");
        $p_stmt->bind_param('id', $reservation_id, $final_cost);
        $p_stmt->execute();
        
        // If EV charging was requested, create EV charging session
        if ($request_charging) {
            $ev_stmt = $conn->prepare("INSERT INTO ev_sessions (slot_id, reservation_id, kwh_consumed, cost, status) VALUES (?, ?, 0.00, ?, 'charging')");
            $ev_stmt->bind_param('iid', $slot_id, $reservation_id, $charging_cost);
            $ev_stmt->execute();
        }
        
        // Push notification
        $notify_msg = "Your reservation for Slot " . $slot['slot_name'] . " is confirmed! Estimated Cost: $" . number_format($final_cost, 2);
        $n_stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, 'Booking Confirmed', ?, 'booking')");
        $n_stmt->bind_param('is', $user_id, $notify_msg);
        $n_stmt->execute();
        
        echo json_encode([
            'success' => true,
            'reservation_id' => $reservation_id,
            'cost' => $final_cost,
            'is_peak' => $is_peak,
            'discount' => $discount,
            'charging_applied' => $request_charging
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => $stmt->error]);
    }
    exit;
} elseif ($action === 'cancel') {
    $reservation_id = intval($_POST['reservation_id']);
    
    // Verify booking details
    $r_check = $conn->query("SELECT * FROM reservations WHERE id = {$reservation_id} AND user_id = {$user_id} AND status = 'active' LIMIT 1");
    if (!$r_check || $r_check->num_rows === 0) {
        echo json_encode(['success' => false, 'error' => 'Active booking not found or already cancelled/completed.']);
        exit;
    }
    $res_row = $r_check->fetch_assoc();
    $slot_id = $res_row['slot_id'];
    
    // Set status to cancelled
    $conn->query("UPDATE reservations SET status = 'cancelled' WHERE id = {$reservation_id}");
    $conn->query("UPDATE parking_slots SET is_occupied = 0 WHERE id = {$slot_id}");
    $conn->query("UPDATE sensors SET last_value = 'free' WHERE slot_id = {$slot_id}");
    
    // Cancel any EV sessions
    $conn->query("UPDATE ev_sessions SET status = 'completed' WHERE reservation_id = {$reservation_id}");
    
    // Refund payment details if paid
    $conn->query("UPDATE payments SET status = 'refunded' WHERE reservation_id = {$reservation_id} AND status = 'paid'");
    
    // Notification log
    $n_stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, 'Booking Cancelled', 'Your reservation was cancelled successfully.', 'alert')");
    $n_stmt->bind_param('is', $user_id);
    $n_stmt->execute();
    
    echo json_encode(['success' => true]);
    exit;
}

http_response_code(400);
echo json_encode(['success'=>false,'error'=>'Invalid action']);
