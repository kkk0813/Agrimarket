<?php
// components/includes/userprofile-ajax-handler.php
require_once 'PDOconn.php';
require_once '../../classes/User.php';
require_once '../../classes/Vendor.php';
session_start();

// Return JSON response
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    send_response(false, ['Not logged in']);
    exit;
}

$userId = $_SESSION['user_id'];
$userType = $_SESSION['user_type'] ?? 'customer';

// Initialize objects
$userObj = new User($pdo);
$vendorObj = null;
if ($userType === 'vendor') {
    $vendorObj = new Vendor($pdo);
}

// Get the action from the request
$action = $_POST['action'] ?? '';

// Route to appropriate handler based on action
switch ($action) {
    case 'update_personal_info':
        handle_personal_info_update($userId, $userObj);
        break;
    case 'update_password':
        handle_password_update($userId, $userObj);
        break;
    case 'update_vendor_info':
        if ($userType !== 'vendor') {
            send_response(false, ['Access denied: Vendor access required']);
        } else {
            handle_vendor_info_update($userId, $vendorObj);
        }
        break;
    default:
        send_response(false, ['Invalid action specified']);
        break;
}

/**
 * Send JSON response
 * @param bool $success Whether the operation was successful
 * @param array|string $messages Error messages or success message
 * @param array $data Additional data to include in the response
 */
function send_response($success, $messages, $data = []) {
    $response = ['success' => $success];
    
    if ($success) {
        $response['message'] = is_array($messages) ? implode(' ', $messages) : $messages;
    } else {
        $response['errors'] = is_array($messages) ? $messages : [$messages];
    }
    
    if (!empty($data)) {
        $response = array_merge($response, $data);
    }
    
    echo json_encode($response);
    exit;
}

/**
 * Handle personal information update
 * @param int $userId The user ID
 * @param User $userObj The User object
 */
function handle_personal_info_update($userId, $userObj) {
    // Get form data
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $phoneNumber = trim($_POST['phone_number'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $country = trim($_POST['country'] ?? '');
    $postalCode = trim($_POST['postal_code'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    
    // Validation
    $errors = [];
    
    if (empty($firstName)) {
        $errors[] = "First name is required";
    }
    
    if (empty($lastName)) {
        $errors[] = "Last name is required";
    }
    
    if (empty($phoneNumber)) {
        $errors[] = "Phone number is required";
    }
    
    if (!empty($errors)) {
        send_response(false, $errors);
        return;
    }
    
    // Process profile image if uploaded
    $imageFile = '';
    
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
        $result = process_image_upload($_FILES['profile_image'], 'profilesimage', $userId);
        if (!$result['success']) {
            send_response(false, $result['error']);
            return;
        }
        $imageFile = $result['file_path'];
    }
    
    try {
        // Prepare data for update
        $userData = [
            'user_id' => $userId,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'phone_number' => $phoneNumber,
            'address' => $address,
            'city' => $city,
            'state' => $state,
            'country' => $country,
            'postal_code' => $postalCode,
            'bio' => $bio
        ];
        
        if (!empty($imageFile)) {
            $userData['profile_image'] = $imageFile;
        }
        
        // Use User class to update profile
        $result = $userObj->updateProfile($userData);
        
        // Update session username if it changed
        if (isset($result['new_username'])) {
            $_SESSION['username'] = $result['new_username'];
        }
        
        $responseData = [];
        if (!empty($imageFile)) {
            $responseData['new_image_path'] = $imageFile;
        }
        if (isset($result['new_username'])) {
            $responseData['new_username'] = $result['new_username'];
        }
        
        send_response(true, $result['message'], $responseData);
        
    } catch (Exception $e) {
        send_response(false, "Update failed: " . $e->getMessage());
    }
}

/**
 * Handle password update
 * @param int $userId The user ID
 * @param User $userObj The User object
 */
function handle_password_update($userId, $userObj) {
    // Get form data
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    // Validation
    $errors = [];
    
    if (empty($currentPassword)) {
        $errors[] = "Current password is required";
    }
    
    if (empty($newPassword)) {
        $errors[] = "New password is required";
    }
    
    if ($newPassword !== $confirmPassword) {
        $errors[] = "New passwords do not match";
    }
    
    if (!empty($errors)) {
        send_response(false, $errors);
        return;
    }
    
    try {
        // Use User class to update password
        $result = $userObj->updatePassword($userId, $currentPassword, $newPassword);
        
        if ($result['success']) {
            send_response(true, $result['message']);
        } else {
            send_response(false, $result['error']);
        }
    } catch (Exception $e) {
        send_response(false, "Password update failed: " . $e->getMessage());
    }
}

/**
 * Handle vendor information update
 * @param int $userId The user ID
 * @param Vendor $vendorObj The Vendor object
 */
function handle_vendor_info_update($userId, $vendorObj) {
    // Get form data
    $businessName = trim($_POST['business_name'] ?? '');
    $businessDescription = trim($_POST['business_description'] ?? '');
    $businessAddress = trim($_POST['business_address'] ?? '');
    $businessRegNumber = trim($_POST['business_registration_number'] ?? '');
    
    // Validation
    $errors = [];
    
    if (empty($businessName)) {
        $errors[] = "Business name is required";
    }
    
    if (!empty($errors)) {
        send_response(false, $errors);
        return;
    }
    
    // Process business logo if uploaded
    $logoFile = '';
    
    if (isset($_FILES['business_logo']) && $_FILES['business_logo']['error'] === UPLOAD_ERR_OK) {
        $result = process_image_upload($_FILES['business_logo'], 'vendors', $userId);
        if (!$result['success']) {
            send_response(false, $result['error']);
            return;
        }
        $logoFile = $result['file_path'];
    }
    
    try {
        // Prepare data for update
        $vendorData = [
            'user_id' => $userId,
            'business_name' => $businessName,
            'business_description' => $businessDescription,
            'business_address' => $businessAddress,
            'business_registration_number' => $businessRegNumber
        ];
        
        if (!empty($logoFile)) {
            $vendorData['business_logo'] = $logoFile;
        }
        
        // Use Vendor class to update info
        $result = $vendorObj->updateVendorInfo($vendorData);
        
        $responseData = [];
        if (!empty($logoFile)) {
            $responseData['new_logo_path'] = $logoFile;
        }
        
        send_response(true, $result['message'], $responseData);
        
    } catch (Exception $e) {
        send_response(false, "Update failed: " . $e->getMessage());
    }
}

/**
 * Process image upload
 * @param array $file The uploaded file ($_FILES array element)
 * @param string $type Upload type ('profiles' or 'vendors')
 * @param int $userId The user ID
 * @return array Result with success status, file path or error message
 */
function process_image_upload($file, $type, $userId) {
    // Use pictures directory instead of uploads
    $targetDir = "../../pictures/" . $type . "/";
    
    // Create directory if it doesn't exist
    if (!file_exists($targetDir)) {
        mkdir($targetDir, 0777, true);
    }
    
    $fileName = $userId . '_' . time() . '_' . basename($file['name']);
    $targetFile = $targetDir . $fileName;
    $imageFileType = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));
    
    // Check if file is an actual image
    $check = getimagesize($file['tmp_name']);
    if ($check === false) {
        return ['success' => false, 'error' => "File is not an image."];
    }
    
    // Check file size (limit to 5MB)
    if ($file['size'] > 5 * 1024 * 1024) {
        return ['success' => false, 'error' => "Sorry, your file is too large. Maximum size is 5MB."];
    }
    
    // Allow only certain file formats
    if (!in_array($imageFileType, ['jpg', 'jpeg', 'png', 'gif'])) {
        return ['success' => false, 'error' => "Sorry, only JPG, JPEG, PNG & GIF files are allowed."];
    }
    
    // Upload the file
    if (!move_uploaded_file($file['tmp_name'], $targetFile)) {
        return ['success' => false, 'error' => "Sorry, there was an error uploading your file."];
    }
    
    // For web paths, use a relative path from the root
    $webPath = "pictures/" . $type . "/" . $fileName;
    
    return ['success' => true, 'file_path' => $webPath];
}
?>