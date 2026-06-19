<?php
/**
 * تنظیمات اتصال دیتابیس
 * Database Configuration
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'real_estate_crm');
define('DB_CHARSET', 'utf8mb4');

// اتصال به د��تابیس
try {
    $conn = new mysqli(
        DB_HOST,
        DB_USER,
        DB_PASS,
        DB_NAME
    );

    // بررسی اتصال
    if ($conn->connect_error) {
        die('خطا در اتصال به دیتابیس: ' . $conn->connect_error);
    }

    // تنظیم charset
    $conn->set_charset(DB_CHARSET);

} catch (Exception $e) {
    die('خطا: ' . $e->getMessage());
}

?>