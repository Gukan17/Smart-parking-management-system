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
$u_res = $conn->query("SELECT role FROM users WHERE id = {$user_id} LIMIT 1");
$u = $u_res ? $u_res->fetch_assoc() : null;

if (!$u || $u['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Forbidden']);
    exit;
}

// 1. General Metrics
$total_slots_res = $conn->query("SELECT COUNT(*) as cnt FROM parking_slots");
$total_slots = $total_slots_res->fetch_assoc()['cnt'];

$occupied_slots_res = $conn->query("SELECT COUNT(*) as cnt FROM parking_slots WHERE is_occupied = 1");
$occupied_slots = $occupied_slots_res->fetch_assoc()['cnt'];

$active_bookings_res = $conn->query("SELECT COUNT(*) as cnt FROM reservations WHERE status = 'active'");
$active_bookings = $active_bookings_res->fetch_assoc()['cnt'];

$total_revenue_res = $conn->query("SELECT SUM(amount) as amt FROM payments WHERE status = 'paid'");
$total_revenue = floatval($total_revenue_res->fetch_assoc()['amt'] ?? 0);

$active_tickets_res = $conn->query("SELECT COUNT(*) as cnt FROM support_tickets WHERE status = 'open'");
$active_tickets = $active_tickets_res->fetch_assoc()['cnt'];

// 2. Revenue by Slot Type
$rev_by_type_query = "SELECT ps.type, SUM(p.amount) as amount 
                      FROM payments p 
                      JOIN reservations r ON p.reservation_id = r.id 
                      JOIN parking_slots ps ON r.slot_id = ps.id 
                      WHERE p.status = 'paid' 
                      GROUP BY ps.type";
$rev_by_type_res = $conn->query($rev_by_type_query);
$revenue_by_type = ['car' => 0.00, 'bike' => 0.00, 'ev' => 0.00, 'vip' => 0.00];
if ($rev_by_type_res) {
    while ($row = $rev_by_type_res->fetch_assoc()) {
        $revenue_by_type[$row['type']] = floatval($row['amount']);
    }
}

// 3. Peak Parking Hours (aggregated hourly booking counts)
$hourly_bookings_query = "SELECT HOUR(start_time) as hr, COUNT(*) as cnt 
                          FROM reservations 
                          GROUP BY HOUR(start_time) 
                          ORDER BY hr ASC";
$hourly_bookings_res = $conn->query($hourly_bookings_query);
$hourly_distribution = array_fill(0, 24, 0);
if ($hourly_bookings_res) {
    while ($row = $hourly_bookings_res->fetch_assoc()) {
        $hourly_distribution[intval($row['hr'])] = intval($row['cnt']);
    }
}

// 4. Occupancy Rate by Type
$occ_by_type_query = "SELECT type, COUNT(*) as total, SUM(is_occupied) as occupied 
                      FROM parking_slots 
                      GROUP BY type";
$occ_by_type_res = $conn->query($occ_by_type_query);
$occupancy_by_type = [];
if ($occ_by_type_res) {
    while ($row = $occ_by_type_res->fetch_assoc()) {
        $occupancy_by_type[] = [
            'type' => $row['type'],
            'total' => intval($row['total']),
            'occupied' => intval($row['occupied']),
            'rate' => $row['total'] > 0 ? round((intval($row['occupied']) / intval($row['total'])) * 100, 1) : 0
        ];
    }
}

// 5. IoT Sensor Battery Alert List
$battery_alert_query = "SELECT s.id, s.battery_level, ps.slot_name 
                        FROM sensors s 
                        JOIN parking_slots ps ON s.slot_id = ps.id 
                        WHERE s.battery_level <= 90 OR s.status = 'inactive'
                        ORDER BY s.battery_level ASC";
$battery_alert_res = $conn->query($battery_alert_query);
$device_alerts = [];
if ($battery_alert_res) {
    while ($row = $battery_alert_res->fetch_assoc()) {
        $device_alerts[] = $row;
    }
}

echo json_encode([
    'success' => true,
    'metrics' => [
        'total_slots' => $total_slots,
        'occupied_slots' => $occupied_slots,
        'active_bookings' => $active_bookings,
        'total_revenue' => $total_revenue,
        'active_tickets' => $active_tickets
    ],
    'revenue_by_type' => $revenue_by_type,
    'hourly_distribution' => $hourly_distribution,
    'occupancy_by_type' => $occupancy_by_type,
    'device_alerts' => $device_alerts
]);
exit;
