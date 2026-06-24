<?php
require_once __DIR__ . '/../inc/functions.php';
require_role('admin');
$user = current_user();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Admin Dashboard - Smart Parking</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="/parking/assets/css/style.css">
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <!-- Load Chart.js for beautiful reporting analytics graphs -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script src="/parking/assets/js/app.js"></script>
  <style>
    .charts-row {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 24px;
      margin-bottom: 32px;
    }
    .chart-container {
      background: var(--card-bg);
      border: 1px solid var(--card-border);
      border-radius: var(--radius-md);
      padding: 20px;
      height: 320px;
      position: relative;
    }
    @media (max-width: 768px) {
      .charts-row {
        grid-template-columns: 1fr;
      }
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
      <li class="nav-item active"><a href="#analytics-sec" class="tab-link">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M18 20V10M12 20V4M6 20v-6"/></svg>
        Analytics
      </a></li>
      <li class="nav-item"><a href="#slots-sec" class="tab-link">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><line x1="9" y1="3" x2="9" y2="21"/><line x1="15" y1="3" x2="15" y2="21"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="3" y1="15" x2="21" y2="15"/></svg>
        Manage Slots
      </a></li>
      <li class="nav-item"><a href="#tickets-sec" class="tab-link">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
        Support Helpdesk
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
        <h1 class="page-title">Admin Command Panel</h1>
        <p class="page-subtitle">Configure slot pricing, inspect business metrics, and manage support tickets</p>
      </div>
      <div>
        <span class="badge badge-primary">System Online</span>
      </div>
    </div>

    <!-- 1. ANALYTICS & METRICS SECTION -->
    <section id="analytics-sec" class="page-section">
      <!-- KPI Metric Cards -->
      <div class="grid-metrics">
        <div class="card-metric info">
          <div class="metric-icon">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><line x1="9" y1="3" x2="9" y2="21"/><line x1="15" y1="3" x2="15" y2="21"/><line x1="3" y1="9" x2="21" y2="9"/></svg>
          </div>
          <div class="metric-details">
            <h4>Total Spaces</h4>
            <div class="metric-value" id="kpiTotalSlots">--</div>
          </div>
        </div>

        <div class="card-metric warning">
          <div class="metric-icon">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
          </div>
          <div class="metric-details">
            <h4>Occupancy Rate</h4>
            <div class="metric-value" id="kpiOccupancyRate">--</div>
          </div>
        </div>

        <div class="card-metric success">
          <div class="metric-icon">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
          </div>
          <div class="metric-details">
            <h4>Total Revenue</h4>
            <div class="metric-value" id="kpiRevenue">--</div>
          </div>
        </div>

        <div class="card-metric danger">
          <div class="metric-icon">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
          </div>
          <div class="metric-details">
            <h4>Open Tickets</h4>
            <div class="metric-value" id="kpiTickets">--</div>
          </div>
        </div>
      </div>

      <!-- Charts Grid -->
      <div class="charts-row">
        <div class="chart-container">
          <h4 style="margin-bottom: 15px; color: white;">Revenue by Vehicle / Slot Category</h4>
          <canvas id="revenuePieChart"></canvas>
        </div>
        <div class="chart-container">
          <h4 style="margin-bottom: 15px; color: white;">Hourly Booking Peaks (Distribution)</h4>
          <canvas id="peaksBarChart"></canvas>
        </div>
      </div>
    </section>

    <!-- 2. SLOTS CONFIGURATION SECTION -->
    <section id="slots-sec" class="page-section" style="display:none;">
      <!-- Add Slot Panel -->
      <div class="glass-panel">
        <div class="panel-header">
          <h3 class="panel-title">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Add New Parking Slot
          </h3>
        </div>
        
        <form id="addSlotForm">
          <input type="hidden" name="action" value="create">
          <input type="hidden" name="lot_id" value="1">
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Slot Name / Identifier</label>
              <input class="form-input" name="slot_name" placeholder="e.g. VIP-105, A-103" required>
            </div>
            <div class="form-group">
              <label class="form-label">Parking Floor Location</label>
              <select class="form-input" name="floor_name">
                <option value="Ground Floor">Ground Floor</option>
                <option value="First Floor">First Floor</option>
                <option value="Second Floor">Second Floor</option>
              </select>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Slot Category</label>
              <select class="form-input" name="type" id="slotTypeSelect">
                <option value="car">Car (Standard)</option>
                <option value="bike">Bike (Standard)</option>
                <option value="ev">EV Charging Bay</option>
                <option value="vip">VIP Reserved</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Hourly Base Rate ($)</label>
              <input type="number" step="0.50" class="form-input" name="hourly_rate" id="slotRateInput" value="10.00" required>
            </div>
          </div>
          <button type="submit" class="btn btn-primary">Create Slot & Sensor</button>
        </form>
      </div>

      <!-- Manage Slots List -->
      <div class="glass-panel">
        <div class="panel-header">
          <h3 class="panel-title">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
            Seeded Slots Configuration Table
          </h3>
        </div>
        
        <div class="table-responsive">
          <table class="custom-table">
            <thead>
              <tr>
                <th>Slot ID</th>
                <th>Name</th>
                <th>Floor</th>
                <th>Category</th>
                <th>Hourly Rate</th>
                <th>Occupancy Status</th>
                <th>IoT Sensor Type</th>
                <th>Battery</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody id="slotsTableBody">
              <!-- Populated by JS -->
            </tbody>
          </table>
        </div>
      </div>
    </section>

    <!-- 3. CUSTOMER HELPDESK TICKETS SECTION -->
    <section id="tickets-sec" class="page-section" style="display:none;">
      <div class="glass-panel">
        <div class="panel-header">
          <h3 class="panel-title">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
            Active Support Inquiries
          </h3>
        </div>
        
        <div id="ticketsContainer">
          <!-- Populated by JS -->
          <div class="loading-placeholder">No support inquiries found.</div>
        </div>
      </div>
    </section>
  </main>
</div>

<!-- Modal Dialog for Support Ticket Resolution -->
<div class="modal-overlay" id="ticketModal">
  <div class="modal-content">
    <button class="modal-close">&times;</button>
    <h3 style="margin-bottom: 20px; color: white;">Respond to Ticket</h3>
    <form id="ticketReplyForm">
      <input type="hidden" name="action" value="resolve">
      <input type="hidden" name="ticket_id" id="modalTicketId">
      
      <div class="form-group">
        <label class="form-label">User Query</label>
        <blockquote id="modalTicketQuery" style="background: rgba(0,0,0,0.2); padding: 12px; border-radius: var(--radius-sm); border-left: 3px solid var(--primary); font-size: 13px; color: var(--text-secondary);"></blockquote>
      </div>
      
      <div class="form-group">
        <label class="form-label">Support Response / Reply</label>
        <textarea name="reply" class="form-input" style="height: 120px; resize: vertical;" placeholder="Provide resolving instructions..." required></textarea>
      </div>
      
      <div style="display: flex; gap: 8px; justify-content: flex-end;">
        <button type="button" class="btn btn-secondary btn-close-modal">Cancel</button>
        <button type="submit" class="btn btn-success">Send Response</button>
      </div>
    </form>
  </div>
</div>

<script>
$(function() {
  // Navigation
  $('.tab-link').on('click', function(e) {
    e.preventDefault();
    $('.tab-link').closest('li').removeClass('active');
    $(this).closest('li').addClass('active');
    
    var target = $(this).attr('href');
    $('.page-section').hide();
    $(target).fadeIn(200);
    
    if (target === '#slots-sec') {
      loadSlotsTable();
    } else if (target === '#tickets-sec') {
      loadTicketsData();
    } else if (target === '#analytics-sec') {
      loadReportsData();
    }
  });

  // Automatically adjust default rates based on selected slot category
  $('#slotTypeSelect').on('change', function() {
    var rates = { car: '10.00', bike: '5.00', ev: '15.00', vip: '25.00' };
    $('#slotRateInput').val(rates[$(this).val()]);
  });

  // Chart References
  var revenueChart = null;
  var peaksChart = null;

  // Load Admin reports metrics and draw charts
  function loadReportsData() {
    $.getJSON('/parking/api/reports.php', function(resp) {
      if (resp.success) {
        // Update KPI values
        var metrics = resp.metrics;
        $('#kpiTotalSlots').text(metrics.total_slots);
        
        var rate = metrics.total_slots > 0 ? ((metrics.occupied_slots / metrics.total_slots) * 100).toFixed(0) : '0';
        $('#kpiOccupancyRate').text(rate + '%');
        $('#kpiRevenue').text(formatCurrency(metrics.total_revenue));
        $('#kpiTickets').text(metrics.active_tickets);

        // Chart 1: Revenue Pie Chart
        var revData = resp.revenue_by_type;
        var pieCtx = document.getElementById('revenuePieChart').getContext('2d');
        if (revenueChart) revenueChart.destroy();
        revenueChart = new Chart(pieCtx, {
          type: 'pie',
          data: {
            labels: ['Car Slots', 'Bike Slots', 'EV Charging', 'VIP Reserved'],
            datasets: [{
              data: [revData.car, revData.bike, revData.ev, revData.vip],
              backgroundColor: ['#6366f1', '#06b6d4', '#a855f7', '#f59e0b'],
              borderWidth: 0
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
              legend: {
                position: 'right',
                labels: { color: '#9ca3af', font: { family: 'Inter' } }
              }
            }
          }
        });

        // Chart 2: Hourly Bookings Peaks
        var hourData = resp.hourly_distribution;
        var barCtx = document.getElementById('peaksBarChart').getContext('2d');
        var labels = Array.from({length: 24}, (_, i) => i + ':00');
        if (peaksChart) peaksChart.destroy();
        peaksChart = new Chart(barCtx, {
          type: 'bar',
          data: {
            labels: labels,
            datasets: [{
              label: 'Bookings Count',
              data: hourData,
              backgroundColor: 'rgba(99, 102, 241, 0.65)',
              borderColor: '#6366f1',
              borderWidth: 1
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
              x: { grid: { display: false }, ticks: { color: '#9ca3af' } },
              y: { grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { color: '#9ca3af', stepSize: 1 } }
            }
          }
        });
      }
    });
  }

  // Load and Render Slots Management Table
  function loadSlotsTable() {
    $.getJSON('/parking/api/slots.php', function(data) {
      var html = '';
      $.each(data, function(i, s) {
        var statusBadge = s.is_occupied == 1 ? 'badge-danger' : 'badge-success';
        var statusLabel = s.is_occupied == 1 ? 'Occupied' : 'Free';
        var sensorType = s.sensor_type ? s.sensor_type.toUpperCase() : 'N/A';
        var sensorBattery = s.battery_level !== null ? s.battery_level + '%' : '--';
        
        html += `
          <tr>
            <td style="font-weight: 600; color: white;">#${s.id}</td>
            <td>${s.slot_name}</td>
            <td>${s.floor_name}</td>
            <td><span class="badge badge-primary">${s.type.toUpperCase()}</span></td>
            <td>$${parseFloat(s.hourly_rate).toFixed(2)}</td>
            <td><span class="badge ${statusBadge}">${statusLabel}</span></td>
            <td><span class="badge badge-info">${sensorType}</span></td>
            <td style="font-size: 13px;">${sensorBattery}</td>
            <td>
              <button class="btn btn-danger btn-sm delete-slot-btn" data-id="${s.id}">Delete</button>
            </td>
          </tr>
        `;
      });
      $('#slotsTableBody').html(html);
    });
  }

  // Load Support Tickets
  function loadTicketsData() {
    $.getJSON('/parking/api/tickets.php', function(resp) {
      if (resp.success) {
        var html = '';
        if (resp.tickets.length === 0) {
          html = '<div style="text-align: center; color: var(--text-secondary); padding: 30px;">No support inquiries submitted.</div>';
        } else {
          $.each(resp.tickets, function(i, t) {
            var statusBadge = t.status === 'resolved' ? 'badge-success' : 'badge-warning';
            var replySection = t.reply ? 
              `<div style="margin-top: 10px; padding: 10px; background: rgba(0,0,0,0.15); border-radius: var(--radius-sm); border-left: 2px solid var(--success); font-size: 13px;">
                <strong>Staff Response:</strong> ${t.reply}
               </div>` : 
              `<div style="margin-top: 12px; display: flex; justify-content: flex-end;">
                <button class="btn btn-primary btn-sm respond-ticket-btn" data-id="${t.id}" data-message="${t.message}">Reply & Resolve</button>
               </div>`;
               
            html += `
              <div class="glass-panel" style="padding: 20px; margin-bottom: 16px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                  <h4 style="color: white; font-size: 15px;">${t.subject}</h4>
                  <span class="badge ${statusBadge}">${t.status}</span>
                </div>
                <p style="font-size: 13px; color: var(--text-secondary); line-height: 1.4;">${t.message}</p>
                <div style="font-size: 11px; color: rgba(255,255,255,0.3); margin-top: 6px;">Submitted by ${t.user_name} (${t.user_email}) on ${t.created_at}</div>
                ${replySection}
              </div>
            `;
          });
        }
        $('#ticketsContainer').html(html);
      }
    });
  }

  // Initial load
  loadReportsData();

  // Create slot form handler
  $('#addSlotForm').on('submit', function(e) {
    e.preventDefault();
    $.post('/parking/api/slots.php', $(this).serialize(), function(resp) {
      if (resp.success) {
        showToast('New parking slot and IoT sensor registered successfully.', 'success');
        $('#addSlotForm')[0].reset();
        $('#slotTypeSelect').trigger('change');
        loadSlotsTable();
      } else {
        showToast(resp.error || 'Failed to add slot.', 'danger');
      }
    }, 'json');
  });

  // Delete slot handler
  $(document).on('click', '.delete-slot-btn', function() {
    if (!confirm('Are you sure you want to delete this parking slot? This will also remove sensor metrics.')) return;
    var id = $(this).data('id');
    $.post('/parking/api/slots.php', { action: 'delete', slot_id: id }, function(resp) {
      if (resp.success) {
        showToast('Slot removed successfully.', 'success');
        loadSlotsTable();
      } else {
        showToast(resp.error || 'Failed to delete slot.', 'danger');
      }
    }, 'json');
  });

  // Reply ticket modal trigger
  $(document).on('click', '.respond-ticket-btn', function() {
    var id = $(this).data('id');
    var msg = $(this).data('message');
    
    $('#modalTicketId').val(id);
    $('#modalTicketQuery').text(msg);
    openModal('ticketModal');
  });

  // Reply ticket form submit
  $('#ticketReplyForm').on('submit', function(e) {
    e.preventDefault();
    $.post('/parking/api/tickets.php', $(this).serialize(), function(resp) {
      if (resp.success) {
        showToast('Support reply saved and client notified.', 'success');
        closeModal('ticketModal');
        $('#ticketReplyForm')[0].reset();
        loadTicketsData();
      } else {
        showToast(resp.error || 'Failed to resolve ticket.', 'danger');
      }
    }, 'json');
  });
});
</script>
</body>
</html>
