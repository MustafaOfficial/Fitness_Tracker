/**
 * Main JavaScript File
 * Personal Fitness Tracker
 */

document.addEventListener('DOMContentLoaded', function() {
    const tabletTables = document.querySelectorAll('table.table-cards'); // Retain the original table references even when temporarily showing columns.
    if (tabletTables.length) { // Avoid registering layout listeners on pages without admin tables.
        const tablet = window.matchMedia('(min-width: 769px) and (max-width: 1024px)'); // Preserve the phone cards and desktop defaults.
        function fitAdminTables() { // Recheck real column widths because names, dates and action buttons vary by list.
            tabletTables.forEach(table => { // Measure each table against its own content panel.
                table.classList.toggle('table-cards', !tablet.matches); // Restore normal columns for measurement only on tablets.
                if (tablet.matches && table.getBoundingClientRect().width > table.parentElement.getBoundingClientRect().width) { // Check fractional overflow before painting.
                    table.classList.add('table-cards'); // Reuse labeled rows so no field or action is clipped.
                } // Keep the compact table when its columns fit.
            }); // Finish measuring the admin panels.
        } // End tablet layout selection.
        fitAdminTables(); // Choose the initial layout before the first interaction.
        document.fonts.ready.then(fitAdminTables); // Recheck when icon fonts reach their final widths.
        window.addEventListener('resize', fitAdminTables); // Restore the correct layout on rotation and breakpoint changes.
    } // Leave other tables untouched.
    
    // Mobile Menu Toggle
    const mobileMenuToggle = document.querySelector('.mobile-menu-toggle');
    const navMenu = document.querySelector('.nav-menu');
    
    if (mobileMenuToggle && navMenu) {
        mobileMenuToggle.addEventListener('click', function() {
            navMenu.classList.toggle('active');
            this.setAttribute('aria-expanded', navMenu.classList.contains('active')); // Announce the panel state after touch or keyboard activation.
            
            // Change icon
            const icon = this.querySelector('i');
            if (navMenu.classList.contains('active')) {
                icon.classList.remove('fa-bars');
                icon.classList.add('fa-times');
            } else {
                icon.classList.remove('fa-times');
                icon.classList.add('fa-bars');
            }
        });
    }
    
    // User Dropdown Toggle (works on all screen sizes)
    const userMenuToggle = document.querySelector('.user-menu-toggle');
    const userDropdown = document.querySelector('.user-dropdown');
    
    if (userMenuToggle && userDropdown) {
        userMenuToggle.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            userDropdown.classList.toggle('active');
            if (mobile.matches) this.setAttribute('aria-expanded', userDropdown.classList.contains('active')); // Track the tap-controlled account panel only.
        });
    }
    
    const mobile = window.matchMedia('(max-width: 1024px)'); // Match the navigation breakpoint to avoid changing desktop interactions.
    function resetPanels() { // Clear stale disclosure states on rotation or window resize.
        if (navMenu?.classList.contains('active')) mobileMenuToggle.click(); // Reuse the toggle so its icon and state stay synchronized.
        userDropdown?.classList.remove('active'); // Close the nested panel when the navigation mode changes.
        if (mobile.matches) userMenuToggle?.setAttribute('aria-expanded', 'false'); // Start the touch panel collapsed.
        else userMenuToggle?.removeAttribute('aria-expanded'); // Desktop hover can expose the panel independently of clicks.
    } // End breakpoint reset.
    resetPanels(); // Initialize account state on first load.
    mobile.addEventListener('change', resetPanels); // Restore native desktop behavior when leaving the mobile layout.
    navMenu?.addEventListener('keydown', function(e) { // Handle keys inside the collapsible links only.
        if (!mobile.matches) return; // Preserve desktop keyboard behavior.
        if (e.key === ' ' && e.target === userMenuToggle) { // Space complements the link's native Enter action.
            e.preventDefault(); // Avoid scrolling the page while opening the account panel.
            userMenuToggle.click(); // Share the normal toggle and accessibility updates.
        } // End Space handling.
    }); // End navigation key handling.
    document.addEventListener('keydown', function(e) { // Allow dismissal from the button or any open panel.
        if (e.key !== 'Escape' || !mobile.matches || !navMenu?.classList.contains('active')) return; // Leave unrelated shortcuts alone.
        if (userDropdown?.classList.contains('active')) { // Dismiss the innermost open layer first.
            userMenuToggle.click(); // Collapse account links before returning focus.
            userMenuToggle.focus(); // Keep keyboard navigation inside the main panel.
        } else { // Close the main panel when the account panel is already hidden.
            mobileMenuToggle.click(); // Reset the icon and expanded state together.
            mobileMenuToggle.focus(); // Return focus to a visible control.
        } // End focus restoration.
    }); // End mobile Escape handling.

    // Close menus when clicking outside
    document.addEventListener('click', function(e) {
        // Close mobile nav menu
        if (navMenu && !e.target.closest('.navbar')) {
            navMenu.classList.remove('active');
            mobileMenuToggle?.setAttribute('aria-expanded', 'false'); // Reflect outside dismissal for screen readers.
            const icon = mobileMenuToggle?.querySelector('i');
            if (icon) {
                icon.classList.remove('fa-times');
                icon.classList.add('fa-bars');
            }
        }
        
        // Close user dropdown when clicking outside of it
        if (userDropdown && !e.target.closest('.user-dropdown')) {
            userDropdown.classList.remove('active');
            if (mobile.matches) userMenuToggle.setAttribute('aria-expanded', 'false'); // Keep the nested state consistent on outside taps.
        }
    });
    
    // Form Validation
    const forms = document.querySelectorAll('form[data-validate]');
    forms.forEach(function(form) {
        form.addEventListener('submit', function(e) {
            if (!validateForm(form)) {
                e.preventDefault();
            }
        });
    });
    
    // Confirm Delete Actions
    const deleteButtons = document.querySelectorAll('[data-confirm]');
    deleteButtons.forEach(function(button) {
        button.addEventListener('click', function(e) {
            const message = this.getAttribute('data-confirm') || 'Are you sure you want to delete this?';
            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });
    
    // Auto-hide alerts
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(function(alert) {
        setTimeout(function() {
            fadeOut(alert);
        }, 5000);
    });
    
    // Alert close buttons
    const alertCloses = document.querySelectorAll('.alert-close');
    alertCloses.forEach(function(closeBtn) {
        closeBtn.addEventListener('click', function() {
            fadeOut(this.closest('.alert'));
        });
    });
    
    // Character counter for textareas
    const textareas = document.querySelectorAll('textarea[data-max-length]');
    textareas.forEach(function(textarea) {
        const maxLength = textarea.getAttribute('data-max-length');
        const counter = document.createElement('div');
        counter.className = 'char-counter';
        counter.style.textAlign = 'right';
        counter.style.fontSize = '0.875rem';
        counter.style.color = '#6b7280';
        counter.style.marginTop = '0.25rem';
        textarea.parentNode.insertBefore(counter, textarea.nextSibling);
        
        function updateCounter() {
            const length = textarea.value.length;
            counter.textContent = length + ' / ' + maxLength;
            if (length > maxLength) {
                counter.style.color = '#ef4444';
            } else {
                counter.style.color = '#6b7280';
            }
        }
        
        updateCounter();
        textarea.addEventListener('input', updateCounter);
    });
    
    // Password visibility toggle
    const passwordToggles = document.querySelectorAll('[data-toggle-password]');
    passwordToggles.forEach(function(toggle) {
        toggle.addEventListener('click', function() {
            const targetId = this.getAttribute('data-toggle-password');
            const passwordInput = document.getElementById(targetId);
            
            if (passwordInput) {
                if (passwordInput.type === 'password') {
                    passwordInput.type = 'text';
                    this.innerHTML = '<i class="fas fa-eye-slash"></i>';
                } else {
                    passwordInput.type = 'password';
                    this.innerHTML = '<i class="fas fa-eye"></i>';
                }
            }
        });
    });
    
    // Table row click (for mobile)
    const tableRows = document.querySelectorAll('[data-href]');
    tableRows.forEach(function(row) {
        row.style.cursor = 'pointer';
        row.addEventListener('click', function() {
            window.location.href = this.getAttribute('data-href');
        });
    });
});

/**
 * Form Validation Function
 */
function validateForm(form) {
    let isValid = true;
    const inputs = form.querySelectorAll('[required]');
    
    inputs.forEach(function(input) {
        const errorElement = input.parentNode.querySelector('.form-error');
        
        // Clear previous errors
        input.classList.remove('error');
        if (errorElement) {
            errorElement.remove();
        }
        
        // Check if empty
        if (!input.value.trim()) {
            showError(input, 'This field is required');
            isValid = false;
            return;
        }
        
        // Email validation
        if (input.type === 'email' && !isValidEmail(input.value)) {
            showError(input, 'Please enter a valid email address');
            isValid = false;
            return;
        }
        
        // Password validation
        if (input.type === 'password' && input.value.length < 8) {
            showError(input, 'Password must be at least 8 characters');
            isValid = false;
            return;
        }
        
        // Password confirmation
        if (input.name === 'confirm_password') {
            const password = form.querySelector('[name="password"]');
            if (password && input.value !== password.value) {
                showError(input, 'Passwords do not match');
                isValid = false;
                return;
            }
        }
    });
    
    return isValid;
}

/**
 * Show Error Message
 */
function showError(input, message) {
    input.classList.add('error');
    const errorDiv = document.createElement('div');
    errorDiv.className = 'form-error';
    errorDiv.textContent = message;
    input.parentNode.appendChild(errorDiv);
}

/**
 * Validate Email Format
 */
function isValidEmail(email) {
    const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return regex.test(email);
}

/**
 * Fade Out Element
 */
function fadeOut(element) {
    let opacity = 1;
    const timer = setInterval(function() {
        if (opacity <= 0.1) {
            clearInterval(timer);
            element.style.display = 'none';
        }
        element.style.opacity = opacity;
        opacity -= opacity * 0.1;
    }, 50);
}

/**
 * Format Number
 */
function formatNumber(num, decimals = 2) {
    return Number(num).toFixed(decimals);
}

/**
 * Debounce Function
 */
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

/**
 * AJAX Helper Function
 */
function ajax(url, options = {}) {
    return fetch(url, {
        method: options.method || 'GET',
        headers: {
            'Content-Type': 'application/json',
            ...options.headers
        },
        body: options.body ? JSON.stringify(options.body) : null
    })
    .then(response => response.json())
    .catch(error => {
        console.error('AJAX Error:', error);
        return { success: false, message: 'Request failed' };
    });
}
