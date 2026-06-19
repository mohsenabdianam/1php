<?php
/**
 * کنترلر مدیریت مشتری
 * Customer Controller
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../models/Customer.php';

header('Content-Type: application/json; charset=utf-8');

$action = isset($_GET['action']) ? sanitizeInput($_GET['action']) : '';
$customer = new Customer($conn);
$response = ['success' => false, 'message' => '', 'data' => null];

try {
    switch ($action) {
        case 'list':
            $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
            $limit = ITEMS_PER_PAGE;
            $offset = ($page - 1) * $limit;
            
            $filters = [];
            if (isset($_GET['name'])) $filters['name'] = sanitizeInput($_GET['name']);
            if (isset($_GET['phone'])) $filters['phone'] = sanitizeInput($_GET['phone']);
            if (isset($_GET['region_id'])) $filters['region_id'] = intval($_GET['region_id']);
            if (isset($_GET['status'])) $filters['status'] = sanitizeInput($_GET['status']);
            
            $customers = $customer->getAll($limit, $offset, $filters);
            $total = $customer->countAll($filters);
            
            $response['success'] = true;
            $response['data'] = [
                'customers' => $customers,
                'total' => $total,
                'page' => $page,
                'pages' => ceil($total / $limit)
            ];
            break;

        case 'view':
            $id = intval($_GET['id'] ?? 0);
            if (!$id) throw new Exception('آیدی مشتری نامعتبر است');
            
            $cust = $customer->getById($id);
            if (!$cust) throw new Exception('مشتری یافت نشد');
            
            $response['success'] = true;
            $response['data'] = $cust;
            break;

        case 'create':
            $customer->name = sanitizeInput($_POST['name'] ?? '');
            $customer->phone = sanitizeInput($_POST['phone'] ?? '');
            $customer->email = sanitizeInput($_POST['email'] ?? '');
            $customer->region_id = intval($_POST['region_id'] ?? 0);
            $customer->property_type_id = intval($_POST['property_type_id'] ?? 0);
            $customer->deal_type_id = intval($_POST['deal_type_id'] ?? 0);
            $customer->budget_min = intval($_POST['budget_min'] ?? 0);
            $customer->budget_max = intval($_POST['budget_max'] ?? 0);
            $customer->notes = sanitizeInput($_POST['notes'] ?? '');
            $customer->status = 'فعال';

            if (empty($customer->name) || empty($customer->phone)) {
                throw new Exception('نام و شماره تماس الزامی هستند');
            }

            if (!isValidPhone($customer->phone)) {
                throw new Exception('شماره تماس نامعتبر است');
            }

            if (!empty($customer->email) && !isValidEmail($customer->email)) {
                throw new Exception('ایمیل نامعتبر است');
            }

            if ($customer->create()) {
                logActivity($conn, 'create', 'customer', $conn->insert_id, 'مشتری جدید ثبت شد: ' . $customer->name);
                $response['success'] = true;
                $response['message'] = 'مشتری با موفقیت ثبت شد';
                $response['data'] = ['id' => $conn->insert_id];
            } else {
                throw new Exception('خطا در ثبت مشتری');
            }
            break;

        case 'update':
            $id = intval($_POST['id'] ?? 0);
            if (!$id) throw new Exception('آیدی مشتری نامعتبر است');
            
            $customer->name = sanitizeInput($_POST['name'] ?? '');
            $customer->phone = sanitizeInput($_POST['phone'] ?? '');
            $customer->email = sanitizeInput($_POST['email'] ?? '');
            $customer->region_id = intval($_POST['region_id'] ?? 0);
            $customer->property_type_id = intval($_POST['property_type_id'] ?? 0);
            $customer->deal_type_id = intval($_POST['deal_type_id'] ?? 0);
            $customer->budget_min = intval($_POST['budget_min'] ?? 0);
            $customer->budget_max = intval($_POST['budget_max'] ?? 0);
            $customer->notes = sanitizeInput($_POST['notes'] ?? '');
            $customer->status = sanitizeInput($_POST['status'] ?? 'فعال');

            if (!isValidPhone($customer->phone)) {
                throw new Exception('شماره تماس نامعتبر است');
            }

            if (!empty($customer->email) && !isValidEmail($customer->email)) {
                throw new Exception('ایمیل نامعتبر است');
            }

            if ($customer->update($id)) {
                logActivity($conn, 'update', 'customer', $id, 'مشتری بهروزرسانی شد');
                $response['success'] = true;
                $response['message'] = 'مشتری با موفقیت بهروزرسانی شد';
            } else {
                throw new Exception('خطا در بهروزرسانی مشتری');
            }
            break;

        case 'delete':
            $id = intval($_POST['id'] ?? 0);
            if (!$id) throw new Exception('آیدی مشتری نامعتبر است');
            
            if ($customer->delete($id)) {
                logActivity($conn, 'delete', 'customer', $id, 'مشتری حذف شد');
                $response['success'] = true;
                $response['message'] = 'مشتری با موفقیت حذف شد';
            } else {
                throw new Exception('خطا در حذف مشتری');
            }
            break;

        case 'sms':
            $id = intval($_GET['id'] ?? 0);
            $propertyId = intval($_GET['property_id'] ?? 0);
            
            if (!$id) throw new Exception('آیدی مشتری نامعتبر است');
            
            $prop = null;
            if ($propertyId) {
                require_once __DIR__ . '/../models/Property.php';
                $propertyModel = new Property($conn);
                $prop = $propertyModel->getById($propertyId);
            }
            
            $sms = $customer->generateSMS($id, $prop);
            if (!$sms) throw new Exception('مشتری یافت نشد');
            
            $response['success'] = true;
            $response['data'] = ['sms' => $sms];
            break;

        case 'stats':
            $stats = $customer->getStats();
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
