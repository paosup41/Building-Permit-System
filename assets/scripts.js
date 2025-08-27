// assets/scripts.js

// DOM ready function
document.addEventListener('DOMContentLoaded', function() {
    // Initialize all tooltips
    initializeTooltips();
    
    // Initialize form validation
    initializeFormValidation();
    
    // Initialize any dynamic elements
    initializeDynamicElements();
    
    // Set up notification system
    initializeNotifications();
    
    // Set up form submit buttons
    initializeFormSubmitButtons();
    
    // Initialize currency fields
    initializeCurrencyFields();
});

// Initialize Bootstrap tooltips
function initializeTooltips() {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
}

// Form validation
function initializeFormValidation() {
    // Get all forms with the class 'needs-validation'
    var forms = document.querySelectorAll('.needs-validation');
    
    // Loop over them and prevent submission if invalid
    Array.prototype.slice.call(forms).forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            
            form.classList.add('was-validated');
        }, false);
    });
    
    // Real-time validation for email fields
    var emailFields = document.querySelectorAll('input[type="email"]');
    emailFields.forEach(function(field) {
        field.addEventListener('blur', function() {
            validateEmail(field);
        });
    });
    
    // Real-time validation for password fields
    var passwordFields = document.querySelectorAll('input[type="password"]');
    passwordFields.forEach(function(field) {
        field.addEventListener('blur', function() {
            validatePassword(field);
        });
    });
}

// Email validation
function validateEmail(field) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (field.value && !emailRegex.test(field.value)) {
        field.classList.add('is-invalid');
        field.classList.remove('is-valid');
        return false;
    } else if (field.value) {
        field.classList.add('is-valid');
        field.classList.remove('is-invalid');
        return true;
    }
    return false;
}

// Password validation
function validatePassword(field) {
    // At least 6 characters
    if (field.value && field.value.length < 6) {
        field.classList.add('is-invalid');
        field.classList.remove('is-valid');
        return false;
    } else if (field.value) {
        field.classList.add('is-valid');
        field.classList.remove('is-invalid');
        return true;
    }
    return false;
}

// Initialize dynamic elements
function initializeDynamicElements() {
    // Add confirmation for delete buttons
    var deleteButtons = document.querySelectorAll('.btn-delete');
    deleteButtons.forEach(function(button) {
        button.addEventListener('click', function(event) {
            if (!confirm('Are you sure you want to delete this item?')) {
                event.preventDefault();
            }
        });
    });
    
    // Add confirmation for status change buttons
    var statusButtons = document.querySelectorAll('.btn-status-change');
    statusButtons.forEach(function(button) {
        button.addEventListener('click', function(event) {
            var status = button.getAttribute('data-status');
            if (!confirm('Are you sure you want to change the status to "' + status + '"?')) {
                event.preventDefault();
            }
        });
    });
}

// Notification system
function initializeNotifications() {
    // Auto-dismiss alerts after 5 seconds
    var alerts = document.querySelectorAll('.alert');
    alerts.forEach(function(alert) {
        if (!alert.classList.contains('alert-persistent')) {
            setTimeout(function() {
                if (alert.parentNode) {
                    alert.parentNode.removeChild(alert);
                }
            }, 5000);
        }
    });
}

// Initialize form submit buttons
function initializeFormSubmitButtons() {
    var forms = document.querySelectorAll('form');
    forms.forEach(function(form) {
        form.addEventListener('submit', function(event) {
            var submitButton = form.querySelector('button[type="submit"]');
            if (submitButton) {
                showLoadingSpinner(submitButton);
            }
        });
    });
}

// Show loading spinner on form submit
function showLoadingSpinner(button) {
    if (button) {
        button.innerHTML = '<span class="loading-spinner"></span> Processing...';
        button.disabled = true;
        button.setAttribute('data-original-text', button.textContent);
    }
}

// Initialize currency fields
function initializeCurrencyFields() {
    // Add hidden input fields for currency values
    var currencyFields = document.querySelectorAll('input[data-currency]');
    currencyFields.forEach(function(field) {
        // Create hidden field to store numeric value
        var hiddenField = document.createElement('input');
        hiddenField.type = 'hidden';
        hiddenField.name = field.name;
        hiddenField.value = field.value;
        field.parentNode.insertBefore(hiddenField, field.nextSibling);
        
        // Set initial display value
        if (field.value) {
            field.value = formatCurrencyDisplay(field.value);
        }
        
        // Update hidden field when display field changes
        field.addEventListener('input', function() {
            var numericValue = parseCurrencyValue(field.value);
            hiddenField.value = numericValue;
            field.value = formatCurrencyDisplay(numericValue);
        });
    });
}

// Format currency for display
function formatCurrencyDisplay(value) {
    // Remove non-numeric characters except decimal point
    let numericValue = value.toString().replace(/[^0-9.]/g, '');
    
    if (numericValue) {
        // Split into whole and decimal parts
        let parts = numericValue.split('.');
        let whole = parts[0];
        let decimal = parts[1] || '';
        
        // Add commas for thousands
        whole = whole.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        
        // Limit decimal places to 2
        if (decimal.length > 2) {
            decimal = decimal.substring(0, 2);
        }
        
        // Combine and add PHP prefix
        return 'PHP ' + whole + (decimal ? '.' + decimal : '');
    }
    
    return '';
}

// Parse currency value to get numeric value
function parseCurrencyValue(value) {
    // Remove "PHP" prefix and commas
    return value.toString().replace(/PHP\s*/i, '').replace(/,/g, '');
}

// Format number input
function formatNumber(input) {
    // Remove non-numeric characters except decimal point
    let value = input.value.replace(/[^0-9.]/g, '');
    
    // Format with commas
    if (value) {
        // Split into whole and decimal parts
        let parts = value.split('.');
        let whole = parts[0];
        let decimal = parts[1] || '';
        
        // Add commas for thousands
        whole = whole.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        
        // Limit decimal places to 2
        if (decimal.length > 2) {
            decimal = decimal.substring(0, 2);
        }
        
        // Combine
        input.value = whole + (decimal ? '.' + decimal : '');
    }
}

// Show/hide password
function togglePasswordVisibility(fieldId, buttonId) {
    const field = document.getElementById(fieldId);
    const button = document.getElementById(buttonId);
    
    if (field && button) {
        if (field.type === 'password') {
            field.type = 'text';
            button.innerHTML = '<i class="bi bi-eye-slash"></i>';
        } else {
            field.type = 'password';
            button.innerHTML = '<i class="bi bi-eye"></i>';
        }
    }
}

// Filter table rows
function filterTable(inputId, tableId) {
    const input = document.getElementById(inputId);
    const table = document.getElementById(tableId);
    
    if (input && table) {
        const filter = input.value.toUpperCase();
        const rows = table.getElementsByTagName('tr');
        
        for (let i = 1; i < rows.length; i++) {
            const cells = rows[i].getElementsByTagName('td');
            let found = false;
            
            for (let j = 0; j < cells.length; j++) {
                if (cells[j]) {
                    const txtValue = cells[j].textContent || cells[j].innerText;
                    if (txtValue.toUpperCase().indexOf(filter) > -1) {
                        found = true;
                        break;
                    }
                }
            }
            
            rows[i].style.display = found ? '' : 'none';
        }
    }
}

// Add a new row to a table (for dynamic forms)
function addTableRow(tableId, templateRowId) {
    const table = document.getElementById(tableId);
    const templateRow = document.getElementById(templateRowId);
    
    if (table && templateRow) {
        const newRow = templateRow.cloneNode(true);
        newRow.id = ''; // Remove the template ID
        newRow.style.display = '';
        
        // Clear input values
        const inputs = newRow.querySelectorAll('input, select, textarea');
        inputs.forEach(function(input) {
            if (input.type === 'checkbox' || input.type === 'radio') {
                input.checked = false;
            } else {
                input.value = '';
            }
        });
        
        // Add to table
        const tbody = table.querySelector('tbody');
        if (tbody) {
            tbody.appendChild(newRow);
        }
    }
}

// Remove a row from a table
function removeTableRow(button) {
    const row = button.closest('tr');
    if (row) {
        row.parentNode.removeChild(row);
    }
}