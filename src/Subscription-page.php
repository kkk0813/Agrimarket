<?php
include 'components/header.php';

// Define the subscription tiers data
$tiers = [
    'bronze' => [
        'plan' => 'bronze',
        'name' => 'Bronze',
        'price' => 199.99,
        'duration' => 12,
        'max_products' => 50,
        'commission_rate' => 10
    ],
    'silver' => [
        'plan' => 'silver',
        'name' => 'Silver',
        'price' => 499.99,
        'duration' => 12,
        'max_products' => 250,
        'commission_rate' => 7
    ],
    'gold' => [
        'plan' => 'gold',
        'name' => 'Gold',
        'price' => 999.99,
        'duration' => 12,
        'max_products' => -1,
        'commission_rate' => 5
    ]
];

// Define dashboard URL (adjust path as needed)
$dashboardUrl = "home-page.php"; 

?>

<style>
    /* Remove body styles that may conflict with your theme */
    .subscription-container {
        max-width: 1100px;
        width: 100%;
        margin: 40px auto;
        padding: 0 20px;
    }
    
    .subscription-heading {
        text-align: center;
        margin-bottom: 40px;
        color: #333;
        font-weight: 500;
    }

    /* Tier Container */
    .tier-container {
        display: flex;
        justify-content: center;
        gap: 30px;
        flex-wrap: wrap;
        margin-bottom: 50px;
    }

    /* Tier Card Styles */
    .tier-card {
        background-color: #fff;
        border: 1px solid #e9ecef;
        border-radius: 8px;
        text-align: center;
        flex: 1;
        min-width: 280px;
        max-width: 320px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
        cursor: pointer;
        position: relative;
        display: flex;
        flex-direction: column;
        padding: 25px 20px;
        overflow: hidden;
    }
    
    .tier-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.08);
    }
    
    .tier-bronze { border-top: 4px solid #cd7f32; }
    .tier-silver { border-top: 4px solid #adb5bd; }
    .tier-gold { border-top: 4px solid #ffc107; }
    
    .tier-select {
        text-align: left;
        margin-bottom: 15px;
        font-size: 0.95em;
        color: #555;
    }
    
    .tier-select input[type="radio"] {
        margin-right: 6px;
        vertical-align: middle;
    }
    
    .tier-select span {
        vertical-align: middle;
    }
    
    .tier-card h2 {
        color: #343a40;
        margin-top: 0;
        margin-bottom: 15px;
        font-size: 1.5em;
        font-weight: 500;
    }
    
    .tier-price {
        font-size: 2.2em;
        font-weight: bold;
        color: #007bff;
        margin-bottom: 2px;
    }
    
    .tier-duration {
        font-size: 0.9em;
        color: #6c757d;
        margin-bottom: 25px;
    }
    
    .tier-divider {
        border-top: 1px solid #e9ecef;
        margin: 0 auto 20px auto;
        width: 80%;
    }
    
    .tier-details {
        margin-top: auto;
        font-size: 0.9em;
        color: #495057;
        text-align: left;
        padding-left: 10px;
        padding-right: 10px;
    }
    
    .tier-details p { margin: 8px 0; }
    .tier-details strong { font-weight: 500; }
    
    .tier-card:has(input[type="radio"]:checked) {
        border-color: #007bff;
        box-shadow: 0 6px 20px rgba(0, 123, 255, 0.15);
    }
    
    .tier-card:focus-within {
        outline: 2px solid #007bff;
        outline-offset: 2px;
        border-color: #007bff;
    }

    /* Form Actions */
    .form-actions {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 20px;
        margin-top: 40px;
        margin-bottom: 20px;
        flex-wrap: wrap;
    }

    /* Action Buttons */
    .action-button {
        display: inline-block;
        padding: 12px 25px;
        color: white;
        border: none;
        border-radius: 5px;
        font-size: 1.1em;
        font-weight: 500;
        text-decoration: none;
        cursor: pointer;
        transition: background-color 0.2s ease, box-shadow 0.2s ease;
        text-align: center;
        min-width: 180px;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
    }
    
    .action-button:hover {
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
    }

    .back-button {
        background-color: #6c757d;
    }
    
    .back-button:hover {
        background-color: #5a6268;
        color: white;
    }

    .submit-button {
        background-color: #28a745;
    }
    
    .submit-button:hover {
        background-color: #218838;
    }
</style>

<body>

<div class="subscription-container">
    <h1 class="subscription-heading">Choose Your Subscription Plan</h1>

    <form action="Subscrip_payment-page.php" method="post">
        <div class="tier-container">
            <?php foreach ($tiers as $tier): ?>
                <!-- Tier card HTML -->
                <div class="tier-card tier-<?php echo htmlspecialchars($tier['plan']); ?>"
                     onclick="document.getElementById('radio-<?php echo htmlspecialchars($tier['plan']); ?>').checked = true;"
                     tabindex="0">
                         <div class="tier-select">
                            <input type="radio" name="selected_tier" value="<?php echo htmlspecialchars($tier['plan']); ?>" id="radio-<?php echo htmlspecialchars($tier['plan']); ?>" required class="tier-radio-button" aria-labelledby="label-<?php echo htmlspecialchars($tier['plan']); ?>">
                            <span id="label-<?php echo htmlspecialchars($tier['plan']); ?>">Select Plan</span>
                         </div>
                         <h2><?php echo htmlspecialchars($tier['name']); ?></h2>
                         <div class="tier-price">RM<?php echo number_format($tier['price'], 2); ?></div>
                         <div class="tier-duration">per year</div>
                         <div class="tier-divider"></div>
                         <div class="tier-details">
                            <p>Max Products: <?php echo ($tier['max_products'] === -1 || is_null($tier['max_products'])) ? 'Unlimited' : number_format($tier['max_products']); ?></p>
                            <p>Commission Rate: <?php echo htmlspecialchars($tier['commission_rate']); ?>%</p>
                         </div>
                         </div>
            <?php endforeach; ?>
        </div>

        <div class="form-actions">
            <a href="<?php echo htmlspecialchars($dashboardUrl); ?>" class="action-button back-button">Back to Dashboard</a>
            <button type="submit" class="action-button submit-button">Proceed to Payment</button>
        </div>
    </form>
</div>

<?php include 'components/footer.php';?>