-- Real Estate CRM Database Schema
-- تمام جداول سیستم مدیریت املاک

-- ===== جدول مناطق =====
CREATE TABLE IF NOT EXISTS regions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ===== جدول انواع ملک =====
CREATE TABLE IF NOT EXISTS property_types (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ===== جدول انواع معامله =====
CREATE TABLE IF NOT EXISTS deal_types (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ===== جدول وضعیت‌های ملک =====
CREATE TABLE IF NOT EXISTS property_status (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ===== جدول اصلی: املاک =====
CREATE TABLE IF NOT EXISTS properties (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    property_type_id INT NOT NULL,
    deal_type_id INT NOT NULL,
    region_id INT NOT NULL,
    address VARCHAR(255) NOT NULL,
    size INT NOT NULL COMMENT 'متراژ',
    rooms INT DEFAULT 0,
    floor INT DEFAULT 0,
    price BIGINT DEFAULT 0 COMMENT 'قیمت فروش',
    deposit BIGINT DEFAULT 0 COMMENT 'ودیعه',
    rent BIGINT DEFAULT 0 COMMENT 'اجاره ماهانه',
    status_id INT NOT NULL,
    features TEXT COMMENT 'امکانات (JSON)',
    image_url VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (property_type_id) REFERENCES property_types(id),
    FOREIGN KEY (deal_type_id) REFERENCES deal_types(id),
    FOREIGN KEY (region_id) REFERENCES regions(id),
    FOREIGN KEY (status_id) REFERENCES property_status(id),
    INDEX idx_region (region_id),
    INDEX idx_deal_type (deal_type_id),
    INDEX idx_status (status_id)
);

-- ===== جدول اصلی: مشتریان =====
CREATE TABLE IF NOT EXISTS customers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    phone VARCHAR(20) NOT NULL UNIQUE,
    email VARCHAR(100),
    region_id INT NOT NULL,
    property_type_id INT NOT NULL,
    deal_type_id INT NOT NULL,
    budget_min BIGINT DEFAULT 0,
    budget_max BIGINT DEFAULT 0,
    notes TEXT,
    status ENUM('فعال', 'غیرفعال', 'بسته‌شده') DEFAULT 'فعال',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (region_id) REFERENCES regions(id),
    FOREIGN KEY (property_type_id) REFERENCES property_types(id),
    FOREIGN KEY (deal_type_id) REFERENCES deal_types(id),
    INDEX idx_region (region_id),
    INDEX idx_status (status)
);

-- ===== جدول: تطابق‌های هوشمند =====
CREATE TABLE IF NOT EXISTS matches (
    id INT PRIMARY KEY AUTO_INCREMENT,
    customer_id INT NOT NULL,
    property_id INT NOT NULL,
    score INT DEFAULT 0 COMMENT 'امتیاز تطابق 0-100',
    match_reason TEXT COMMENT 'دلیل تطابق',
    status ENUM('جدید', 'مشاهده‌شده', 'تماس‌گرفته‌شده', 'قطع‌شده') DEFAULT 'جدید',
    matched_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
    UNIQUE KEY unique_match (customer_id, property_id),
    INDEX idx_score (score),
    INDEX idx_status (status)
);

-- ===== جدول: تماس‌های پیگیری =====
CREATE TABLE IF NOT EXISTS follow_ups (
    id INT PRIMARY KEY AUTO_INCREMENT,
    customer_id INT NOT NULL,
    property_id INT,
    contact_type ENUM('تماس', 'پیامک', 'ایمیل', 'دیدار') DEFAULT 'تماس',
    notes TEXT,
    follow_up_date DATETIME,
    status ENUM('برنامه‌ریزی‌شده', 'انجام‌شده', 'لغو‌شده') DEFAULT 'برنامه‌ریزی‌شده',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE SET NULL,
    INDEX idx_status (status),
    INDEX idx_follow_up_date (follow_up_date)
);

-- ===== جدول: لیست‌های مورد علاقه =====
CREATE TABLE IF NOT EXISTS favorites (
    id INT PRIMARY KEY AUTO_INCREMENT,
    customer_id INT NOT NULL,
    property_id INT NOT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
    UNIQUE KEY unique_favorite (customer_id, property_id)
);

-- ===== جدول: تنظیمات سیستم =====
CREATE TABLE IF NOT EXISTS settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT,
    description VARCHAR(255),
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ===== جدول: لاگ‌های سیستم =====
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    action VARCHAR(100) NOT NULL,
    entity_type VARCHAR(50),
    entity_id INT,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_created_at (created_at),
    INDEX idx_entity (entity_type, entity_id)
);

-- ===== داده‌های نمونه =====

-- اضافه کردن مناطق
INSERT INTO regions (name, description) VALUES
('نیاوران', 'منطقه فاخری شمال تهران'),
('لواسان', 'منطقه شمالی تهران'),
('دروس', 'منطقه دروس تهران'),
('جردن', 'منطقه جردن تهران'),
('پاسداران', 'منطقه پاسداران تهران'),
('یوسف‌آباد', 'منطقه یوسف‌آباد تهران'),
('ونک', 'منطقه ونک تهران'),
('شهرک غرب', 'منطقه شهرک غرب تهران');

-- اضافه کردن انواع ملک
INSERT INTO property_types (name, description) VALUES
('آپارتمان', 'واحد مسکونی در ساختمان'),
('ویلا', 'خانه مستقل با حیاط'),
('آپارتمان پنت‌هاوس', 'آپارتمان بالای ساختمان'),
('دفتر', 'فضای اداری'),
('دکان', 'مغازه تجاری'),
('زمین', 'زمین خالی'),
('مغازه', 'واحد تجاری');

-- اضافه کردن انواع معامله
INSERT INTO deal_types (name, description) VALUES
('فروش', 'خریدوفروش ملک'),
('اجاره', 'اجاره ملک'),
('رهن و اجاره', 'رهن همراه با اجاره');

-- اضافه کردن وضعیت‌های ملک
INSERT INTO property_status (name, description) VALUES
('فعال', 'ملک در دسترس برای فروش/اجاره'),
('رزرو‌شده', 'ملک رزرو شده'),
('فروخته‌شده', 'ملک فروخته شده'),
('اجاره‌شده', 'ملک اجاره شده'),
('غیرفعال', 'ملک غیرفعال');

-- اضافه کردن ملک���های نمونه
INSERT INTO properties (title, description, property_type_id, deal_type_id, region_id, address, size, rooms, floor, price, deposit, rent, status_id, features) VALUES
(
    'آپارتمان 120 متری نیاوران فول امکانات',
    'آپارتمان شیک و مدرن در بهترین نقطه نیاوران',
    1, 1, 1, 'نیاوران، خیابان پنجم', 120, 3, 4,
    12000000000, 0, 0, 1,
    '["آسانسور", "پارکینگ", "کامون", "جکوزی", "سونا"]'
),
(
    'ویلا 500 متری لواسان',
    'ویلا لاکچری در منطقه لواسان',
    2, 1, 2, 'لواسان، خیابان اول', 500, 5, 2,
    25000000000, 0, 0, 1,
    '["استخر", "حیاط بزرگ", "گاراژ دوتایی", "آسانسور"]'
),
(
    'آپارتمان 150 متری دروس اجاره',
    'آپارتمان مسکونی برای اجاره',
    1, 2, 3, 'دروس، خیابان دوم', 150, 4, 3,
    0, 50000000, 30000000, 1,
    '["کامون", "پارکینگ", "آسانسور"]'
);

-- اضافه کردن مشتریان نمونه
INSERT INTO customers (name, phone, email, region_id, property_type_id, deal_type_id, budget_min, budget_max, notes, status) VALUES
(
    'آقای احمدی',
    '09121234567',
    'ahmadi@email.com',
    1, 1, 1,
    10000000000, 15000000000,
    'دنبال آپارتمان مسکونی در نیاوران',
    'فعال'
),
(
    'خانم محمودی',
    '09129876543',
    'mahmoodi@email.com',
    2, 2, 1,
    20000000000, 30000000000,
    'می‌خواهند ویلا بخرند',
    'فعال'
),
(
    'آقای علوی',
    '09130000000',
    'alavi@email.com',
    3, 1, 2,
    0, 50000000,
    'برای اجاره آپارتمان',
    'فعال'
);

-- اضافه کردن تطابق‌های نمونه
INSERT INTO matches (customer_id, property_id, score, match_reason, status) VALUES
(1, 1, 100, 'منطقه، نوع ملک و بودجه مطابقت کامل دارند', 'جدید'),
(2, 2, 100, 'ویلا در منطقه مورد نظر با قیمت مناسب', 'جدید'),
(3, 3, 95, 'آپارتمان برای اجاره در محدوده قیمتی', 'جدید');

-- تنظیمات پیش‌فرض
INSERT INTO settings (setting_key, setting_value, description) VALUES
('company_name', 'شرکت مدیریت املاک', 'نام شرکت'),
('company_phone', '02188889999', 'شماره تماس شرکت'),
('company_email', 'info@realestate.com', 'ایمیل شرکت'),
('currency', 'تومان', 'واحد پول'),
('theme_color', '#10b981', 'رنگ اصلی سیستم'),
('items_per_page', '10', 'تعداد آیتم‌های هر صفحه');