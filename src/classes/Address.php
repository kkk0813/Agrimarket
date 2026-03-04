<?php
/**
 * Address Class
 * 
 * Handles shipping and billing addresses for users
 */
class Address {
    private $pdo;
    private $userId;
    private $addressId;
    private $addressType;
    private $recipientName;
    private $streetAddress;
    private $city;
    private $state;
    private $country;
    private $postalCode;
    private $phoneNumber;
    private $isDefault;
    
    /**
     * Constructor
     * 
     * @param PDO $pdo Database connection
     * @param int $userId User ID
     */
    public function __construct($pdo, $userId) {
        $this->pdo = $pdo;
        $this->userId = $userId;
        $this->addressType = 'shipping';
        $this->isDefault = false;
    }
    
    /**
     * Set recipient name
     * 
     * @param string $name Recipient name
     * @return Address Current instance for method chaining
     */
    public function setRecipientName($name) {
        $this->recipientName = $name;
        return $this;
    }
    
    /**
     * Set street address
     * 
     * @param string $address Street address
     * @return Address Current instance for method chaining
     */
    public function setStreetAddress($address) {
        $this->streetAddress = $address;
        return $this;
    }
    
    /**
     * Set city
     * 
     * @param string $city City
     * @return Address Current instance for method chaining
     */
    public function setCity($city) {
        $this->city = $city;
        return $this;
    }
    
    /**
     * Set state/province
     * 
     * @param string $state State/province
     * @return Address Current instance for method chaining
     */
    public function setState($state) {
        $this->state = $state;
        return $this;
    }
    
    /**
     * Set country
     * 
     * @param string $country Country
     * @return Address Current instance for method chaining
     */
    public function setCountry($country) {
        $this->country = $country;
        return $this;
    }
    
    /**
     * Set postal code
     * 
     * @param string $code Postal code
     * @return Address Current instance for method chaining
     */
    public function setPostalCode($code) {
        $this->postalCode = $code;
        return $this;
    }
    
    /**
     * Set phone number
     * 
     * @param string $phone Phone number
     * @return Address Current instance for method chaining
     */
    public function setPhoneNumber($phone) {
        $this->phoneNumber = $phone;
        return $this;
    }
    
    /**
     * Set address type (shipping/billing)
     * 
     * @param string $type Address type
     * @return Address Current instance for method chaining
     */
    public function setAddressType($type) {
        $this->addressType = $type;
        return $this;
    }
    
    /**
     * Set default status
     * 
     * @param bool $isDefault Is default address
     * @return Address Current instance for method chaining
     */
    public function setDefault($isDefault) {
        $this->isDefault = $isDefault;
        return $this;
    }
    
    /**
     * Save address to database
     * 
     * @return int|boolean Address ID or false on failure
     */
    public function save() {
        try {
            // If this is set as default, update other addresses
            if ($this->isDefault) {
                $updateOtherAddressesQuery = "
                    UPDATE addresses 
                    SET is_default = 0 
                    WHERE user_id = ? AND address_type = ?
                ";
                
                $updateOtherAddressesStmt = $this->pdo->prepare($updateOtherAddressesQuery);
                $updateOtherAddressesStmt->execute([$this->userId, $this->addressType]);
            }
            
            // Create a new address
            $createAddressQuery = "
                INSERT INTO addresses 
                (user_id, address_type, recipient_name, street_address, city, state, country, postal_code, phone_number, is_default)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ";
            
            $createAddressStmt = $this->pdo->prepare($createAddressQuery);
            $createAddressStmt->execute([
                $this->userId,
                $this->addressType,
                $this->recipientName,
                $this->streetAddress,
                $this->city,
                $this->state,
                $this->country,
                $this->postalCode,
                $this->phoneNumber,
                $this->isDefault ? 1 : 0
            ]);
            
            $this->addressId = $this->pdo->lastInsertId();
            return $this->addressId;
            
        } catch (Exception $e) {
            error_log("Save address error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get address ID
     * 
     * @return int Address ID
     */
    public function getAddressId() {
        return $this->addressId;
    }
    
    /**
     * Get user's saved addresses
     * 
     * @param PDO $pdo Database connection
     * @param int $userId User ID
     * @param string|null $type Address type (optional)
     * @return array User addresses
     */
    public static function getUserAddresses($pdo, $userId, $type = null) {
        try {
            $addressesQuery = "
                SELECT * FROM addresses
                WHERE user_id = ?
            ";
            
            $params = [$userId];
            
            if ($type) {
                $addressesQuery .= " AND address_type = ?";
                $params[] = $type;
            }
            
            $addressesQuery .= " ORDER BY is_default DESC";
            
            $addressesStmt = $pdo->prepare($addressesQuery);
            $addressesStmt->execute($params);
            return $addressesStmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (Exception $e) {
            error_log("Get user addresses error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get address by ID
     * 
     * @param PDO $pdo Database connection
     * @param int $addressId Address ID
     * @return array|boolean Address data or false if not found
     */
    public static function getAddressById($pdo, $addressId) {
        try {
            $addressQuery = "SELECT * FROM addresses WHERE address_id = ?";
            $addressStmt = $pdo->prepare($addressQuery);
            $addressStmt->execute([$addressId]);
            return $addressStmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Get address by ID error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Create address for order
     * 
     * @param PDO $pdo Database connection
     * @param int $userId User ID
     * @param string $firstName First name
     * @param string $lastName Last name
     * @param string $streetAddress Street address
     * @param string $city City
     * @param string $state State
     * @param string $country Country
     * @param string $postalCode Postal code
     * @param string $phone Phone number
     * @param string $type Address type
     * @return int|boolean Address ID or false on failure
     */
    public static function createOrderAddress($pdo, $userId, $firstName, $lastName, $streetAddress, $city, $state, $country, $postalCode, $phone, $type = 'shipping') {
        $address = new Address($pdo, $userId);
        $address->setRecipientName($firstName . ' ' . $lastName)
                ->setStreetAddress($streetAddress)
                ->setCity($city)
                ->setState($state)
                ->setCountry($country)
                ->setPostalCode($postalCode)
                ->setPhoneNumber($phone)
                ->setAddressType($type)
                ->setDefault(false);
        
        return $address->save();
    }
}