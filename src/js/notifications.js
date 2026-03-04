/**
 * AgriMarket Notifications
 * This extends the existing PHP session-based notifications to work with JavaScript
 */
const AgriMarketNotifications = {
    /**
     * Show a notification
     * @param {string|array} message - Message or array of messages to display
     * @param {string} type - 'success' or 'error'
     * @param {number} duration - Duration in milliseconds
     */
    show: function(message, type = 'error', duration = 5000) {
        // Create notification container
        const notification = document.createElement('div');
        notification.className = `notification ${type}`;
        
        // Create icon
        const icon = document.createElement('i');
        icon.className = type === 'success' ? 'fas fa-check-circle' : 'fas fa-exclamation-circle';
        notification.appendChild(icon);
        
        // Create content container
        const content = document.createElement('div');
        content.className = 'notification-content';
        
        // Add message(s)
        if (Array.isArray(message)) {
            message.forEach(msg => {
                const p = document.createElement('p');
                p.textContent = msg;
                content.appendChild(p);
            });
        } else {
            const p = document.createElement('p');
            p.textContent = message;
            content.appendChild(p);
        }
        
        notification.appendChild(content);
        
        // Add to DOM at the beginning of the body
        document.body.insertBefore(notification, document.body.firstChild);
        
        // Auto-remove after duration
        setTimeout(function() {
            notification.classList.add('fade-out');
            setTimeout(function() {
                notification.remove();
            }, 300); // Allow time for fade-out animation
        }, duration);
    },
    
    /**
     * Show a success notification
     * @param {string|array} message - Message or array of messages
     * @param {number} duration - Duration in milliseconds
     */
    success: function(message, duration = 5000) {
        this.show(message, 'success', duration);
    },
    
    /**
     * Show an error notification
     * @param {string|array} message - Message or array of messages
     * @param {number} duration - Duration in milliseconds
     */
    error: function(message, duration = 5000) {
        this.show(message, 'error', duration);
    }
};

// You might need to add a fade-out animation if not already in your CSS
document.addEventListener('DOMContentLoaded', function() {
    // Add fade-out animation style if not already defined
    if (!document.querySelector('style#notification-animations')) {
        const style = document.createElement('style');
        style.id = 'notification-animations';
        style.textContent = `
            .notification.fade-out {
                opacity: 0;
                transform: translateY(-20px);
                transition: opacity 0.3s, transform 0.3s;
            }
        `;
        document.head.appendChild(style);
    }
});