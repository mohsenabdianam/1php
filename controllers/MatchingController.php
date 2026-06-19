<?php
/**
 * کنترلر موتور تطابق
 * Matching Controller
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/functions.php';
require_once __DIR__ . '/../models/Matching.php';

header('Content-Type: application/json; charset=utf-8');

$action = isset($_GET['action']) ? sanitizeInput($_GET['action']) : '';
$matching = new Matching($conn);
$response = ['success' => false, 'message' => '', 'data' => null];

try {
    switch ($action) {
        case 'run':
            $matchesCreated = $matching->runMatching();
            logActivity($conn, 'run_matching', 'matching', 0, 'موتور تطابق اجرا شد: ' . $matchesCreated . ' تطابق');
            
            $response['success'] = true;
            $response['message'] = 'موتور تطابق با موفقیت اجرا شد';
            $response['data'] = ['matches_created' => $matchesCreated];
            break;

        case 'list':
            $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
            $limit = ITEMS_PER_PAGE;
            $offset = ($page - 1) * $limit;
            $status = isset($_GET['status']) ? sanitizeInput($_GET['status']) : '';
            
            $matches = $matching->getAllMatches($limit, $offset, $status);
            $total = $matching->countMatches($status);
            
            $response['success'] = true;
            $response['data'] = [
                'matches' => $matches,
                'total' => $total,
                'page' => $page,
                'pages' => ceil($total / $limit)
            ];
            break;

        case 'customer':
            $customerId = intval($_GET['customer_id'] ?? 0);
            if (!$customerId) throw new Exception('آیدی مشتری نامعتبر است');
            
            $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
            $limit = ITEMS_PER_PAGE;
            $offset = ($page - 1) * $limit;
            
            $matches = $matching->getCustomerMatches($customerId, $limit, $offset);
            
            $response['success'] = true;
            $response['data'] = ['matches' => $matches];
            break;

        case 'property':
            $propertyId = intval($_GET['property_id'] ?? 0);
            if (!$propertyId) throw new Exception('آیدی ملک نامعتبر است');
            
            $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
            $limit = ITEMS_PER_PAGE;
            $offset = ($page - 1) * $limit;
            
            $matches = $matching->getPropertyMatches($propertyId, $limit, $offset);
            
            $response['success'] = true;
            $response['data'] = ['matches' => $matches];
            break;

        case 'update_status':
            $matchId = intval($_POST['match_id'] ?? 0);
            $status = sanitizeInput($_POST['status'] ?? '');
            
            if (!$matchId || !$status) {
                throw new Exception('پارامترهای نامعتبر هستند');
            }
            
            if ($matching->updateMatchStatus($matchId, $status)) {
                logActivity($conn, 'update_match', 'matching', $matchId, 'وضعیت تطابق به ' . $status . ' تغییر کرد');
                $response['success'] = true;
                $response['message'] = 'وضعیت تطابق با موفقیت بهروزرسانی شد';
            } else {
                throw new Exception('خطا در بهروزرسانی وضعیت');
            }
            break;

        case 'stats':
            $stats = $matching->getStats();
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
