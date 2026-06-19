<?php
/**
 * مدل Customer
 * Customer Model
 */

class Customer {
    private $conn;
    private $table = 'customers';

    public $id;
    public $name;
    public $phone;
    public $email;
    public $region_id;
    public $property_type_id;
    public $deal_type_id;
    public $budget_min;
    public $budget_max;
    public $notes;
    public $status;
    public $created_at;
    public $updated_at;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    /**
     * دریافت تمام مشتریان
     * Get all customers
     */
    public function getAll($limit = 10, $offset = 0, $filters = []) {
        $sql = "SELECT c.*,
                r.name as region_name,
                pt.name as property_type_name,
                dt.name as deal_type_name
                FROM {$this->table} c
                LEFT JOIN regions r ON c.region_id = r.id
                LEFT JOIN property_types pt ON c.property_type_id = pt.id
                LEFT JOIN deal_types dt ON c.deal_type_id = dt.id
                WHERE 1=1";

        if (!empty($filters['name'])) {
            $sql .= " AND c.name LIKE '%" . $this->conn->real_escape_string($filters['name']) . "%'";
        }
        if (!empty($filters['phone'])) {
            $sql .= " AND c.phone LIKE '%" . $this->conn->real_escape_string($filters['phone']) . "%'";
        }
        if (!empty($filters['region_id'])) {
            $sql .= " AND c.region_id = " . intval($filters['region_id']);
        }
        if (!empty($filters['status'])) {
            $sql .= " AND c.status = '" . $this->conn->real_escape_string($filters['status']) . "'";
        }

        $sql .= " ORDER BY c.created_at DESC LIMIT " . intval($limit) . " OFFSET " . intval($offset);

        $result = $this->conn->query($sql);
        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    /**
     * شمارش کل مشتریان
     * Count total customers
     */
    public function countAll($filters = []) {
        $sql = "SELECT COUNT(*) as total FROM {$this->table} WHERE 1=1";

        if (!empty($filters['status'])) {
            $sql .= " AND status = '" . $this->conn->real_escape_string($filters['status']) . "'";
        }

        $result = $this->conn->query($sql);
        $row = $result->fetch_assoc();
        return $row['total'];
    }

    /**
     * دریافت یک مشتری
     * Get single customer
     */
    public function getById($id) {
        $sql = "SELECT c.*,
                r.name as region_name,
                pt.name as property_type_name,
                dt.name as deal_type_name
                FROM {$this->table} c
                LEFT JOIN regions r ON c.region_id = r.id
                LEFT JOIN property_types pt ON c.property_type_id = pt.id
                LEFT JOIN deal_types dt ON c.deal_type_id = dt.id
                WHERE c.id = ?";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('i', $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    /**
     * ثبت مشتری جدید
     * Create new customer
     */
    public function create() {
        $sql = "INSERT INTO {$this->table}
                (name, phone, email, region_id, property_type_id, deal_type_id, budget_min, budget_max, notes, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param(
            'ssiiiiisss',
            $this->name,
            $this->phone,
            $this->email,
            $this->region_id,
            $this->property_type_id,
            $this->deal_type_id,
            $this->budget_min,
            $this->budget_max,
            $this->notes,
            $this->status
        );

        return $stmt->execute();
    }

    /**
     * به‌روزرسانی مشتری
     * Update customer
     */
    public function update($id) {
        $sql = "UPDATE {$this->table} SET
                name = ?,
                phone = ?,
                email = ?,
                region_id = ?,
                property_type_id = ?,
                deal_type_id = ?,
                budget_min = ?,
                budget_max = ?,
                notes = ?,
                status = ?
                WHERE id = ?";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param(
            'ssiiiiiissi',
            $this->name,
            $this->phone,
            $this->email,
            $this->region_id,
            $this->property_type_id,
            $this->deal_type_id,
            $this->budget_min,
            $this->budget_max,
            $this->notes,
            $this->status,
            $id
        );

        return $stmt->execute();
    }

    /**
     * حذف مشتری
     * Delete customer
     */
    public function delete($id) {
        $sql = "DELETE FROM {$this->table} WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('i', $id);
        return $stmt->execute();
    }

    /**
     * تولید پیامک
     * Generate SMS
     */
    public function generateSMS($id, $property = null) {
        $customer = $this->getById($id);
        if (!$customer) return null;

        $sms = "سلام " . $customer['name'] . "\n\n";
        
        if ($property) {
            $sms .= "ملکی پیدا کردیم که برای شما مناسب است:\n";
            $sms .= $property['title'] . "\n";
            $sms .= "منطقه: " . $property['region_name'] . "\n";
            $sms .= "متراژ: " . $property['size'] . " متر\n";
        } else {
            $sms .= "ملک‌های جدیدی برای شما ثبت شده است.\n";
            $sms .= "منطقه: " . $customer['region_name'] . "\n";
        }
        
        $sms .= "\nبرای مشاهده بیشتر ما را تماس بگیرید.";
        
        return $sms;
    }

    /**
     * دریافت آمار کلی
     * Get statistics
     */
    public function getStats() {
        $stats = [];

        // تعداد کل
        $result = $this->conn->query("SELECT COUNT(*) as total FROM {$this->table}");
        $stats['total'] = $result->fetch_assoc()['total'];

        // تعداد فعال
        $result = $this->conn->query("SELECT COUNT(*) as active FROM {$this->table} WHERE status = 'فعال'");
        $stats['active'] = $result->fetch_assoc()['active'];

        // تعداد غیرفعال
        $result = $this->conn->query("SELECT COUNT(*) as inactive FROM {$this->table} WHERE status = 'غیرفعال'");
        $stats['inactive'] = $result->fetch_assoc()['inactive'];

        return $stats;
    }
}

?>