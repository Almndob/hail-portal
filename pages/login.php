<?php
/**
 * صفحة تسجيل الدخول
 * بوابة أمانة حائل الرقمية
 */

define('HAIL_PORTAL', true);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Initialize session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect if already logged in
if (isLoggedIn()) {
    redirect('../index.php');
}

// Handle login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identity = sanitize($_POST['identity'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);

    // Validation
    $errors = [];
    if (empty($identity)) {
        $errors[] = 'يرجى إدخال البريد الإلكتروني أو رقم الهوية';
    }
    if (empty($password)) {
        $errors[] = 'يرجى إدخال كلمة المرور';
    }

    if (empty($errors)) {
        $db = db();

        // Check if email or national_id
        $stmt = $db->prepare("SELECT * FROM citizens WHERE email = ? OR national_id = ?");
        $stmt->execute([$identity, $identity]);
        $citizen = $stmt->fetch();

        if ($citizen && password_verify($password, $citizen['password'])) {
            if (!$citizen['is_active']) {
                $errors[] = 'حسابك غير نشط. يرجى التواصل مع الدعم.';
            } else {
                // Login successful
                $_SESSION['citizen_id'] = $citizen['id'];
                $_SESSION['citizen_name'] = $citizen['full_name'];

                if ($remember) {
                    $token = bin2hex(random_bytes(32));
                    setcookie('remember_token', $token, time() + (86400 * 30), '/');
                    // Update remember token in database
                    $stmt = $db->prepare("UPDATE citizens SET remember_token = ? WHERE id = ?");
                    $stmt->execute([password_hash($token, PASSWORD_DEFAULT), $citizen['id']]);
                }

                // Redirect
                $redirect = $_GET['redirect'] ?? '../pages/citizen/my-requests.php';
                redirectWithMessage($redirect, 'تم تسجيل الدخول بنجاح! مرحباً بك ' . $citizen['full_name'], 'success');
            }
        } else {
            $errors[] = 'بيانات الدخول غير صحيحة';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول - <?php echo getSetting('site_name', 'بوابة أمانة حائل'); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/feather-icons"></script>
    <style>
        * { font-family: 'Cairo', sans-serif; }
    </style>
</head>
<body class="bg-gradient-to-br from-primary-800 to-primary-500 min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <!-- Logo -->
        <div class="text-center mb-8">
            <a href="../index.php" class="inline-flex items-center gap-3 text-blue-500">
                <div class="w-14 h-14 bg-white rounded-xl flex items-center justify-center shadow-lg">
                    <i data-feather="shield" class="w-8 h-8 text-primary-800"></i>
                </div>
                <div class="text-right">
                    <h1 class="text-2xl font-bold"><?php echo getSetting('site_name', 'بوابة أمانة حائل'); ?></h1>
                    <p class="text-blue-500 text-sm">خدمات إلكترونية موحدة</p>
                </div>
            </a>
        </div>

        <!-- Login Form -->
        <div class="bg-white rounded-2xl shadow-2xl p-8">
            <div class="text-center mb-6">
                <h2 class="text-2xl font-bold text-gray-800">تسجيل الدخول</h2>
                <p class="text-gray-600 mt-1">مرحباً بك مجدداً</p>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-lg">
                    <div class="flex items-center gap-2 text-red-700 mb-2">
                        <i data-feather="alert-circle" class="w-5 h-5"></i>
                        <span class="font-medium">خطأ في البيانات</span>
                    </div>
                    <ul class="text-sm text-red-600 space-y-1">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo $error; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php $flash = getFlashMessage(); ?>
            <?php if ($flash): ?>
                <div class="mb-6 p-4 bg-<?php echo $flash['type'] === 'success' ? 'green' : 'yellow'; ?>-50 border border-<?php echo $flash['type'] === 'success' ? 'green' : 'yellow'; ?>-200 rounded-lg">
                    <p class="text-<?php echo $flash['type'] === 'success' ? 'green' : 'yellow'; ?>-700"><?php echo $flash['text']; ?></p>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-5">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">البريد الإلكتروني أو رقم الهوية</label>
                    <div class="relative">
                        <input type="text" name="identity" value="<?php echo $_POST['identity'] ?? ''; ?>"
                               class="w-full px-4 py-3 pr-12 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition"
                               placeholder="أدخل بريدك الإلكتروني أو رقم هويتك">
                        <i data-feather="user" class="w-5 h-5 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">كلمة المرور</label>
                    <div class="relative" x-data="{ show: false }">
                        <input :type="show ? 'text' : 'password'" name="password"
                               class="w-full px-4 py-3 pr-12 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition"
                               placeholder="أدخل كلمة المرور">
                        <button type="button" @click="show = !show" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                            <i x-show="!show" data-feather="eye" class="w-5 h-5"></i>
                            <i x-show="show" data-feather="eye-off" class="w-5 h-5"></i>
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="remember" class="w-4 h-4 text-primary-600 rounded border-gray-300 focus:ring-primary-500">
                        <span class="text-sm text-gray-600">تذكرني</span>
                    </label>
                    <a href="forgot-password.php" class="text-sm text-primary-600 hover:text-primary-800">نسيت كلمة المرور؟</a>
                </div>

                <button type="submit" class="w-full py-3 bg-blue-500 text-white rounded-lg hover:bg-primary-900 transition font-medium flex items-center justify-center gap-2">
                    <i data-feather="log-in" class="w-5 h-5"></i>
                    تسجيل الدخول
                </button>
            </form>

            <div class="mt-6 text-center">
                <p class="text-gray-600">
                    ليس لديك حساب؟
                    <a href="register.php" class="text-primary-600 hover:text-primary-800 font-medium">إنشاء حساب جديد</a>
                </p>
            </div>
        </div>

        <!-- Back to Home -->
        <div class="text-center mt-6">
            <a href="../index.php" class="text-blue-500 hover:text-blue-200 transition flex items-center justify-center gap-2">
                <i data-feather="arrow-right" class="w-4 h-4"></i>
                العودة للصفحة الرئيسية
            </a>
        </div>
    </div>

    <script src="https://unpkg.com/feather-icons"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script>feather.replace();</script>
</body>
</html>
