<?php
/**
 * ثابت‌های سیستم
 * System Constants
 */

// اطلاعات شرکت
define('COMPANY_NAME', 'سیستم مدیریت املاک');
define('COMPANY_PHONE', '02188889999');
define('COMPANY_EMAIL', 'info@realestate.com');

// تنظیمات سیستم
define('ITEMS_PER_PAGE', 10);
define('MAX_UPLOAD_SIZE', 5242880); // 5MB
define('ALLOWED_IMAGE_TYPES', ['jpg', 'jpeg', 'png', 'gif']);

// رنگ‌ها و تم
define('PRIMARY_COLOR', '#10b981');
define('SECONDARY_COLOR', '#1E1E2E');
define('ACCENT_COLOR', '#2A2A40');

// وضعیت‌ها
define('STATUS_ACTIVE', 'فعال');
define('STATUS_INACTIVE', 'غیرفعال');

// اسکور تطابق
define('BASE_MATCH_SCORE', 50);
define('TYPE_MATCH_BONUS', 25);
define('DEAL_MATCH_BONUS', 25);
define('MAX_MATCH_SCORE', 100);

// نام‌های جداول
define('TABLE_PROPERTIES', 'properties');
define('TABLE_CUSTOMERS', 'customers');
define('TABLE_MATCHES', 'matches');
define('TABLE_REGIONS', 'regions');
define('TABLE_PROPERTY_TYPES', 'property_types');
define('TABLE_DEAL_TYPES', 'deal_types');
define('TABLE_PROPERTY_STATUS', 'property_status');
define('TABLE_FOLLOW_UPS', 'follow_ups');
define('TABLE_FAVORITES', 'favorites');
define('TABLE_SETTINGS', 'settings');
define('TABLE_ACTIVITY_LOGS', 'activity_logs');

// فایل‌های موقت
define('TEMP_DIR', __DIR__ . '/../temp/');
define('BACKUP_DIR', __DIR__ . '/../backups/');
define('UPLOAD_DIR', __DIR__ . '/../uploads/');

?>