<?php

class SubscriptionTierDefinition {
    public string $id;
    public string $name;
    public float $price;
    public int $max_products; // Use int, -1 for unlimited
    public float $commission_rate;
    public int $duration_months; // Duration from original definition
    public string $currency = 'RM';
    public string $billingCycle = 'year'; // Based on previous request

    // In a real app, fetch this from the 'subscription_tiers' table in your DB
    // based on the plan ('bronze', 'silver', 'gold')
    private static $tierDefinitions = [
         'bronze' => [
            'name' => 'Bronze',
            'price' => 199.99,
            'duration' => 12,
            'max_products' => -1, // Represent unlimited
            'commission_rate' => 10.0
        ],
        'silver' => [
            'name' => 'Silver',
            'price' => 499.99,
            'duration' => 12,
            'max_products' => -1,
            'commission_rate' => 7.0
        ],
        'gold' => [
            'name' => 'Gold',
            'price' => 999.99,
            'duration' => 12,
            'max_products' => -1, // Represent unlimited
            'commission_rate' => 5.0
        ]
    ];

    // Private constructor to force usage of factory method
    private function __construct(string $id, array $data) {
        $this->id = $id;
        $this->name = $data['name'];
        $this->price = (float)$data['price'];
        $this->max_products = (int)$data['max_products'];
        $this->commission_rate = (float)$data['commission_rate'];
        $this->duration_months = (int)$data['duration']; // Store original duration
    }

    /**
     * Factory method to create a Tier Definition object from an ID.
     * Returns null if the tier ID is invalid.
     * In a real app, this would query the database.
     */
    public static function findById(string $id): ?SubscriptionTierDefinition {
        if (isset(self::$tierDefinitions[$id])) {
            return new self($id, self::$tierDefinitions[$id]);
        }
        // Add DB query logic here in a real app:
        // $db = DatabaseManager::getInstance()->getConnection();
        // $stmt = $db->prepare("SELECT name, price, duration, max_products, commission_rate FROM subscription_tiers WHERE plan = ?");
        // $stmt->execute([$id]);
        // $data = $stmt->fetch(PDO::FETCH_ASSOC);
        // if ($data) {
        //     return new self($id, $data);
        // }

        return null; // Tier definition not found
    }

    public function getFormattedPrice(): string {
        return $this->currency . number_format($this->price, 2);
    }

    public function getBillingDescription(): string {
         return "per " . $this->billingCycle;
    }
}