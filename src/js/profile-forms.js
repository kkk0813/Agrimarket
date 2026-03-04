/**
 * AgriMarket Profile Forms Management
 * Handles all profile-related form submissions via AJAX
 */

document.addEventListener('DOMContentLoaded', function() {
    // Initialize all forms
    initPersonalInfoForm();
    initPasswordForm();
    initVendorInfoForm();
    
    // Maintain the active tab on page load
    maintainActiveTab();
});

/**
 * Initialize personal information form
 */
function initPersonalInfoForm() {
    const form = document.getElementById('personal-info-form');
    if (!form) return;
    
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        // Show loading state
        const submitButton = this.querySelector('button[type="submit"]');
        const originalButtonText = submitButton.innerHTML;
        submitButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
        submitButton.disabled = true;
        
        // Create FormData object (this will include files)
        const formData = new FormData(form);
        formData.append('action', 'update_personal_info'); // Add action parameter
        
        // Store initial values for comparison
        const initialFirstName = form.querySelector('#first_name').defaultValue;
        const initialLastName = form.querySelector('#last_name').defaultValue;
        const currentFirstName = form.querySelector('#first_name').value;
        const currentLastName = form.querySelector('#last_name').value;
        
        // Check if name fields were changed
        const nameChanged = (initialFirstName !== currentFirstName || initialLastName !== currentLastName);
        
        // Send AJAX request
        submitFormData(formData, submitButton, originalButtonText, nameChanged, function(data) {
            // On success, update profile image if it was changed
            if (data.success && data.new_image_path) {
                updateProfileImage(data.new_image_path);
            }
            
            // If name was changed, refresh the page after a short delay
            if (data.success && nameChanged) {
                // Show a message that page will refresh
                AgriMarketNotification.show('Profile updated successfully!', 'success');
                
                // Wait a moment so the user can see the notification
                setTimeout(function() {
                    // Reload the page to reflect all changes
                    window.location.reload();
                }, 1500);
            }
        });
    });
    
    // Preview image before upload
    const imageInput = document.getElementById('profile_image');
    if (imageInput) {
        imageInput.addEventListener('change', function() {
            previewImage(this, '.profile-image', '.profile-image-placeholder');
        });
    }
}

/**
 * Initialize password change form
 */
function initPasswordForm() {
    const form = document.getElementById('password-change-form');
    if (!form) return;
    
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        // Show loading state
        const submitButton = this.querySelector('button[type="submit"]');
        const originalButtonText = submitButton.innerHTML;
        submitButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
        submitButton.disabled = true;
        
        // Create FormData object
        const formData = new FormData(form);
        formData.append('action', 'update_password'); // Add action parameter
        
        // Send AJAX request (false for nameChanged since this isn't the personal info form)
        submitFormData(formData, submitButton, originalButtonText, false, function(data) {
            // On success, clear the form
            if (data.success) {
                form.reset();
            }
        });
    });
}

/**
 * Initialize vendor information form
 */
function initVendorInfoForm() {
    const form = document.getElementById('vendor-info-form');
    if (!form) return;
    
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        // Show loading state
        const submitButton = this.querySelector('button[type="submit"]');
        const originalButtonText = submitButton.innerHTML;
        submitButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
        submitButton.disabled = true;
        
        // Create FormData object (this will include files)
        const formData = new FormData(form);
        formData.append('action', 'update_vendor_info'); // Add action parameter
        
        // Send AJAX request (false for nameChanged since this isn't the personal info form)
        submitFormData(formData, submitButton, originalButtonText, false, function(data) {
            // On success, update business logo if it was changed
            if (data.success && data.new_logo_path) {
                updateBusinessLogo(data.new_logo_path);
            }
        });
    });
    
    // Preview image before upload
    const logoInput = document.getElementById('business_logo');
    if (logoInput) {
        logoInput.addEventListener('change', function() {
            previewImage(this, '.vendor-logo', '.vendor-logo-placeholder');
        });
    }
}

/**
 * Submit form data via AJAX
 * @param {FormData} formData The form data to submit
 * @param {HTMLElement} submitButton The submit button element
 * @param {string} originalButtonText The original button text
 * @param {boolean} nameChanged Whether name fields were changed (for personal info form)
 * @param {Function} successCallback Optional callback for success
 */
function submitFormData(formData, submitButton, originalButtonText, nameChanged, successCallback) {
    fetch('components/includes/userprofile-ajax-handler.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        // Reset button state
        submitButton.innerHTML = originalButtonText;
        submitButton.disabled = false;
        
        if (data.success) {
            // Update username in the UI if provided
            if (data.new_username) {
                updateUsername(data.new_username);
            }
            
            // Only show success notification if we're not about to refresh the page
            // A name change on the personal info form triggers refresh handled in the callback
            const isPersonalInfoForm = formData.get('action') === 'update_personal_info';
            
            if (!(isPersonalInfoForm && nameChanged)) {
                // Show success notification for regular updates
                AgriMarketNotification.show(data.message, 'success');
            }
            
            // Call success callback if provided
            if (typeof successCallback === 'function') {
                successCallback(data);
            }
        } else {
            // Show error notifications
            AgriMarketNotification.show(
                Array.isArray(data.errors) ? data.errors.join(' ') : data.errors, 
                'error'
            );
        }
    })
    .catch(error => {
        // Reset button state
        submitButton.innerHTML = originalButtonText;
        submitButton.disabled = false;
        
        // Show error notification
        AgriMarketNotification.show('An unexpected error occurred. Please try again.', 'error');
        console.error('Error:', error);
    });
}

// Add this new function to update username in UI
function updateUsername(username) {
    // Update profile page username
    const profileNames = document.querySelectorAll('.profile-info-summary h3');
    profileNames.forEach(el => el.textContent = username);
    
    // Update username in header
    const headerUsername = document.querySelector('.welcome-text');
    if (headerUsername) {
        headerUsername.textContent = 'Welcome, ' + username;
    }
    
    // Update big username display in profile page
    const bigUsername = document.querySelector('.profile-section h2 + div h3');
    if (bigUsername) {
        bigUsername.textContent = username;
    }
}

/**
 * Preview an image before upload
 * @param {HTMLElement} input The file input element
 * @param {string} imageSelector Selector for the image element
 * @param {string} placeholderSelector Selector for the placeholder element
 */
function previewImage(input, imageSelector, placeholderSelector) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            // Find the image element or placeholder
            const imageElement = document.querySelector(imageSelector);
            const imagePlaceholder = document.querySelector(placeholderSelector);
            
            if (imageElement) {
                // Update existing image
                imageElement.src = e.target.result;
            } else if (imagePlaceholder) {
                // Create new image to replace placeholder
                const newImage = document.createElement('img');
                newImage.src = e.target.result;
                newImage.className = imageSelector.substring(1); // Remove the dot
                newImage.alt = 'Image Preview';
                
                // Replace placeholder with new image
                imagePlaceholder.parentNode.replaceChild(newImage, imagePlaceholder);
            }
        };
        
        reader.readAsDataURL(input.files[0]);
    }
}

/**
 * Update profile image on the page
 * @param {string} imagePath The new image path
 */
function updateProfileImage(imagePath) {
    const imageElements = document.querySelectorAll('.profile-image');
    imageElements.forEach(function(img) {
        img.src = imagePath;
    });
}

/**
 * Update business logo on the page
 * @param {string} logoPath The new logo path
 */
function updateBusinessLogo(logoPath) {
    const logoElements = document.querySelectorAll('.vendor-logo');
    logoElements.forEach(function(img) {
        img.src = logoPath;
    });
}

/**
 * Maintain the active tab after form submission
 */
function maintainActiveTab() {
    // Get current section from URL if present
    const urlParams = new URLSearchParams(window.location.search);
    const section = urlParams.get('section');
    
    if (section) {
        // Find the navigation item for this section
        const navItem = document.querySelector(`.profile-nav-item[data-target="${section}"]`);
        if (navItem) {
            // Trigger a click to activate this tab
            navItem.click();
        }
    }
}