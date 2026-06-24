$(function() {
  
  // Custom Toast Alert System
  window.showToast = function(message, type = 'info') {
    // Remove existing toast if visible
    $('.alert-toast').remove();
    
    // Create new toast container
    $('<div class="alert-toast ' + type + '">' +
        '<div class="toast-content">' + message + '</div>' +
      '</div>').appendTo('body');
      
    // Trigger animation
    setTimeout(function() {
      $('.alert-toast').addClass('active');
    }, 50);
    
    // Auto remove after 4.5 seconds
    setTimeout(function() {
      $('.alert-toast').removeClass('active');
      setTimeout(function() {
        $('.alert-toast').remove();
      }, 300);
    }, 4500);
  };

  // Switch between Login and Register tabs on Landing Page
  $('#showReg').on('click', function(e) {
    e.preventDefault();
    $('#loginSection').hide();
    $('#regSection').show();
  });
  
  $('#showLogin').on('click', function(e) {
    e.preventDefault();
    $('#regSection').hide();
    $('#loginSection').show();
  });

  // Login action handler
  $('#loginForm').on('submit', function(e) {
    e.preventDefault();
    var formData = $(this).serialize() + '&action=login';
    
    $.post('/parking/api/auth.php', formData, function(resp) {
      if (resp.success) {
        showToast('Login successful! Redirecting...', 'success');
        setTimeout(function() {
          if (resp.role === 'admin') {
            window.location = '/parking/admin/dashboard.php';
          } else if (resp.role === 'operator') {
            window.location = '/parking/operator/dashboard.php';
          } else {
            window.location = '/parking/customer/dashboard.php';
          }
        }, 1000);
      } else {
        showToast(resp.error || 'Login failed. Please check your credentials.', 'danger');
      }
    }, 'json').fail(function() {
      showToast('Error connecting to authentication endpoint.', 'danger');
    });
  });

  // Registration action handler
  $('#regForm').on('submit', function(e) {
    e.preventDefault();
    var formData = $(this).serialize() + '&action=register';
    
    $.post('/parking/api/auth.php', formData, function(resp) {
      if (resp.success) {
        showToast('Registration successful! You can now log in.', 'success');
        $('#regForm')[0].reset();
        setTimeout(function() {
          $('#showLogin').trigger('click');
        }, 1200);
      } else {
        showToast(resp.error || 'Registration failed.', 'danger');
      }
    }, 'json').fail(function() {
      showToast('Error connecting to register endpoint.', 'danger');
    });
  });

  // Logout action handler
  $(document).on('click', '#logoutBtn, .logout-link', function(e) {
    e.preventDefault();
    $.post('/parking/api/auth.php', { action: 'logout' }, function() {
      showToast('Log out successful! Returning to homepage.', 'success');
      setTimeout(function() {
        window.location = '/parking/index.php';
      }, 800);
    }, 'json');
  });

  // Universal Modal handlers
  window.openModal = function(modalId) {
    $('#' + modalId).css('display', 'flex').hide().fadeIn(200, function() {
      $(this).addClass('active');
    });
  };
  
  window.closeModal = function(modalId) {
    $('#' + modalId).removeClass('active').fadeOut(200);
  };
  
  // Close buttons inside modals
  $(document).on('click', '.modal-close, .btn-close-modal', function() {
    var modal = $(this).closest('.modal-overlay');
    closeModal(modal.attr('id'));
  });

  // Global helper for formatting Currency
  window.formatCurrency = function(val) {
    return '$' + parseFloat(val).toFixed(2);
  };
  
});
