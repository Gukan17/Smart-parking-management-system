<?php
require_once __DIR__ . '/../inc/functions.php';
if (!current_user()) {
    header('Location: /parking/index.php');
    exit;
}
$user = current_user();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Customer Dashboard - Smart Parking</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="/parking/assets/css/style.css">
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="/parking/assets/js/app.js"></script>
  <style>
    .qr-container {
      background: white;
      padding: 16px;
      border-radius: var(--radius-sm);
      display: inline-block;
      margin: 16px 0;
    }
    .payment-methods-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 12px;
      margin-bottom: 20px;
    }
    .payment-method-card {
      background: rgba(0,0,0,0.2);
      border: 1px solid var(--card-border);
      border-radius: var(--radius-sm);
      padding: 12px;
      text-align: center;
      cursor: pointer;
      transition: var(--transition);
    }
    .payment-method-card.active {
      border-color: var(--primary);
      background: rgba(99, 102, 241, 0.1);
    }
    .pricing-summary {
      background: rgba(0,0,0,0.2);
      padding: 16px;
      border-radius: var(--radius-sm);
      margin-top: 15px;
      font-size: 13px;
    }
    .pricing-row {
      display: flex;
      justify-content: space-between;
      margin-bottom: 6px;
    }
    .pricing-row.total {
      border-top: 1px solid rgba(255,255,255,0.1);
      padding-top: 8px;
      margin-top: 8px;
      font-weight: 700;
      font-size: 15px;
      color: white;
    }
  </style>
</head>
<body>
<div class="app-container">

  <!-- Sidebar -->
  <aside class="sidebar">
    <div class="brand">
      <div class="brand-icon">P</div>
      <div class="brand-name">SmartPark</div>
    </div>
    
    <ul class="nav-menu">
      <li class="nav-item active"><a href="#booking-sec" class="tab-link">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><line x1="9" y1="3" x2="9" y2="21"/><line x1="15" y1="3" x2="15" y2="21"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="3" y1="15" x2="21" y2="15"/></svg>
        Book Space
      </a></li>
      <li class="nav-item"><a href="#active-sec" class="tab-link" id="navActiveLink">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
        Active Booking
      </a></li>
      <li class="nav-item"><a href="#membership-sec" class="tab-link">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
        Membership Pass
      </a></li>
      <li class="nav-item"><a href="#tickets-sec" class="tab-link">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
        Support Tickets
      </a></li>
      <li class="nav-item"><a href="#notifications-sec" class="tab-link" id="navNotifyLink">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9M13.73 21a2 2 0 0 1-3.46 0"/></svg>
        Notifications <span class="badge badge-danger" id="notifyCount" style="display:none;">0</span>
      </a></li>
    </ul>

    <div class="user-badge">
      <div class="user-avatar"><?php echo strtoupper(substr($user['name'], 0, 1)); ?></div>
      <div class="user-info">
        <div class="user-name"><?php echo htmlspecialchars($user['name']); ?></div>
        <div class="user-role"><?php echo htmlspecialchars($user['role']); ?></div>
      </div>
      <button class="logout-btn" id="logoutBtn" title="Logout">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
      </button>
    </div>
  </aside>

  <!-- Main Content -->
  <main class="main-content">
    <div class="header-row">
      <div>
        <h1 class="page-title">Find & Reserve Parking</h1>
        <p class="page-subtitle">Interactive map, automated check-in QR, and charging slots</p>
      </div>
      <div>
        <span class="badge badge-success" id="membershipBadge" style="display:none;">VIP Subscriber</span>
      </div>
    </div>

    <!-- 1. LIVE SPACE MAP BOOKING -->
    <section id="booking-sec" class="page-section">
      <div class="glass-panel">
        <div class="panel-header">
          <h3 class="panel-title">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
            Live Availability Grid Map
          </h3>
          <div style="font-size: 12px; color: var(--text-secondary); display: flex; gap: 12px;">
            <div><span style="display:inline-block; width: 8px; height: 8px; background:var(--success); border-radius:50%; margin-right: 4px;"></span> Free</div>
            <div><span style="display:inline-block; width: 8px; height: 8px; background:var(--danger); border-radius:50%; margin-right: 4px;"></span> Occupied</div>
            <div><span style="display:inline-block; width: 8px; height: 8px; background:var(--ev); border-radius:50%; margin-right: 4px;"></span> EV Slot</div>
            <div><span style="display:inline-block; width: 8px; height: 8px; background:var(--vip); border-radius:50%; margin-right: 4px;"></span> VIP Slot</div>
          </div>
        </div>

        <div id="slotsMapContainer">
          <!-- Populated by JS -->
          <div class="loading-placeholder">Loading live slots data...</div>
        </div>
      </div>
    </section>

    <!-- 2. ACTIVE RESERVATION COUNTER -->
    <section id="active-sec" class="page-section" style="display:none;">
      <div class="glass-panel" id="noActiveBookingCard">
        <div style="text-align: center; padding: 40px; color: var(--text-secondary);">
          <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-bottom: 15px; opacity: 0.5;"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
          <h4>No Active Reservations</h4>
          <p style="font-size: 13px; margin-top: 8px;">Find an open slot on the map and book to get started.</p>
        </div>
      </div>

      <div class="glass-panel" id="activeBookingCard" style="display:none;">
        <div class="panel-header">
          <h3 class="panel-title">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            Active Booking Details
          </h3>
          <span class="badge badge-success" id="activeStatusLabel">Active</span>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 32px;">
          <!-- Left Col details -->
          <div>
            <div style="font-size: 13px; color: var(--text-secondary); margin-bottom: 6px;">Slot Location</div>
            <h2 style="color: white; margin-bottom: 15px;" id="activeSlotName">--</h2>
            
            <div class="form-row" style="margin-bottom: 15px;">
              <div>
                <div style="font-size: 12px; color: var(--text-secondary);">Floor Level</div>
                <strong style="color: white;" id="activeFloor">--</strong>
              </div>
              <div>
                <div style="font-size: 12px; color: var(--text-secondary);">Lot Name</div>
                <strong style="color: white;" id="activeLot">--</strong>
              </div>
            </div>

            <div class="form-row" style="margin-bottom: 15px;">
              <div>
                <div style="font-size: 12px; color: var(--text-secondary);">Start Time</div>
                <span style="font-size: 13px; color: white;" id="activeStart">--</span>
              </div>
              <div>
                <div style="font-size: 12px; color: var(--text-secondary);">Expiration Time</div>
                <span style="font-size: 13px; color: white;" id="activeEnd">--</span>
              </div>
            </div>

            <div style="margin-bottom: 24px;">
              <div style="font-size: 12px; color: var(--text-secondary);">Dynamic Total Billing</div>
              <h3 style="color: var(--primary); font-size: 24px; font-family: var(--font-title);" id="activeCost">--</h3>
            </div>

            <!-- EV session stats -->
            <div id="evSessionPanel" style="display:none; background: rgba(168, 85, 247, 0.08); border: 1px solid rgba(168,85,247,0.2); padding: 15px; border-radius: var(--radius-sm); margin-bottom: 24px;">
              <h5 style="color: var(--ev); margin-bottom: 8px; display: flex; align-items: center; gap: 8px;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
                EV Charging Session Active
              </h5>
              <div style="display: flex; justify-content: space-between; font-size: 13px;">
                <span>Energy Transferred:</span>
                <strong style="color: white;" id="evEnergy">0.00 kWh</strong>
              </div>
            </div>

            <div style="display: flex; gap: 12px;">
              <button class="btn btn-primary" id="payBookingBtn" style="display:none;">Pay Fee Now</button>
              <button class="btn btn-danger" id="cancelBookingBtn">Cancel Booking</button>
            </div>
          </div>

          <!-- Right Col QR Code & Expiry countdown -->
          <div style="text-align: center; border-left: 1px solid rgba(255,255,255,0.05); padding-left: 32px;">
            <div style="font-size: 13px; color: var(--text-secondary); margin-bottom: 6px;">LPR / QR Code Scan Pass</div>
            
            <!-- Beautiful Custom QR Code simulated in inline SVG -->
            <div class="qr-container">
              <svg width="150" height="150" viewBox="0 0 29 29" style="display:block;">
                <path fill="#000" d="M0 0h7v7H0zm1 1v5h5V1zm21-1h7v7h-7zm1 1v5h5V1zM0 22h7v7H0zm1 1v5h5v-5zm11-20h5v1h-5zm0 2h3v1h-3zm0 2h1v1h-1zm3-2h2v1h-2zm-3 8h5v1h-5zm0 2h1v1h-1zm3-2h2v1h-2zm-3 8h1v1h-1zm3-2h2v1h-2zm-12 1h1v1H2zm3 0h1v1H5zm6-5h1v1h-1zm1 1h1v1h-1zm1-1h1v1h-1zm1 1h1v1h-1zm-4 3h1v1h-1zm3 0h1v1h-1zm3 0h1v1h-1zm-13 4h1v1H2zm3 0h1v1H5zm6-2h1v1h-1zm1 1h1v1h-1zm1-1h1v1h-1zm1 1h1v1h-1zm-4 3h1v1h-1zm3 0h1v1h-1zm3 0h1v1h-1z"/>
              </svg>
            </div>
            
            <p style="font-size: 11px; color: var(--text-secondary); margin-bottom: 20px;">Present at Entry/Exit Barrier scanner for automatic LPR detection.</p>
            
            <div style="font-size: 13px; color: var(--text-secondary); margin-bottom: 8px;">Time Remaining until Expiration</div>
            <div class="countdown-container">
              <div class="countdown-box"><div class="countdown-num" id="timeHour">00</div><div class="countdown-label">HOURS</div></div>
              <div class="countdown-box"><div class="countdown-num" id="timeMin">00</div><div class="countdown-label">MINUTES</div></div>
              <div class="countdown-box"><div class="countdown-num" id="timeSec">00</div><div class="countdown-label">SECONDS</div></div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- 3. SUBSCRIPTIONS & MEMBERSHIPS -->
    <section id="membership-sec" class="page-section" style="display:none;">
      <!-- Active Pass status -->
      <div class="glass-panel">
        <div class="panel-header">
          <h3 class="panel-title">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" y1="22" x2="4" y2="15"/></svg>
            Subscription Parking Plan
          </h3>
        </div>
        
        <div id="membershipStatusPanel" style="padding: 10px 0;">
          <!-- Populated by JS -->
          <div style="color: var(--text-secondary); font-size: 14px;">Loading membership status...</div>
        </div>
      </div>

      <!-- Purchase Cards -->
      <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 24px;">
        <div class="glass-panel" style="text-align: center; border-top: 4px solid var(--primary);">
          <h4 style="color: white; margin-bottom: 8px;">Monthly Pass</h4>
          <p style="font-size: 12px; color: var(--text-secondary); margin-bottom: 20px;">Ideal for regular local shoppers and daily commuters.</p>
          <div style="font-size: 32px; font-weight: 700; color: white; margin-bottom: 20px; font-family: var(--font-title);">$49<span style="font-size: 14px; color: var(--text-secondary);"> / mo</span></div>
          <ul style="list-style: none; text-align: left; font-size: 12px; color: var(--text-secondary); margin-bottom: 28px; display: flex; flex-direction: column; gap: 8px; padding-left: 20px;">
            <li>✓ 20% discount on all bookings</li>
            <li>✓ Access to ground & 1st floors</li>
            <li>✓ Expiration notifications</li>
          </ul>
          <button class="btn btn-primary buy-membership-btn" data-plan="monthly" style="width: 100%;">Subscribe Now</button>
        </div>

        <div class="glass-panel" style="text-align: center; border-top: 4px solid var(--ev);">
          <h4 style="color: white; margin-bottom: 8px;">Corporate Pass</h4>
          <p style="font-size: 12px; color: var(--text-secondary); margin-bottom: 20px;">Best for office companies and fleet managers.</p>
          <div style="font-size: 32px; font-weight: 700; color: white; margin-bottom: 20px; font-family: var(--font-title);">$129<span style="font-size: 14px; color: var(--text-secondary);"> / mo</span></div>
          <ul style="list-style: none; text-align: left; font-size: 12px; color: var(--text-secondary); margin-bottom: 28px; display: flex; flex-direction: column; gap: 8px; padding-left: 20px;">
            <li>✓ 20% discount on all bookings</li>
            <li>✓ VIP slot pre-allocations</li>
            <li>✓ Multiple vehicle registration</li>
          </ul>
          <button class="btn btn-primary buy-membership-btn" data-plan="corporate" style="width: 100%; background: var(--ev); box-shadow: 0 4px 12px rgba(168,85,247,0.3);">Subscribe Now</button>
        </div>

        <div class="glass-panel" style="text-align: center; border-top: 4px solid var(--vip);">
          <h4 style="color: white; margin-bottom: 8px;">VIP Parking Pass</h4>
          <p style="font-size: 12px; color: var(--text-secondary); margin-bottom: 20px;">Ultimate premium parking and charging benefits.</p>
          <div style="font-size: 32px; font-weight: 700; color: white; margin-bottom: 20px; font-family: var(--font-title);">$199<span style="font-size: 14px; color: var(--text-secondary);"> / mo</span></div>
          <ul style="list-style: none; text-align: left; font-size: 12px; color: var(--text-secondary); margin-bottom: 28px; display: flex; flex-direction: column; gap: 8px; padding-left: 20px;">
            <li>✓ 20% discount on all bookings</li>
            <li>✓ EV charging power cost included</li>
            <li>✓ Reserved prime bay locations</li>
          </ul>
          <button class="btn btn-primary buy-membership-btn" data-plan="vip" style="width: 100%; background: var(--vip); box-shadow: 0 4px 12px rgba(245,158,11,0.3);">Subscribe Now</button>
        </div>
      </div>
    </section>

    <!-- 4. HELPDESK TICKETS -->
    <section id="tickets-sec" class="page-section" style="display:none;">
      <div class="glass-panel">
        <div class="panel-header">
          <h3 class="panel-title">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            File Support Ticket
          </h3>
        </div>
        
        <form id="createTicketForm">
          <input type="hidden" name="action" value="create">
          <div class="form-group">
            <label class="form-label">Subject / Topic</label>
            <input class="form-input" name="subject" placeholder="e.g. Broken barrier at Ground Floor EV bay" required>
          </div>
          <div class="form-group">
            <label class="form-label">Detailed Complaint</label>
            <textarea name="message" class="form-input" style="height: 100px; resize: vertical;" placeholder="Describe your issue with slot, gates, or billing details..." required></textarea>
          </div>
          <button type="submit" class="btn btn-primary">Submit Ticket</button>
        </form>
      </div>

      <div class="glass-panel">
        <div class="panel-header">
          <h3 class="panel-title">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
            Your Past Tickets
          </h3>
        </div>
        
        <div id="userTicketsList">
          <!-- Populated by JS -->
        </div>
      </div>
    </section>

    <!-- 5. NOTIFICATIONS LIST -->
    <section id="notifications-sec" class="page-section" style="display:none;">
      <div class="glass-panel">
        <div class="panel-header">
          <h3 class="panel-title">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9M13.73 21a2 2 0 0 1-3.46 0"/></svg>
            Alerts & Activity Notifications
          </h3>
          <button class="btn btn-secondary btn-sm" id="clearNotifyBtn">Mark all as read</button>
        </div>
        
        <div id="notifyListContainer" style="display: flex; flex-direction: column;">
          <!-- Populated by JS -->
          <div class="loading-placeholder">No alerts log found.</div>
        </div>
      </div>
    </section>

  </main>
</div>

<!-- MODAL: Booking Confirmation & Dynamic Pricing -->
<div class="modal-overlay" id="bookingModal">
  <div class="modal-content">
    <button class="modal-close">&times;</button>
    <h3 style="margin-bottom: 20px; color: white;">Confirm Your Space</h3>
    
    <form id="bookingForm">
      <input type="hidden" name="action" value="book">
      <input type="hidden" name="slot_id" id="modalSlotId">
      
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Slot Name</label>
          <input type="text" class="form-input" id="modalSlotLabel" style="background: rgba(255,255,255,0.03);" disabled>
        </div>
        <div class="form-group">
          <label class="form-label">Category</label>
          <input type="text" class="form-input" id="modalCategoryLabel" style="background: rgba(255,255,255,0.03);" disabled>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Registered Vehicle Plate</label>
        <select class="form-input" name="vehicle_id" id="vehicleSelect" required>
          <!-- Filled by profile details -->
        </select>
        <p style="font-size: 11px; margin-top: 4px;"><a href="#" id="addNewVehicleLink">Register new vehicle license plate</a></p>
      </div>

      <!-- Hideable inline group to register plate directly inside modal -->
      <div id="inlineNewVehicleGroup" style="display:none; padding: 12px; background: rgba(0,0,0,0.15); border-radius: var(--radius-sm); margin-bottom: 15px;">
        <div class="form-group">
          <label class="form-label">New License Plate Number</label>
          <input class="form-input" id="newVehiclePlate" placeholder="e.g. MH12AB1234" style="text-transform: uppercase;">
        </div>
        <button type="button" class="btn btn-secondary btn-sm" id="saveNewVehicleBtn">Add Vehicle</button>
      </div>

      <div class="form-group">
        <label class="form-label">Duration (Hours): <strong id="durationLabelVal">2 hr</strong></label>
        <input type="range" class="form-input" name="duration_hours" id="durationRange" min="1" max="12" value="2" style="padding: 0;">
      </div>

      <!-- EV Checkbox -->
      <div class="form-group" id="evChargingGroup" style="display:none;">
        <label class="form-label" style="display: flex; align-items: center; gap: 8px;">
          <input type="checkbox" name="request_charging" value="1" id="evChargingCheck" style="width: auto; margin: 0;">
          Request EV Charging Session (+ $5.00/hr)
        </label>
      </div>

      <!-- DYNAMIC COST CALCULATOR -->
      <div class="pricing-summary">
        <div style="font-weight:600; margin-bottom:10px; color:white; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 6px;">Pricing Breakdown</div>
        <div class="pricing-row"><span>Base Hourly Rate:</span><span id="priceBase">--</span></div>
        <div class="pricing-row" id="priceSurgeRow" style="display:none; color:var(--warning);"><span>Peak Hour Surge (+30%):</span><span id="priceSurge">--</span></div>
        <div class="pricing-row" id="priceEVRow" style="display:none; color:var(--ev);"><span>EV Charging Fee:</span><span id="priceEV">--</span></div>
        <div class="pricing-row" id="priceDiscountRow" style="display:none; color:var(--success);"><span>Membership Discount (-20%):</span><span id="priceDiscount">--</span></div>
        <div class="pricing-row total"><span>Final Estimated Cost:</span><span id="priceTotal">--</span></div>
      </div>

      <div style="display: flex; gap: 8px; justify-content: flex-end; margin-top: 24px;">
        <button type="button" class="btn btn-secondary btn-close-modal">Cancel</button>
        <button type="submit" class="btn btn-success">Confirm Booking</button>
      </div>
    </form>
  </div>
</div>

<!-- MODAL: Checkout / Payments -->
<div class="modal-overlay" id="paymentModal">
  <div class="modal-content">
    <button class="modal-close">&times;</button>
    <h3 style="margin-bottom: 20px; color: white;">Complete Parking Payment</h3>
    
    <div style="margin-bottom: 20px; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 12px;">
      <div style="font-size: 13px; color: var(--text-secondary);">Total Amount Due</div>
      <h2 style="color: var(--primary); font-size: 28px; font-family: var(--font-title);" id="paymentDueAmount">--</h2>
    </div>

    <form id="checkoutPaymentForm">
      <input type="hidden" name="action" value="pay_reservation">
      <input type="hidden" name="reservation_id" id="paymentModalResId">
      
      <label class="form-label">Choose Payment Method</label>
      <div class="payment-methods-grid">
        <div class="payment-method-card active" data-method="Card">💳 Credit Card</div>
        <div class="payment-method-card" data-method="UPI">📱 UPI / QR</div>
        <div class="payment-method-card" data-method="Wallet">👛 Wallet</div>
      </div>
      <input type="hidden" name="method" id="selectedPaymentMethod" value="Card">

      <!-- Dynamic checkout displays -->
      <div id="paymentDetailsCard">
        <div class="form-group">
          <label class="form-label">Cardholder Name</label>
          <input type="text" class="form-input" value="<?php echo htmlspecialchars($user['name']); ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Card Number</label>
          <input type="text" class="form-input" placeholder="4111 2222 3333 4444" pattern="^[0-9\s]{12,19}$" required>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Expiry (MM/YY)</label>
            <input type="text" class="form-input" placeholder="12/28" required>
          </div>
          <div class="form-group">
            <label class="form-label">CVV</label>
            <input type="password" class="form-input" placeholder="123" pattern="^[0-9]{3,4}$" required>
          </div>
        </div>
      </div>

      <div id="paymentDetailsUPI" style="display:none; text-align: center; padding: 20px 0;">
        <div style="margin-bottom: 15px; background: white; padding: 10px; display: inline-block; border-radius: var(--radius-sm);">
          <!-- Mock UPI scan code -->
          <svg width="100" height="100" viewBox="0 0 29 29"><path fill="#000" d="M0 0h7v7H0zm1 1v5h5V1zm21-1h7v7h-7zm1 1v5h5V1zM0 22h7v7H0zm1 1v5h5v-5zm10-18h5v1h-5zm0 3h2v1h-2zm3-1h2v1h-2zm-3 8h4v1h-4z"/></svg>
        </div>
        <p style="font-size: 13px; color: var(--text-primary);">Scan QR code to pay using BHIM UPI</p>
        <div class="form-group" style="margin-top: 15px; text-align: left;">
          <label class="form-label">UPI ID Address</label>
          <input type="text" class="form-input" placeholder="user@okaxis">
        </div>
      </div>

      <div id="paymentDetailsWallet" style="display:none; padding: 15px 0;">
        <label class="form-label">Select Digital Wallet Wallet</label>
        <select class="form-input">
          <option>PayPal</option>
          <option>Apple Pay</option>
          <option>Google Pay</option>
          <option>Paytm</option>
        </select>
      </div>

      <div style="display: flex; gap: 8px; justify-content: flex-end; margin-top: 24px;">
        <button type="button" class="btn btn-secondary btn-close-modal">Cancel</button>
        <button type="submit" class="btn btn-success">Complete Payment</button>
      </div>
    </form>
  </div>
</div>

<script>
$(function() {
  var userVehicles = [];
  var hasActiveMembership = false;
  var currentSelectedSlot = null; // Holds detailed object
  
  // Tab Navigation switching
  $('.tab-link').on('click', function(e) {
    e.preventDefault();
    $('.tab-link').closest('li').removeClass('active');
    $(this).closest('li').addClass('active');
    
    var target = $(this).attr('href');
    $('.page-section').hide();
    $(target).fadeIn(200);
    
    if (target === '#booking-sec') {
      loadSlotsGrid();
    } else if (target === '#active-sec') {
      loadActiveBooking();
    } else if (target === '#membership-sec') {
      loadMembershipStatus();
    } else if (target === '#tickets-sec') {
      loadPastTickets();
    } else if (target === '#notifications-sec') {
      loadNotifications();
    }
  });

  // Load User Profile details (for vehicles & membership)
  function loadUserProfile(callback) {
    $.getJSON('/parking/api/auth.php?action=profile', function(resp) {
      if (resp.success) {
        userVehicles = resp.vehicles;
        hasActiveMembership = resp.membership !== null;
        
        // Show/hide subscription badge
        if (hasActiveMembership) {
          $('#membershipBadge').text(resp.membership.plan_type.toUpperCase() + ' Sub').show();
        } else {
          $('#membershipBadge').hide();
        }
        
        // Populate vehicle options
        var selectHtml = '';
        if (userVehicles.length === 0) {
          selectHtml = '<option value="">No vehicles registered</option>';
        } else {
          $.each(userVehicles, function(i, v) {
            selectHtml += `<option value="${v.id}">${v.plate} (${v.type.toUpperCase()})</option>`;
          });
        }
        $('#vehicleSelect').html(selectHtml);
        
        if (callback) callback();
      }
    });
  }

  // Load interactive parking slots map
  function loadSlotsGrid() {
    $.getJSON('/parking/api/slots.php', function(data) {
      // Group slots by floor
      var floors = {};
      $.each(data, function(i, slot) {
        var fName = slot.floor_name || 'Ground Floor';
        if (!floors[fName]) floors[fName] = [];
        floors[fName].push(slot);
      });
      
      var html = '';
      $.each(floors, function(floorName, slotsList) {
        html += `<div class="parking-floor-section">`;
        html += `<h4 class="floor-title">${floorName}</h4>`;
        html += `<div class="slots-grid">`;
        
        $.each(slotsList, function(j, s) {
          var occupiedClass = s.is_occupied == 1 ? 'occupied' : '';
          var typeClass = s.type; // ev, vip, car, bike
          html += `
            <div class="slot-card ${occupiedClass} ${typeClass}" data-id="${s.id}" data-name="${s.slot_name}" data-type="${s.type}" data-rate="${s.hourly_rate}" data-occupied="${s.is_occupied}">
              <div class="slot-status"></div>
              <div class="slot-name">${s.slot_name}</div>
              <div class="slot-type">${s.type}</div>
              <div class="slot-price">$${s.hourly_rate}/hr</div>
            </div>
          `;
        });
        
        html += `</div></div>`;
      });
      
      $('#slotsMapContainer').html(html);
    });
  }

  // Click on slot card to book
  $(document).on('click', '.slot-card', function() {
    var card = $(this);
    if (card.data('occupied') == 1) {
      showToast('This parking slot is currently occupied.', 'warning');
      return;
    }
    
    currentSelectedSlot = {
      id: card.data('id'),
      name: card.data('name'),
      type: card.data('type'),
      rate: parseFloat(card.data('rate'))
    };
    
    // Setup modal elements
    $('#modalSlotId').val(currentSelectedSlot.id);
    $('#modalSlotLabel').val(currentSelectedSlot.name);
    $('#modalCategoryLabel').val(currentSelectedSlot.type.toUpperCase());
    
    // EV Charging option visibility
    if (currentSelectedSlot.type === 'ev') {
      $('#evChargingGroup').show();
    } else {
      $('#evChargingGroup').hide();
      $('#evChargingCheck').prop('checked', false);
    }
    
    // Ensure inline vehicle input is hidden
    $('#inlineNewVehicleGroup').hide();
    
    // Refresh user profile so we have latest vehicles list
    loadUserProfile(function() {
      // Trigger price calculation
      calculateBookingCost();
      openModal('bookingModal');
    });
  });

  // Calculate dynamic costs
  function calculateBookingCost() {
    if (!currentSelectedSlot) return;
    
    var duration = parseInt($('#durationRange').val());
    var baseRate = currentSelectedSlot.rate;
    var baseCost = baseRate * duration;
    
    $('#priceBase').text(formatCurrency(baseCost) + ' (' + duration + ' hr @ $' + baseRate.toFixed(2) + '/hr)');
    
    // Surge calculation (simulating local server hours)
    var startHour = new Date().getHours();
    var isPeak = (startHour >= 8 && startHour <= 11) || (startHour >= 17 && startHour <= 20);
    var surgeCost = 0.00;
    if (isPeak) {
      surgeCost = baseCost * 0.30;
      $('#priceSurge').text(formatCurrency(surgeCost));
      $('#priceSurgeRow').show();
    } else {
      $('#priceSurgeRow').hide();
    }
    
    // EV Charging calculation
    var chargingCost = 0.00;
    var isEvCharged = $('#evChargingCheck').is(':checked') && currentSelectedSlot.type === 'ev';
    if (isEvCharged) {
      chargingCost = 5.00 * duration;
      $('#priceEV').text(formatCurrency(chargingCost));
      $('#priceEVRow').show();
    } else {
      $('#priceEVRow').hide();
    }
    
    var subtotal = baseCost + surgeCost + chargingCost;
    
    // Discount membership check
    var discount = 0.00;
    if (hasActiveMembership) {
      discount = subtotal * 0.20;
      $('#priceDiscount').text('-' + formatCurrency(discount));
      $('#priceDiscountRow').show();
    } else {
      $('#priceDiscountRow').hide();
    }
    
    var totalCost = subtotal - discount;
    $('#priceTotal').text(formatCurrency(totalCost));
  }

  // Cost calculator changes events
  $('#durationRange').on('input', function() {
    $('#durationLabelVal').text($(this).val() + ' hr');
    calculateBookingCost();
  });
  
  $('#evChargingCheck').on('change', function() {
    calculateBookingCost();
  });

  // Toggle inline new vehicle panel
  $('#addNewVehicleLink').on('click', function(e) {
    e.preventDefault();
    $('#inlineNewVehicleGroup').toggle();
  });

  // Save new vehicle inside modal
  $('#saveNewVehicleBtn').on('click', function() {
    var plate = $('#newVehiclePlate').val().trim();
    if (!plate) {
      showToast('Please enter a license plate number', 'warning');
      return;
    }
    
    $.post('/parking/api/auth.php', { action: 'add_vehicle', plate: plate, type: 'car' }, function(resp) {
      if (resp.success) {
        showToast('Vehicle license plate saved.', 'success');
        $('#newVehiclePlate').val('');
        $('#inlineNewVehicleGroup').hide();
        loadUserProfile();
      } else {
        showToast(resp.error || 'Failed to register vehicle.', 'danger');
      }
    }, 'json');
  });

  // Confirm Booking Submit form
  $('#bookingForm').on('submit', function(e) {
    e.preventDefault();
    var hasVehicle = $('#vehicleSelect').val();
    if (!hasVehicle) {
      showToast('You must select or register a vehicle license plate first.', 'warning');
      return;
    }
    
    var formData = $(this).serialize();
    $.post('/parking/api/book.php', formData, function(resp) {
      if (resp.success) {
        showToast('Booking reservation completed!', 'success');
        closeModal('bookingModal');
        // Redirect to Active Booking tab
        $('#navActiveLink').trigger('click');
      } else {
        showToast(resp.error || 'Booking reservation failed.', 'danger');
      }
    }, 'json');
  });

  // Expiration Clock reference
  var activeCountdownInterval = null;

  // Load Active Reservation Info
  function loadActiveBooking() {
    $.getJSON('/parking/api/book.php?active=1', function(resp) {
      if (resp.success && resp.booking) {
        var b = resp.booking;
        $('#noActiveBookingCard').hide();
        $('#activeBookingCard').show();
        
        $('#activeSlotName').text(b.slot_name);
        $('#activeFloor').text(b.floor_name);
        $('#activeLot').text(b.lot_name);
        $('#activeStart').text(b.start_time);
        $('#activeEnd').text(b.end_time);
        $('#activeCost').text(formatCurrency(b.cost));
        
        // Status checks
        if (b.checked_in_at) {
          $('#activeStatusLabel').text('CHECKED IN').removeClass('badge-success').addClass('badge-primary');
          $('#cancelBookingBtn').hide();
        } else {
          $('#activeStatusLabel').text('RESERVED').removeClass('badge-primary').addClass('badge-success');
          $('#cancelBookingBtn').show();
        }
        
        // Charging Panel
        if (b.ev_session) {
          $('#evSessionPanel').show();
          $('#evEnergy').text(parseFloat(b.ev_session.kwh_consumed).toFixed(2) + ' kWh');
        } else {
          $('#evSessionPanel').hide();
        }

        // Expiry Payment Status Checks
        // Fetch payment row
        $.getJSON('/parking/api/payments.php?action=history', function(pResp) {
          if (pResp.success) {
            var payment = pResp.payments.find(function(p) { return p.reservation_id == b.id; });
            if (payment && payment.status === 'pending') {
              $('#payBookingBtn').show().off('click').on('click', function() {
                // Open payment checkout modal
                $('#paymentModalResId').val(b.id);
                $('#paymentDueAmount').text(formatCurrency(b.cost));
                openModal('paymentModal');
              });
            } else {
              $('#payBookingBtn').hide();
            }
          }
        });

        // Initialize ticking expiration timer
        initializeCountdown(b.end_time);
      } else {
        $('#activeBookingCard').hide();
        $('#noActiveBookingCard').show();
        if (activeCountdownInterval) clearInterval(activeCountdownInterval);
      }
    });
  }

  function initializeCountdown(endTimeStr) {
    if (activeCountdownInterval) clearInterval(activeCountdownInterval);
    
    var targetDate = new Date(endTimeStr.replace(/-/g, "/")).getTime(); // browser compatibility
    
    function tick() {
      var now = new Date().getTime();
      var distance = targetDate - now;
      
      if (distance < 0) {
        clearInterval(activeCountdownInterval);
        $('#timeHour').text('00');
        $('#timeMin').text('00');
        $('#timeSec').text('00');
        $('#activeStatusLabel').text('EXPIRED').removeClass('badge-success badge-primary').addClass('badge-danger');
        return;
      }
      
      var hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
      var minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
      var seconds = Math.floor((distance % (1000 * 60)) / 1000);
      
      $('#timeHour').text(hours.toString().padStart(2, '0'));
      $('#timeMin').text(minutes.toString().padStart(2, '0'));
      $('#timeSec').text(seconds.toString().padStart(2, '0'));
    }
    
    tick();
    activeCountdownInterval = setInterval(tick, 1000);
  }

  // Cancel reservation button
  $('#cancelBookingBtn').on('click', function() {
    if (!confirm('Are you sure you want to cancel your active parking reservation? This will release your reserved slot.')) return;
    
    $.getJSON('/parking/api/book.php?active=1', function(resp) {
      if (resp.success && resp.booking) {
        $.post('/parking/api/book.php', { action: 'cancel', reservation_id: resp.booking.id }, function(cancelResp) {
          if (cancelResp.success) {
            showToast('Reservation cancelled successfully.', 'success');
            loadActiveBooking();
          } else {
            showToast(cancelResp.error || 'Cancellation failed.', 'danger');
          }
        }, 'json');
      }
    });
  });

  // Switch Payment Modal methods
  $('.payment-method-card').on('click', function() {
    $('.payment-method-card').removeClass('active');
    $(this).addClass('active');
    
    var method = $(this).data('method');
    $('#selectedPaymentMethod').val(method);
    
    $('#paymentDetailsCard, #paymentDetailsUPI, #paymentDetailsWallet').hide();
    
    if (method === 'Card') {
      $('#paymentDetailsCard').show();
      $('#paymentDetailsCard input').prop('required', true);
    } else if (method === 'UPI') {
      $('#paymentDetailsUPI').show();
      $('#paymentDetailsCard input').prop('required', false);
    } else {
      $('#paymentDetailsWallet').show();
      $('#paymentDetailsCard input').prop('required', false);
    }
  });

  // Complete Payment submit form
  $('#checkoutPaymentForm').on('submit', function(e) {
    e.preventDefault();
    $.post('/parking/api/payments.php', $(this).serialize(), function(resp) {
      if (resp.success) {
        showToast('Payment verified successfully! Receipt registered.', 'success');
        closeModal('paymentModal');
        loadActiveBooking();
      } else {
        showToast(resp.error || 'Payment failed.', 'danger');
      }
    }, 'json');
  });

  // Load Membership Status panel
  function loadMembershipStatus() {
    $.getJSON('/parking/api/auth.php?action=profile', function(resp) {
      if (resp.success) {
        var html = '';
        if (resp.membership) {
          var m = resp.membership;
          html = `
            <div style="background: rgba(16, 185, 129, 0.08); border: 1px solid rgba(16,185,129,0.2); padding: 20px; border-radius: var(--radius-sm); display: flex; align-items: center; justify-content: space-between;">
              <div>
                <span class="badge badge-success" style="margin-bottom: 6px;">Active Subscriber</span>
                <h3 style="color: white; text-transform: uppercase;">${m.plan_type} Parking Pass</h3>
                <div style="font-size: 13px; color: var(--text-secondary); margin-top: 4px;">Subscription is active until <strong>${m.end_date}</strong>.</div>
              </div>
              <div style="text-align: right;">
                <span class="badge badge-primary">20% discount applied</span>
              </div>
            </div>
          `;
        } else {
          html = `
            <div style="background: rgba(255,255,255,0.02); border: 1px dashed var(--card-border); padding: 24px; border-radius: var(--radius-sm); text-align: center; color: var(--text-secondary);">
              <h4>No Active Subscription</h4>
              <p style="font-size: 13px; margin-top: 6px;">Enroll in one of our corporate or monthly membership plans below to enjoy flat 20% discount on all bookings.</p>
            </div>
          `;
        }
        $('#membershipStatusPanel').html(html);
      }
    });
  }

  // Subscribe to membership click card
  $('.buy-membership-btn').on('click', function() {
    var plan = $(this).data('plan');
    if (confirm('Simulate purchasing subscription for ' + plan.toUpperCase() + ' membership pass? This charges your simulated profile wallet.')) {
      $.post('/parking/api/payments.php', { action: 'buy_membership', plan_type: plan }, function(resp) {
        if (resp.success) {
          showToast(plan.toUpperCase() + ' membership activated!', 'success');
          loadUserProfile(function() {
            loadMembershipStatus();
          });
        } else {
          showToast(resp.error || 'Failed to purchase membership.', 'danger');
        }
      }, 'json');
    }
  });

  // Submit Support Ticket Form
  $('#createTicketForm').on('submit', function(e) {
    e.preventDefault();
    $.post('/parking/api/tickets.php', $(this).serialize(), function(resp) {
      if (resp.success) {
        showToast('Support ticket logged. Staff will review shortly.', 'success');
        $('#createTicketForm')[0].reset();
        loadPastTickets();
      } else {
        showToast(resp.error || 'Failed to submit ticket.', 'danger');
      }
    }, 'json');
  });

  // Load Past Customer Tickets
  function loadPastTickets() {
    $.getJSON('/parking/api/tickets.php', function(resp) {
      if (resp.success) {
        var html = '';
        if (resp.tickets.length === 0) {
          html = '<div style="text-align: center; color: var(--text-secondary); padding: 20px;">You have no open support tickets.</div>';
        } else {
          $.each(resp.tickets, function(i, t) {
            var statusBadge = t.status === 'resolved' ? 'badge-success' : 'badge-warning';
            var replyHtml = t.reply ? 
              `<div style="margin-top: 10px; padding: 10px; background: rgba(16,185,129,0.06); border-left: 2px solid var(--success); border-radius: var(--radius-sm); font-size: 12px; color: var(--text-primary);">
                <strong>Staff Response:</strong> ${t.reply}
               </div>` : '';
               
            html += `
              <div class="glass-panel" style="padding: 16px; margin-bottom: 12px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                  <h5 style="color: white;">${t.subject}</h5>
                  <span class="badge ${statusBadge}">${t.status}</span>
                </div>
                <p style="font-size: 13px; color: var(--text-secondary);">${t.message}</p>
                ${replyHtml}
                <div style="font-size: 10px; color: rgba(255,255,255,0.25); margin-top: 6px;">Logged on ${t.created_at}</div>
              </div>
            `;
          });
        }
        $('#userTicketsList').html(html);
      }
    });
  }

  // Load Notifications List
  function loadNotifications() {
    $.getJSON('/parking/api/notifications.php', function(resp) {
      if (resp.success) {
        var html = '';
        var unreadCount = 0;
        
        if (resp.notifications.length === 0) {
          html = '<div style="text-align: center; color: var(--text-secondary); padding: 30px;">Your alerts list is empty.</div>';
        } else {
          $.each(resp.notifications, function(i, n) {
            var isReadClass = n.is_read == 1 ? 'read' : '';
            if (n.is_read == 0) unreadCount++;
            
            html += `
              <div class="notification-item ${isReadClass}">
                <div class="notification-dot"></div>
                <div class="notification-text">
                  <h5>${n.title}</h5>
                  <p>${n.message}</p>
                  <div class="notification-time">${n.created_at}</div>
                </div>
              </div>
            `;
          });
        }
        
        // Show/hide unread badge in sidebar
        if (unreadCount > 0) {
          $('#notifyCount').text(unreadCount).show();
        } else {
          $('#notifyCount').hide();
        }
        
        $('#notifyListContainer').html(html);
      }
    });
  }

  // Mark all notifications read
  $('#clearNotifyBtn').on('click', function() {
    $.post('/parking/api/notifications.php', { action: 'mark_read' }, function(resp) {
      if (resp.success) {
        showToast('All notifications marked as read.', 'success');
        loadNotifications();
      }
    }, 'json');
  });

  // Periodically poll notifications (every 8 seconds) for alerts simulation
  setInterval(loadNotifications, 8000);

  // Initial load
  loadUserProfile();
  loadSlotsGrid();
  loadNotifications();
});
</script>
</body>
</html>
