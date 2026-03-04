<?php

require_once 'components/includes/PDOconn.php';
require_once 'SubscriptionTierDefinition.php';

class SubscriptionStorage {
    private PDO $db;

    public function __construct(PDO $dbConnection) {
        $this->db = $dbConnection;
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function activateSubscriptionAndUpdateUser(int $userId, SubscriptionTierDefinition $tier, string $paymentMethod): bool {
        // Start transaction
        $this->db->beginTransaction();

        try {
            // --- Step 1: Fetch User Info ---
            $sqlFetchUser = "SELECT username, user_type FROM users WHERE user_id = :user_id";
            $stmtFetchUser = $this->db->prepare($sqlFetchUser);
            $stmtFetchUser->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $stmtFetchUser->execute();
            $userData = $stmtFetchUser->fetch(PDO::FETCH_ASSOC);

            if (!$userData || empty($userData['username'])) {
                error_log("Subscription Activation Failed: User ID {$userId} not found or username is empty.");
                throw new Exception("Could not retrieve user details to create vendor profile.");
            }
            $userName = $userData['username'];
            $businessName = $userName . "'s Farm";
            
            // --- Step 2: Insert into 'user_subscriptions' table ---
            $startDate = new DateTime();
            $endDate = (new DateTime())->modify('+' . $tier->duration_months . ' months'); 

            $sqlInsertSubscription = "INSERT INTO user_subscriptions
                                    (user_id, plan, subscribed_price, subscribed_max_products,
                                     subscribed_commission_rate, payment_method,
                                     subscription_start_date, subscription_end_date, status)
                                  VALUES
                                    (:user_id, :plan, :price, :max_products, :commission_rate,
                                     :payment_method, :start_date, :end_date, :status)";

            $stmtInsertSubscription = $this->db->prepare($sqlInsertSubscription);
            $maxProductsValue = ($tier->max_products === -1) ? null : $tier->max_products;

            $stmtInsertSubscription->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $stmtInsertSubscription->bindValue(':plan', $tier->name, PDO::PARAM_STR);
            $stmtInsertSubscription->bindValue(':price', $tier->price);
            $stmtInsertSubscription->bindValue(':max_products', $maxProductsValue, ($maxProductsValue === null ? PDO::PARAM_NULL : PDO::PARAM_INT));
            $stmtInsertSubscription->bindValue(':commission_rate', $tier->commission_rate);
            $stmtInsertSubscription->bindValue(':payment_method', $paymentMethod, PDO::PARAM_STR);
            $stmtInsertSubscription->bindValue(':start_date', $startDate->format('Y-m-d H:i:s'));
            $stmtInsertSubscription->bindValue(':end_date', $endDate->format('Y-m-d H:i:s'));
            $stmtInsertSubscription->bindValue(':status', 'active', PDO::PARAM_STR);

            $insertSuccess = $stmtInsertSubscription->execute();

            if (!$insertSuccess) {
                throw new Exception("Failed to insert subscription record.");
            }

            // --- Step 3: Update 'users' table ONLY if not already a vendor ---
            if ($userData['user_type'] !== 'vendor') {
                $sqlUpdateUser = "UPDATE users SET user_type = :user_type WHERE user_id = :user_id";
                $stmtUpdateUser = $this->db->prepare($sqlUpdateUser);
                $stmtUpdateUser->bindValue(':user_type', 'vendor', PDO::PARAM_STR);
                $stmtUpdateUser->bindValue(':user_id', $userId, PDO::PARAM_INT);
                
                $updateSuccess = $stmtUpdateUser->execute();
                
                if (!$updateSuccess) {
                    error_log("Subscription Activation Failed: Failed to update user type for user ID: {$userId}");
                    throw new Exception("Failed to update user account status.");
                }
            }

            // --- Step 4: Check if user is already a vendor ---
            $sqlCheckVendor = "SELECT vendor_id FROM vendors WHERE user_id = :user_id";
            $stmtCheckVendor = $this->db->prepare($sqlCheckVendor);
            $stmtCheckVendor->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $stmtCheckVendor->execute();
            $existingVendor = $stmtCheckVendor->fetch(PDO::FETCH_ASSOC);

            if ($existingVendor) {
                // --- Update existing vendor is_verified status ---
                $sqlUpdateVendor = "UPDATE vendors SET is_verified = 1 WHERE user_id = :user_id";
                $stmtUpdateVendor = $this->db->prepare($sqlUpdateVendor);
                $stmtUpdateVendor->bindValue(':user_id', $userId, PDO::PARAM_INT);
                $vendorSuccess = $stmtUpdateVendor->execute();
                
                if (!$vendorSuccess) {
                    throw new Exception("Failed to update vendor verification status.");
                }
            } else {
                // --- Insert new vendor record with is_verified = 1 ---
                $sqlInsertVendor = "INSERT INTO vendors (user_id, business_name, is_verified) 
                                    VALUES (:user_id, :business_name, 1)";
                $stmtInsertVendor = $this->db->prepare($sqlInsertVendor);
                $stmtInsertVendor->bindValue(':user_id', $userId, PDO::PARAM_INT);
                $stmtInsertVendor->bindValue(':business_name', $businessName, PDO::PARAM_STR);
                
                $insertVendorSuccess = $stmtInsertVendor->execute();
                
                if (!$insertVendorSuccess) {
                    error_log("Subscription Activation Failed: Failed to insert vendor record for user ID: {$userId}.");
                    throw new Exception("Failed to create vendor profile.");
                }
            }

            // --- If all steps succeed, commit the transaction ---
            $this->db->commit();
            return true;

        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log("Transaction Rolled Back during subscription activation: " . $e->getMessage());
            return false;
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log("PDO Exception during subscription activation: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Checks if a user already has an active subscription
     * 
     * @param int $userId The user ID to check
     * @return array|false Returns subscription data if active, false otherwise
     */
    public function hasActiveSubscription(int $userId) {
        try {
            $stmt = $this->db->prepare("
                SELECT * FROM user_subscriptions 
                WHERE user_id = :user_id 
                AND status = 'active'
                AND subscription_end_date > NOW()
                ORDER BY subscription_end_date DESC 
                LIMIT 1
            ");
            $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error checking subscription: " . $e->getMessage());
            return false;
        }
    }
}