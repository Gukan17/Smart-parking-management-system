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
$user_role = $_SESSION['role'] ?? 'customer';
$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($user_role === 'admin' || $user_role === 'operator') {
        // Fetch all tickets for management
        $res = $conn->query("SELECT t.*, u.name as user_name, u.email as user_email 
                             FROM support_tickets t 
                             JOIN users u ON t.user_id = u.id 
                             ORDER BY t.status ASC, t.id DESC");
    } else {
        // Fetch only customer's own tickets
        $res = $conn->query("SELECT * FROM support_tickets WHERE user_id = {$user_id} ORDER BY id DESC");
    }
    
    $tickets = [];
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $tickets[] = $row;
        }
    }
    echo json_encode(['success' => true, 'tickets' => $tickets]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'create') {
        $subject = $conn->real_escape_string($_POST['subject'] ?? '');
        $message = $conn->real_escape_string($_POST['message'] ?? '');
        
        if (empty($subject) || empty($message)) {
            echo json_encode(['success' => false, 'error' => 'Subject and message are required.']);
            exit;
        }
        
        $stmt = $conn->prepare("INSERT INTO support_tickets (user_id, subject, message, status) VALUES (?, ?, ?, 'open')");
        $stmt->bind_param('iss', $user_id, $subject, $message);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => $stmt->error]);
        }
        exit;
    } elseif ($action === 'resolve') {
        // Admins/Operators only
        if ($user_role !== 'admin' && $user_role !== 'operator') {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Forbidden']);
            exit;
        }
        
        $ticket_id = intval($_POST['ticket_id'] ?? 0);
        $reply = $conn->real_escape_string($_POST['reply'] ?? '');
        
        if ($ticket_id <= 0 || empty($reply)) {
            echo json_encode(['success' => false, 'error' => 'Ticket ID and reply message are required.']);
            exit;
        }
        
        // Find owner of ticket to notify them
        $t_res = $conn->query("SELECT user_id, subject FROM support_tickets WHERE id = {$ticket_id} LIMIT 1");
        if (!$t_res || $t_res->num_rows === 0) {
            echo json_encode(['success' => false, 'error' => 'Ticket not found']);
            exit;
        }
        $ticket = $t_res->fetch_assoc();
        $ticket_owner = intval($ticket['user_id']);
        
        $stmt = $conn->prepare("UPDATE support_tickets SET status = 'resolved', reply = ? WHERE id = ?");
        $stmt->bind_param('si', $reply, $ticket_id);
        
        if ($stmt->execute()) {
            // Push notification to customer
            $notify_msg = "Your support ticket regarding '" . $ticket['subject'] . "' has been resolved. Staff reply: " . $reply;
            $n_stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, 'Support Ticket Resolved', ?, 'info')");
            $n_stmt->bind_param('is', $ticket_owner, $notify_msg);
            $n_stmt->execute();
            
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => $stmt->error]);
        }
        exit;
    }
}

http_response_code(400);
echo json_encode(['success' => false, 'error' => 'Invalid action']);
