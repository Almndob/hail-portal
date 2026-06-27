<?php
/**
 * API - لوحة التحكم (Admin)
 * بوابة أمانة حائل الرقمية
 */

define('HAIL_PORTAL', true);
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$action = $_GET['action'] ?? '';

// Check admin authentication for all actions
$adminActions = ['dashboard', 'stats', 'requests', 'update_request', 'services', 'create_service', 'update_service', 'delete_service', 'categories', 'create_category', 'update_category', 'delete_category', 'citizens', 'update_citizen', 'notifications', 'send_notification', 'faqs', 'create_faq', 'update_faq', 'delete_faq'];

if (in_array($action, $adminActions)) {
    requireAdmin();
}

// Public actions
$publicActions = ['public_stats'];

if (!in_array($action, array_merge($adminActions, $publicActions))) {
    jsonResponse(['error' => 'إجراء غير صالح'], 400);
}

switch ($action) {
    // ============ Dashboard ============
    case 'dashboard':
    case 'stats':
        getDashboardStats();
        break;

    // ============ Requests ============
    case 'requests':
        adminGetRequests();
        break;
    case 'update_request':
        adminUpdateRequest();
        break;

    // ============ Services ============
    case 'services':
        adminGetServices();
        break;
    case 'create_service':
        adminCreateService();
        break;
    case 'update_service':
        adminUpdateService();
        break;
    case 'delete_service':
        adminDeleteService();
        break;

    // ============ Categories ============
    case 'categories':
        adminGetCategories();
        break;
    case 'create_category':
        adminCreateCategory();
        break;
    case 'update_category':
        adminUpdateCategory();
        break;
    case 'delete_category':
        adminDeleteCategory();
        break;

    // ============ Citizens ============
    case 'citizens':
        adminGetCitizens();
        break;
    case 'update_citizen':
        adminUpdateCitizen();
        break;

    // ============ Notifications ============
    case 'notifications':
        adminGetNotifications();
        break;
    case 'send_notification':
        adminSendNotification();
        break;

    // ============ FAQs ============
    case 'faqs':
        adminGetFaqs();
        break;
    case 'create_faq':
        adminCreateFaq();
        break;
    case 'update_faq':
        adminUpdateFaq();
        break;
    case 'delete_faq':
        adminDeleteFaq();
        break;

    // ============ Public ============
    case 'public_stats':
        getPublicStats();
        break;

    default:
        jsonResponse(['error' => 'إجراء غير صالح'], 400);
}

// ============ Dashboard Functions ============

function getDashboardStats() {
    $db = db();

    $stats = [
        'total_requests' => $db->query("SELECT COUNT(*) FROM requests")->fetchColumn(),
        'total_citizens' => $db->query("SELECT COUNT(*) FROM citizens")->fetchColumn(),
        'total_services' => $db->query("SELECT COUNT(*) FROM services WHERE is_active = 1")->fetchColumn(),
        'pending_requests' => $db->query("SELECT COUNT(*) FROM requests WHERE status IN ('received', 'under_review')")->fetchColumn(),
        'completed_requests' => $db->query("SELECT COUNT(*) FROM requests WHERE status = 'completed'")->fetchColumn(),
        'rejected_requests' => $db->query("SELECT COUNT(*) FROM requests WHERE status = 'rejected'")->fetchColumn()
    ];

    // Status breakdown
    $stmt = $db->query("SELECT status, COUNT(*) as count FROM requests GROUP BY status");
    $stats['status_breakdown'] = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    // Recent requests
    $stmt = $db->query("
        SELECT r.id, r.request_number, r.title, r.status, r.created_at,
               s.title as service_title, c.full_name as citizen_name
        FROM requests r
        JOIN services s ON r.service_id = s.id
        JOIN citizens c ON r.citizen_id = c.id
        ORDER BY r.created_at DESC
        LIMIT 10
    ");
    $stats['recent_requests'] = $stmt->fetchAll();

    jsonResponse([
        'success' => true,
        'data' => $stats
    ]);
}

// ============ Requests Functions ============

function adminGetRequests() {
    $db = db();

    $status = sanitize($_GET['status'] ?? '');
    $search = sanitize($_GET['search'] ?? '');
    $page = max(1, intval($_GET['page'] ?? 1));
    $perPage = intval($_GET['per_page'] ?? 20);
    $offset = ($page - 1) * $perPage;

    $where = [];
    $params = [];

    if ($status) {
        $where[] = "r.status = ?";
        $params[] = $status;
    }

    if ($search) {
        $where[] = "(r.request_number LIKE ? OR c.full_name LIKE ? OR s.title LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    $whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $stmt = $db->prepare("SELECT COUNT(*) FROM requests r $whereClause");
    $stmt->execute($params);
    $total = $stmt->fetchColumn();

    $sql = "
        SELECT r.*, s.title as service_title, c.full_name as citizen_name, c.email as citizen_email, c.phone as citizen_phone
        FROM requests r
        JOIN services s ON r.service_id = s.id
        JOIN citizens c ON r.citizen_id = c.id
        $whereClause
        ORDER BY r.created_at DESC
        LIMIT $perPage OFFSET $offset
    ";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $requests = $stmt->fetchAll();

    jsonResponse([
        'success' => true,
        'data' => $requests,
        'pagination' => [
            'current_page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'total_pages' => ceil($total / $perPage)
        ]
    ]);
}

function adminUpdateRequest() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(['error' => 'طريقة طلب غير صالحة'], 405);
    }

    $data = json_decode(file_get_contents('php://input'), true);

    $requestId = intval($data['id'] ?? 0);
    $status = sanitize($data['status'] ?? '');
    $notes = sanitize($data['notes'] ?? '');

    if (!$requestId || !$status) {
        jsonResponse(['error' => 'يرجى إدخال جميع البيانات المطلوبة'], 400);
    }

    $db = db();

    // Get current status
    $stmt = $db->prepare("SELECT status FROM requests WHERE id = ?");
    $stmt->execute([$requestId]);
    $oldStatus = $stmt->fetchColumn();

    if (!$oldStatus) {
        jsonResponse(['error' => 'الطلب غير موجود'], 404);
    }

    // Validate status
    $validStatuses = array_keys(REQUEST_STATUS);
    if (!in_array($status, $validStatuses)) {
        jsonResponse(['error' => 'حالة غير صالحة'], 400);
    }

    // Update request
    $stmt = $db->prepare("UPDATE requests SET status = ?, notes = ? WHERE id = ?");
    $stmt->execute([$status, $notes, $requestId]);

    // Log status change
    logStatusChange($requestId, $oldStatus, $status, $notes, $_SESSION['admin_id']);

    // Get request info for notification
    $stmt = $db->prepare("SELECT citizen_id, request_number FROM requests WHERE id = ?");
    $stmt->execute([$requestId]);
    $request = $stmt->fetch();

    // Create notification for citizen
    createNotification(
        $request['citizen_id'],
        'تحديث على طلبك',
        'تم تحديث حالة طلب رقم ' . $request['request_number'] . ' إلى: ' . REQUEST_STATUS[$status]['label'],
        $requestId,
        'info',
        '../pages/citizen/request-details.php?id=' . $requestId
    );

    jsonResponse([
        'success' => true,
        'message' => 'تم تحديث حالة الطلب بنجاح'
    ]);
}

// ============ Services Functions ============

function adminGetServices() {
    $db = db();
    $stmt = $db->query("
        SELECT s.*, c.name as category_name,
               (SELECT COUNT(*) FROM requests WHERE service_id = s.id) as request_count
        FROM services s
        LEFT JOIN categories c ON s.category_id = c.id
        ORDER BY s.is_active DESC, s.sort_order
    ");
    $services = $stmt->fetchAll();

    jsonResponse([
        'success' => true,
        'data' => $services
    ]);
}

function adminCreateService() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(['error' => 'طريقة طلب غير صالحة'], 405);
    }

    $data = json_decode(file_get_contents('php://input'), true);

    $title = sanitize($data['title'] ?? '');
    $slug = slugify($data['slug'] ?? $title);
    $description = sanitize($data['description'] ?? '');
    $requirements = json_encode($data['requirements'] ?? []);
    $steps = json_encode($data['steps'] ?? []);
    $duration = sanitize($data['duration'] ?? '');
    $fees = floatval($data['fees'] ?? 0);
    $categoryId = intval($data['category_id'] ?? 0);
    $isFeatured = isset($data['is_featured']) ? 1 : 0;

    if (empty($title)) {
        jsonResponse(['error' => 'يرجى إدخال عنوان الخدمة'], 400);
    }

    $db = db();

    // Check slug uniqueness
    $stmt = $db->prepare("SELECT id FROM services WHERE slug = ?");
    $stmt->execute([$slug]);
    if ($stmt->fetch()) {
        $slug .= '-' . time();
    }

    $stmt = $db->prepare("
        INSERT INTO services (title, slug, description, requirements, steps, duration, fees, category_id, is_featured)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$title, $slug, $description, $requirements, $steps, $duration, $fees, $categoryId, $isFeatured]);

    jsonResponse([
        'success' => true,
        'message' => 'تم إنشاء الخدمة بنجاح',
        'data' => ['id' => $db->lastInsertId()]
    ], 201);
}

function adminUpdateService() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(['error' => 'طريقة طلب غير صالحة'], 405);
    }

    $data = json_decode(file_get_contents('php://input'), true);

    $serviceId = intval($data['id'] ?? 0);
    $title = sanitize($data['title'] ?? '');
    $description = sanitize($data['description'] ?? '');
    $requirements = json_encode($data['requirements'] ?? []);
    $steps = json_encode($data['steps'] ?? []);
    $duration = sanitize($data['duration'] ?? '');
    $fees = floatval($data['fees'] ?? 0);
    $categoryId = intval($data['category_id'] ?? 0);
    $isFeatured = isset($data['is_featured']) ? 1 : 0;
    $isActive = isset($data['is_active']) ? 1 : 0;

    if (!$serviceId || empty($title)) {
        jsonResponse(['error' => 'يرجى إدخال جميع البيانات المطلوبة'], 400);
    }

    $db = db();

    $stmt = $db->prepare("
        UPDATE services SET
            title = ?, description = ?, requirements = ?, steps = ?,
            duration = ?, fees = ?, category_id = ?, is_featured = ?, is_active = ?
        WHERE id = ?
    ");
    $stmt->execute([$title, $description, $requirements, $steps, $duration, $fees, $categoryId, $isFeatured, $isActive, $serviceId]);

    jsonResponse([
        'success' => true,
        'message' => 'تم تحديث الخدمة بنجاح'
    ]);
}

function adminDeleteService() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(['error' => 'طريقة طلب غير صالحة'], 405);
    }

    $data = json_decode(file_get_contents('php://input'), true);
    $serviceId = intval($data['id'] ?? 0);

    if (!$serviceId) {
        jsonResponse(['error' => 'يرجى تحديد الخدمة'], 400);
    }

    $db = db();

    // Check if service has requests
    $stmt = $db->prepare("SELECT COUNT(*) FROM requests WHERE service_id = ?");
    $stmt->execute([$serviceId]);
    $count = $stmt->fetchColumn();

    if ($count > 0) {
        // Soft delete - just deactivate
        $stmt = $db->prepare("UPDATE services SET is_active = 0 WHERE id = ?");
        $stmt->execute([$serviceId]);
    } else {
        // Hard delete
        $stmt = $db->prepare("DELETE FROM services WHERE id = ?");
        $stmt->execute([$serviceId]);
    }

    jsonResponse([
        'success' => true,
        'message' => $count > 0 ? 'تم تعطيل الخدمة (لديها طلبات مرتبطة)' : 'تم حذف الخدمة بنجاح'
    ]);
}

// ============ Categories Functions ============

function adminGetCategories() {
    $db = db();
    $stmt = $db->query("
        SELECT c.*, COUNT(s.id) as service_count
        FROM categories c
        LEFT JOIN services s ON c.id = s.category_id
        GROUP BY c.id
        ORDER BY c.sort_order
    ");
    $categories = $stmt->fetchAll();

    jsonResponse([
        'success' => true,
        'data' => $categories
    ]);
}

function adminCreateCategory() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(['error' => 'طريقة طلب غير صالحة'], 405);
    }

    $data = json_decode(file_get_contents('php://input'), true);

    $name = sanitize($data['name'] ?? '');
    $slug = slugify($data['slug'] ?? $name);
    $description = sanitize($data['description'] ?? '');
    $icon = sanitize($data['icon'] ?? 'folder');
    $color = sanitize($data['color'] ?? '#3B82F6');

    if (empty($name)) {
        jsonResponse(['error' => 'يرجى إدخال اسم التصنيف'], 400);
    }

    $db = db();

    $stmt = $db->prepare("SELECT id FROM categories WHERE slug = ?");
    $stmt->execute([$slug]);
    if ($stmt->fetch()) {
        $slug .= '-' . time();
    }

    $stmt = $db->prepare("
        INSERT INTO categories (name, slug, description, icon, color)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([$name, $slug, $description, $icon, $color]);

    jsonResponse([
        'success' => true,
        'message' => 'تم إنشاء التصنيف بنجاح',
        'data' => ['id' => $db->lastInsertId()]
    ], 201);
}

function adminUpdateCategory() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(['error' => 'طريقة طلب غير صالحة'], 405);
    }

    $data = json_decode(file_get_contents('php://input'), true);

    $categoryId = intval($data['id'] ?? 0);
    $name = sanitize($data['name'] ?? '');
    $description = sanitize($data['description'] ?? '');
    $icon = sanitize($data['icon'] ?? 'folder');
    $color = sanitize($data['color'] ?? '#3B82F6');
    $isActive = isset($data['is_active']) ? 1 : 0;

    if (!$categoryId || empty($name)) {
        jsonResponse(['error' => 'يرجى إدخال جميع البيانات المطلوبة'], 400);
    }

    $db = db();

    $stmt = $db->prepare("
        UPDATE categories SET name = ?, description = ?, icon = ?, color = ?, is_active = ?
        WHERE id = ?
    ");
    $stmt->execute([$name, $description, $icon, $color, $isActive, $categoryId]);

    jsonResponse([
        'success' => true,
        'message' => 'تم تحديث التصنيف بنجاح'
    ]);
}

function adminDeleteCategory() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(['error' => 'طريقة طلب غير صالحة'], 405);
    }

    $data = json_decode(file_get_contents('php://input'), true);
    $categoryId = intval($data['id'] ?? 0);

    if (!$categoryId) {
        jsonResponse(['error' => 'يرجى تحديد التصنيف'], 400);
    }

    $db = db();

    // Check if category has services
    $stmt = $db->prepare("SELECT COUNT(*) FROM services WHERE category_id = ?");
    $stmt->execute([$categoryId]);
    $count = $stmt->fetchColumn();

    if ($count > 0) {
        jsonResponse(['error' => 'لا يمكن حذف التصنيف لأنه يحتوي على خدمات'], 400);
    }

    $stmt = $db->prepare("DELETE FROM categories WHERE id = ?");
    $stmt->execute([$categoryId]);

    jsonResponse([
        'success' => true,
        'message' => 'تم حذف التصنيف بنجاح'
    ]);
}

// ============ Citizens Functions ============

function adminGetCitizens() {
    $db = db();

    $search = sanitize($_GET['search'] ?? '');
    $page = max(1, intval($_GET['page'] ?? 1));
    $perPage = intval($_GET['per_page'] ?? 20);
    $offset = ($page - 1) * $perPage;

    $where = "";
    $params = [];

    if ($search) {
        $where = "WHERE full_name LIKE ? OR email LIKE ? OR national_id LIKE ?";
        $params = ["%$search%", "%$search%", "%$search%"];
    }

    $stmt = $db->prepare("SELECT COUNT(*) FROM citizens $where");
    $stmt->execute($params);
    $total = $stmt->fetchColumn();

    $sql = "
        SELECT c.*,
               (SELECT COUNT(*) FROM requests WHERE citizen_id = c.id) as request_count,
               (SELECT MAX(created_at) FROM requests WHERE citizen_id = c.id) as last_request_date
        FROM citizens c
        $where
        ORDER BY c.created_at DESC
        LIMIT $perPage OFFSET $offset
    ";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $citizens = $stmt->fetchAll();

    jsonResponse([
        'success' => true,
        'data' => $citizens,
        'pagination' => [
            'current_page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'total_pages' => ceil($total / $perPage)
        ]
    ]);
}

function adminUpdateCitizen() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(['error' => 'طريقة طلب غير صالحة'], 405);
    }

    $data = json_decode(file_get_contents('php://input'), true);

    $citizenId = intval($data['id'] ?? 0);
    $fullName = sanitize($data['full_name'] ?? '');
    $email = sanitize($data['email'] ?? '');
    $phone = sanitize($data['phone'] ?? '');
    $isActive = isset($data['is_active']) ? 1 : 0;

    if (!$citizenId) {
        jsonResponse(['error' => 'يرجى تحديد المواطن'], 400);
    }

    $db = db();

    $stmt = $db->prepare("
        UPDATE citizens SET full_name = ?, email = ?, phone = ?, is_active = ?
        WHERE id = ?
    ");
    $stmt->execute([$fullName, $email, $phone, $isActive, $citizenId]);

    jsonResponse([
        'success' => true,
        'message' => 'تم تحديث بيانات المواطن بنجاح'
    ]);
}

// ============ Notifications Functions ============

function adminGetNotifications() {
    $citizenId = intval($_GET['citizen_id'] ?? 0);

    if (!$citizenId) {
        jsonResponse(['error' => 'يرجى تحديد المواطن'], 400);
    }

    $db = db();
    $stmt = $db->prepare("
        SELECT * FROM notifications
        WHERE citizen_id = ?
        ORDER BY created_at DESC
        LIMIT 50
    ");
    $stmt->execute([$citizenId]);
    $notifications = $stmt->fetchAll();

    jsonResponse([
        'success' => true,
        'data' => $notifications
    ]);
}

function adminSendNotification() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(['error' => 'طريقة طلب غير صالحة'], 405);
    }

    $data = json_decode(file_get_contents('php://input'), true);

    $citizenId = intval($data['citizen_id'] ?? 0);
    $title = sanitize($data['title'] ?? '');
    $message = sanitize($data['message'] ?? '');
    $type = sanitize($data['type'] ?? 'info');
    $requestId = intval($data['request_id'] ?? 0);

    if (!$citizenId || empty($title) || empty($message)) {
        jsonResponse(['error' => 'يرجى إدخال جميع البيانات المطلوبة'], 400);
    }

    createNotification($citizenId, $title, $message, $requestId ?: null, $type);

    jsonResponse([
        'success' => true,
        'message' => 'تم إرسال الإشعار بنجاح'
    ]);
}

// ============ FAQs Functions ============

function adminGetFaqs() {
    $db = db();
    $stmt = $db->query("SELECT * FROM faqs ORDER BY sort_order, id");
    $faqs = $stmt->fetchAll();

    jsonResponse([
        'success' => true,
        'data' => $faqs
    ]);
}

function adminCreateFaq() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(['error' => 'طريقة طلب غير صالحة'], 405);
    }

    $data = json_decode(file_get_contents('php://input'), true);

    $question = sanitize($data['question'] ?? '');
    $answer = sanitize($data['answer'] ?? '');
    $category = sanitize($data['category'] ?? 'عام');

    if (empty($question) || empty($answer)) {
        jsonResponse(['error' => 'يرجى إدخال السؤال والإجابة'], 400);
    }

    $db = db();
    $stmt = $db->prepare("
        INSERT INTO faqs (question, answer, category)
        VALUES (?, ?, ?)
    ");
    $stmt->execute([$question, $answer, $category]);

    jsonResponse([
        'success' => true,
        'message' => 'تم إنشاء السؤال بنجاح',
        'data' => ['id' => $db->lastInsertId()]
    ], 201);
}

function adminUpdateFaq() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(['error' => 'طريقة طلب غير صالحة'], 405);
    }

    $data = json_decode(file_get_contents('php://input'), true);

    $faqId = intval($data['id'] ?? 0);
    $question = sanitize($data['question'] ?? '');
    $answer = sanitize($data['answer'] ?? '');
    $category = sanitize($data['category'] ?? 'عام');
    $isActive = isset($data['is_active']) ? 1 : 0;

    if (!$faqId || empty($question) || empty($answer)) {
        jsonResponse(['error' => 'يرجى إدخال جميع البيانات المطلوبة'], 400);
    }

    $db = db();

    $stmt = $db->prepare("
        UPDATE faqs SET question = ?, answer = ?, category = ?, is_active = ?
        WHERE id = ?
    ");
    $stmt->execute([$question, $answer, $category, $isActive, $faqId]);

    jsonResponse([
        'success' => true,
        'message' => 'تم تحديث السؤال بنجاح'
    ]);
}

function adminDeleteFaq() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(['error' => 'طريقة طلب غير صالحة'], 405);
    }

    $data = json_decode(file_get_contents('php://input'), true);
    $faqId = intval($data['id'] ?? 0);

    if (!$faqId) {
        jsonResponse(['error' => 'يرجى تحديد السؤال'], 400);
    }

    $db = db();
    $stmt = $db->prepare("DELETE FROM faqs WHERE id = ?");
    $stmt->execute([$faqId]);

    jsonResponse([
        'success' => true,
        'message' => 'تم حذف السؤال بنجاح'
    ]);
}

// ============ Public Functions ============

function getPublicStats() {
    $db = db();

    jsonResponse([
        'success' => true,
        'data' => [
            'total_services' => $db->query("SELECT COUNT(*) FROM services WHERE is_active = 1")->fetchColumn(),
            'total_requests' => $db->query("SELECT COUNT(*) FROM requests")->fetchColumn(),
            'completed_requests' => $db->query("SELECT COUNT(*) FROM requests WHERE status = 'completed'")->fetchColumn(),
            'happy_citizens' => $db->query("SELECT COUNT(*) FROM citizens")->fetchColumn()
        ]
    ]);
}