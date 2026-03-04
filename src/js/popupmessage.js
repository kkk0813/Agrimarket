window.AgriMarketNotification = {
    /**
     * Show a popup notification
     * @param {string} message - The message to display
     * @param {string} type - The type of notification (error, success, warning, info)
     * @param {number} duration - How long to show the notification in ms (default 5000ms)
     */
    show: function(message, type = 'error', duration = 5000) {
        const popup = document.getElementById('notification-popup');
        if (!popup) {
            console.error('Notification popup element not found');
            return;
        }
        
        const messageEl = popup.querySelector('.popup-message');
        const iconEl = popup.querySelector('.popup-icon');
        
        // Set the message
        messageEl.textContent = message;
        
        // Set the appropriate icon based on type
        switch(type) {
            case 'success':
                iconEl.className = 'fas fa-check-circle popup-icon';
                break;
            case 'warning':
                iconEl.className = 'fas fa-exclamation-triangle popup-icon';
                break;
            case 'info':
                iconEl.className = 'fas fa-info-circle popup-icon';
                break;
            case 'error':
            default:
                iconEl.className = 'fas fa-exclamation-circle popup-icon';
                break;
        }
        
        // Update class based on type
        popup.className = `custom-popup ${type}`;
        
        // Show the popup
        popup.classList.remove('hidden');
        
        // Add visible class after a small delay to trigger animation
        setTimeout(() => {
            popup.classList.add('visible');
        }, 10);
        
        // Auto-hide after duration
        if (duration > 0) {
            setTimeout(() => {
                this.hide();
            }, duration);
        }
    },
    
    /**
     * Hide the popup notification
     */
    hide: function() {
        const popup = document.getElementById('notification-popup');
        if (!popup) return;
        
        // Trigger slide out animation
        popup.classList.remove('visible');
        popup.classList.add('sliding-out');
        
        // Hide after animation completes
        setTimeout(() => {
            popup.classList.add('hidden');
            popup.classList.remove('sliding-out');
        }, 300);
    },
    
    /**
     * Initialize the notification system
     */
    init: function() {
        const popup = document.getElementById('notification-popup');
        if (!popup) return;
        
        // Add event listener to close button
        const closeBtn = popup.querySelector('.popup-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => this.hide());
        }
        
        // Click outside to close
        popup.addEventListener('click', (e) => {
            if (e.target === popup) {
                this.hide();
            }
        });
    }
};

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    AgriMarketNotification.init();
});