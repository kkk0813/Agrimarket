<?php
class User {
    private $id;
    private $username;
    private $email;
    private $userType;
    private $db;
    
    public function __construct($db) {
        $this->db = $db;
    }
    
    // Getters and setters
    public function getId() { return $this->id; }
    public function getUsername() { return $this->username; }
    public function getEmail() { return $this->email; }
    public function getUserType() { return $this->userType; }
    
    public function login($email, $password) {
        try {
            $stmt = $this->db->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user && password_verify($password, $user['password'])) {
                // Set object properties
                $this->id = $user['user_id'];
                $this->username = $user['username'];
                $this->email = $user['email'];
                $this->userType = $user['user_type'];
                
                // Check vendor subscription status if user is a vendor
                if ($this->userType === 'vendor') {
                    $this->updateVendorVerificationStatus($this->id);
                }
                
                // Return true indicating successful login
                return true;
            }
            return false;
        } catch (PDOException $e) {
            throw new Exception("Login failed: " . $e->getMessage());
        }
    }

    private function updateVendorVerificationStatus($userId) {
        try {
            // Check for active subscription
            $stmt = $this->db->prepare("
                SELECT subscription_end_date 
                FROM user_subscriptions 
                WHERE user_id = ? 
                AND status = 'active' 
                ORDER BY subscription_end_date DESC 
                LIMIT 1
            ");
            $stmt->execute([$userId]);
            $subscription = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Set verification status based on subscription
            $isVerified = 0; // Default to not verified
            if ($subscription && strtotime($subscription['subscription_end_date']) > time()) {
                // Subscription exists and hasn't expired
                $isVerified = 1;
            }
            
            // Update vendor verification status
            $stmt = $this->db->prepare("
                UPDATE vendors 
                SET is_verified = ? 
                WHERE user_id = ?
            ");
            $stmt->execute([$isVerified, $userId]);
            
        } catch (PDOException $e) {
            // Log error but don't stop login process
            error_log("Failed to update vendor verification: " . $e->getMessage());
        }
    }
    
    public function register($userData) {
        try {
            // Begin transaction
            $this->db->beginTransaction();
            
            // Hash the password
            $hashedPassword = password_hash($userData['password'], PASSWORD_DEFAULT);
            
            // Insert into users table
            $stmt = $this->db->prepare("
                INSERT INTO users (username, email, password, user_type, created_at, status) 
                VALUES (?, ?, ?, ?, NOW(), 'active')
            ");
            $username = strtolower($userData['first_name'] . $userData['last_name']);
            $stmt->execute([$username, $userData['email'], $hashedPassword, $userData['role']]);
            $userId = $this->db->lastInsertId();
            
            // Insert into user_profiles table
            $stmt = $this->db->prepare("
                INSERT INTO user_profiles (user_id, first_name, last_name, phone_number)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$userId, $userData['first_name'], $userData['last_name'], $userData['phone']]);
            
            // If user is a vendor, create vendor entry
            if ($userData['role'] === 'vendor') {
                $stmt = $this->db->prepare("
                    INSERT INTO vendors (user_id, business_name)
                    VALUES (?, ?)
                ");
                $businessName = $userData['first_name'] . "'s Farm";
                $stmt->execute([$userId, $businessName]);
            }
            
            // Commit transaction
            $this->db->commit();
            
            // Set object properties
            $this->id = $userId;
            $this->username = $username;
            $this->email = $userData['email'];
            $this->userType = $userData['role'];
            
            return true;
        } catch (PDOException $e) {
            // Roll back transaction on error
            $this->db->rollBack();
            throw new Exception("Registration failed: " . $e->getMessage());
        }
    }

    public function emailExists($email) {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
        $stmt->execute([$email]);
        return ($stmt->fetchColumn() > 0);
    }
    
    public function saveToSession() {
        $_SESSION['user_id'] = $this->id;
        $_SESSION['username'] = $this->username;
        $_SESSION['email'] = $this->email;
        $_SESSION['user_type'] = $this->userType;
    }
    
    public static function logout() {
        $_SESSION = array();
        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time()-42000, '/');
        }
        session_destroy();
    }

    public function getUserById($userId) {
        try {
            $stmt = $this->db->prepare("SELECT * FROM users WHERE user_id = ?");
            $stmt->execute([$userId]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error fetching user: " . $e->getMessage());
        }
    }
    
    public function getUserProfile($userId) {
        try {
            $stmt = $this->db->prepare("SELECT * FROM user_profiles WHERE user_id = ?");
            $stmt->execute([$userId]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error fetching user profile: " . $e->getMessage());
        }
    }
    
    public function getStaffTasks($userId) {
        try {
            $stmt = $this->db->prepare("
                SELECT * FROM staff_tasks 
                WHERE staff_id = ? 
                ORDER BY due_date ASC
            ");
            $stmt->execute([$userId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error fetching staff tasks: " . $e->getMessage());
        }
    }
    
    public function updateProfile($userData) {
        try {
            // Begin transaction
            $this->db->beginTransaction();
            
            // Check if profile already exists
            $checkStmt = $this->db->prepare("SELECT profile_id FROM user_profiles WHERE user_id = ?");
            $checkStmt->execute([$userData['user_id']]);
            
            if ($checkStmt->rowCount() > 0) {
                // Update existing profile
                $sql = "
                    UPDATE user_profiles 
                    SET first_name = ?, last_name = ?, phone_number = ?, 
                        address = ?, city = ?, state = ?, country = ?, 
                        postal_code = ?, bio = ?
                ";
                
                // Add profile_image to the query if it was provided
                if (!empty($userData['profile_image'])) {
                    $sql .= ", profile_image = ? ";
                }
                
                $sql .= " WHERE user_id = ?";
                
                $updateStmt = $this->db->prepare($sql);
                
                $params = [
                    $userData['first_name'], 
                    $userData['last_name'], 
                    $userData['phone_number'], 
                    $userData['address'] ?? null, 
                    $userData['city'] ?? null, 
                    $userData['state'] ?? null, 
                    $userData['country'] ?? null, 
                    $userData['postal_code'] ?? null, 
                    $userData['bio'] ?? null
                ];
                
                if (!empty($userData['profile_image'])) {
                    $params[] = $userData['profile_image'];
                }
                
                $params[] = $userData['user_id'];
                
                $updateStmt->execute($params);
            } else {
                // Create new profile
                $sql = "
                    INSERT INTO user_profiles 
                    (user_id, first_name, last_name, phone_number, 
                     address, city, state, country, postal_code, bio";
                
                // Add profile_image to the query if it was provided
                if (!empty($userData['profile_image'])) {
                    $sql .= ", profile_image";
                }
                
                $sql .= ") VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?";
                
                if (!empty($userData['profile_image'])) {
                    $sql .= ", ?";
                }
                
                $sql .= ")";
                
                $insertStmt = $this->db->prepare($sql);
                
                $params = [
                    $userData['user_id'], 
                    $userData['first_name'], 
                    $userData['last_name'], 
                    $userData['phone_number'], 
                    $userData['address'] ?? null, 
                    $userData['city'] ?? null, 
                    $userData['state'] ?? null, 
                    $userData['country'] ?? null, 
                    $userData['postal_code'] ?? null, 
                    $userData['bio'] ?? null
                ];
                
                if (!empty($userData['profile_image'])) {
                    $params[] = $userData['profile_image'];
                }
                
                $insertStmt->execute($params);
            }
            
            // Update username if first or last name changed
            $newUsername = strtolower($userData['first_name'] . $userData['last_name']);
            
            // Check if username already exists (excluding current user)
            $checkStmt = $this->db->prepare("SELECT COUNT(*) FROM users WHERE username = ? AND user_id != ?");
            $checkStmt->execute([$newUsername, $userData['user_id']]);
            
            if ($checkStmt->fetchColumn() > 0) {
                // Username already exists, add a number
                $counter = 1;
                $baseUsername = $newUsername;
                do {
                    $newUsername = $baseUsername . $counter;
                    $counter++;
                    $checkStmt->execute([$newUsername, $userData['user_id']]);
                } while ($checkStmt->fetchColumn() > 0);
            }
            
            // Update username in users table
            $updateUsername = $this->db->prepare("UPDATE users SET username = ? WHERE user_id = ?");
            $updateUsername->execute([$newUsername, $userData['user_id']]);
            
            // Commit transaction
            $this->db->commit();
            
            return [
                'success' => true, 
                'message' => 'Profile updated successfully!',
                'new_username' => $newUsername
            ];
        } catch (PDOException $e) {
            // Roll back transaction on error
            $this->db->rollBack();
            throw new Exception("Update failed: " . $e->getMessage());
        }
    }
    
    public function updatePassword($userId, $currentPassword, $newPassword) {
        try {
            // Verify current password
            $stmt = $this->db->prepare("SELECT password FROM users WHERE user_id = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($currentPassword, $user['password'])) {
                // Update password
                $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                $updateStmt = $this->db->prepare("UPDATE users SET password = ? WHERE user_id = ?");
                $updateStmt->execute([$hashedPassword, $userId]);
                
                return ['success' => true, 'message' => 'Password updated successfully!'];
            } else {
                return ['success' => false, 'error' => 'Current password is incorrect'];
            }
        } catch (PDOException $e) {
            throw new Exception("Password update failed: " . $e->getMessage());
        }
    }
}
?>