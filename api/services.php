<?php
/**
 * API - الخدمات
 * بوابة أمانة حائل الرقمية
 */

define('HAIL_PORTAL', true);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$action = $_GET['action'] ?? $_POST['action'] ?? 'list';

switch ($action) {
    case 'list':
        getServices();
        break;

    case 'categories':
        getCategories();
        break;

    case 'details':
        getServiceDetails();
        break;

    case 'search':
        searchServices();
        break;

    case 'get':
        getServiceForEdit();
        break;

    case 'create':
        createService();
        break;

    case 'update':
        updateService();
        break;

    case 'toggle_status':
        toggleServiceStatus();
        break;

    case 'delete':
        deleteService();
        break;

    default:
        jsonResponse(['error' => 'إجراء غير صالح'], 400);
}

function getServices() {
    $categoryId = intval($_GET['category'] ?? 0);

    $db = db();

    if ($categoryId > 0) {
        $stmt = $db->prepare("
            SELECT s.*, c.name as category_name
            FROM services s
            LEFT JOIN categories c ON s.category_id = c.id
            WHERE s.is_active = 1 AND s.category_id = ?
            ORDER BY s.is_featured DESC, s.sort_order
        ");
        $stmt->execute([$categoryId]);
    } else {
        $stmt = $db->query("
            SELECT s.*, c.name as category_name
            FROM services s
            LEFT JOIN categories c ON s.category_id = c.id
            WHERE s.is_active = 1
            ORDER BY s.is_featured DESC, s.sort_order
        ");
    }

    $services = $stmt->fetchAll();

    jsonResponse([
        'success' => true,
        'data' => $services
    ]);
}

function getCategories() {
    $db = db();
    $stmt = $db->query("
        SELECT c.*, COUNT(s.id) as service_count
        FROM categories c
        LEFT JOIN services s ON c.id = s.category_id AND s.is_active = 1
        WHERE c.is_active = 1
        GROUP BY c.id
        ORDER BY c.sort_order
    ");

    jsonResponse([
        'success' => true,
        'data' => $stmt->fetchAll()
    ]);
}

function getServiceDetails() {
    $slug = sanitize($_GET['slug'] ?? '');
    $id = intval($_GET['id'] ?? 0);

    if (!$slug && !$id) {
        jsonResponse(['error' => 'يرجى تحديد الخدمة'], 400);
    }

    $db = db();

    if ($slug) {
        $stmt = $db->prepare("
            SELECT s.*, c.name as category_name, c.slug as category_slug
            FROM services s
            LEFT JOIN categories c ON s.category_id = c.id
            WHERE s.slug = ? AND s.is_active = 1
        ");
        $stmt->execute([$slug]);
    } else {
        $stmt = $db->prepare("
            SELECT s.*, c.name as category_name, c.slug as category_slug
            FROM services s
            LEFT JOIN categories c ON s.category_id = c.id
            WHERE s.id = ? AND s.is_active = 1
        ");
        $stmt->execute([$id]);
    }

    $service = $stmt->fetch();

    if (!$service) {
        jsonResponse(['error' => 'الخدمة غير موجودة'], 404);
    }

    // Parse JSON fields
    $service['requirements'] = $service['requirements'] ? json_decode($service['requirements'], true) : [];
    $service['steps'] = $service['steps'] ? json_decode($service['steps'], true) : [];
    $service['documents'] = $service['documents'] ? json_decode($service['documents'], true) : [];

    // Update view count
    $db->prepare("UPDATE services SET view_count = view_count + 1 WHERE id = ?")->execute([$service['id']]);

    jsonResponse([
        'success' => true,
        'data' => $service
    ]);
}

function searchServices() {
    $query = sanitize($_GET['q'] ?? '');

    if (strlen($query) < 2) {
        jsonResponse(['error' => 'يرجى إدخال 2 أحرف على الأقل'], 400);
    }

    $results = searchServices($query);

    jsonResponse([
        'success' => true,
        'data' => $results,
        'count' => count($results)
    ]);
}

function getServiceForEdit() {
    // Require admin authentication
    if (!isAdminLoggedIn()) {
        jsonResponse(['error' => 'غير مصرح لك'], 401);
    }

    $id = intval($_GET['id'] ?? 0);
    if ($id <= 0) {
        jsonResponse(['error' => 'معرف غير صحيح'], 400);
    }

    $db = db();
    $stmt = $db->prepare("SELECT * FROM services WHERE id = ?");
    $stmt->execute([$id]);
    $service = $stmt->fetch();

    if (!$service) {
        jsonResponse(['error' => 'الخدمة غير موجودة'], 404);
    }

    jsonResponse([
        'success' => true,
        'data' => $service
    ]);
}

function createService() {
    // Require admin authentication
    if (!isAdminLoggedIn()) {
        jsonResponse(['error' => 'غير مصرح لك'], 401);
    }

    // Validate required fields
    $title = sanitize($_POST['title'] ?? '');
    $slug = sanitize($_POST['slug'] ?? '');
    $category_id = intval($_POST['category_id'] ?? 0);

    if (empty($title)) {
        jsonResponse(['error' => 'عنوان الخدمة مطلوب'], 400);
    }

    if (empty($slug)) {
        jsonResponse(['error' => 'الرابط المختصر مطلوب'], 400);
    }

    // Validate slug format (lowercase letters, numbers, hyphens only)
    if (!preg_match('/^[a-z0-9-]+$/', $slug)) {
        jsonResponse(['error' => 'الرابط المختصر يجب أن يحتوي على أحرف إنجليزية صغيرة وأرقام وشرطات فقط'], 400);
    }

    $db = db();

    // Check if slug already exists
    $stmt = $db->prepare("SELECT id FROM services WHERE slug = ?");
    $stmt->execute([$slug]);
    if ($stmt->fetch()) {
        jsonResponse(['error' => 'الرابط المختصر موجود بالفعل'], 400);
    }

    // Prepare data
    $description = sanitize($_POST['description'] ?? '');
    $requirements = sanitize($_POST['requirements'] ?? '');
    $steps = sanitize($_POST['steps'] ?? '');
    $duration = sanitize($_POST['duration'] ?? '');
    $fees = floatval($_POST['fees'] ?? 0);
    $documents = sanitize($_POST['documents'] ?? '');
    $is_active = intval($_POST['is_active'] ?? 1);
    $is_featured = intval($_POST['is_featured'] ?? 0);
    $sort_order = intval($_POST['sort_order'] ?? 0);

    // Handle image upload
    $imagePath = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $uploadResult = uploadServiceImage($_FILES['image']);
        if ($uploadResult['success']) {
            $imagePath = $uploadResult['path'];
        } else {
            jsonResponse(['error' => $uploadResult['error']], 400);
        }
    }

    // Insert service
    try {
        $stmt = $db->prepare("
            INSERT INTO services (
                category_id, title, slug, description, requirements, steps, 
                duration, fees, documents, image, is_active, is_featured, sort_order
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $category_id > 0 ? $category_id : null,
            $title,
            $slug,
            $description,
            $requirements,
            $steps,
            $duration,
            $fees,
            $documents,
            $imagePath,
            $is_active,
            $is_featured,
            $sort_order
        ]);

        // Set flash message in session
        $_SESSION['flash_message'] = 'تم إضافة الخدمة بنجاح';
        $_SESSION['flash_type'] = 'success';

        jsonResponse([
            'success' => true,
            'message' => 'تم إضافة الخدمة بنجاح',
            'id' => $db->lastInsertId()
        ]);
    } catch (PDOException $e) {
        jsonResponse(['error' => 'خطأ في قاعدة البيانات: ' . $e->getMessage()], 500);
    }
}

function updateService() {
    // Require admin authentication
    if (!isAdminLoggedIn()) {
        jsonResponse(['error' => 'غير مصرح لك'], 401);
    }

    $id = intval($_POST['id'] ?? 0);
    if ($id <= 0) {
        jsonResponse(['error' => 'معرف غير صحيح'], 400);
    }

    // Validate required fields
    $title = sanitize($_POST['title'] ?? '');
    $slug = sanitize($_POST['slug'] ?? '');
    $category_id = intval($_POST['category_id'] ?? 0);

    if (empty($title)) {
        jsonResponse(['error' => 'عنوان الخدمة مطلوب'], 400);
    }

    if (empty($slug)) {
        jsonResponse(['error' => 'الرابط المختصر مطلوب'], 400);
    }

    // Validate slug format
    if (!preg_match('/^[a-z0-9-]+$/', $slug)) {
        jsonResponse(['error' => 'الرابط المختصر يجب أن يحتوي على أحرف إنجليزية صغيرة وأرقام وشرطات فقط'], 400);
    }

    $db = db();

    // Check if service exists
    $stmt = $db->prepare("SELECT id, image FROM services WHERE id = ?");
    $stmt->execute([$id]);
    $existingService = $stmt->fetch();

    if (!$existingService) {
        jsonResponse(['error' => 'الخدمة غير موجودة'], 404);
    }

    // Check if slug is unique (excluding current service)
    $stmt = $db->prepare("SELECT id FROM services WHERE slug = ? AND id != ?");
    $stmt->execute([$slug, $id]);
    if ($stmt->fetch()) {
        jsonResponse(['error' => 'الرابط المختصر موجود بالفعل'], 400);
    }

    // Prepare data
    $description = sanitize($_POST['description'] ?? '');
    $requirements = sanitize($_POST['requirements'] ?? '');
    $steps = sanitize($_POST['steps'] ?? '');
    $duration = sanitize($_POST['duration'] ?? '');
    $fees = floatval($_POST['fees'] ?? 0);
    $documents = sanitize($_POST['documents'] ?? '');
    $is_active = intval($_POST['is_active'] ?? 1);
    $is_featured = intval($_POST['is_featured'] ?? 0);
    $sort_order = intval($_POST['sort_order'] ?? 0);

    // Handle image upload
    $imagePath = $existingService['image']; // Keep existing image by default
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $uploadResult = uploadServiceImage($_FILES['image']);
        if ($uploadResult['success']) {
            // Delete old image if exists
            if ($existingService['image'] && file_exists('../../' . $existingService['image'])) {
                @unlink('../../' . $existingService['image']);
            }
            $imagePath = $uploadResult['path'];
        } else {
            jsonResponse(['error' => $uploadResult['error']], 400);
        }
    }

    // Update service
    try {
        $stmt = $db->prepare("
            UPDATE services SET
                category_id = ?,
                title = ?,
                slug = ?,
                description = ?,
                requirements = ?,
                steps = ?,
                duration = ?,
                fees = ?,
                documents = ?,
                image = ?,
                is_active = ?,
                is_featured = ?,
                sort_order = ?
            WHERE id = ?
        ");

        $stmt->execute([
            $category_id > 0 ? $category_id : null,
            $title,
            $slug,
            $description,
            $requirements,
            $steps,
            $duration,
            $fees,
            $documents,
            $imagePath,
            $is_active,
            $is_featured,
            $sort_order,
            $id
        ]);

        // Set flash message in session
        $_SESSION['flash_message'] = 'تم تحديث الخدمة بنجاح';
        $_SESSION['flash_type'] = 'success';

        jsonResponse([
            'success' => true,
            'message' => 'تم تحديث الخدمة بنجاح'
        ]);
    } catch (PDOException $e) {
        jsonResponse(['error' => 'خطأ في قاعدة البيانات: ' . $e->getMessage()], 500);
    }
}

function toggleServiceStatus() {
    // Require admin authentication
    if (!isAdminLoggedIn()) {
        jsonResponse(['error' => 'غير مصرح لك'], 401);
    }

    $id = intval($_POST['id'] ?? 0);
    if ($id <= 0) {
        jsonResponse(['error' => 'معرف غير صحيح'], 400);
    }

    $db = db();

    // Check if service exists and get current status
    $stmt = $db->prepare("SELECT id, is_active FROM services WHERE id = ?");
    $stmt->execute([$id]);
    $service = $stmt->fetch();

    if (!$service) {
        jsonResponse(['error' => 'الخدمة غير موجودة'], 404);
    }

    // Toggle the status
    $newStatus = $service['is_active'] == 1 ? 0 : 1;

    // Update service status
    try {
        $stmt = $db->prepare("UPDATE services SET is_active = ? WHERE id = ?");
        $stmt->execute([$newStatus, $id]);

        jsonResponse([
            'success' => true,
            'message' => 'تم تحديث حالة الخدمة بنجاح',
            'new_status' => $newStatus
        ]);
    } catch (PDOException $e) {
        jsonResponse(['error' => 'خطأ في قاعدة البيانات: ' . $e->getMessage()], 500);
    }
}

function uploadServiceImage($file) {
    // Validate file upload
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'فشل رفع الملف'];
    }

    // Validate file size (5MB max)
    $maxSize = 5 * 1024 * 1024; // 5MB in bytes
    if ($file['size'] > $maxSize) {
        return ['success' => false, 'error' => 'حجم الملف يتجاوز الحد المسموح (5 ميجابايت)'];
    }

    // Validate file type
    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mimeType, $allowedTypes)) {
        return ['success' => false, 'error' => 'نوع الملف غير مسموح. الصيغ المسموحة: JPG, PNG, GIF'];
    }

    // Get file extension
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) {
        $ext = 'jpg';
    }

    // Generate unique filename
    $filename = 'service_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    
    // Create upload directory if not exists
    $uploadDir = __DIR__ . '/../uploads/services/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $uploadPath = $uploadDir . $filename;
    $relativePath = 'uploads/services/' . $filename;

    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
        return ['success' => true, 'path' => $relativePath];
    } else {
        return ['success' => false, 'error' => 'فشل حفظ الملف'];
    }
}

function deleteService() {
    // Require admin authentication
    if (!isAdminLoggedIn()) {
        jsonResponse(['error' => 'غير مصرح لك'], 401);
    }

    $id = intval($_POST['id'] ?? 0);
    if ($id <= 0) {
        jsonResponse(['error' => 'معرف غير صحيح'], 400);
    }

    $db = db();

    // Check if service exists
    $stmt = $db->prepare("SELECT id, image FROM services WHERE id = ?");
    $stmt->execute([$id]);
    $service = $stmt->fetch();

    if (!$service) {
        jsonResponse(['error' => 'الخدمة غير موجودة'], 404);
    }

    // Check if any requests are linked to this service
    $stmt = $db->prepare("SELECT COUNT(*) as request_count FROM requests WHERE service_id = ?");
    $stmt->execute([$id]);
    $result = $stmt->fetch();

    if ($result['request_count'] > 0) {
        jsonResponse(['error' => 'لا يمكن حذف الخدمة لوجود طلبات مرتبطة بها'], 400);
    }

    // Delete service
    try {
        $stmt = $db->prepare("DELETE FROM services WHERE id = ?");
        $stmt->execute([$id]);

        // Delete associated image file if exists
        if ($service['image'] && file_exists(__DIR__ . '/../' . $service['image'])) {
            @unlink(__DIR__ . '/../' . $service['image']);
        }

        // Set flash message in session
        $_SESSION['flash_message'] = 'تم حذف الخدمة بنجاح';
        $_SESSION['flash_type'] = 'success';

        jsonResponse([
            'success' => true,
            'message' => 'تم حذف الخدمة بنجاح'
        ]);
    } catch (PDOException $e) {
        jsonResponse(['error' => 'خطأ في قاعدة البيانات: ' . $e->getMessage()], 500);
    }
}
