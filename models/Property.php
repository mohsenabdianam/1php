<?php
/**
 * مدل Property
 * Property Model
 */

class Property {
    private $conn;
    private $table = 'properties';

    public $id;
    public $title;
    public $description;
    public $property_type_id;
    public $deal_type_id;
    public $region_id;
    public $address;
    public $size;
    public $rooms;
    public $floor;
    public $price;
    public $deposit;
    public $rent;
    public $status_id;
    public $features;
    public $image_url;
    public $created_at;
    public $updated_at;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    /**
     * دریافت تمام املاک
     * Get all properties
     */
    public function getAll($limit = 10, $offset = 0, $filters = []) {
        $sql = "SELECT p.*, 
                pt.name as property_type_name,
                dt.name as deal_type_name,
                r.name as region_name,
                ps.name as status_name
                FROM {$this->table} p
                LEFT JOIN property_types pt ON p.property_type_id = pt.id
                LEFT JOIN deal_types dt ON p.deal_type_id = dt.id
                LEFT JOIN regions r ON p.region_id = r.id
                LEFT JOIN property_status ps ON p.status_id = ps.id
                WHERE 1=1";

        // اعمال فیلترها
        if (!empty($filters['title'])) {
            $title = '%' . $filters['title'] . '%';
            $sql .= " AND p.title LIKE '" . $this->conn->real_escape_string($filters['title']) . "%'";
        }
        if (!empty($filters['region_id'])) {
            $sql .= " AND p.region_id = " . intval($filters['region_id']);
        }
        if (!empty($filters['property_type_id'])) {
            $sql .= " AND p.property_type_id = " . intval($filters['property_type_id']);
        }
        if (!empty($filters['deal_type_id'])) {
            $sql .= " AND p.deal_type_id = " . intval($filters['deal_type_id']);
        }
        if (!empty($filters['status_id'])) {
            $sql .= " AND p.status_id = " . intval($filters['status_id']);
        }
        if (!empty($filters['min_price'])) {
            $sql .= " AND p.price >= " . intval($filters['min_price']);
        }
        if (!empty($filters['max_price'])) {
            $sql .= " AND p.price <= " . intval($filters['max_price']);
        }

        $sql .= " ORDER BY p.created_at DESC LIMIT " . intval($limit) . " OFFSET " . intval($offset);

        $result = $this->conn->query($sql);
        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    /**
     * شمارش کل املاک
     * Count total properties
     */
    public function countAll($filters = []) {
        $sql = "SELECT COUNT(*) as total FROM {$this->table} WHERE 1=1";

        if (!empty($filters['title'])) {
            $sql .= " AND title LIKE '%" . $this->conn->real_escape_string($filters['title']) . "%'";
        }
        if (!empty($filters['region_id'])) {
            $sql .= " AND region_id = " . intval($filters['region_id']);
        }
        if (!empty($filters['status_id'])) {
            $sql .= " AND status_id = " . intval($filters['status_id']);
        }

        $result = $this->conn->query($sql);
        $row = $result->fetch_assoc();
        return $row['total'];
    }

    /**
     * دریافت یک ملک
     * Get single property
     */
    public function getById($id) {
        $sql = "SELECT p.*,
                pt.name as property_type_name,
                dt.name as deal_type_name,
                r.name as region_name,
                ps.name as status_name
                FROM {$this->table} p
                LEFT JOIN property_types pt ON p.property_type_id = pt.id
                LEFT JOIN deal_types dt ON p.deal_type_id = dt.id
                LEFT JOIN regions r ON p.region_id = r.id
                LEFT JOIN property_status ps ON p.status_id = ps.id
                WHERE p.id = ?";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('i', $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    /**
     * ثبت ملک جدید
     * Create new property
     */
    public function create() {
        $sql = "INSERT INTO {$this->table} 
                (title, description, property_type_id, deal_type_id, region_id, address, size, 
                 rooms, floor, price, deposit, rent, status_id, features, image_url)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param(
            'ssiiiiiiiiiiss',
            $this->title,
            $this->description,
            $this->property_type_id,
            $this->deal_type_id,
            $this->region_id,
            $this->address,
            $this->size,
            $this->rooms,
            $this->floor,
            $this->price,
            $this->deposit,
            $this->rent,
            $this->status_id,
            $this->features,
            $this->image_url
        );

        return $stmt->execute();
    }

    /**
     * به‌روزرسانی ملک
     * Update property
     */
    public function update($id) {
        $sql = "UPDATE {$this->table} SET
                title = ?,
                description = ?,
                property_type_id = ?,
                deal_type_id = ?,
                region_id = ?,
                address = ?,
                size = ?,
                rooms = ?,
                floor = ?,
                price = ?,
                deposit = ?,
                rent = ?,
                status_id = ?,
                features = ?,
                image_url = ?
                WHERE id = ?";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param(
            'ssiiiiiiiiiissi',
            $this->title,
            $this->description,
            $this->property_type_id,
            $this->deal_type_id,
            $this->region_id,
            $this->address,
            $this->size,
            $this->rooms,
            $this->floor,
            $this->price,
            $this->deposit,
            $this->rent,
            $this->status_id,
            $this->features,
            $this->image_url,
            $id
        );

        return $stmt->execute();
    }

    /**
     * حذف ملک
     * Delete property
     */
    public function delete($id) {
        $sql = "DELETE FROM {$this->table} WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('i', $id);
        return $stmt->execute();
    }

    /**
     * تولید متن تبلیغاتی
     * Generate advertisement
     */
    public function generateAd($id) {
        $property = $this->getById($id);
        if (!$property) return null;

        $ad = "🏠 " . $property['title'] . "\n\n";
        $ad .= "📍 منطقه: " . $property['region_name'] . "\n";
        $ad .= "📏 متراژ: " . formatNumber($property['size']) . " متر\n";
        
        if ($property['rooms'] > 0) {
            $ad .= "🚪 اتاق: " . $property['rooms'] . " خواب\n";
        }
        
        $ad .= "🏢 طبقه: " . $property['floor'] . "\n";
        $ad .= "💼 نوع: " . $property['property_type_name'] . "\n";
        $ad .= "📋 معامله: " . $property['deal_type_name'] . "\n\n";

        if ($property['price'] > 0) {
            $ad .= "💰 قیمت: " . formatNumber($property['price']) . " تومان\n";
        }
        if ($property['deposit'] > 0) {
            $ad .= "💸 ودیعه: " . formatNumber($property['deposit']) . " تومان\n";
        }
        if ($property['rent'] > 0) {
            $ad .= "📊 اجاره: " . formatNumber($property['rent']) . " تومان\n";
        }

        $ad .= "\n✨ " . $property['description'];
        
        return $ad;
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
        $result = $this->conn->query("SELECT COUNT(*) as active FROM {$this->table} WHERE status_id = 1");
        $stats['active'] = $result->fetch_assoc()['active'];

        // تعداد فروخته شده
        $result = $this->conn->query("SELECT COUNT(*) as sold FROM {$this->table} WHERE status_id = 3");
        $stats['sold'] = $result->fetch_assoc()['sold'];

        // میانگین قیمت
        $result = $this->conn->query("SELECT AVG(price) as avg_price FROM {$this->table} WHERE price > 0");
        $avg = $result->fetch_assoc()['avg_price'];
        $stats['avg_price'] = $avg ? round($avg) : 0;

        return $stats;
    }
}

?>