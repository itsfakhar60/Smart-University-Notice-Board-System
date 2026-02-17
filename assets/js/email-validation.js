/**
 * Email Validation for KKKUK Domain
 * Only accepts email addresses ending with '@kkkuk.edu.pk'
 */

// Email validation function
function validateKKKUKEmail(email) {
    const emailPattern = /^[a-zA-Z0-9._%+-]+@kkkuk\.edu\.pk$/;
    return emailPattern.test(email);
}

// Show validation message
function showEmailValidationMessage(inputElement, isValid, customMessage = null) {
    // Remove existing validation messages
    const existingMessage = inputElement.parentNode.querySelector('.email-validation-message');
    if (existingMessage) {
        existingMessage.remove();
    }
    
    // Remove existing validation classes
    inputElement.classList.remove('is-valid', 'is-invalid');
    
    if (!isValid) {
        inputElement.classList.add('is-invalid');
        
        // Create error message
        const errorMessage = document.createElement('div');
        errorMessage.className = 'email-validation-message invalid-feedback';
        errorMessage.textContent = customMessage || 'Email must end with @kkkuk.edu.pk';
        
        // Insert after the input element
        inputElement.parentNode.appendChild(errorMessage);
    } else {
        inputElement.classList.add('is-valid');
        
        // Create success message
        const successMessage = document.createElement('div');
        successMessage.className = 'email-validation-message valid-feedback';
        successMessage.textContent = 'Valid KKKUK email address';
        
        // Insert after the input element
        inputElement.parentNode.appendChild(successMessage);
    }
}

// Real-time validation function
function setupEmailValidation(inputElement) {
    // Validate on input (real-time)
    inputElement.addEventListener('input', function() {
        const email = this.value.trim();
        
        if (email === '') {
            // Clear validation when empty
            this.classList.remove('is-valid', 'is-invalid');
            const existingMessage = this.parentNode.querySelector('.email-validation-message');
            if (existingMessage) {
                existingMessage.remove();
            }
            return;
        }
        
        const isValid = validateKKKUKEmail(email);
        showEmailValidationMessage(this, isValid);
    });
    
    // Validate on blur (when user leaves the field)
    inputElement.addEventListener('blur', function() {
        const email = this.value.trim();
        
        if (email !== '') {
            const isValid = validateKKKUKEmail(email);
            showEmailValidationMessage(this, isValid);
        }
    });
    
    // Prevent form submission if email is invalid
    const form = inputElement.closest('form');
    if (form) {
        form.addEventListener('submit', function(e) {
            const email = inputElement.value.trim();
            
            if (email !== '' && !validateKKKUKEmail(email)) {
                e.preventDefault();
                showEmailValidationMessage(inputElement, false, 'Please enter a valid KKKUK email address ending with @kkkuk.edu.pk');
                inputElement.focus();
                
                // Show alert for better user experience
                alert('Please enter a valid KKKUK email address ending with @kkkuk.edu.pk');
                return false;
            }
        });
    }
}

// Initialize validation for all email inputs on page load
document.addEventListener('DOMContentLoaded', function() {
    // Find all email input fields
    const emailInputs = document.querySelectorAll('input[type="email"]');
    
    emailInputs.forEach(function(input) {
        setupEmailValidation(input);
    });
    
    // Also handle dynamically added email inputs
    const observer = new MutationObserver(function(mutations) {
        mutations.forEach(function(mutation) {
            mutation.addedNodes.forEach(function(node) {
                if (node.nodeType === 1) { // Element node
                    const emailInputs = node.querySelectorAll ? node.querySelectorAll('input[type="email"]') : [];
                    emailInputs.forEach(function(input) {
                        setupEmailValidation(input);
                    });
                }
            });
        });
    });
    
    observer.observe(document.body, {
        childList: true,
        subtree: true
    });
});

// Global function to validate email programmatically
window.validateKKKUKEmail = validateKKKUKEmail;
window.setupEmailValidation = setupEmailValidation;
