<?php
/**
 * توابع کمکی سیستم
 * Helper Functions
 */

/**
 * تبدیل تاریخ میلادی به شمسی
 * Convert Gregorian to Jalali date
 */
function gregorianToJalali($gDate) {
    $gDate = str_replace('-', '/', $gDate);
    $gDateArr = explode('/', $gDate);
    $gYear = intval($gDateArr[0]);
    $gMonth = intval($gDateArr[1]);
    $gDay = intval($gDateArr[2]);

    if ($gMonth > 2) {
        $jYear = $gYear - 1600;
    } else {
        $jYear = $gYear - 1601;
    }

    $gMonth -= 1;
    $gDayOfYear = 365 * $gYear + intval(($gYear + 3) / 4) - intval(($gYear + 99) / 100) + intval(($gYear + 399) / 400) - 80 + $gDay;

    for ($i = 0; $i < $gMonth; ++$i) {
        if ($i < 6) {
            $gDayOfYear += 31;
        } elseif ($i < 11) {
            $gDayOfYear += 30;
        } elseif (($gYear % 4 != 0 || $gYear % 100 == 0) && $gYear % 400 != 0) {
            $gDayOfYear += 28;
        } else {
            $gDayOfYear += 29;
        }
    }

    $jDayOfYear = $gDayOfYear - (365 * 1600 + intval((1600 + 3) / 4) - intval((1600 + 99) / 100) + intval((1600 + 399) / 400) - 80);
    $jMonth = 1;
    $jDay = $jDayOfYear;

    for (; $jMonth <= 12; ++$jMonth) {
        if ($jMonth < 7) {
            if ($jDay <= 31) {
                break;
            }
            $jDay -= 31;
        } elseif ($jMonth < 11) {
            if ($jDay <= 30) {
                break;
            }
            $jDay -= 30;
        } else {
            if ((($jYear % 4) == 0) && ((($jYear % 100) != 0) || (($jYear % 400) == 0))) {
                if ($jDay <= 30) {
                    break;
                }
                $jDay -= 30;
            } else {
                if ($jDay <= 29) {
                    break;
                }
                $jDay -= 29;
            }
        }
    }

    return sprintf('%04d-%02d-%02d', $jYear + 1600, $jMonth, $jDay);
}

/**
 * تبدیل تاریخ شمسی به میلادی
 * Convert Jalali to Gregorian date
 */
function jalaliToGregorian($jDate) {
    $jDate = str_replace('-', '/', $jDate);
    $jDateArr = explode('/', $jDate);
    $jYear = intval($jDateArr[0]);
    $jMonth = intval($jDateArr[1]);
    $jDay = intval($jDateArr[2]);

    $jYear += 1474;
    if ($jMonth > 2) {
        $jYear += 1;
    }
    $jYear -= 474;
    if ($jYear < 0) {
        $jYear -= 1;
    }

    $dayOfYear = $jDay;
    for ($i = 1; $i < $jMonth; $i++) {
        if ($i < 7) {
            $dayOfYear += 31;
        } else {
            $dayOfYear += 30;
        }
    }
    if ($jMonth > 11 && ((($jYear + 474 + 474) % 2820 + 474 + 100) % 2816) < 366) {
        $dayOfYear += 1;
    }

    $gYear = $jYear + 474;
    if ($gYear <= 0) {
        $gYear -= 1;
    }

    $gDayOfYear = $dayOfYear + 365 * $gYear + intval(($gYear) / 4) - intval(($gYear) / 100) + intval(($gYear) / 400);

    $gYear = 400 * intval($gDayOfYear / 146097);
    $gDayOfYear = $gDayOfYear % 146097;
    $flag = true;
    if ($gDayOfYear >= 36525) {
        $gDayOfYear--;
        $gYear += 100 * intval($gDayOfYear / 36524);
        $gDayOfYear = $gDayOfYear % 36524;
        if ($gDayOfYear >= 365) {
            $gDayOfYear++;
        }
        $flag = false;
    }
    $gYear += 4 * intval($gDayOfYear / 1461);
    $gDayOfYear = $gDayOfYear % 1461;
    if ($flag) {
        if ($gDayOfYear >= 366) {
            $gDayOfYear--;
            $gYear += intval($gDayOfYear / 365);
            $gDayOfYear = $gDayOfYear % 365;
        }
    }

    $sal_a = [0, 31, ($gYear % 4 == 0 && ($gYear % 100 != 0 || $gYear % 400 == 0)) ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
    $gMonth = 0;
    foreach ($sal_a as $v) {
        $gMonth++;
        if ($gDayOfYear <= $v) break;
        $gDayOfYear -= $v;
    }

    return sprintf('%04d-%02d-%02d', $gYear, $gMonth, $gDayOfYear);
}

/**
 * فرمت‌کردن اعداد با جدا‌کننده هزار
 * Format number with thousand separator
 */
function formatNumber($number) {
    return number_format($number, 0, '.', ',');
}

/**
 * پاک‌کردن و تصحیح داده‌های ورودی
 * Sanitize input data
 */
function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

/**
 * بررسی اعتبار ایمیل
 * Validate email
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * بررسی اعتبار شماره تلفن
 * Validate phone number
 */
function isValidPhone($phone) {
    return preg_match('/^(0|\+98)[1-9][0-9]{9}$/', $phone);
}

/**
 * ایجاد آدرس URL ایمن
 * Generate safe URL slug
 */
function generateSlug($text) {
    $text = preg_replace('~[^\\pL\\d]+~u', '-', $text);
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[^-\\w]+~', '', $text);
    $text = preg_replace('~-+~', '-', $text);
    return strtolower(trim($text, '-'));
}

/**
 * دریافت تاریخ/ساعت فعلی
 * Get current datetime
 */
function getCurrentDateTime() {
    return date('Y-m-d H:i:s');
}

/**
 * دریافت تاریخ فعلی به شمسی
 * Get current Jalali date
 */
function getCurrentJalaliDate() {
    return gregorianToJalali(date('Y-m-d'));
}

/**
 * ثبت فعالیت
 * Log activity
 */
function logActivity($conn, $action, $entityType, $entityId, $description = '') {
    $sql = "INSERT INTO activity_logs (action, entity_type, entity_id, description) 
            VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('ssss', $action, $entityType, $entityId, $description);
    return $stmt->execute();
}

?>