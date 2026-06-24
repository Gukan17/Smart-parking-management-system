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
    if ($action === 'history') {
        // Fetch all user payments
        $query = "SELECT p.*, r.start_time, r.end_time, s.slot_name, pl.name as lot_name
                  FROM payments p
                  JOIN reservations r ON p.reservation_id = r.id
                  JOIN parking_slots s ON r.slot_id = s.id
                  JOIN parking_lots pl ON s.lot_id = pl.id
                  WHERE r.user_id = {$user_id}
                  ORDER BY p.id DESC";
        $res = $conn->query($query);
        $payments = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $payments[] = $row;
            }
        }
        echo json_encode(['success' => true, 'payments' => $payments]);
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'pay_reservation') {
        $reservation_id = intval($_POST['reservation_id'] ?? 0);
        $method = $conn->real_escape_string($_POST['method'] ?? 'Card');
        
        if ($reservation_id <= 0) {
            echo json_encode(['success' => false, 'error' => 'Invalid reservation ID']);
            exit;
        }

        // Verify reservation belongs to user and is active
        $res_check = $conn->query("SELECT r.*, s.slot_name 
                                  FROM reservations r 
                                  JOIN parking_slots s ON r.slot_id = s.id 
                                  WHERE r.id = {$reservation_id} AND r.user_id = {$user_id} LIMIT 1");
        if (!$res_check || $res_check->num_rows === 0) {
            echo json_encode(['success' => false, 'error' => 'Reservation not found']);
            exit;
        }
        $res_row = $res_check->fetch_assoc();

        // Update payment row
        $conn->query("UPDATE payments SET status = 'paid', method = '{$method}' WHERE reservation_id = {$reservation_id}");
        
        // Notify user
        $msg = "Payment of $" . number_format($res_row['cost'], 2) . " via {$method} for Slot " . $res_row['slot_name'] . " was successful.";
        $n_stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, 'Payment Successful', ?, 'payment')");
        $n_stmt->bind_param('is', $user_id, $msg);
        $n_stmt->execute();
        
        echo json_encode(['success' => true]);
        exit;
    } elseif ($action === 'buy_membership') {
        $plan_type = $conn->real_escape_string($_POST['plan_type'] ?? '');
        
        $plan_rates = [
            'monthly' => 49.00,
            'corporate' => 129.00,
            'vip' => 199.00
        ];
        
        if (!array_key_exists($plan_type, $plan_rates)) {
            echo json_encode(['success' => false, 'error' => 'Invalid plan type']);
            exit;
        }
        
        $price = $plan_rates[$plan_type];
        $start_date = date('Y-m-d');
        $end_date = date('Y-m-d', strtotime('+30 days'));
        
        // Remove existing memberships or replace
        $conn->query("DELETE FROM memberships WHERE user_id = {$user_id}");
        
        // Create new membership
        $stmt = $conn->prepare("INSERT INTO memberships (user_id, plan_type, start_date, end_date, status) VALUES (?, ?, ?, ?, 'active')");
        $stmt->bind_param('isss', $user_id, $plan_type, $start_date, $end_date);
        
        if ($stmt->execute()) {
            // Log notification
            $plan_name = ucfirst($plan_type);
            $msg = "Congratulations! You are now subscribed to the {$plan_name} plan. Discount benefits (20% Off bookings) are active until {$end_date}.";
            $n_stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, 'Membership Activated', ?, 'payment')");
            $n_stmt->bind_param('is', $user_id, $msg);
            $n_stmt->execute();
            
            echo json_encode(['success' => true, 'end_date' => $end_date]);
        } else {
            echo json_encode(['success' => false, 'error' => $stmt->error]);
        }
        exit;
    }
}

http_response_code(400);
echo json_encode(['success' => false, 'error' => 'Invalid action']);
