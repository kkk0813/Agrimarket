<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AgriMarket - Login/Register</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php session_start();?>
        <!-- Success notifications -->
        <?php if (isset($_SESSION['success_message'])): ?>
        <div class="notification success">
            <i class="fas fa-check-circle"></i>
            <div class="notification-content">
                <p><?php echo $_SESSION['success_message']; ?></p>
            </div>
        </div>
        <script>
            // Remove notification after animation completes
            setTimeout(function() {
                const notification = document.querySelector('.notification.success');
                if (notification) notification.remove();
            }, 5000);
        </script>
        <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>
        
        <!-- Error notifications -->
        <?php if (isset($_SESSION['login_errors']) || isset($_SESSION['register_errors'])): ?>
        <div class="notification error">
            <i class="fas fa-exclamation-circle"></i>
            <div class="notification-content">
                <?php if (isset($_SESSION['login_errors'])): ?>
                    <?php foreach ($_SESSION['login_errors'] as $error): ?>
                        <p><?php echo $error; ?></p>
                    <?php endforeach; ?>
                    <?php unset($_SESSION['login_errors']); ?>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['register_errors'])): ?>
                    <?php foreach ($_SESSION['register_errors'] as $error): ?>
                        <p><?php echo $error; ?></p>
                    <?php endforeach; ?>
                    <?php unset($_SESSION['register_errors']); ?>
                <?php endif; ?>
            </div>
        </div>
        <script>
            // Remove notification after animation completes
            setTimeout(function() {
                const notification = document.querySelector('.notification.error');
                if (notification) notification.remove();
            }, 5000);
            
            // Automatically switch to the appropriate tab if there are errors
            <?php if (isset($_SESSION['register_errors'])): ?>
            switchTab('register');
            <?php endif; ?>
        </script>
    <?php endif; ?>

    <!-- Header with logo only -->
    <header class="header">
        <div class="container">
            <div class="centered-container">
                <a href="#" class="logo">
                    <img src="https://i.postimg.cc/0N6h6L2H/Chat-GPT-Image-Apr-8-2025-11-24-05-AM.png" alt="AgriMarket Logo" class="logo-img">
                    <span class="logo-text">AgriMarket</span>
                </a>
            </div>
        </div>
    </header>
    
    <main>
        <!-- Login/Register Container -->
        <div class="auth-container card" style="margin-top: 32px;">
            <!-- Tabs -->
            <div class="auth-tabs">
                <div class="auth-tab active" id="login-tab" onclick="switchTab('login')">
                    <i class="fas fa-sign-in-alt"></i> Login
                </div>
                <div class="auth-tab" id="register-tab" onclick="switchTab('register')">
                    <i class="fas fa-user-plus"></i> Register
                </div>
            </div>
            
            <div class="auth-content">
                <!-- Login Form -->
                <div id="login-form">
                    <h2 class="auth-title">Login to Your Account</h2>
                    
                    <form action="components/includes/login.php" method="post">
                        <div class="form-group">
                            <label for="email" class="form-label">
                                <i class="fas fa-envelope"></i> Email Address
                            </label>
                            <input type="email" id="email" name="email" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="password" class="form-label">
                                <i class="fas fa-lock"></i> Password
                            </label>
                            <input type="password" id="password" name="password" class="form-control" required>
                        </div>
                        
                        <!-- Add hidden redirect field -->
                        <input type="hidden" name="redirect" value="<?php echo isset($_GET['redirect']) ? htmlspecialchars($_GET['redirect']) : 'home-page.php'; ?>">

                        <div class="forgot">
                            <a href="forgotpassword-page.php">Forgot your password?</a>
                        </div>
                        
                        <button type="submit" class="btn btn-primary btn-full">
                            <i class="fas fa-sign-in-alt"></i> Login
                        </button>
                    </form>
                    
                    <div class="social-login">
                        <div class="divider-container">
                            <div class="divider-line"></div>
                            <div class="divider-text">Or</div>
                            <div class="divider-line"></div>
                        </div>
                        
                        <a href="home-page.php" class="browse-without-login">
                            <i class="fas fa-shopping-basket"></i> Browse AgriMarket without login
                        </a>
                    </div>
                </div>
                
                <!-- Register Form -->
                <div id="register-form" class="hidden">
                    <h2 class="auth-title">Create an Account</h2>
                    
                    <form action="components/includes/register.php" method="post">
                        <div class="role-selection">
                            <div class="role-title">I am a:</div>
                            <div class="role-options">
                                <div class="role-option">
                                    <input type="radio" name="role" id="customer-role" value="customer">
                                    <label for="customer-role"><i class="fas fa-user"></i> Customer</label>
                                </div>
                                <div class="role-option">
                                    <input type="radio" name="role" id="vendor-role" value="vendor" checked>
                                    <label for="vendor-role"><i class="fas fa-store"></i> Vendor</label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="first-name" class="form-label">
                                <i class="fas fa-user"></i> First Name
                            </label>
                            <input type="text" id="first-name" name="first_name" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="last-name" class="form-label">
                                <i class="fas fa-user"></i> Last Name
                            </label>
                            <input type="text" id="last-name" name="last_name" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="email" class="form-label">
                                <i class="fas fa-envelope"></i> Email Address
                            </label>
                            <input type="email" id="email" name="email" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="phone" class="form-label">
                                <i class="fas fa-phone"></i> Phone Number
                            </label>
                            <input type="tel" id="phone" name="phone" class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="password" class="form-label">
                                <i class="fas fa-lock"></i> Password
                            </label>
                            <input type="password" id="password" name="password" class="form-control" required>
                        </div>
                        
                        <button type="submit" class="btn btn-primary btn-full">
                            <i class="fas fa-user-plus"></i> Create Account
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </main>
    
    <footer class="footer-bottom">
        <p>This website is fictitious and part of a university course. All rights reserved &copy; 2025.</p>
    </footer>
    
    <script>
        function switchTab(tab) {
            // Hide all forms
            document.getElementById('login-form').classList.add('hidden');
            document.getElementById('register-form').classList.add('hidden');
            
            // Remove active class from all tabs
            document.getElementById('login-tab').classList.remove('active');
            document.getElementById('register-tab').classList.remove('active');
            
            // Show selected form and activate tab
            document.getElementById(tab + '-form').classList.remove('hidden');
            document.getElementById(tab + '-tab').classList.add('active');
        }

        document.addEventListener('DOMContentLoaded', function() {
            const passwordInput = document.querySelector('#register-form #password');
            const registerForm = document.querySelector('#register-form form');
            
            if (passwordInput && registerForm) {
                // Add password requirements display
                const requirementsList = document.createElement('div');
                requirementsList.classList.add('password-requirements');
                requirementsList.innerHTML = `
                    <small>Password must contain:</small>
                    <ul>
                        <li id="req-length" class="invalid"><i class="fas fa-times-circle"></i> At least 8 characters</li>
                        <li id="req-lower" class="invalid"><i class="fas fa-times-circle"></i> At least one lowercase letter (a-z)</li>
                        <li id="req-upper" class="invalid"><i class="fas fa-times-circle"></i> At least one uppercase letter (A-Z)</li>
                        <li id="req-number" class="invalid"><i class="fas fa-times-circle"></i> At least one number (0-9)</li>
                        <li id="req-special" class="invalid"><i class="fas fa-times-circle"></i> At least one special character (!@#$%^&*)</li>
                    </ul>
                `;
                passwordInput.parentNode.appendChild(requirementsList);
                
                // Add real-time validation
                passwordInput.addEventListener('input', function() {
                    const password = this.value;
                    
                    // Validate requirements
                    const requirements = {
                        length: password.length >= 8,
                        lower: /[a-z]/.test(password),
                        upper: /[A-Z]/.test(password),
                        number: /[0-9]/.test(password),
                        special: /[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?~]/.test(password)
                    };
                    
                    // Update UI
                    document.getElementById('req-length').className = requirements.length ? 'valid' : 'invalid';
                    document.getElementById('req-length').querySelector('i').className = requirements.length ? 'fas fa-check-circle' : 'fas fa-times-circle';
                    
                    document.getElementById('req-lower').className = requirements.lower ? 'valid' : 'invalid';
                    document.getElementById('req-lower').querySelector('i').className = requirements.lower ? 'fas fa-check-circle' : 'fas fa-times-circle';
                    
                    document.getElementById('req-upper').className = requirements.upper ? 'valid' : 'invalid';
                    document.getElementById('req-upper').querySelector('i').className = requirements.upper ? 'fas fa-check-circle' : 'fas fa-times-circle';
                    
                    document.getElementById('req-number').className = requirements.number ? 'valid' : 'invalid';
                    document.getElementById('req-number').querySelector('i').className = requirements.number ? 'fas fa-check-circle' : 'fas fa-times-circle';
                    
                    document.getElementById('req-special').className = requirements.special ? 'valid' : 'invalid';
                    document.getElementById('req-special').querySelector('i').className = requirements.special ? 'fas fa-check-circle' : 'fas fa-times-circle';
                });
                
                // Validate on form submission
                registerForm.addEventListener('submit', function(e) {
                    const password = passwordInput.value;
                    const isValid = password.length >= 8 && 
                                /[a-z]/.test(password) && 
                                /[A-Z]/.test(password) && 
                                /[0-9]/.test(password) && 
                                /[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?~]/.test(password);
                    
                    if (!isValid) {
                        e.preventDefault();
                        alert('Please ensure your password meets all the requirements.');
                    }
                });
            }
        });
    </script>
</body>
</html>