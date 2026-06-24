<?php
require_once __DIR__ . '/../inc/functions.php';
$user = current_user();
if (!$user || ($user['role'] !== 'operator' && $user['role'] !== 'admin')) {
    header('Location: /parking/index.php');
    exit;
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Operator Dashboard - Smart Parking</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Smart Parking Operator Console">
  <link rel="stylesheet" href="/parking/assets/css/style.css">
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="/parking/assets/js/app.js"></script>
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
      <li class="nav-item active"><a href="#gates-sec" class="tab-link">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/></svg>
        Gate Barriers
      </a></li>
      <li class="nav-item"><a href="#map-sec" class="tab-link">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M1 6v16l7-4 8 4 7-4V2l-7 4-8-4-7 4zm7-2v12m8-8v12"/></svg>
        Parking Map
      </a></li>
      <li class="nav-item"><a href="#sensors-sec" class="tab-link">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><rect x="2" y="2" width="20" height="8" rx="2" ry="2"/><rect x="2" y="14" width="20" height="8" rx="2" ry="2"/><line x1="6" y1="6" x2="6.01" y2="6"/><line x1="6" y1="18" x2="6.01" y2="18"/></svg>
        IoT Sensors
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
        <h1 class="page-title">Operator Control Center</h1>
        <p class="page-subtitle">Real-time gate telemetry, LPR cameras, and sensor grids</p>
      </div>
      <div style="font-size: 13px; color: var(--text-secondary); text-align: right;">
        <span class="badge badge-info" id="liveClock">Loading clock...</span>
      </div>
    </div>

    <!-- 1. GATES / ANPR SIMULATOR SECTION -->
    <section id="gates-sec" class="page-section">
      <div class="glass-panel">
        <div class="panel-header">
          <h3 class="panel-title">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            Automatic Number Plate Recognition (ANPR) Gate Simulator
          </h3>
          <span class="badge badge-success">Telemetry: Connected</span>
        </div>

        <div class="gate-visual-wrapper" id="gatesContainer">
          <!-- Populated by JS -->
          <div class="loading-placeholder">Loading gate configurations...</div>
        </div>
      </div>
    </section>

    <!-- 2. PARKING LOT GRID MAP SECTION -->
    <section id="map-sec" class="page-section" style="display:none;">
      <div class="glass-panel">
        <div class="panel-header">
          <h3 class="panel-title">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><line x1="9" y1="3" x2="9" y2="21"/><line x1="15" y1="3" x2="15" y2="21"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="3" y1="15" x2="21" y2="15"/></svg>
            Interactive Slots Grid Map
          </h3>
          <div style="display: flex; gap: 8px;">
            <button class="btn btn-secondary btn-sm" id="reloadSlotsBtn">Refresh Grid</button>
          </div>
        </div>

        <div id="slotsMapContainer">
          <!-- Populated by JS -->
        </div>
      </div>
    </section>

    <!-- 3. IoT DEVICE DIAGNOSTICS SECTION -->
    <section id="sensors-sec" class="page-section" style="display:none;">
      <div class="glass-panel">
        <div class="panel-header">
          <h3 class="panel-title">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
            IoT Sensor Diagnostics & Health Status
          </h3>
        </div>

        <div class="table-responsive">
          <table class="custom-table">
            <thead>
              <tr>
                <th>Sensor ID</th>
                <th>Assigned Slot</th>
                <th>Level</th>
                <th>Sensor Type</th>
                <th>Status</th>
                <th>Battery Level</th>
                <th>Current Reading</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody id="sensorsTableBody">
              <!-- Populated by JS -->
            </tbody>
          </table>
        </div>
      </div>
    </section>
  </main>
</div>

<!-- Page script logic -->
<script>
$(function() {
  // Real-time Clock
  setInterval(function() {
    var now = new Date();
    $('#liveClock').text(now.toLocaleDateString() + ' ' + now.toLocaleTimeString());
  }, 1000);

  // Tab switching
  $('.tab-link').on('click', function(e) {
    e.preventDefault();
    $('.tab-link').closest('li').removeClass('active');
    $(this).closest('li').addClass('active');
    
    var target = $(this).attr('href');
    $('.page-section').hide();
    $(target).fadeIn(200);
    
    if (target === '#map-sec') {
      loadSlotsMap();
    } else if (target === '#sensors-sec') {
      loadSensorsData();
    } else if (target === '#gates-sec') {
      loadGatesData();
    }
  });

  // Load Gate Data & ANPR panel
  function loadGatesData() {
    $.getJSON('/parking/api/gates.php', function(data) {
      var html = '';
      $.each(data, function(i, gate) {
        var direction = gate.type === 'entry' ? 'Inbound' : 'Outbound';
        var borderClass = gate.type === 'entry' ? 'info' : 'warning';
        var gateOpenClass = gate.status === 'open' ? 'open' : 'closed';
        
        html += `
          <div class="gate-card ${gateOpenClass}" data-id="${gate.id}">
            <span class="badge badge-${borderClass}">${direction} Gate</span>
            <h4 style="margin: 10px 0 6px 0; color: white;">${gate.name}</h4>
            <div style="font-size: 11px; color: var(--text-secondary); margin-bottom: 15px;">Status: <strong class="gate-status-text">${gate.status.toUpperCase()}</strong></div>
            
            <div class="gate-barrier-visual"></div>
            
            <form class="anpr-scan-form" style="margin-top: 15px;">
              <input type="hidden" name="gate_id" value="${gate.id}">
              <div class="form-group" style="margin-bottom: 10px;">
                <input class="form-input" name="plate" placeholder="Enter Vehicle Plate (e.g. MH12AB1234)" style="max-width: 100%; border-radius: var(--radius-sm); font-size: 13px;" required>
              </div>
              <div style="display: flex; gap: 8px;">
                <button type="submit" class="btn btn-primary btn-sm" style="flex: 1;">Trigger ANPR</button>
                <button type="button" class="btn btn-secondary btn-sm manual-override-btn" data-id="${gate.id}">Manual Override</button>
              </div>
            </form>
          </div>
        `;
      });
      $('#gatesContainer').html(html);
    });
  }

  // Load interactive slots map
  function loadSlotsMap() {
    $.getJSON('/parking/api/slots.php', function(data) {
      // Group slots by floor
      var floors = {};
      $.each(data, function(i, slot) {
        var fName = slot.floor_name || 'Ground Floor';
        if (!floors[fName]) {
          floors[fName] = [];
        }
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
            <div class="slot-card ${occupiedClass} ${typeClass}" data-id="${s.id}">
              <div class="slot-status"></div>
              <div class="slot-name">${s.slot_name}</div>
              <div class="slot-type">${s.type}</div>
              <div class="slot-price">$${s.hourly_rate}/hr</div>
              <button class="btn btn-secondary btn-sm toggle-slot-occupancy-btn" data-id="${s.id}" data-occupied="${s.is_occupied}" style="margin-top: 8px; font-size: 11px; padding: 4px 8px;">
                ${s.is_occupied == 1 ? 'Mark Free' : 'Mark Occupied'}
              </button>
            </div>
          `;
        });
        
        html += `</div></div>`;
      });
      
      $('#slotsMapContainer').html(html);
    });
  }

  // Load Sensors Data Table
  function loadSensorsData() {
    $.getJSON('/parking/api/sensors.php', function(data) {
      var html = '';
      $.each(data, function(i, s) {
        var statusBadge = s.status === 'active' ? 'success' : 'danger';
        var batteryWarning = s.battery_level <= 90 ? 'low-battery' : '';
        var readingBadge = s.last_value === 'occupied' ? 'danger' : 'success';
        
        html += `
          <tr class="sensor-device-row ${batteryWarning}">
            <td style="font-weight: 600; color: white;">#${s.id}</td>
            <td>Slot ${s.slot_name}</td>
            <td>${s.floor_name}</td>
            <td><span class="badge badge-primary">${s.type.toUpperCase()}</span></td>
            <td><span class="badge badge-${statusBadge}">${s.status}</span></td>
            <td>
              <div class="sensor-battery">
                <div class="battery-icon">
                  <div class="battery-level-fill" style="width: ${s.battery_level}%;"></div>
                </div>
                <span>${s.battery_level}%</span>
              </div>
            </td>
            <td><span class="badge badge-${readingBadge}">${s.last_value.toUpperCase()}</span></td>
            <td>
              <button class="btn btn-secondary btn-sm toggle-health-btn" data-id="${s.id}">
                Toggle Health
              </button>
            </td>
          </tr>
        `;
      });
      $('#sensorsTableBody').html(html);
    });
  }

  // Initial load
  loadGatesData();

  // ANPR trigger handler
  $(document).on('submit', '.anpr-scan-form', function(e) {
    e.preventDefault();
    var form = $(this);
    var gateCard = form.closest('.gate-card');
    var gateId = form.find('input[name="gate_id"]').val();
    var plate = form.find('input[name="plate"]').val();
    
    $.post('/parking/api/gates.php', { action: 'scan_anpr', gate_id: gateId, plate: plate }, function(resp) {
      if (resp.success) {
        showToast(resp.message, 'success');
        
        // Open the mechanical barrier visually
        gateCard.removeClass('closed').addClass('open');
        gateCard.find('.gate-status-text').text('OPEN');
        
        form.find('input[name="plate"]').val('');
        
        // Auto-close barrier after 5 seconds
        setTimeout(function() {
          $.post('/parking/api/gates.php', { action: 'toggle_gate', gate_id: gateId }, function(res) {
            if (res.success) {
              gateCard.removeClass('open').addClass('closed');
              gateCard.find('.gate-status-text').text('CLOSED');
              showToast('Gate barrier automatically closed.', 'info');
            }
          });
        }, 5000);
      } else {
        showToast(resp.error || 'Access Denied: Plate check failed.', 'danger');
      }
    }, 'json').fail(function() {
      showToast('Connection error during plate check.', 'danger');
    });
  });

  // Manual Gate Override
  $(document).on('click', '.manual-override-btn', function() {
    var id = $(this).data('id');
    var gateCard = $(this).closest('.gate-card');
    
    $.post('/parking/api/gates.php', { action: 'toggle_gate', gate_id: id }, function(resp) {
      if (resp.success) {
        if (resp.status === 'open') {
          gateCard.removeClass('closed').addClass('open');
          gateCard.find('.gate-status-text').text('OPEN');
          showToast('Barrier raised (Manual Override)', 'warning');
        } else {
          gateCard.removeClass('open').addClass('closed');
          gateCard.find('.gate-status-text').text('CLOSED');
          showToast('Barrier lowered (Manual Override)', 'info');
        }
      }
    }, 'json');
  });

  // Toggle sensor health status
  $(document).on('click', '.toggle-health-btn', function() {
    var sensorId = $(this).data('id');
    $.post('/parking/api/sensors.php', { action: 'toggle_health', sensor_id: sensorId }, function(resp) {
      if (resp.success) {
        showToast('Sensor status updated: ' + resp.status, 'success');
        loadSensorsData();
      }
    }, 'json');
  });

  // Toggle slot occupancy
  $(document).on('click', '.toggle-slot-occupancy-btn', function(e) {
    e.stopPropagation();
    var slotId = $(this).data('id');
    var isOccupied = $(this).data('occupied');
    
    // We update this via sensor simulation endpoint
    // Find the sensor associated with slotId
    $.getJSON('/parking/api/sensors.php', function(sensors) {
      var sensor = sensors.find(function(s) { return s.slot_id == slotId; });
      if (sensor) {
        var newVal = (isOccupied == 1) ? 'free' : 'occupied';
        $.post('/parking/api/sensors.php', { action: 'simulate_occupancy', sensor_id: sensor.id, value: newVal }, function(resp) {
          if (resp.success) {
            showToast('Slot status changed to ' + newVal, 'success');
            loadSlotsMap();
          }
        }, 'json');
      } else {
        showToast('Sensor interface not found for this slot.', 'danger');
      }
    });
  });

  $('#reloadSlotsBtn').on('click', function() {
    loadSlotsMap();
  });
});
</script>
</body>
</html>
