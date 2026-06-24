<?php
require_once __DIR__ . '/../inc/db.php';
session_start();
header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'register') {
    $name = $conn->real_escape_string($_POST['name'] ?? '');
    $email = $conn->real_escape_string($_POST['email'] ?? '');
    $password = password_hash($_POST['password'] ?? '', PASSWORD_DEFAULT);
    $role = 'customer'; // Default role for web registration
    
    if (empty($name) || empty($email) || empty($_POST['password'])) {
        echo json_encode(['success' => false, 'error' => 'All fields are required.']);
        exit;
    }

    $stmt = $conn->prepare("INSERT INTO users (name,email,password,role) VALUES (?,?,?,?)");
    $stmt->bind_param('ssss',$name,$email,$password,$role);
    if ($stmt->execute()) {
        echo json_encode(['success'=>true]);
    } else {
        echo json_encode(['success'=>false,'error'=>$stmt->error]);
    }
    exit;
} elseif ($action === 'login') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        echo json_encode(['success' => false, 'error' => 'Email and Password are required.']);
        exit;
    }

    $stmt = $conn->prepare("SELECT id, password, role, name FROM users WHERE email = ? LIMIT 1");
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;

    if ($row && password_verify($password, $row['password'])) {
        $_SESSION['user_id'] = $row['id'];
        $_SESSION['role']    = $row['role'];
        $_SESSION['name']    = $row['name'];
        echo json_encode(['success' => true, 'role' => $row['role'], 'name' => $row['name']]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid email or password.']);
    }
    exit;
} elseif ($action === 'logout') {
    session_destroy();
    echo json_encode(['success'=>true]);
    exit;
} elseif ($action === 'profile') {
    if (empty($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'error' => 'Not logged in']);
        exit;
    }
    $user_id = intval($_SESSION['user_id']);
    
    // Get user details
    $res = $conn->query("SELECT id, name, email, role, created_at FROM users WHERE id = {$user_id} LIMIT 1");
    $user = $res->fetch_assoc();
    
    // Get vehicles
    $v_res = $conn->query("SELECT * FROM vehicles WHERE user_id = {$user_id} ORDER BY id DESC");
    $vehicles = [];
    while ($v = $v_res->fetch_assoc()) {
        $vehicles[] = $v;
    }
    
    // Get active membership
    $m_res = $conn->query("SELECT * FROM memberships WHERE user_id = {$user_id} AND status = 'active' AND end_date >= CURDATE() LIMIT 1");
    $membership = $m_res ? $m_res->fetch_assoc() : null;
    
    echo json_encode([
        'success' => true,
        'user' => $user,
        'vehicles' => $vehicles,
        'membership' => $membership
    ]);
    exit;
} elseif ($action === 'add_vehicle') {
    if (empty($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'error' => 'Not logged in']);
        exit;
    }
    $user_id = intval($_SESSION['user_id']);
    $plate = $conn->real_escape_string(strtoupper(trim($_POST['plate'] ?? '')));
    $type = $conn->real_escape_string($_POST['type'] ?? 'car');
    
    if (empty($plate)) {
        echo json_encode(['success' => false, 'error' => 'Plate number is required.']);
        exit;
    }
    
    $stmt = $conn->prepare("INSERT INTO vehicles (user_id, plate, type) VALUES (?, ?, ?)");
    $stmt->bind_param('iss', $user_id, $plate, $type);
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => $stmt->error]);
    }
    exit;
}

http_response_code(400);
echo json_encode(['success'=>false,'error'=>'Invalid action']);

