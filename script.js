// ============================================
// script.js - Main JavaScript File
// Bike Rental Management System
// ============================================

// ============================================
// FORM VALIDATION - REGISTRATION
// ============================================
function validateRegisterForm() {
    const name     = document.getElementById('name').value.trim();
    const email    = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value;
    const confirm  = document.getElementById('confirm_password').value;

    if (name.length < 2) {
        showAlert('Please enter your full name (at least 2 characters).', 'error');
        return false;
    }

    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        showAlert('Please enter a valid email address.', 'error');
        return false;
    }

    if (password.length < 6) {
        showAlert('Password must be at least 6 characters long.', 'error');
        return false;
    }

    if (password !== confirm) {
        showAlert('Passwords do not match. Please re-enter.', 'error');
        return false;
    }

    return true;
}

// ============================================
// FORM VALIDATION - LOGIN
// ============================================
function validateLoginForm() {
    const email    = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value;

    if (!email) {
        showAlert('Please enter your email address.', 'error');
        return false;
    }

    if (!password) {
        showAlert('Please enter your password.', 'error');
        return false;
    }

    return true;
}

// ============================================
// BOOKING DATE VALIDATION & PRICE CALCULATOR
// ============================================
function initBookingForm() {
    const startDateInput = document.getElementById('start_date');
    const endDateInput   = document.getElementById('end_date');
    const pricePerDay    = parseFloat(document.getElementById('price_per_day')?.value || 0);

    // Set minimum date as today
    const today = new Date().toISOString().split('T')[0];
    if (startDateInput) startDateInput.min = today;
    if (endDateInput)   endDateInput.min   = today;

    // Update end date minimum when start date changes
    if (startDateInput) {
        startDateInput.addEventListener('change', function () {
            if (endDateInput) {
                endDateInput.min = this.value;
                // Reset end date if it's before start date
                if (endDateInput.value && endDateInput.value < this.value) {
                    endDateInput.value = '';
                }
            }
            calculatePrice();
        });
    }

    if (endDateInput) {
        endDateInput.addEventListener('change', calculatePrice);
    }
}

function calculatePrice() {
    const startDateInput = document.getElementById('start_date');
    const endDateInput   = document.getElementById('end_date');
    const pricePerDay    = parseFloat(document.getElementById('price_per_day')?.value || 0);
    const summaryDiv     = document.getElementById('price_summary');
    const totalInput     = document.getElementById('total_price');
    const daysSpan       = document.getElementById('calc_days');
    const totalSpan      = document.getElementById('calc_total');

    if (!startDateInput?.value || !endDateInput?.value) {
        if (summaryDiv) summaryDiv.style.display = 'none';
        return;
    }

    const start = new Date(startDateInput.value);
    const end   = new Date(endDateInput.value);

    if (end <= start) {
        showAlert('End date must be after start date.', 'error');
        endDateInput.value = '';
        if (summaryDiv) summaryDiv.style.display = 'none';
        return;
    }

    const diffTime = Math.abs(end - start);
    const days     = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
    const total    = days * pricePerDay;

    if (daysSpan)  daysSpan.textContent  = days + (days === 1 ? ' day' : ' days');
    if (totalSpan) totalSpan.textContent = '₹' + total.toFixed(2);
    if (totalInput) totalInput.value     = total.toFixed(2);
    if (summaryDiv) summaryDiv.style.display = 'block';
}

// ============================================
// VALIDATE BOOKING FORM BEFORE SUBMIT
// ============================================
function validateBookingForm() {
    const startDate  = document.getElementById('start_date').value;
    const endDate    = document.getElementById('end_date').value;
    const totalPrice = document.getElementById('total_price')?.value;

    if (!startDate) {
        showAlert('Please select a start date.', 'error');
        return false;
    }
    if (!endDate) {
        showAlert('Please select an end date.', 'error');
        return false;
    }

    const start = new Date(startDate);
    const end   = new Date(endDate);
    const today = new Date();
    today.setHours(0, 0, 0, 0);

    if (start < today) {
        showAlert('Start date cannot be in the past.', 'error');
        return false;
    }
    if (end <= start) {
        showAlert('End date must be after the start date.', 'error');
        return false;
    }
    if (!totalPrice || parseFloat(totalPrice) <= 0) {
        showAlert('Please make sure dates are selected correctly.', 'error');
        return false;
    }

    return true;
}

// ============================================
// ADMIN: BIKE FORM VALIDATION
// ============================================
function validateBikeForm() {
    const name  = document.getElementById('bike_name')?.value.trim();
    const price = document.getElementById('price_per_day')?.value;

    if (!name || name.length < 2) {
        showAlert('Please enter a valid bike name.', 'error');
        return false;
    }
    if (!price || parseFloat(price) <= 0) {
        showAlert('Please enter a valid price per day.', 'error');
        return false;
    }
    return true;
}

// ============================================
// SEARCH & FILTER BIKES (Client-side)
// ============================================
function initSearchFilter() {
    const searchInput  = document.getElementById('searchInput');
    const filterSelect = document.getElementById('priceFilter');

    if (searchInput) {
        searchInput.addEventListener('input', filterBikes);
    }
    if (filterSelect) {
        filterSelect.addEventListener('change', filterBikes);
    }
}

function filterBikes() {
    const searchTerm = document.getElementById('searchInput')?.value.toLowerCase() || '';
    const filter     = document.getElementById('priceFilter')?.value || 'all';
    const cards      = document.querySelectorAll('.bike-card-wrapper');
    let   visible    = 0;

    cards.forEach(function (card) {
        const name  = card.getAttribute('data-name')?.toLowerCase()  || '';
        const price = parseFloat(card.getAttribute('data-price') || 0);

        let matchSearch = name.includes(searchTerm);
        let matchPrice  = true;

        if (filter === 'low')    matchPrice = price <= 400;
        if (filter === 'mid')    matchPrice = price > 400 && price <= 800;
        if (filter === 'high')   matchPrice = price > 800;

        if (matchSearch && matchPrice) {
            card.style.display = '';
            visible++;
        } else {
            card.style.display = 'none';
        }
    });

    const noResults = document.getElementById('noResults');
    if (noResults) noResults.style.display = visible === 0 ? 'block' : 'none';
}

// ============================================
// ALERT / NOTIFICATION HELPER
// ============================================
function showAlert(message, type) {
    // Remove any existing alert
    const existing = document.getElementById('jsAlert');
    if (existing) existing.remove();

    const div = document.createElement('div');
    div.id = 'jsAlert';

    const icon  = type === 'error'   ? '❌' :
                  type === 'success' ? '✅' : 'ℹ️';
    const cls   = type === 'error'   ? 'alert-error-custom' :
                  type === 'success' ? 'alert-success-custom' : 'alert-info-custom';

    div.className = 'alert-custom ' + cls;
    div.innerHTML = '<span>' + icon + '</span> ' + message;
    div.style.cssText = 'position:fixed;top:80px;right:20px;z-index:9999;max-width:350px;animation:slideIn 0.3s ease';

    document.body.appendChild(div);

    setTimeout(function () {
        div.style.opacity = '0';
        div.style.transition = 'opacity 0.4s';
        setTimeout(function () { if (div.parentNode) div.remove(); }, 400);
    }, 4000);
}

// CSS animation for alert
const style = document.createElement('style');
style.textContent = '@keyframes slideIn{from{transform:translateX(100%);opacity:0}to{transform:translateX(0);opacity:1}}';
document.head.appendChild(style);

// ============================================
// ADMIN SIDEBAR TOGGLE (Mobile)
// ============================================
function toggleAdminSidebar() {
    const sidebar = document.getElementById('adminSidebar');
    if (sidebar) sidebar.classList.toggle('show');
}

// Close sidebar when clicking outside (mobile)
document.addEventListener('click', function (e) {
    const sidebar = document.getElementById('adminSidebar');
    const toggle  = document.getElementById('sidebarToggle');
    if (sidebar && toggle && !sidebar.contains(e.target) && !toggle.contains(e.target)) {
        sidebar.classList.remove('show');
    }
});

// ============================================
// CONFIRM DELETE
// ============================================
function confirmDelete(message) {
    return confirm(message || 'Are you sure you want to delete this? This action cannot be undone.');
}

// ============================================
// AUTO-HIDE PHP ALERTS AFTER 5 SECONDS
// ============================================
document.addEventListener('DOMContentLoaded', function () {
    const phpAlerts = document.querySelectorAll('.auto-hide-alert');
    phpAlerts.forEach(function (alert) {
        setTimeout(function () {
            alert.style.opacity    = '0';
            alert.style.transition = 'opacity 0.5s';
            setTimeout(function () { if (alert.parentNode) alert.style.display = 'none'; }, 500);
        }, 5000);
    });

    // Initialize booking form if present
    if (document.getElementById('start_date')) {
        initBookingForm();
    }

    // Initialize search/filter if present
    if (document.getElementById('searchInput') || document.getElementById('priceFilter')) {
        initSearchFilter();
    }
});
