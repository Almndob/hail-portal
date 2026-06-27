<?php
/**
 * صفحة إنشاء حساب جديد
 * بوابة أمانة حائل الرقمية
 */

define('HAIL_PORTAL', true);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isLoggedIn()) {
    redirect('../index.php');
}

$errors = [];
$old = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = $_POST;

    $full_name = sanitize($_POST['full_name'] ?? '');
    $national_id = sanitize($_POST['national_id'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirmation = $_POST['password_confirmation'] ?? '';

    // Validation
    if (empty($full_name)) {
        $errors['full_name'] = 'يرجى إدخال الاسم الكامل';
    } elseif (mb_strlen($full_name) < 3) {
        $errors['full_name'] = 'الاسم يجب أن يكون 3 أحرف على الأقل';
    }

    if (empty($national_id)) {
        $errors['national_id'] = 'يرجى إدخال رقم الهوية';
    } elseif (!isValidNationalId($national_id)) {
        $errors['national_id'] = 'رقم الهوية يجب أن يكون 10 أرقام';
    }

    if (empty($email)) {
        $errors['email'] = 'يرجى إدخال البريد الإلكتروني';
    } elseif (!isValidEmail($email)) {
        $errors['email'] = 'البريد الإلكتروني غير صالح';
    }

    if (empty($phone)) {
        $errors['phone'] = 'يرجى إدخال رقم الجوال';
    } elseif (!isValidPhone($phone)) {
        $errors['phone'] = 'رقم الجوال يجب أن يبدأ بـ 05 ويكون 10 أرقام';
    }

    if (empty($password)) {
        $errors['password'] = 'يرجى إدخال كلمة المرور';
    } elseif (strlen($password) < 8) {
        $errors['password'] = 'كلمة المرور يجب أن تكون 8 أحرف على الأقل';
    }

    if ($password !== $password_confirmation) {
        $errors['password_confirmation'] = 'كلمات المرور غير متطابقة';
    }

    if (empty($errors)) {
        $db = db();

        // Check duplicate
        $stmt = $db->prepare("SELECT id FROM citizens WHERE national_id = ? OR email = ?");
        $stmt->execute([$national_id, $email]);
        if ($stmt->fetch()) {
            $errors['general'] = 'رقم الهوية أو البريد الإلكتروني مسجل مسبقاً';
        } else {
            // Create account
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $db->prepare("
                INSERT INTO citizens (full_name, national_id, email, phone, password)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$full_name, $national_id, $email, $phone, $hashedPassword]);

            // Auto login
            $_SESSION['citizen_id'] = $db->lastInsertId();
            $_SESSION['citizen_name'] = $full_name;

            // Create notification
            createNotification(
                $_SESSION['citizen_id'],
                'مرحباً بك!',
                'تم إنشاء حسابك بنجاح في بوابة أمانة حائل الرقمية',
                null,
                'success',
                'pages/citizen/profile.php'
            );

            // redirectWithMessage('pages/citizen/my-requests.php', 'تم إنشاء حسابك بنجاح! مرحباً بك', 'success');
            redirectWithMessage(SITE_URL . '/pages/citizen/my-requests.php', 'تم إنشاء حسابك بنجاح! مرحباً بك', 'success');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إنشاء حساب - <?php echo getSetting('site_name', 'بوابة أمانة حائل'); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/feather-icons"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        * { font-family: 'Cairo', sans-serif; }
        body { background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%); min-height: 100vh; }
    </style>
</head>
<body class="flex items-center justify-center p-4 py-8">
    <div class="w-full max-w-lg">
        <!-- Logo -->
        <div class="text-center mb-8">
            <a href="../index.php" class="inline-flex items-center gap-3 text-white">
                <div class="w-14 h-14 bg-white rounded-xl flex items-center justify-center shadow-lg">
                    <i data-feather="shield" class="w-8 h-8 text-primary-800"></i>
                </div>
                <div class="text-right">
                    <h1 class="text-2xl font-bold"><?php echo getSetting('site_name', 'بوابة أمانة حائل'); ?></h1>
                    <p class="text-blue-200 text-sm">خدمات إلكترونية موحدة</p>
                </div>
            </a>
        </div>

        <!-- Register Form -->
        <div class="bg-white rounded-2xl shadow-2xl p-8">
            <div class="text-center mb-6">
                <h2 class="text-2xl font-bold text-gray-800">إنشاء حساب جديد</h2>
                <p class="text-gray-500 mt-1">انضم إلينا للاستفادة من خدماتنا</p>
            </div>

            <?php if (isset($errors['general'])): ?>
                <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-lg text-red-700">
                    <div class="flex items-center gap-2">
                        <i data-feather="alert-circle" class="w-5 h-5"></i>
                        <span><?php echo $errors['general']; ?></span>
                    </div>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-4" x-data="formValidator()">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">الاسم الكامل</label>
                    <div class="relative">
                        <input type="text" name="full_name" value="<?php echo $old['full_name'] ?? ''; ?>"
                               class="w-full px-4 py-3 pr-12 border <?php echo isset($errors['full_name']) ? 'border-red-500' : 'border-gray-300'; ?> rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition"
                               placeholder="أدخل اسمك الكامل" required>
                        <i data-feather="user" class="w-5 h-5 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                    </div>
                    <?php if (isset($errors['full_name'])): ?>
                        <p class="mt-1 text-sm text-red-600"><?php echo $errors['full_name']; ?></p>
                    <?php endif; ?>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">رقم الهوية</label>
                    <div class="relative">
                        <input type="text" name="national_id" value="<?php echo $old['national_id'] ?? ''; ?>"
                               maxlength="10" pattern="[0-9]{10}"
                               class="w-full px-4 py-3 pr-12 border <?php echo isset($errors['national_id']) ? 'border-red-500' : 'border-gray-300'; ?> rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition"
                               placeholder="أدخل رقم الهوية (10 أرقام)" required>
                        <i data-feather="credit-card" class="w-5 h-5 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                    </div>
                    <?php if (isset($errors['national_id'])): ?>
                        <p class="mt-1 text-sm text-red-600"><?php echo $errors['national_id']; ?></p>
                    <?php endif; ?>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">البريد الإلكتروني</label>
                        <div class="relative">
                            <input type="email" name="email" value="<?php echo $old['email'] ?? ''; ?>"
                                   class="w-full px-4 py-3 pr-12 border <?php echo isset($errors['email']) ? 'border-red-500' : 'border-gray-300'; ?> rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition"
                                   placeholder="example@email.com" required>
                            <i data-feather="mail" class="w-5 h-5 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                        </div>
                        <?php if (isset($errors['email'])): ?>
                            <p class="mt-1 text-sm text-red-600"><?php echo $errors['email']; ?></p>
                        <?php endif; ?>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">رقم الجوال</label>
                        <div class="relative">
                            <input type="tel" name="phone" value="<?php echo $old['phone'] ?? ''; ?>"
                                   maxlength="10" pattern="05[0-9]{8}"
                                   class="w-full px-4 py-3 pr-12 border <?php echo isset($errors['phone']) ? 'border-red-500' : 'border-gray-300'; ?> rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition"
                                   placeholder="05xxxxxxxx" dir="ltr" required>
                            <i data-feather="smartphone" class="w-5 h-5 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                        </div>
                        <?php if (isset($errors['phone'])): ?>
                            <p class="mt-1 text-sm text-red-600"><?php echo $errors['phone']; ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">كلمة المرور</label>
                    <div class="relative" x-data="{ show: false }">
                        <input :type="show ? 'text' : 'password'" name="password"
                               class="w-full px-4 py-3 pr-12 border <?php echo isset($errors['password']) ? 'border-red-500' : 'border-gray-300'; ?> rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition"
                               placeholder="8 أحرف على الأقل" required>
                        <button type="button" @click="show = !show" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                            <i x-show="!show" data-feather="eye" class="w-5 h-5"></i>
                            <i x-show="show" data-feather="eye-off" class="w-5 h-5"></i>
                        </button>
                    </div>
                    <?php if (isset($errors['password'])): ?>
                        <p class="mt-1 text-sm text-red-600"><?php echo $errors['password']; ?></p>
                    <?php endif; ?>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">تأكيد كلمة المرور</label>
                    <div class="relative" x-data="{ show: false }">
                        <input :type="show ? 'text' : 'password'" name="password_confirmation"
                               class="w-full px-4 py-3 pr-12 border <?php echo isset($errors['password_confirmation']) ? 'border-red-500' : 'border-gray-300'; ?> rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition"
                               placeholder="أعد إدخال كلمة المرور" required>
                        <button type="button" @click="show = !show" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                            <i x-show="!show" data-feather="eye" class="w-5 h-5"></i>
                            <i x-show="show" data-feather="eye-off" class="w-5 h-5"></i>
                        </button>
                    </div>
                    <?php if (isset($errors['password_confirmation'])): ?>
                        <p class="mt-1 text-sm text-red-600"><?php echo $errors['password_confirmation']; ?></p>
                    <?php endif; ?>
                </div>

                <div class="flex items-start gap-2">
                    <input type="checkbox" id="terms" name="terms" required
                           class="w-4 h-4 mt-1 text-primary-600 rounded border-gray-300 focus:ring-primary-500">
                    <label for="terms" class="text-sm text-gray-700">
                        أوافق على
                        <a href="#" class="text-primary-600 hover:text-primary-800">الشروط والأحكام</a>
                        و
                        <a href="#" class="text-primary-600 hover:text-primary-800">سياسة الخصوصية</a>
                    </label>
                </div>

                <button type="submit" class="w-full py-3 bg-primary-800 text-white rounded-lg hover:bg-primary-900 transition font-medium flex items-center justify-center gap-2">
                    <i data-feather="user-plus" class="w-5 h-5"></i>
                    إنشاء الحساب
                </button>
            </form>

            <div class="mt-6 text-center">
                <p class="text-gray-700">
                    لديك حساب بالفعل؟
                    <a href="login.php" class="text-primary-600 hover:text-primary-800 font-medium">تسجيل الدخول</a>
                </p>
            </div>
        </div>

        <!-- Back to Home -->
        <div class="text-center mt-6">
            <a href="../index.php" class="text-white hover:text-blue-200 transition flex items-center justify-center gap-2">
                <i data-feather="arrow-right" class="w-4 h-4"></i>
                العودة للصفحة الرئيسية
            </a>
        </div>
    </div>

    <script src="https://unpkg.com/feather-icons"></script>
    <script>
        feather.replace();
    </script>
</body>
</html>
