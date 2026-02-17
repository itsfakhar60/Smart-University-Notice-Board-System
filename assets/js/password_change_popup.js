/**
 * Password Change Popup Script
 * Shows a popup for new users with default password
 */

document.addEventListener('DOMContentLoaded', function() {
    // Check if password change is required
    const passwordChangeRequired = document.body.getAttribute('data-password-change-required');
    
    if (passwordChangeRequired === 'true') {
        // Create modal backdrop
        const backdrop = document.createElement('div');
        backdrop.className = 'modal-backdrop fade show';
        document.body.appendChild(backdrop);
        
        // Create modal HTML
        const modalHtml = `
            <div class="modal fade show" id="passwordChangeModal" tabindex="-1" aria-labelledby="passwordChangeModalLabel" style="display: block;">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header bg-warning">
                            <h5 class="modal-title" id="passwordChangeModalLabel">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                Password Change Required
                            </h5>
                        </div>
                        <div class="modal-body">
                            <p>You are currently using the default password. For security reasons, please change your password immediately.</p>
                            <p class="mb-0"><strong>Current password:</strong> password123</p>
                        </div>
                        <div class="modal-footer">
                            <a href="${SITE_URL}/views/${USER_ROLE}/change_password.php" class="btn btn-primary">
                                <i class="fas fa-key me-2"></i>Change Password Now
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        // Add modal to the page
        const modalContainer = document.createElement('div');
        modalContainer.innerHTML = modalHtml;
        document.body.appendChild(modalContainer.firstElementChild);
        
        // Add modal open class to body
        document.body.classList.add('modal-open');
        
        // Mark that the password change popup has been shown
        fetch(`${SITE_URL}/controllers/mark_password_popup_shown.php`, {
            method: 'POST'
        });
    }
});
