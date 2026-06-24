<?php
require_once __DIR__ . '/inc/functions.php';
$user = current_user();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>SmartPark Portal - Smart Parking Management System</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Welcome to SmartPark, the intelligent AI-driven parking slot booking and monitoring ecosystem.">
  <link rel="stylesheet" href="assets/css/style.css">
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="assets/js/app.js"></script>
</head>
<body class="landing-body">

<div class="landing-container">
  <div class="landing-card">
    <div class="landing-header">
      <div class="landing-logo">P</div>
      <h2 class="landing-title">SmartPark</h2>
      <p class="landing-desc">Smart Parking Management System</p>
    </div>

    <?php if (!$user): ?>
      <!-- Switchable Auth Tabs -->
      <div class="tab-switch">
        <button class="tab-btn active" id="showLogin">Sign In</button>
        <button class="tab-btn" id="showReg">Create Account</button>
      </div>

      <!-- Login Section -->
      <div id="loginSection">
        <form id="loginForm">
          <div class="form-group">
            <label class="form-label">Email Address</label>
            <input type="email" name="email" class="form-input" placeholder="e.g. admin@example.com" required>
          </div>
          <div class="form-group">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-input" placeholder="••••••••" required>
          </div>
          <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 10px;">Sign In</button>
        </form>
        
        <!-- Academic Grading Credentials Guide -->
        <div style="margin-top: 24px; padding: 12px 16px; background: rgba(255, 255, 255, 0.02); border: 1px dashed var(--card-border); border-radius: var(--radius-sm); font-size: 11px; color: var(--text-secondary);">
          <div style="font-weight: 600; color: white; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.05em;">Developer Quick Logins</div>
          <div style="display: flex; flex-direction: column; gap: 4px;">
            <div><strong>Admin:</strong> admin@example.com / adminpass</div>
            <div><strong>Operator:</strong> operator@example.com / operatorpass</div>
            <div><strong>Customer:</strong> customer@example.com / customerpass</div>
          </div>
        </div>
      </div>

      <!-- Register Section -->
      <div id="regSection" style="display:none;">
        <form id="regForm">
          <div class="form-group">
            <label class="form-label">Full Name</label>
            <input type="text" name="name" class="form-input" placeholder="e.g. John Doe" required>
          </div>
          <div class="form-group">
            <label class="form-label">Email Address</label>
            <input type="email" name="email" class="form-input" placeholder="e.g. john@example.com" required>
          </div>
          <div class="form-group">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-input" placeholder="••••••••" required>
          </div>
          <button type="submit" class="btn btn-success" style="width: 100%; margin-top: 10px;">Register</button>
        </form>
      </div>

    <?php else: ?>
      <!-- Logged In Welcome State -->
      <div style="text-align: center; margin-top: 10px;">
        <div class="user-avatar" style="width: 64px; height: 64px; font-size: 28px; margin: 0 auto 16px auto;">
          <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
        </div>
        <h3 style="color: white; font-size: 20px;">Welcome Back, <?php echo htmlspecialchars($user['name']); ?></h3>
        <p style="color: var(--text-secondary); font-size: 13px; margin: 4px 0 24px 0;">Logged in as <span class="badge badge-primary"><?php echo htmlspecialchars($user['role']); ?></span></p>

        <div style="display: flex; flex-direction: column; gap: 12px; margin-bottom: 20px;">
          <?php if ($user['role'] === 'admin'): ?>
            <a href="admin/dashboard.php" class="btn btn-primary">Go to Admin Dashboard</a>
          <?php elseif ($user['role'] === 'operator'): ?>
            <a href="operator/dashboard.php" class="btn btn-primary">Go to Operator Console</a>
          <?php else: ?>
            <a href="customer/dashboard.php" class="btn btn-primary">Go to Customer Dashboard</a>
          <?php endif; ?>
          
          <button id="logoutBtn" class="btn btn-secondary">Sign Out</button>
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>

</body>
</html>
