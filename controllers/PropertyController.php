<?php
/**
 * کنترلر مدیریت ملک
 * Property Controller
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../models/Property.php';

header('Content-Type: application/json; charset=utf-8');

$action = isset($_GET['action']) ? sanitizeInput($_GET['action']) : '';
$property = new Property($conn);
$response = ['success' => false, 'message' => '', 'data' => null];

try {
    switch ($action) {
        case 'list':
            $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
            $limit = ITEMS_PER_PAGE;
            $offset = ($page - 1) * $limit;
            
            $filters = [];
            if (isset($_GET['title'])) $filters['title'] = sanitizeInput($_GET['title']);
            if (isset($_GET['region_id'])) $filters['region_id'] = intval($_GET['region_id']);
            if (isset($_GET['property_type_id'])) $filters['property_type_id'] = intval($_GET['property_type_id']);
            if (isset($_GET['deal_type_id'])) $filters['deal_type_id'] = intval($_GET['deal_type_id']);
            if (isset($_GET['status_id'])) $filters['status_id'] = intval($_GET['status_id']);
            
            $properties = $property->getAll($limit, $offset, $filters);
            $total = $property->countAll($filters);
            
            $response['success'] = true;
            $response['data'] = [
                'properties' => $properties,
                'total' => $total,
                'page' => $page,
                'pages' => ceil($total / $limit)
            ];
            break;

        case 'view':
            $id = intval($_GET['id'] ?? 0);
            if (!$id) throw new Exception('آیدی ملک نامعتبر است');
            
            $prop = $property->getById($id);
            if (!$prop) throw new Exception('ملک یافت نشد');
            
            $response['success'] = true;
            $response['data'] = $prop;
            break;

        case 'create':
            $property->title = sanitizeInput($_POST['title'] ?? '');
            $property->description = sanitizeInput($_POST['description'] ?? '');
            $property->property_type_id = intval($_POST['property_type_id'] ?? 0);
            $property->deal_type_id = intval($_POST['deal_type_id'] ?? 0);
            $property->region_id = intval($_POST['region_id'] ?? 0);
            $property->address = sanitizeInput($_POST['address'] ?? '');
            $property->size = intval($_POST['size'] ?? 0);
            $property->rooms = intval($_POST['rooms'] ?? 0);
            $property->floor = intval($_POST['floor'] ?? 0);
            $property->price = intval($_POST['price'] ?? 0);
            $property->deposit = intval($_POST['deposit'] ?? 0);
            $property->rent = intval($_POST['rent'] ?? 0);
            $property->status_id = intval($_POST['status_id'] ?? 1);
            $property->features = isset($_POST['features']) ? json_encode(explode(',', $_POST['features'])) : '[]';
            $property->image_url = sanitizeInput($_POST['image_url'] ?? '');

            if (empty($property->title) || empty($property->address)) {
                throw new Exception('عنوان و آدرس الزامی هستند');
            }

            if ($property->create()) {
                logActivity($conn, 'create', 'property', $conn->insert_id, 'ملک جدید ثبت شد: ' . $property->title);
                $response['success'] = true;
                $response['message'] = 'ملک با موفقیت ثبت شد';
                $response['data'] = ['id' => $conn->insert_id];
            } else {
                throw new Exception('خطا در ثبت ملک');
            }
            break;

        case 'update':
            $id = intval($_POST['id'] ?? 0);
            if (!$id) throw new Exception('آیدی ملک نامعتبر است');
            
            $property->title = sanitizeInput($_POST['title'] ?? '');
            $property->description = sanitizeInput($_POST['description'] ?? '');
            $property->property_type_id = intval($_POST['property_type_id'] ?? 0);
            $property->deal_type_id = intval($_POST['deal_type_id'] ?? 0);
            $property->region_id = intval($_POST['region_id'] ?? 0);
            $property->address = sanitizeInput($_POST['address'] ?? '');
            $property->size = intval($_POST['size'] ?? 0);
            $property->rooms = intval($_POST['rooms'] ?? 0);
            $property->floor = intval($_POST['floor'] ?? 0);
            $property->price = intval($_POST['price'] ?? 0);
            $property->deposit = intval($_POST['deposit'] ?? 0);
            $property->rent = intval($_POST['rent'] ?? 0);
            $property->status_id = intval($_POST['status_id'] ?? 1);
            $property->features = isset($_POST['features']) ? json_encode(explode(',', $_POST['features'])) : '[]';
            $property->image_url = sanitizeInput($_POST['image_url'] ?? '');

            if ($property->update($id)) {
                logActivity($conn, 'update', 'property', $id, 'ملک بهروزرسانی شد');
                $response['success'] = true;
                $response['message'] = 'ملک با موفقیت بهروزرسانی شد';
            } else {
                throw new Exception('خطا در بهروزرسانی ملک');
            }
            break;

        case 'delete':
            $id = intval($_POST['id'] ?? 0);
            if (!$id) throw new Exception('آیدی ملک نامعتبر است');
            
            if ($property->delete($id)) {
                logActivity($conn, 'delete', 'property', $id, 'ملک حذف شد');
                $response['success'] = true;
                $response['message'] = 'ملک با موفقیت حذف شد';
            } else {
                throw new Exception('خطا در حذف ملک');
            }
            break;

        case 'ad':
            $id = intval($_GET['id'] ?? 0);
            if (!$id) throw new Exception('آیدی ملک نامعتبر است');
            
            $ad = $property->generateAd($id);
            if (!$ad) throw new Exception('ملک یافت نشد');
            
            $response['success'] = true;
            $response['data'] = ['ad' => $ad];
            break;

        case 'stats':
            $stats = $property->getStats();
            $response['success'] = true;
            $response['data'] = $stats;
            break;

        default:
            throw new Exception('عمل نامعتبر است');
    }
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
?>
