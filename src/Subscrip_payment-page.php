<?php
// Start session BEFORE any output
session_start(); // Ensure session is started

// Include your PDO connection script FIRST
require_once 'components/includes/PDOconn.php'; // Adjusted path based on your previous code

// Autoload or require the other class files
require_once 'classes/SubscriptionTierDefinition.php';
require_once 'classes/SubscriptionStorage.php';
require_once 'classes/PaymentProcessor.php';


// --- Get Logged-in User ID ---
// Replace this with your actual session check and user ID retrieval
if (!isset($_SESSION['user_id'])) {
    // Redirect to login page if user is not logged in
    // header('Location: login.php');
    // exit;
    // For testing purposes, using a placeholder ID:
     $loggedInUserId = 1; // <<<--- REPLACE WITH ACTUAL LOGGED-IN USER ID FROM SESSION
     // die("Error: User not logged in. Cannot proceed with payment."); // Use this in production
} else {
    $loggedInUserId = (int)$_SESSION['user_id'];
}
// --- End User ID Section ---


$tierDefinition = null;
$storage = null;
$processor = null; // Initialize as null
$error_message = null; // General page error message
// Define URLs needed
$homePageUrl = "home-page.php"; // Redirect after success (no logout)
$loginPageUrl = "login.php";
$planSelectionPageUrl = "VendorHome-page.php"; // Go back link
$login = "login-Page.php"; // Redirect on failure   

// --- Main Logic ---
try {
    // Only proceed if POST request contains the tier selection initially
    if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['selected_tier'])) {
        $selected_tier_id = $_POST['selected_tier'];

        // 1. Find Tier Definition
        $tierDefinition = SubscriptionTierDefinition::findById($selected_tier_id);

        if (!$tierDefinition) {
            $error_message = "Invalid subscription plan selected. Please go back and choose a plan.";
        } else {
            // 2. Instantiate Storage and Processor
            $storage = new SubscriptionStorage($pdo);
            $processor = new PaymentProcessor($tierDefinition, $storage, $loggedInUserId);

            // 3. Let the processor handle the rest of the POST request
            $processor->handleRequest($_POST);
        }
    } elseif ($_SERVER["REQUEST_METHOD"] == "GET") {
         $error_message = "Please select a subscription plan first.";
    } else {
         $error_message = "Invalid request or missing subscription plan information.";
    }

} catch (PDOException $e) {
    $error_message = "Database error. Please try again later or contact support.";
    error_log("PDO Error in payment page: " . $e->getMessage());
} catch (Exception $e) {
    $error_message = "An unexpected error occurred. Please try again later.";
    error_log("General Error in payment page: " . $e->getMessage());
}


?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Confirmation</title>
    <style>
        /* --- Paste the CSS from the previous example here --- */
        body { font-family: sans-serif; padding: 30px; background-color: #f8f9fa; color: #333; }
        .container { max-width: 600px; margin: auto; background-color: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1, h2 { color: #0056b3; text-align: center; margin-bottom: 1em;}
        .summary, .payment-options, .payment-details, .success-message, .error-message { margin-bottom: 25px; padding: 20px; border: 1px solid #eee; border-radius: 5px; }
        .summary p { margin: 5px 0; font-size: 1.1em; }
        .summary strong { color: #0056b3; }
        label { display: block; margin-bottom: 5px; /* Reduced bottom margin */ font-weight: bold; margin-top: 15px; /* Added top margin */ }
        label:first-child { margin-top: 0; } /* Remove top margin for first label in a group */
        label span { font-weight: normal; display: inline-block; margin-left: 10px; }
        input[type="radio"] { margin-right: 8px; vertical-align: middle; }
        label > span { vertical-align: middle; }
        input[type="text"], input[type="tel"], input[type="month"], input[type="password"], select { /* Added password type */
            width: calc(100% - 22px); /* Account for padding */
            padding: 10px;
            margin-top: 5px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 1em;
        }
        select { width: 100%; padding: 10px; } /* Select takes full width */
        button {
            display: block;
            width: 100%;
            padding: 12px 20px;
            background-color: #28a745;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 1.1em;
            cursor: pointer;
            transition: background-color 0.2s ease;
            margin-top: 20px;
        }
        button:hover { background-color: #218838; }
        .done-button { background-color: #007bff; }
        .done-button:hover { background-color: #0056b3; }
        .payment-details-section { display: none; margin-top: 20px; padding-top: 15px; border-top: 1px dashed #ccc;}
        .payment-details-section.active { display: block; } /* JS will add this class */
        .error { color: #dc3545; background-color: #f8d7da; border: 1px solid #f5c6cb; padding: 15px; border-radius: 4px; margin-bottom: 20px; }
        .error strong { display: block; margin-bottom: 5px;}
        .error ul { margin: 0; padding-left: 20px; list-style: disc; }
        .error-message { border-color: #dc3545; } /* Style for general page error */

        /* Style for the FPX login details container */
        #fpx-login-details {
             margin-top: 20px;
             padding-top: 15px;
             border-top: 1px dotted #ddd;
             display: none; /* Initially hidden */
        }
        .security-warning {
            color: #856404;
            background-color: #fff3cd;
            border: 1px solid #ffeeba;
            padding: .75rem 1.25rem;
            margin-top: 15px;
            border-radius: .25rem;
            font-size: 0.9em;
        }
    </style>
</head>
<body>

<div class="container">

    <?php if ($error_message): ?>
        <!-- General Page Error -->
        <h1>Error</h1>
        <div class="error error-message">
            <?php echo htmlspecialchars($error_message); ?>
        </div>
         <p style="text-align: center;"><a href="<?php echo htmlspecialchars($planSelectionPageUrl); ?>">Go back to plan selection</a></p>

    <?php elseif ($processor && $processor->getStatus() === 'successful'): ?>
        <!-- Stage 4: Payment Successful (No auto-logout here) -->
        <div class="success-message">
            <h1>Payment Successful!</h1>
            <p>Thank you for subscribing to the <strong><?php echo htmlspecialchars($processor->getTier()->name); ?></strong> plan.</p>
            <p>Your subscription is now active and your account type updated.</p>
            <button class="done-button" onclick="window.location.href='<?php echo htmlspecialchars($login); ?>'">Login</button> <?php // Changed target to login-Page.php ?>
        </div>

     <?php elseif ($processor && $processor->getStatus() === 'failed'): ?>
        <!-- Stage 5: Payment Failed -->
         <h1>Payment Issue</h1>
          <div class="error">
                <strong>Hello Vendor:</strong>
                <ul>
                    <?php foreach ($processor->getErrors() as $err): ?>
                        <li><?php echo htmlspecialchars($err); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
         <p style="text-align: center;">Go back to VendorHome page or <a href="<?php echo htmlspecialchars($planSelectionPageUrl); ?>">HomePage</a>.</p>

     <?php // Check for processor instance and pending/details_required status ?>
     <?php elseif ($processor instanceof PaymentProcessor && ($processor->getStatus() === 'pending' || $processor->getStatus() === 'details_required')): ?>
        <!-- Stages 1, 2, 3: Show Summary, Options, Details Form -->
        <h1>Confirm Your Payment</h1>

        <!-- Always Show Summary -->
        <div class="summary">
            <h2>Subscription Summary</h2>
            <p>Plan: <strong><?php echo htmlspecialchars($processor->getTier()->name); ?></strong></p>
            <p>Price: <strong><?php echo htmlspecialchars($processor->getTier()->getFormattedPrice()); ?></strong> <?php echo htmlspecialchars($processor->getTier()->getBillingDescription()); ?></p>
        </div>

        <!-- Show Validation Errors if any -->
        <?php if (!empty($processor->getErrors())): ?>
            <div class="error">
                <strong>Please correct the following errors:</strong>
                <ul>
                    <?php foreach ($processor->getErrors() as $err): ?>
                        <li><?php echo htmlspecialchars($err); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>


        <!-- Form for selecting method OR entering details -->
        <form action="Subscrip_payment-page.php" method="post" id="payment-form">
            <!-- Hidden field -->
            <input type="hidden" name="selected_tier" value="<?php echo htmlspecialchars($processor->getTier()->id); ?>">

             <!-- Payment Method Selection -->
             <div class="payment-options">
                 <h2>Choose Payment Method</h2>
                 <?php foreach ($processor->getAvailableMethods() as $methodId => $methodName): ?>
                     <label>
                         <input type="radio" name="payment_method" value="<?php echo $methodId; ?>"
                                onclick="showDetails('<?php echo $methodId; ?>')"
                                <?php echo ($processor->getSelectedMethod() === $methodId) ? 'checked' : ''; ?> required>
                         <span><?php echo htmlspecialchars($methodName); ?></span>
                     </label>
                 <?php endforeach; ?>
              </div>

             <!-- Details Sections (initially hidden) -->
             <div class="payment-details">
                  <h2 id="details-heading" style="display: none;">Enter Payment Details</h2>

                  <!-- Credit/Debit Card Details -->
                  <div id="details-card" class="payment-details-section <?php echo ($processor->getSelectedMethod() === 'card') ? 'active' : ''; ?>">
                      <label for="card_number">Card Number</label>
                      <input type="text" id="card_number" name="card_number" inputmode="numeric" autocomplete="cc-number" placeholder="•••• •••• •••• ••••" value="<?php echo htmlspecialchars($_POST['card_number'] ?? ''); ?>">
                      <label for="card_expiry">Expiry Date (YYYY-MM)</label>
                      <input type="month" id="card_expiry" name="card_expiry" autocomplete="cc-exp" placeholder="YYYY-MM" value="<?php echo htmlspecialchars($_POST['card_expiry'] ?? ''); ?>">
                      <label for="card_cvv">CVV</label>
                      <input type="text" id="card_cvv" name="card_cvv" inputmode="numeric" autocomplete="cc-csc" placeholder="123" maxlength="4" pattern="\d{3,4}" value="<?php echo htmlspecialchars($_POST['card_cvv'] ?? ''); ?>">
                  </div>

                  <!-- Online Banking (FPX) Details -->
                  <div id="details-fpx" class="payment-details-section <?php echo ($processor->getSelectedMethod() === 'fpx') ? 'active' : ''; ?>">
                      <label for="bank_selection">Select Your Bank</label>
                      <select id="bank_selection" name="bank_selection">
                          <option value="" <?php echo empty($_POST['bank_selection']) ? 'selected' : ''; ?>>-- Please Select --</option>
                          <option value="maybank2u" <?php echo ($_POST['bank_selection'] ?? '') === 'maybank2u' ? 'selected' : ''; ?>>Maybank2u</option>
                          <option value="cimbclicks" <?php echo ($_POST['bank_selection'] ?? '') === 'cimbclicks' ? 'selected' : ''; ?>>CIMB Clicks</option>
                          <option value="pbe" <?php echo ($_POST['bank_selection'] ?? '') === 'pbe' ? 'selected' : ''; ?>>Public Bank</option>
                          <!-- Add more banks -->
                      </select>
                      <div id="fpx-login-details" style="<?php echo (isset($_POST['bank_selection']) && !empty($_POST['bank_selection'])) ? 'display: block;' : 'display: none;'; ?>">
                           <p class="security-warning"><strong>Security Warning:</strong> Never enter your real bank password on unofficial sites. This form is for simulation only.</p>
                           <label for="fpx_account_name">Bank Account Holder Name</label>
                           <input type="text" id="fpx_account_name" name="fpx_account_name" placeholder="Name as per bank account" value="<?php echo htmlspecialchars($_POST['fpx_account_name'] ?? ''); ?>">
                           <label for="fpx_account_password">Online Banking Password (Simulation)</label>
                           <input type="password" id="fpx_account_password" name="fpx_account_password" placeholder="Your bank password (simulation only)">
                      </div>
                  </div>

                  <!-- E-wallet Details -->
                  <div id="details-ewallet" class="payment-details-section <?php echo ($processor->getSelectedMethod() === 'ewallet') ? 'active' : ''; ?>">
                      <label for="ewallet_phone">E-wallet Phone Number (e.g., +60123456789)</label>
                      <input type="tel" id="ewallet_phone" name="ewallet_phone" inputmode="tel" autocomplete="tel" placeholder="+60123456789" value="<?php echo htmlspecialchars($_POST['ewallet_phone'] ?? ''); ?>">
                      <p style="font-size:0.9em; color:#666; margin-top:10px;">Enter the phone number linked to your E-wallet (e.g., Touch 'n Go, GrabPay, Boost).</p>
                  </div>

                 <!-- Hidden field and Submit Button -->
                 <input type="hidden" name="action" value="process_payment">
                 <button type="submit" id="proceed-button" style="display: none;">Proceed Payment</button>
             </div> <!-- /.payment-details -->

        </form>

    <?php endif; // End check for processor instance and pending/details_required status ?>

    <?php // Fallback message if no condition above matched (e.g., unexpected status) ?>
    <?php if (!$error_message && (!$processor || !in_array($processor->getStatus(), ['successful', 'failed', 'pending', 'details_required']))): ?>
        <p>An unexpected state occurred. Please try again.</p>
    <?php endif; ?>

</div> <!-- /.container -->

<?php // *** RESTORED FULL JAVASCRIPT BLOCK *** ?>
<script>
    function showDetails(methodId) {
        // Hide all detail sections first
        document.querySelectorAll('.payment-details-section').forEach(section => {
            section.classList.remove('active');
            // Disable inputs in hidden sections
            section.querySelectorAll('input, select').forEach(input => input.disabled = true);
        });

        // Show the selected one
        const selectedSection = document.getElementById('details-' + methodId);
        if (selectedSection) {
            selectedSection.classList.add('active');
             // Re-enable inputs in the active section
            selectedSection.querySelectorAll('input, select').forEach(input => input.disabled = false);
             // Special handling for FPX login details - keep them hidden initially
            if (methodId === 'fpx') {
                 const fpxLogin = document.getElementById('fpx-login-details');
                 if (fpxLogin) {
                    // Check if a bank is already selected (e.g., after validation error)
                    const bankSelect = document.getElementById('bank_selection');
                    if (bankSelect && bankSelect.value !== '') {
                        fpxLogin.style.display = 'block';
                        fpxLogin.querySelectorAll('input').forEach(input => input.disabled = false); // Enable login fields
                    } else {
                         fpxLogin.style.display = 'none';
                         fpxLogin.querySelectorAll('input').forEach(input => input.disabled = true); // Disable login fields
                    }
                 }
            } else {
                 // Hide FPX login if another method is chosen
                 const fpxLogin = document.getElementById('fpx-login-details');
                 if (fpxLogin) fpxLogin.style.display = 'none';
            }
        }

         // Show the details heading and proceed button only when a method is selected
         document.getElementById('details-heading').style.display = 'block';
         document.getElementById('proceed-button').style.display = 'block';
    }

    // Event listener for the bank selection dropdown
    const bankSelect = document.getElementById('bank_selection');
    if (bankSelect) {
        bankSelect.addEventListener('change', function() {
            const fpxLoginSection = document.getElementById('fpx-login-details');
            if (fpxLoginSection) {
                if (this.value && this.value !== '') {
                    fpxLoginSection.style.display = 'block';
                    fpxLoginSection.querySelectorAll('input').forEach(input => input.disabled = false);
                } else {
                    fpxLoginSection.style.display = 'none';
                    fpxLoginSection.querySelectorAll('input').forEach(input => input.disabled = true);
                }
            }
        });
    }

    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function() {
        const checkedRadio = document.querySelector('input[name="payment_method"]:checked');
        if (checkedRadio) {
            showDetails(checkedRadio.value);
        } else {
             document.getElementById('details-heading').style.display = 'none';
             document.getElementById('proceed-button').style.display = 'none';
        }

         // Trigger the change event on bank select initially if pre-selected
         if (bankSelect && bankSelect.value !== '') {
             bankSelect.dispatchEvent(new Event('change'));
         }
    });
</script>
<?php // *** END RESTORED JAVASCRIPT BLOCK *** ?>

</body>
</html>