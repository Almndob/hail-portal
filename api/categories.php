<?php
/**
 * API - التصنيفات
 * بوابة أمانة حائل الرقمية
 */

define('HAIL_PORTAL', true);
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'list':
        getCategories();
        break;
    case 'details':
        getCategoryDetails();
        break;
    case 'services':
        getCategoryServices();
        break;
    default:
        jsonResponse(['error' => 'إجراء غير صالح'], 400);
}

/**
 * الحصول على جميع التصنيفات
 */
function getCategories() {
    $db = db();
    $stmt = $db->query("
        SELECT c.*,
               COUNT(s.id) as service_count,
               (SELECT COUNT(*) FROM services WHERE category_id = c.id AND is_featured = 1) as featured_count
        FROM categories c
        LEFT JOIN services s ON c.id = s.category_id AND s.is_active = 1
        WHERE c.is_active = 1
        GROUP BY c.id
        ORDER BY c.sort_order
    ");

    $categories = $stmt->fetchAll();

    jsonResponse([
        'success' => true,
        'data' => $categories
    ]);
}

/**
 * الحصول على تفاصيل التصنيف
 */
function getCategoryDetails() {
    $id = intval($_GET['id'] ?? 0);
    $slug = sanitize($_GET['slug'] ?? '');

    if (!$id && !$slug) {
        jsonResponse(['error' => 'يرجى تحديد التصنيف'], 400);
    }

    $db = db();

    if ($slug) {
        $stmt = $db->prepare("
            SELECT c.*, COUNT(s.id) as service_count
            FROM categories c
            LEFT JOIN services s ON c.id = s.category_id AND s.is_active = 1
            WHERE c.slug = ? AND c.is_active = 1
            GROUP BY c.id
        ");
        $stmt->execute([$slug]);
    } else {
        $stmt = $db->prepare("
            SELECT c.*, COUNT(s.id) as service_count
            FROM categories c
            LEFT JOIN services s ON c.id = s.category_id AND s.is_active = 1
            WHERE c.id = ? AND c.is_active = 1
            GROUP BY c.id
        ");
        $stmt->execute([$id]);
    }

    $category = $stmt->fetch();

    if (!$category) {
        jsonResponse(['error' => 'التصنيف غير موجود'], 404);
    }

    jsonResponse([
        'success' => true,
        'data' => $category
    ]);
}

/**
 * الحصول على خدمات التصنيف
 */
function getCategoryServices() {
    $categoryId = intval($_GET['category_id'] ?? 0);

    if (!$categoryId) {
        jsonResponse(['error' => 'يرجى تحديد التصنيف'], 400);
    }

    $db = db();
    $stmt = $db->prepare("
        SELECT s.*, c.name as category_name
        FROM services s
        LEFT JOIN categories c ON s.category_id = c.id
        WHERE s.category_id = ? AND s.is_active = 1
        ORDER BY s.is_featured DESC, s.sort_order
    ");
    $stmt->execute([$categoryId]);
    $services = $stmt->fetchAll();

    jsonResponse([
        'success' => true,
        'data' => $services,
        'count' => count($services)
    ]);
}