<script>
    document.addEventListener('DOMContentLoaded', function() {
        // LOGIN PROMPT MODAL HANDLING
        const loginPromptModal = document.getElementById('login-prompt-modal');
        
        if (loginPromptModal) {
            const closeLoginModalBtn = loginPromptModal.querySelector('.close-modal');
            
            if (closeLoginModalBtn) {
                closeLoginModalBtn.addEventListener('click', function() {
                    loginPromptModal.classList.add('hidden');
                });
            }
            
            loginPromptModal.addEventListener('click', function(e) {
                if (e.target === loginPromptModal) {
                    loginPromptModal.classList.add('hidden');
                }
            });
            
            // Function to check authentication and show modal if needed
            window.checkAuth = function(event, element) {
                <?php if (!$isLoggedIn): ?>
                    // If not logged in, prevent default action and show modal
                    event.preventDefault();
                    loginPromptModal.classList.remove('hidden');
                    return false;
                <?php endif; ?>
                return true;
            };
        }
        
        // Attach to all elements that require authentication
        const authRequiredElements = document.querySelectorAll('.auth-required');
        authRequiredElements.forEach(element => {
            element.addEventListener('click', function(e) {
                return checkAuth(e, this);
            });
        });
        
        // LOGOUT CONFIRMATION MODAL HANDLING
        const logoutBtn = document.getElementById('logout-btn');
        const logoutModal = document.getElementById('logout-modal');
        
        if (logoutBtn && logoutModal) {
            const closeLogoutModalBtn = logoutModal.querySelector('.close-modal');
            const cancelBtn = logoutModal.querySelector('.cancel-logout');
            
            logoutBtn.addEventListener('click', function(e) {
                e.preventDefault();
                logoutModal.classList.remove('hidden');
            });
            
            if (closeLogoutModalBtn) {
                closeLogoutModalBtn.addEventListener('click', function() {
                    logoutModal.classList.add('hidden');
                });
            }
            
            if (cancelBtn) {
                cancelBtn.addEventListener('click', function() {
                    logoutModal.classList.add('hidden');
                });
            }
            
            logoutModal.addEventListener('click', function(e) {
                if (e.target === logoutModal) {
                    logoutModal.classList.add('hidden');
                }
            });
        }

        // Prevent Add to Cart buttons from triggering the card click
        const stopPropagation = document.querySelectorAll('.add-to-cart');
        stopPropagation.forEach(element => {
            element.addEventListener('click', function(e) {
                e.stopPropagation();
            });
        });
    });
</script>