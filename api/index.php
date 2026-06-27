<?php
/**
 * API Index - نقطة الدخول الرئيسية
 * بوابة أمانة حائل الرقمية
 */

define('HAIL_PORTAL', true);
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Parse API endpoint
$requestUri = $_SERVER['REQUEST_URI'];
$basePath = '/api/';
$path = parse_url($requestUri, PHP_URL_PATH);

if (strpos($path, $basePath) === 0) {
    $endpoint = substr($path, strlen($basePath));
} else {
    $endpoint = 'index';
}

// Remove query string from endpoint
$endpoint = strtok($endpoint, '?');

// Route to appropriate handler
switch ($endpoint) {
    case 'auth':
    case 'auth/':
        require_once __DIR__ . '/auth.php';
        break;

    case 'services':
    case 'services/':
        require_once __DIR__ . '/services.php';
        break;

    case 'categories':
    case 'categories/':
        require_once __DIR__ . '/categories.php';
        break;

    case 'requests':
    case 'requests/':
        require_once __DIR__ . '/requests.php';
        break;

    case 'admin':
    case 'admin/':
        require_once __DIR__ . '/admin.php';
        break;

    default:
        // Show API info
        jsonResponse([
            'name' => 'Hail Municipality Portal API',
            'version' => '1.0.0',
            'description' => 'REST API for Hail Municipality Digital Portal',
            'endpoints' => [
                'auth' => [
                    'POST /api/auth?action=login' => 'تسجيل دخول',
                    'POST /api/auth?action=register' => 'إنشاء حساب',
                    'POST /api/auth?action=logout' => 'تسجيل خروج',
                    'GET /api/auth?action=check' => 'التحقق من حالة الدخول'
                ],
                'services' => [
                    'GET /api/services?action=list' => 'قائمة الخدمات',
                    'GET /api/services?action=details&slug=xxx' => 'تفاصيل الخدمة',
                    'GET /api/services?action=search&q=xxx' => 'بحث في الخدمات'
                ],
                'categories' => [
                    'GET /api/categories?action=list' => 'قائمة التصنيفات',
                    'GET /api/categories?action=services&category_id=xxx' => 'خدمات التصنيف'
                ],
                'requests' => [
                    'GET /api/requests?action=list' => 'قائمة الطلبات (يتطلب تسجيل دخول)',
                    'POST /api/requests?action=create' => 'إنشاء طلب جديد',
                    'GET /api/requests?action=details&id=xxx' => 'تفاصيل الطلب',
                    'GET /api/requests?action=track&number=xxx' => 'تتبع الطلب بالرقم'
                ],
                'admin' => [
                    'GET /api/admin?action=dashboard' => 'لوحة التحكم (يتطلب صلاحيات أدمن)',
                    'GET /api/admin?action=requests' => 'إدارة الطلبات',
                    'POST /api/admin?action=update_request' => 'تحديث حالة الطلب',
                    'GET /api/admin?action=services' => 'إدارة الخدمات',
                    'GET /api/admin?action=categories' => 'إدارة التصنيفات',
                    'GET /api/admin?action=citizens' => 'إدارة المواطنين'
                ]
            ],
            'authentication' => 'Use session-based authentication for citizens, and session-based admin auth for admin endpoints.',
            'content_type' => 'application/json; charset=utf-8'
        ]);
        break;
}