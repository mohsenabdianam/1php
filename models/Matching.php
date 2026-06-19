<?php
/**
 * مدل Matching Engine
 * Matching Engine Model
 */

class Matching {
    private $conn;
    private $matchesTable = 'matches';
    private $propertiesTable = 'properties';
    private $customersTable = 'customers';

    public function __construct($conn) {
        $this->conn = $conn;
    }

    /**
     * اجرای موتور تطابق هوشمند
     * Run smart matching algorithm
     */
    public function runMatching() {
        // ابتدا تمام تطابق‌های قدیمی را پاک می‌کنیم
        $this->conn->query("DELETE FROM {$this->matchesTable}");

        // دریافت تمام مشتریان فعال
        $customersResult = $this->conn->query(
            "SELECT * FROM {$this->customersTable} WHERE status = 'فعال'"
        );

        $matchesCreated = 0;

        while ($customer = $customersResult->fetch_assoc()) {
            // دریافت تمام املاک فعال
            $propertiesResult = $this->conn->query(
                "SELECT * FROM {$this->propertiesTable} WHERE status_id = 1"
            );

            while ($property = $propertiesResult->fetch_assoc()) {
                $score = $this->calculateScore($customer, $property);

                // فقط تطابق‌هایی با امتیاز بالاتر از 50 را ذخیره می‌کنیم
                if ($score >= 50) {
                    $reason = $this->getMatchReason($customer, $property, $score);
                    $this->saveMatch($customer['id'], $property['id'], $score, $reason);
                    $matchesCreated++;
                }
            }
        }

        return $matchesCreated;
    }

    /**
     * محاسبه امتیاز تطابق
     * Calculate match score
     */
    private function calculateScore($customer, $property) {
        $score = BASE_MATCH_SCORE; // 50

        // شرط 1: منطقه
        if ($customer['region_id'] == $property['region_id']) {
            // منطقه مطابقت دارد
        } else {
            $score -= 15; // کاهش امتیاز اگر منطقه فرق داشته باشد
        }

        // شرط 2: قیمت
        if ($property['price'] > 0) {
            if ($property['price'] >= $customer['budget_min'] && $property['price'] <= $customer['budget_max']) {
                // قیمت در محدوده بودجه است
            } else {
                $score -= 20; // کاهش امتیاز اگر قیمت خارج از محدوده باشد
            }
        }

        // بونوس: نوع ملک
        if ($customer['property_type_id'] == $property['property_type_id']) {
            $score += TYPE_MATCH_BONUS; // +25
        }

        // بونوس: نوع معامله
        if ($customer['deal_type_id'] == $property['deal_type_id']) {
            $score += DEAL_MATCH_BONUS; // +25
        }

        // اجاره: بررسی اجاره
        if ($property['rent'] > 0 && $customer['budget_min'] > 0) {
            if ($property['rent'] >= $customer['budget_min'] && $property['rent'] <= $customer['budget_max']) {
                $score += 10;
            }
        }

        // حداکثر امتیاز
        return min($score, MAX_MATCH_SCORE);
    }

    /**
     * دریافت دلیل تطابق
     * Get match reason
     */
    private function getMatchReason($customer, $property, $score) {
        $reasons = [];

        if ($customer['region_id'] == $property['region_id']) {
            $reasons[] = "منطقه مطابقت دارد";
        }

        if ($property['price'] > 0 && $property['price'] >= $customer['budget_min'] && $property['price'] <= $customer['budget_max']) {
            $reasons[] = "قیمت در محدوده بودجه است";
        }

        if ($customer['property_type_id'] == $property['property_type_id']) {
            $reasons[] = "نوع ملک مطابقت دارد";
        }

        if ($customer['deal_type_id'] == $property['deal_type_id']) {
            $reasons[] = "نوع معامله مطابقت دارد";
        }

        return implode("، ", $reasons);
    }

    /**
     * ذخیره تطابق
     * Save match
     */
    private function saveMatch($customerId, $propertyId, $score, $reason) {
        $sql = "INSERT INTO {$this->matchesTable} (customer_id, property_id, score, match_reason, status)
                VALUES (?, ?, ?, ?, 'جدید')";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('iiss', $customerId, $propertyId, $score, $reason);
        return $stmt->execute();
    }

    /**
     * دریافت تطابق‌های مشتری
     * Get customer matches
     */
    public function getCustomerMatches($customerId, $limit = 10, $offset = 0) {
        $sql = "SELECT m.*,
                p.title as property_title,
                p.size,
                p.price,
                r.name as region_name,
                pt.name as property_type_name
                FROM {$this->matchesTable} m
                LEFT JOIN {$this->propertiesTable} p ON m.property_id = p.id
                LEFT JOIN regions r ON p.region_id = r.id
                LEFT JOIN property_types pt ON p.property_type_id = pt.id
                WHERE m.customer_id = ?
                ORDER BY m.score DESC, m.matched_at DESC
                LIMIT ? OFFSET ?";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('iii', $customerId, $limit, $offset);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * دریافت تطابق‌های ملک
     * Get property matches
     */
    public function getPropertyMatches($propertyId, $limit = 10, $offset = 0) {
        $sql = "SELECT m.*,
                c.name as customer_name,
                c.phone,
                c.email
                FROM {$this->matchesTable} m
                LEFT JOIN {$this->customersTable} c ON m.customer_id = c.id
                WHERE m.property_id = ?
                ORDER BY m.score DESC, m.matched_at DESC
                LIMIT ? OFFSET ?";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('iii', $propertyId, $limit, $offset);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * دریافت تمام تطابق‌ها
     * Get all matches
     */
    public function getAllMatches($limit = 10, $offset = 0, $status = '') {
        $sql = "SELECT m.*,
                c.name as customer_name,
                p.title as property_title,
                p.price,
                r.name as region_name
                FROM {$this->matchesTable} m
                LEFT JOIN {$this->customersTable} c ON m.customer_id = c.id
                LEFT JOIN {$this->propertiesTable} p ON m.property_id = p.id
                LEFT JOIN regions r ON p.region_id = r.id
                WHERE 1=1";

        if (!empty($status)) {
            $sql .= " AND m.status = '" . $this->conn->real_escape_string($status) . "'";
        }

        $sql .= " ORDER BY m.score DESC, m.matched_at DESC LIMIT ? OFFSET ?";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('ii', $limit, $offset);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * شمارش کل تطابق‌ها
     * Count total matches
     */
    public function countMatches($status = '') {
        $sql = "SELECT COUNT(*) as total FROM {$this->matchesTable} WHERE 1=1";

        if (!empty($status)) {
            $sql .= " AND status = '" . $this->conn->real_escape_string($status) . "'";
        }

        $result = $this->conn->query($sql);
        $row = $result->fetch_assoc();
        return $row['total'];
    }

    /**
     * به‌روزرسانی وضعیت تطابق
     * Update match status
     */
    public function updateMatchStatus($matchId, $status) {
        $sql = "UPDATE {$this->matchesTable} SET status = ? WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('si', $status, $matchId);
        return $stmt->execute();
    }

    /**
     * دریافت آمار کلی
     * Get statistics
     */
    public function getStats() {
        $stats = [];

        // تعداد کل
        $result = $this->conn->query("SELECT COUNT(*) as total FROM {$this->matchesTable}");
        $stats['total'] = $result->fetch_assoc()['total'];

        // تعداد جدید
        $result = $this->conn->query("SELECT COUNT(*) as new FROM {$this->matchesTable} WHERE status = 'جدید'");
        $stats['new'] = $result->fetch_assoc()['new'];

        // میانگین امتیاز
        $result = $this->conn->query("SELECT AVG(score) as avg_score FROM {$this->matchesTable}");
        $avg = $result->fetch_assoc()['avg_score'];
        $stats['avg_score'] = $avg ? round($avg) : 0;

        return $stats;
    }
}

?>