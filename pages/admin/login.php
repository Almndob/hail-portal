<?php
/**
 * صفحة تسجيل دخول الأدمن - نسخة محسنة
 * بوابة أمانة حائل الرقمية
 */

define('HAIL_PORTAL', true);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isAdminLoggedIn()) {
    redirect('dashboard.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $errors[] = 'يرجى إدخال البريد الإلكتروني وكلمة المرور';
    } else {
        $db = db();
        $stmt = $db->prepare("SELECT * FROM admins WHERE email = ?");
        $stmt->execute([$email]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password'])) {
            if (!$admin['is_active']) {
                $errors[] = 'حسابك غير نشط';
            } else {
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_name'] = $admin['name'];
                $_SESSION['admin_role'] = $admin['role'];

                // Update last login
                $stmt = $db->prepare("UPDATE admins SET last_login = NOW() WHERE id = ?");
                $stmt->execute([$admin['id']]);

                redirect('dashboard.php');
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
    <title>تسجيل دخول الأدمن - <?php echo getSetting('site_name'); ?></title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Tailwind & Scripts -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: {
                            50: '#f0f9ff',
                            100: '#e0f2fe',
                            600: '#0284c7',
                            700: '#0369a1',
                            800: '#075985',
                            900: '#0c4a6e',
                        }
                    },
                    fontFamily: {
                        cairo: ['Cairo', 'sans-serif'],
                    },
                }
            }
        }
    </script>
    <script src="https://unpkg.com/feather-icons"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    
    <style>
        body { font-family: 'Cairo', sans-serif; }
        .glass-effect {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
        }
    </style>
</head>
<body class="bg-slate-900 min-h-screen flex items-center justify-center p-6 relative overflow-hidden">
    
    <!-- Decorative Background Elements -->
    <div class="absolute top-0 left-0 w-full h-full overflow-hidden -z-10">
        <div class="absolute top-[-10%] right-[-10%] w-96 h-96 bg-primary-900/20 rounded-full blur-3xl"></div>
        <div class="absolute bottom-[-10%] left-[-10%] w-96 h-96 bg-primary-800/10 rounded-full blur-3xl"></div>
    </div>

    <div class="w-full max-w-[440px] animate-fade-in">
        <!-- Logo Section -->
        <div class="text-center mb-10">
            <div class="inline-flex items-center justify-center p-4 bg-white/10 rounded-3xl mb-4 backdrop-blur-sm border border-white/10 shadow-2xl">
                <div class="w-16 h-16 bg-gradient-to-tr from-primary-600 to-primary-800 rounded-2xl flex items-center justify-center shadow-inner">
                    <i data-feather="shield" class="w-9 h-9 text-white"></i>
                </div>
            </div>
            <h1 class="text-3xl font-bold text-white tracking-tight">لوحة التحكم</h1>
            <p class="text-slate-400 mt-2 font-medium"><?php echo getSetting('site_name'); ?></p>
        </div>

        <!-- Login Card -->
        <div class="glass-effect rounded-[2.5rem] shadow-2xl border border-white/20 overflow-hidden">
            <div class="p-8 sm:p-10">
                <div class="mb-8">
                    <h2 class="text-2xl font-bold text-slate-800">تسجيل الدخول</h2>
                    <p class="text-slate-500 mt-1">مرحباً بك مجدداً، يرجى إدخال بياناتك</p>
                </div>

                <?php if (!empty($errors)): ?>
                    <div class="mb-6 p-4 bg-red-50 border-r-4 border-red-500 rounded-xl animate-pulse">
                        <div class="flex items-center gap-3 text-red-800">
                            <i data-feather="alert-circle" class="w-5 h-5 flex-shrink-0"></i>
                            <span class="text-sm font-semibold"><?php echo $errors[0]; ?></span>
                        </div>
                    </div>
                <?php endif; ?>

                <form method="POST" class="space-y-6">
                    <!-- Email Field -->
                    <div class="space-y-2">
                        <label class="block text-sm font-bold text-slate-700 mr-1">البريد الإلكتروني</label>
                        <div class="relative group">
                            <div class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none text-slate-400 group-focus-within:text-primary-600 transition-colors">
                                <i data-feather="mail" class="w-5 h-5"></i>
                            </div>
                            <input type="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                                   class="w-full pr-12 pl-4 py-4 bg-slate-50 border border-slate-200 rounded-2xl focus:ring-4 focus:ring-primary-500/10 focus:border-primary-500 focus:bg-white outline-none transition-all duration-200 placeholder:text-slate-400"
                                   placeholder="name@company.com" required>
                        </div>
                    </div>

                    <!-- Password Field -->
                    <div class="space-y-2" x-data="{ show: false }">
                        <div class="flex justify-between items-center px-1">
                            <label class="block text-sm font-bold text-slate-700">كلمة المرور</label>
                        </div>
                        <div class="relative group">
                            <div class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none text-slate-400 group-focus-within:text-primary-600 transition-colors">
                                <i data-feather="lock" class="w-5 h-5"></i>
                            </div>
                            <input :type="show ? 'text' : 'password'" name="password"
                                   class="w-full pr-12 pl-12 py-4 bg-slate-50 border border-slate-200 rounded-2xl focus:ring-4 focus:ring-primary-500/10 focus:border-primary-500 focus:bg-white outline-none transition-all duration-200 placeholder:text-slate-400"
                                   placeholder="••••••••" required>
                            <button type="button" @click="show = !show"
                                    class="absolute left-0 pl-4 inset-y-0 flex items-center text-slate-400 hover:text-primary-600 transition-colors">
                                <i x-show="!show" data-feather="eye" class="w-5 h-5"></i>
                                <i x-show="show" data-feather="eye-off" class="w-5 h-5"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" class="w-full py-4 bg-primary-800 text-white rounded-2xl hover:bg-primary-900 active:scale-[0.98] transition-all duration-200 font-bold text-lg shadow-lg shadow-primary-900/20 flex items-center justify-center gap-3">
                        <span>دخول آمن</span>
                        <i data-feather="arrow-left" class="w-5 h-5"></i>
                    </button>
                </form>
            </div>
            
            <!-- Footer of Card -->
            <div class="bg-slate-50/50 border-t border-slate-100 p-6 text-center">
                <p class="text-xs text-slate-400 font-medium uppercase tracking-widest">نظام الإدارة المحمي</p>
            </div>
        </div>

        <!-- Back to Website Link -->
        <div class="text-center mt-8">
            <a href="../../index.php" class="inline-flex items-center gap-2 text-slate-400 hover:text-white transition-colors duration-200 font-medium group">
                <i data-feather="chevron-right" class="w-4 h-4 group-hover:-translate-x-1 transition-transform"></i>
                العودة للموقع الرئيسي
            </a>
        </div>
    </div>

    <script>
        feather.replace();
    </script>
</body>
</html>
