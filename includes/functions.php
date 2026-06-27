<?php
/**
 * الدوال المساعدة
 * بوابة أمانة حائل الرقمية
 */

if (!defined('HAIL_PORTAL')) {
    die('Direct access not permitted');
}

/**
 * إعادة توجيه الصفحة
 */
function redirect($url) {
    header("Location: " . $url);
    exit;
}

/**
 * إعادة توجيه مع رسالة
 */
function redirectWithMessage($url, $message, $type = 'success') {
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type;
    redirect($url);
}

/**
 * الحصول على رسالة فلاش
 */
function getFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = [
            'text' => $_SESSION['flash_message'],
            'type' => $_SESSION['flash_type'] ?? 'info'
        ];
        unset($_SESSION['flash_message'], $_SESSION['flash_type']);
        return $message;
    }
    return null;
}

/**
 * عرض رسالة
 */
function showMessage($message, $type = 'info') {
    $colors = [
        'success' => 'bg-green-100 text-green-800 border-green-300',
        'error' => 'bg-red-100 text-red-800 border-red-300',
        'warning' => 'bg-yellow-100 text-yellow-800 border-yellow-300',
        'info' => 'bg-blue-100 text-blue-800 border-blue-300'
    ];
    $icons = [
        'success' => '<svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>',
        'error' => '<svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>',
        'warning' => '<svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>',
        'info' => '<svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/></svg>'
    ];

    return '<div class="flex items-center gap-3 p-4 mb-4 rounded-lg border ' . $colors[$type] . '">
        ' . $icons[$type] . '
        <span>' . $message . '</span>
    </div>';
}

/**
 * تنظيف البيانات
 */
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * التحقق من البريد الإلكتروني
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * التحقق من رقم الهوية السعودي
 */
function isValidNationalId($id) {
    return preg_match('/^[0-9]{10}$/', $id);
}

/**
 * التحقق من رقم الجوال
 */
function isValidPhone($phone) {
    return preg_match('/^(05|5)[0-9]{8}$/', $phone);
}

/**
 * توليد رقم طلب فريد
 */
function generateRequestNumber() {
    $prefix = 'REQ';
    $date = date('Ymd');
    $random = str_pad(mt_rand(1, 99999), 5, '0', STR_PAD_LEFT);
    return $prefix . '-' . $date . '-' . $random;
}

/**
 * تنسيق التاريخ بالعربي
 */
function formatDate($date, $format = 'full') {
    $timestamp = strtotime($date);

    $arabic_days = ['الأحد', 'الإثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];
    $arabic_months = ['', 'يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];

    $day = $arabic_days[date('w', $timestamp)];
    $day_num = date('j', $timestamp);
    $month = $arabic_months[date('n', $timestamp)];
    $year = date('Y', $timestamp);

    if ($format === 'short') {
        return $day_num . ' ' . $month . ' ' . $year;
    }

    return $day . '، ' . $day_num . ' ' . $month . ' ' . $year;
}

/**
 * تنسيق الوقت
 */
function formatTime($time) {
    $timestamp = strtotime($time);
    return date('h:i A', $timestamp);
}

/**
 * تنسيق التاريخ والوقت
 */
function formatDateTime($datetime) {
    return formatDate($datetime) . ' - ' . formatTime($datetime);
}

/**
 * وقت مضى
 */
function timeAgo($datetime) {
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;

    if ($diff < 60) {
        return 'الآن';
    } elseif ($diff < 3600) {
        $mins = floor($diff / 60);
        return 'منذ ' . $mins . ' ' . ($mins == 1 ? 'دقيقة' : 'دقائق');
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return 'منذ ' . $hours . ' ' . ($hours == 1 ? 'ساعة' : 'ساعات');
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return 'منذ ' . $days . ' ' . ($days == 1 ? 'يوم' : 'أيام');
    } else {
        return formatDate($datetime);
    }
}

/**
 * قطع النص
 */
function truncate($text, $length = 100, $suffix = '...') {
    if (mb_strlen($text) <= $length) {
        return $text;
    }
    return mb_substr($text, 0, $length) . $suffix;
}

/**
 * توليد slug من النص
 */
function slugify($text) {
    $text = preg_replace('/\s+/', '-', trim($text));
    $text = preg_replace('/[^\p{L}\p{N}\-]/u', '', $text);
    $text = preg_replace('/\-+/', '-', $text);
    return strtolower($text);
}

/**
 * الحصول على IP الزائر
 */
function getClientIP() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        return $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    }
}

/**
 * التحقق من طلب AJAX
 */
function isAjax() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/**
 * إرسال استجابة JSON
 */
function jsonResponse($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * الحصول على إعدادات الموقع
 */
function getSetting($key, $default = null) {
    static $settings = null;

    if ($settings === null) {
        $db = db();
        $stmt = $db->query("SELECT setting_key, setting_value FROM settings");
        while ($row = $stmt->fetch()) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    }

    return $settings[$key] ?? $default;
}

/**
 * الحصول على تصنيف بواسطة ID
 */
function getCategoryById($id) {
    $db = db();
    $stmt = $db->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

/**
 * الحصول على خدمة بواسطة ID
 */
function getServiceById($id) {
    $db = db();
    $stmt = $db->prepare("
        SELECT s.*, c.name as category_name, c.slug as category_slug
        FROM services s
        LEFT JOIN categories c ON s.category_id = c.id
        WHERE s.id = ?
    ");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

/**
 * الحصول على تصنيف بواسطة slug
 */
function getCategoryBySlug($slug) {
    $db = db();
    $stmt = $db->prepare("SELECT * FROM categories WHERE slug = ? AND is_active = 1");
    $stmt->execute([$slug]);
    return $stmt->fetch();
}

/**
 * الحصول على خدمة بواسطة slug
 */
function getServiceBySlug($slug) {
    $db = db();
    $stmt = $db->prepare("
        SELECT s.*, c.name as category_name, c.slug as category_slug
        FROM services s
        LEFT JOIN categories c ON s.category_id = c.id
        WHERE s.slug = ? AND s.is_active = 1
    ");
    $stmt->execute([$slug]);
    return $stmt->fetch();
}

/**
 * الحصول على جميع التصنيفات
 */
function getAllCategories() {
    $db = db();
    $stmt = $db->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY sort_order");
    return $stmt->fetchAll();
}

/**
 * الحصول على الخدمات المميزة
 */
function getFeaturedServices($limit = 6) {
    $db = db();
    $stmt = $db->prepare("
        SELECT s.*, c.name as category_name
        FROM services s
        LEFT JOIN categories c ON s.category_id = c.id
        WHERE s.is_active = 1 AND s.is_featured = 1
        ORDER BY s.sort_order
        LIMIT ?
    ");
    $stmt->execute([$limit]);
    return $stmt->fetchAll();
}

/**
 * الحصول على الخدمات حسب التصنيف
 */
function getServicesByCategory($category_id) {
    $db = db();
    $stmt = $db->prepare("
        SELECT s.*, c.name as category_name
        FROM services s
        LEFT JOIN categories c ON s.category_id = c.id
        WHERE s.category_id = ? AND s.is_active = 1
        ORDER BY s.sort_order
    ");
    $stmt->execute([$category_id]);
    return $stmt->fetchAll();
}

/**
 * البحث في الخدمات
 */
function searchServices($query) {
    $db = db();
    $search = '%' . $query . '%';
    $stmt = $db->prepare("
        SELECT s.*, c.name as category_name
        FROM services s
        LEFT JOIN categories c ON s.category_id = c.id
        WHERE s.is_active = 1 AND (
            s.title LIKE ? OR
            s.description LIKE ? OR
            c.name LIKE ?
        )
        ORDER BY s.is_featured DESC, s.view_count DESC
    ");
    $stmt->execute([$search, $search, $search]);
    return $stmt->fetchAll();
}

/**
 * الحصول على إحصائيات الطلبات
 */
function getRequestStats($citizen_id = null) {
    $db = db();

    $where = $citizen_id ? "WHERE citizen_id = $citizen_id" : "";

    $stats = [
        'total' => 0,
        'received' => 0,
        'under_review' => 0,
        'in_progress' => 0,
        'completed' => 0,
        'rejected' => 0
    ];

    $sql = "SELECT status, COUNT(*) as count FROM requests $where GROUP BY status";
    $stmt = $db->query($sql);

    while ($row = $stmt->fetch()) {
        $stats[$row['status']] = $row['count'];
        $stats['total'] += $row['count'];
    }

    return $stats;
}

/**
 * الحصول على إشعارات المستخدم
 */
function getNotifications($user_id, $unread_only = false) {
    $db = db();
    $where = "WHERE citizen_id = $user_id";
    if ($unread_only) {
        $where .= " AND is_read = 0";
    }

    $stmt = $db->query("SELECT * FROM notifications $where ORDER BY created_at DESC LIMIT 20");
    return $stmt->fetchAll();
}

/**
 * عدد الإشعارات غير المقروءة
 */
function getUnreadNotificationsCount($user_id) {
    $db = db();
    $stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE citizen_id = ? AND is_read = 0");
    $stmt->execute([$user_id]);
    return $stmt->fetchColumn();
}

/**
 * تسجيل إشعار جديد
 */
function createNotification($citizen_id, $title, $message, $request_id = null, $type = 'info', $link = null) {
    $db = db();
    $stmt = $db->prepare("
        INSERT INTO notifications (citizen_id, request_id, title, message, type, link)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    return $stmt->execute([$citizen_id, $request_id, $title, $message, $type, $link]);
}

/**
 * تسجيل حالة طلب جديدة
 */
function logStatusChange($request_id, $old_status, $new_status, $note = null, $changed_by = null) {
    $db = db();
    $stmt = $db->prepare("
        INSERT INTO status_histories (request_id, old_status, new_status, note, changed_by)
        VALUES (?, ?, ?, ?, ?)
    ");
    return $stmt->execute([$request_id, $old_status, $new_status, $note, $changed_by]);
}

/**
 * الحصول على الأسئلة الشائعة
 */
function getFAQs() {
    $db = db();
    $stmt = $db->query("SELECT * FROM faqs WHERE is_active = 1 ORDER BY sort_order");
    return $stmt->fetchAll();
}

/**
 * تنسيق حجم الملف
 */
function formatFileSize($bytes) {
    $units = ['B', 'KB', 'MB', 'GB'];
    $i = 0;
    while ($bytes >= 1024 && $i < 3) {
        $bytes /= 1024;
        $i++;
    }
    return round($bytes, 2) . ' ' . $units[$i];
}

/**
 * الحصول على أيقونة نوع الملف
 */
function getFileIcon($mime_type) {
    $icons = [
        'pdf' => 'file-text',
        'image' => 'image',
        'word' => 'file-word',
        'excel' => 'file-excel'
    ];

    if (strpos($mime_type, 'pdf') !== false) {
        return $icons['pdf'];
    } elseif (strpos($mime_type, 'image') !== false) {
        return $icons['image'];
    } elseif (strpos($mime_type, 'word') !== false || strpos($mime_type, 'document') !== false) {
        return $icons['word'];
    } elseif (strpos($mime_type, 'excel') !== false || strpos($mime_type, 'spreadsheet') !== false) {
        return $icons['excel'];
    }

    return 'file';
}

/**
 * التحقق من تسجيل الدخول
 */
function isLoggedIn() {
    return isset($_SESSION['citizen_id']);
}

/**
 * التحقق من تسجيل دخول الأدمن
 */
function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']);
}

/**
 * الحصول على بيانات المواطن الحالي
 */
function getCurrentCitizen() {
    if (!isLoggedIn()) {
        return null;
    }

    static $citizen = null;
    if ($citizen === null) {
        $db = db();
        $stmt = $db->prepare("SELECT * FROM citizens WHERE id = ?");
        $stmt->execute([$_SESSION['citizen_id']]);
        $citizen = $stmt->fetch();
    }

    return $citizen;
}

/**
 * الحصول على بيانات الأدمن الحالي
 */
function getCurrentAdmin() {
    if (!isAdminLoggedIn()) {
        return null;
    }

    static $admin = null;
    if ($admin === null) {
        $db = db();
        $stmt = $db->prepare("SELECT * FROM admins WHERE id = ?");
        $stmt->execute([$_SESSION['admin_id']]);
        $admin = $stmt->fetch();
    }

    return $admin;
}

/**
 * طلب تسجيل الدخول
 */
function requireLogin() {
    if (!isLoggedIn()) {
        redirectWithMessage('pages/login.php', 'يرجى تسجيل الدخول أولاً', 'warning');
    }
}

/**
 * طلب تسجيل دخول الأدمن
 */
function requireAdmin() {
    if (!isAdminLoggedIn()) {
        redirect('pages/admin/login.php');
    }
}
