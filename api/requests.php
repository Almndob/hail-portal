<?php
/**
 * API - إدارة الطلبات
 * بوابة أمانة حائل الرقمية
 */

define('HAIL_PORTAL', true);
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'list':
        getRequests();
        break;
    case 'create':
        createRequest();
        break;
    case 'details':
        getRequestDetails();
        break;
    case 'status':
        getRequestStatus();
        break;
    case 'track':
        trackRequest();
        break;
    case 'history':
        getRequestHistory();
        break;
    case 'attachments':
        getAttachments();
        break;

    default:
        jsonResponse(['error' => 'إجراء غير صالح'], 400);
}

/**
 * الحصول على قائمة الطلبات
 */
function getRequests() {
    // Check authentication
    if (!isLoggedIn()) {
        jsonResponse(['error' => 'غير مصرح'], 401);
    }

    $db = db();
    $citizenId = $_SESSION['citizen_id'];

    $status = sanitize($_GET['status'] ?? '');
    $page = max(1, intval($_GET['page'] ?? 1));
    $perPage = intval($_GET['per_page'] ?? 20);
    $offset = ($page - 1) * $perPage;

    $where = "WHERE r.citizen_id = ?";
    $params = [$citizenId];

    if ($status) {
        $where .= " AND r.status = ?";
        $params[] = $status;
    }

    // Get total count
    $stmt = $db->prepare("SELECT COUNT(*) FROM requests r $where");
    $stmt->execute($params);
    $total = $stmt->fetchColumn();

    // Get requests
    $sql = "
        SELECT r.id, r.request_number, r.title, r.status, r.created_at, r.updated_at,
               s.title as service_title, c.name as category_name
        FROM requests r
        JOIN services s ON r.service_id = s.id
        LEFT JOIN categories c ON s.category_id = c.id
        $where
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

/**
 * إنشاء طلب جديد
 */
function createRequest() {
    if (!isLoggedIn()) {
        jsonResponse(['error' => 'غير مصرح'], 401);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(['error' => 'طريقة طلب غير صالحة'], 405);
    }

    $data = json_decode(file_get_contents('php://input'), true);

    $serviceId = intval($data['service_id'] ?? 0);
    $title = sanitize($data['title'] ?? '');
    $description = sanitize($data['description'] ?? '');
    $location = sanitize($data['location'] ?? '');

    // Validation
    if (!$serviceId) {
        jsonResponse(['error' => 'يرجى تحديد الخدمة'], 400);
    }
    if (empty($title)) {
        jsonResponse(['error' => 'يرجى إدخال عنوان الطلب'], 400);
    }
    if (empty($description)) {
        jsonResponse(['error' => 'يرجى إدخال وصف الطلب'], 400);
    }

    $db = db();

    // Verify service exists
    $stmt = $db->prepare("SELECT id FROM services WHERE id = ? AND is_active = 1");
    $stmt->execute([$serviceId]);
    if (!$stmt->fetch()) {
        jsonResponse(['error' => 'الخدمة غير موجودة'], 404);
    }

    // Generate request number
    $requestNumber = generateRequestNumber();

    // Create request
    $stmt = $db->prepare("
        INSERT INTO requests (request_number, citizen_id, service_id, title, description, location, status)
        VALUES (?, ?, ?, ?, ?, ?, 'received')
    ");
    $stmt->execute([$requestNumber, $_SESSION['citizen_id'], $serviceId, $title, $description, $location]);
    $requestId = $db->lastInsertId();

    // Log status
    logStatusChange($requestId, null, 'received', 'تم استلام الطلب بنجاح');

    // Create notification
    createNotification(
        $_SESSION['citizen_id'],
        'تم استلام طلبك',
        'تم استلام طلبك رقم ' . $requestNumber . ' بنجاح',
        $requestId,
        'success',
        'pages/citizen/request-details.php?id=' . $requestId
    );

    jsonResponse([
        'success' => true,
        'message' => 'تم إنشاء الطلب بنجاح',
        'data' => [
            'id' => $requestId,
            'request_number' => $requestNumber,
            'status' => 'received'
        ]
    ], 201);
}

/**
 * الحصول على تفاصيل الطلب
 */
function getRequestDetails() {
    $requestId = intval($_GET['id'] ?? 0);

    if (!$requestId) {
        jsonResponse(['error' => 'يرجى تحديد الطلب'], 400);
    }

    $db = db();

    $stmt = $db->prepare("
        SELECT r.*, s.title as service_title, s.description as service_description,
               c.name as category_name, cit.full_name as citizen_name, cit.email as citizen_email
        FROM requests r
        JOIN services s ON r.service_id = s.id
        LEFT JOIN categories c ON s.category_id = c.id
        JOIN citizens cit ON r.citizen_id = cit.id
        WHERE r.id = ?
    ");
    $stmt->execute([$requestId]);
    $request = $stmt->fetch();

    if (!$request) {
        jsonResponse(['error' => 'الطلب غير موجود'], 404);
    }

    // Check ownership if not admin
    if (!isAdminLoggedIn() && isLoggedIn() && $request['citizen_id'] != $_SESSION['citizen_id']) {
        jsonResponse(['error' => 'غير مصرح'], 403);
    }

    // Get attachments
    $stmt = $db->prepare("SELECT * FROM attachments WHERE request_id = ?");
    $stmt->execute([$requestId]);
    $attachments = $stmt->fetchAll();

    // Get status history
    $stmt = $db->prepare("
        SELECT sh.*, a.name as admin_name
        FROM status_histories sh
        LEFT JOIN admins a ON sh.changed_by = a.id
        WHERE sh.request_id = ?
        ORDER BY sh.created_at DESC
    ");
    $stmt->execute([$requestId]);
    $history = $stmt->fetchAll();

    jsonResponse([
        'success' => true,
        'data' => [
            'request' => $request,
            'attachments' => $attachments,
            'history' => $history
        ]
    ]);
}

/**
 * الحصول على حالة الطلب بالرقم
 */
function getRequestStatus() {
    $requestNumber = sanitize($_GET['number'] ?? '');

    if (empty($requestNumber)) {
        jsonResponse(['error' => 'يرجى إدخال رقم الطلب'], 400);
    }

    $db = db();
    $stmt = $db->prepare("
        SELECT r.request_number, r.title, r.status, r.created_at, r.updated_at, r.notes,
               s.title as service_title
        FROM requests r
        JOIN services s ON r.service_id = s.id
        WHERE r.request_number = ?
    ");
    $stmt->execute([$requestNumber]);
    $request = $stmt->fetch();

    if (!$request) {
        jsonResponse(['error' => 'الطلب غير موجود'], 404);
    }

    // Get status info
    $statusInfo = REQUEST_STATUS[$request['status']] ?? ['label' => $request['status']];

    jsonResponse([
        'success' => true,
        'data' => [
            'request_number' => $request['request_number'],
            'title' => $request['title'],
            'service' => $request['service_title'],
            'status' => $request['status'],
            'status_label' => $statusInfo['label'],
            'notes' => $request['notes'],
            'created_at' => $request['created_at'],
            'updated_at' => $request['updated_at']
        ]
    ]);
}

/**
 * تتبع الطلب بالرقم
 */
function trackRequest() {
    $requestNumber = sanitize($_GET['number'] ?? '');

    if (empty($requestNumber)) {
        jsonResponse(['error' => 'يرجى إدخال رقم الطلب'], 400);
    }

    $db = db();
    $stmt = $db->prepare("
        SELECT r.*, s.title as service_title
        FROM requests r
        JOIN services s ON r.service_id = s.id
        WHERE r.request_number = ?
    ");
    $stmt->execute([$requestNumber]);
    $request = $stmt->fetch();

    if (!$request) {
        jsonResponse(['error' => 'الطلب غير موجود'], 404);
    }

    // Get history
    $stmt = $db->prepare("
        SELECT sh.*, a.name as admin_name
        FROM status_histories sh
        LEFT JOIN admins a ON sh.changed_by = a.id
        WHERE sh.request_id = ?
        ORDER BY sh.created_at ASC
    ");
    $stmt->execute([$request['id']]);
    $history = $stmt->fetchAll();

    jsonResponse([
        'success' => true,
        'data' => [
            'request' => [
                'number' => $request['request_number'],
                'title' => $request['title'],
                'service' => $request['service_title'],
                'status' => $request['status'],
                'status_label' => REQUEST_STATUS[$request['status']]['label'] ?? $request['status'],
                'notes' => $request['notes'],
                'created_at' => $request['created_at'],
                'updated_at' => $request['updated_at']
            ],
            'history' => $history
        ]
    ]);
}

/**
 * الحصول على سجل التحديثات
 */
function getRequestHistory() {
    $requestId = intval($_GET['id'] ?? 0);

    if (!$requestId) {
        jsonResponse(['error' => 'يرجى تحديد الطلب'], 400);
    }

    $db = db();
    $stmt = $db->prepare("
        SELECT sh.*, a.name as admin_name
        FROM status_histories sh
        LEFT JOIN admins a ON sh.changed_by = a.id
        WHERE sh.request_id = ?
        ORDER BY sh.created_at DESC
    ");
    $stmt->execute([$requestId]);
    $history = $stmt->fetchAll();

    jsonResponse([
        'success' => true,
        'data' => $history
    ]);
}

/**
 * الحصول على المرفقات
 */
function getAttachments() {
    $requestId = intval($_GET['id'] ?? 0);

    if (!$requestId) {
        jsonResponse(['error' => 'يرجى تحديد الطلب'], 400);
    }

    $db = db();
    $stmt = $db->prepare("SELECT * FROM attachments WHERE request_id = ?");
    $stmt->execute([$requestId]);
    $attachments = $stmt->fetchAll();

    jsonResponse([
        'success' => true,
        'data' => $attachments
    ]);
}