<?php

class Notification {
    private $db;
    private $userId;
    
    /**
     * Constructor
     * 
     * @param Database|PDO $db Database connection
     * @param int|null $userId User ID
     */
    public function __construct($db, $userId = null) {
        $this->db = $db;
        $this->userId = $userId;
    }
    
    /**
     * Get unread notification count for the user
     * 
     * @return int Unread notification count
     */
    public function getUnreadCount() {
        if (!$this->userId) return 0;
        
        try {
            $query = "
                SELECT COUNT(*) as unread_count 
                FROM notifications 
                WHERE user_id = ? AND is_read = 0";
            
            $stmt = $this->db->prepare($query);
            $stmt->execute([$this->userId]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return $result['unread_count'] ?? 0;
        } catch (Exception $e) {
            error_log("Get unread count error: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Get recent notifications for the user
     * 
     * @param int $limit Maximum number of notifications to retrieve
     * @return array Recent notifications
     */
    public function getRecentNotifications($limit = 5) {
        if (!$this->userId) return [];
        
        try {
            // Cast to integer for security
            $limit = (int)$limit;
            
            $query = "
                SELECT * FROM notifications
                WHERE user_id = ?
                ORDER BY created_at DESC
                LIMIT " . $limit;
            
            $stmt = $this->db->prepare($query);
            $stmt->execute([$this->userId]);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Get recent notifications error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Mark all notifications as read for the user
     * 
     * @return array Result with success status and message
     */
    public function markAllAsRead() {
        if (!$this->userId) return [
            'success' => false,
            'message' => 'User ID not set',
            'unread_count' => 0
        ];
        
        try {
            $query = "
                UPDATE notifications 
                SET is_read = 1 
                WHERE user_id = ? AND is_read = 0";
            
            $stmt = $this->db->prepare($query);
            $stmt->execute([$this->userId]);
            
            return [
                'success' => true,
                'message' => 'All notifications marked as read',
                'unread_count' => 0
            ];
        } catch (Exception $e) {
            error_log("Mark all as read error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
                'unread_count' => $this->getUnreadCount()
            ];
        }
    }
    
    /**
     * Create a new notification
     * 
     * @param string $message Notification message
     * @param string $type Notification type (order, system, promotional)
     * @param string|null $link Optional link to related content
     * @return int|boolean Notification ID or false on failure
     */
    public function createNotification($message, $type = 'system', $link = null) {
        if (!$this->userId) return false;
        
        try {
            $query = "
                INSERT INTO notifications (user_id, type, message, link, created_at)
                VALUES (?, ?, ?, ?, NOW())";
            
            $stmt = $this->db->prepare($query);
            $stmt->execute([$this->userId, $type, $message, $link]);
            
            return $this->db->lastInsertId();
        } catch (Exception $e) {
            error_log("Create notification error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get user notifications with optional filtering
     * 
     * @param string $filter Filter criteria (all, unread, order, system, promotional, etc.)
     * @param string $userType User type for role-specific filters (customer, vendor, admin, staff)
     * @param int $limit Maximum number of notifications to retrieve
     * @return array Notifications
     */
    public function getUserNotifications($filter = 'all', $userType = 'customer', $limit = 50) {
        if (!$this->userId) return [];
        
        try {
            // Cast limit to integer for security (prevent SQL injection)
            $limit = (int)$limit;
            
            // Prepare the base query
            $notificationsQuery = "SELECT * FROM notifications WHERE user_id = ?";
            $params = [$this->userId];
            
            // Apply filters
            if ($filter === 'unread') {
                $notificationsQuery .= " AND is_read = 0";
            } elseif ($filter === 'order') {
                $notificationsQuery .= " AND type = 'order'";
            } elseif ($filter === 'system') {
                $notificationsQuery .= " AND type = 'system'";
            } elseif ($filter === 'promotional') {
                $notificationsQuery .= " AND type = 'promotional'";
            }
            
            // Add vendor-specific filters for vendors
            if ($userType === 'vendor') {
                if ($filter === 'stock') {
                    $notificationsQuery .= " AND message LIKE '%stock%'";
                }
            }
            
            // Add admin-specific filters for admins
            if ($userType === 'admin') {
                if ($filter === 'user') {
                    $notificationsQuery .= " AND message LIKE '%vendor%' OR message LIKE '%user%' OR message LIKE '%customer%'";
                } elseif ($filter === 'report') {
                    $notificationsQuery .= " AND message LIKE '%report%'";
                }
            }
            
            // Add staff-specific filters for staff
            if ($userType === 'staff') {
                if ($filter === 'task') {
                    $notificationsQuery .= " AND message LIKE '%task%' OR message LIKE '%assigned%'";
                }
            }
            
            // Add order by and limit (using direct integer, not a parameter)
            $notificationsQuery .= " ORDER BY created_at DESC LIMIT " . $limit;
            
            // Execute the query
            $stmt = $this->db->prepare($notificationsQuery);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Get user notifications error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Mark a notification as read
     * 
     * @param int $notificationId Notification ID
     * @return array Result with success status, message, and unread count
     */
    public function markAsRead($notificationId) {
        if (!$this->userId) return [
            'success' => false,
            'message' => 'User ID not set'
        ];
        
        try {
            // Update notification
            $markReadQuery = "UPDATE notifications SET is_read = 1 WHERE notification_id = ? AND user_id = ?";
            $markReadStmt = $this->db->prepare($markReadQuery);
            $markReadStmt->execute([$notificationId, $this->userId]);
            
            // Get new unread count
            $unreadCount = $this->getUnreadCount();
            
            return [
                'success' => true, 
                'message' => 'Notification marked as read',
                'unread_count' => $unreadCount
            ];
        } catch (Exception $e) {
            error_log("Mark as read error: " . $e->getMessage());
            return [
                'success' => false, 
                'message' => 'Error: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Create a new notification (alias for createNotification for API consistency)
     * 
     * @param string $type Notification type (order, system, promotional)
     * @param string $message Notification message
     * @param string|null $link Optional link to related content
     * @return int|boolean Notification ID or false on failure
     */
    public function create($type, $message, $link = null) {
        return $this->createNotification($message, $type, $link);
    }
}