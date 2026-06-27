<?php
/**
 * API - المصادقة
 * بوابة أمانة حائل الرقمية
 */

define('HAIL_PORTAL', true);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'login':
        handleLogin();
        break;

    case 'register':
        handleRegister();
        break;

    case 'logout':
        handleLogout();
        break;

    case 'check':
        checkAuth();
        break;

    default:
        jsonResponse(['error' => 'إجراء غير صالح'], 400);
}

function handleLogin() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(['error' => 'طريقة طلب غير صالحة'], 405);
    }

    $data = json_decode(file_get_contents('php://input'), true);

    $identity = sanitize($data['identity'] ?? '');
    $password = $data['password'] ?? '';

    if (empty($identity) || empty($password)) {
        jsonResponse(['error' => 'يرجى إدخال جميع الحقول'], 400);
    }

    $db = db();
    $stmt = $db->prepare("SELECT * FROM citizens WHERE email = ? OR national_id = ?");
    $stmt->execute([$identity, $identity]);
    $citizen = $stmt->fetch();

    if ($citizen && password_verify($password, $citizen['password'])) {
        if (!$citizen['is_active']) {
            jsonResponse(['error' => 'حسابك غير نشط'], 403);
        }

        $_SESSION['citizen_id'] = $citizen['id'];
        $_SESSION['citizen_name'] = $citizen['full_name'];

        jsonResponse([
            'success' => true,
            'message' => 'تم تسجيل الدخول بنجاح',
            'user' => [
                'id' => $citizen['id'],
                'name' => $citizen['full_name'],
                'email' => $citizen['email']
            ]
        ]);
    } else {
        jsonResponse(['error' => 'بيانات الدخول غير صحيحة'], 401);
    }
}

function handleRegister() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(['error' => 'طريقة طلب غير صالحة'], 405);
    }

    $data = json_decode(file_get_contents('php://input'), true);

    $full_name = sanitize($data['full_name'] ?? '');
    $national_id = sanitize($data['national_id'] ?? '');
    $email = sanitize($data['email'] ?? '');
    $phone = sanitize($data['phone'] ?? '');
    $password = $data['password'] ?? '';

    // Validation
    if (empty($full_name) || empty($national_id) || empty($email) || empty($phone) || empty($password)) {
        jsonResponse(['error' => 'يرجى إدخال جميع الحقول'], 400);
    }

    if (!isValidNationalId($national_id)) {
        jsonResponse(['error' => 'رقم الهوية غير صالح'], 400);
    }

    if (!isValidEmail($email)) {
        jsonResponse(['error' => 'البريد الإلكتروني غير صالح'], 400);
    }

    if (!isValidPhone($phone)) {
        jsonResponse(['error' => 'رقم الجوال غير صالح'], 400);
    }

    if (strlen($password) < 8) {
        jsonResponse(['error' => 'كلمة المرور يجب أن تكون 8 أحرف على الأقل'], 400);
    }

    $db = db();

    // Check duplicates
    $stmt = $db->prepare("SELECT id FROM citizens WHERE national_id = ? OR email = ?");
    $stmt->execute([$national_id, $email]);
    if ($stmt->fetch()) {
        jsonResponse(['error' => 'رقم الهوية أو البريد الإلكتروني مسجل مسبقاً'], 409);
    }

    // Create account
    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $db->prepare("
        INSERT INTO citizens (full_name, national_id, email, phone, password)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([$full_name, $national_id, $email, $phone, $hashedPassword]);

    $citizenId = $db->lastInsertId();

    // Auto login
    $_SESSION['citizen_id'] = $citizenId;
    $_SESSION['citizen_name'] = $full_name;

    jsonResponse([
        'success' => true,
        'message' => 'تم إنشاء الحساب بنجاح',
        'user' => [
            'id' => $citizenId,
            'name' => $full_name,
            'email' => $email
        ]
    ]);
}

function handleLogout() {
    session_destroy();
    header('Location: ../index.php');
    exit;
}

function checkAuth() {
    if (isLoggedIn()) {
        $citizen = getCurrentCitizen();
        jsonResponse([
            'authenticated' => true,
            'user' => [
                'id' => $citizen['id'],
                'name' => $citizen['full_name'],
                'email' => $citizen['email']
            ]
        ]);
    } else {
        jsonResponse(['authenticated' => false]);
    }
}
