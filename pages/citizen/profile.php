<?php
/**
 * صفحة الملف الشخصي - نسخة محسنة
 * بوابة أمانة حائل الرقمية
 */

define('HAIL_PORTAL', true);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

requireLogin();

$citizen = getCurrentCitizen();
$stats = getRequestStats($_SESSION['citizen_id']);

$errors = [];
$success = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'update_profile') {
        $full_name = sanitize($_POST['full_name'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $phone = sanitize($_POST['phone'] ?? '');

        if (empty($full_name)) {
            $errors[] = 'يرجى إدخال الاسم الكامل';
        }
        if (!isValidEmail($email)) {
            $errors[] = 'البريد الإلكتروني غير صالح';
        }
        if (!isValidPhone($phone)) {
            $errors[] = 'رقم الجوال غير صالح';
        }

        // Check email uniqueness
        $db = db();
        $stmt = $db->prepare("SELECT id FROM citizens WHERE email = ? AND id != ?");
        $stmt->execute([$email, $_SESSION['citizen_id']]);
        if ($stmt->fetch()) {
            $errors[] = 'البريد الإلكتروني مسجل بالفعل';
        }

        if (empty($errors)) {
            $stmt = $db->prepare("UPDATE citizens SET full_name = ?, email = ?, phone = ? WHERE id = ?");
            $stmt->execute([$full_name, $email, $phone, $_SESSION['citizen_id']]);

            $_SESSION['citizen_name'] = $full_name;
            $success[] = 'تم تحديث الملف الشخصي بنجاح';

            // Refresh citizen data
            $citizen = getCurrentCitizen();
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'change_password') {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (!password_verify($current_password, $citizen['password'])) {
            $errors[] = 'كلمة المرور الحالية غير صحيحة';
        }
        if (strlen($new_password) < 8) {
            $errors[] = 'كلمة المرور الجديدة يجب أن تكون 8 أحرف على الأقل';
        }
        if ($new_password !== $confirm_password) {
            $errors[] = 'كلمات المرور غير متطابقة';
        }

        if (empty($errors)) {
            $db = db();
            $stmt = $db->prepare("UPDATE citizens SET password = ? WHERE id = ?");
            $stmt->execute([password_hash($new_password, PASSWORD_BCRYPT), $_SESSION['citizen_id']]);
            $success[] = 'تم تغيير كلمة المرور بنجاح';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الملف الشخصي - <?php echo getSetting('site_name'); ?></title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Scripts -->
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
        .bg-pattern {
            background-color: #f8fafc;
            background-image: radial-gradient(#e2e8f0 0.5px, transparent 0.5px);
            background-size: 24px 24px;
        }
    </style>
</head>
<body class="bg-pattern min-h-screen flex flex-col text-slate-900 antialiased">

    <!-- Navbar -->
    <header class="bg-white/80 backdrop-blur-md sticky top-0 z-50 border-b border-slate-200">
        <div class="container mx-auto px-4 lg:px-8 py-4">
            <div class="flex items-center justify-between">
                <a href="../../index.php" class="flex items-center gap-4 group">
                    <div class="w-11 h-11 bg-primary-800 rounded-2xl flex items-center justify-center shadow-lg shadow-primary-900/20 group-hover:rotate-6 transition-transform">
                        <i data-feather="shield" class="w-6 h-6 text-white"></i>
                    </div>
                    <div>
                        <h1 class="text-lg font-black text-primary-900 leading-none"><?php echo getSetting('site_name'); ?></h1>
                        <p class="text-[10px] text-slate-400 uppercase tracking-widest mt-1">إدارة الحساب</p>
                    </div>
                </a>
                
                <div class="flex items-center gap-3">
                    <a href="my-requests.php" class="hidden sm:flex items-center gap-2 px-4 py-2 text-sm font-bold text-slate-600 hover:text-primary-800 hover:bg-primary-50 rounded-xl transition-all">
                        <i data-feather="list" class="w-4 h-4"></i>
                        طلباتي
                    </a>
                    <div class="w-px h-6 bg-slate-200 hidden sm:block mx-2"></div>
                    <a href="../../api/auth.php?action=logout" class="w-10 h-10 bg-slate-100 rounded-xl flex items-center justify-center text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-all">
                        <i data-feather="log-out" class="w-5 h-5"></i>
                    </a>
                </div>
            </div>
        </div>
    </header>

    <!-- Page Content -->
    <main class="flex-grow py-10">
        <div class="container mx-auto px-4 lg:px-8 max-w-5xl">
            
            <!-- Alerts Section -->
            <?php if (!empty($success)): ?>
                <div class="mb-8 p-5 bg-emerald-50 border-r-4 border-emerald-500 rounded-2xl shadow-sm flex items-center gap-4 animate-fade-in">
                    <div class="w-10 h-10 bg-emerald-100 rounded-xl flex items-center justify-center text-emerald-600">
                        <i data-feather="check-circle" class="w-6 h-6"></i>
                    </div>
                    <p class="font-bold text-emerald-800"><?php echo $success[0]; ?></p>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="mb-8 p-5 bg-rose-50 border-r-4 border-rose-500 rounded-2xl shadow-sm flex items-center gap-4 animate-fade-in">
                    <div class="w-10 h-10 bg-rose-100 rounded-xl flex items-center justify-center text-rose-600">
                        <i data-feather="alert-circle" class="w-6 h-6"></i>
                    </div>
                    <p class="font-bold text-rose-800"><?php echo $errors[0]; ?></p>
                </div>
            <?php endif; ?>

            <!-- Profile Overview Card -->
            <div class="bg-white rounded-[2.5rem] shadow-xl shadow-slate-200/50 border border-slate-100 overflow-hidden mb-10">
                <div class="bg-gradient-to-r from-primary-800 to-primary-950 p-8 md:p-12 relative">
                    <div class="absolute top-0 left-0 w-full h-full opacity-10 pointer-events-none">
                        <svg width="100%" height="100%" viewBox="0 0 100 100" preserveAspectRatio="none">
                            <path d="M0 100 C 20 0 50 0 100 100 Z" fill="white"></path>
                        </svg>
                    </div>
                    <div class="relative z-10 flex flex-col md:flex-row items-center gap-8 text-center md:text-right">
                        <div class="w-28 h-28 bg-white/10 backdrop-blur-md rounded-[2.5rem] border border-white/20 flex items-center justify-center shadow-2xl group">
                            <div class="w-20 h-20 bg-white rounded-[2rem] flex items-center justify-center text-primary-800 shadow-inner group-hover:scale-105 transition-transform">
                                <i data-feather="user" class="w-10 h-10"></i>
                            </div>
                        </div>
                        <div class="flex-1">
                            <h1 class="text-3xl font-black text-white mb-1"><?php echo $citizen['full_name']; ?></h1>
                            <div class="flex flex-wrap items-center justify-center md:justify-start gap-4 mt-2">
                                <span class="flex items-center gap-2 text-primary-100 text-sm font-medium bg-white/5 px-3 py-1 rounded-full">
                                    <i data-feather="mail" class="w-4 h-4"></i>
                                    <?php echo $citizen['email']; ?>
                                </span>
                                <span class="flex items-center gap-2 text-primary-100 text-sm font-medium bg-white/5 px-3 py-1 rounded-full">
                                    <i data-feather="phone" class="w-4 h-4"></i>
                                    <?php echo $citizen['phone']; ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-3 divide-y md:divide-y-0 md:divide-x md:divide-x-reverse divide-slate-100 bg-slate-50/50">
                    <div class="p-8 text-center hover:bg-white transition-colors">
                        <p class="text-4xl font-black text-primary-800 mb-1"><?php echo $stats['total']; ?></p>
                        <p class="text-xs font-black text-slate-400 uppercase tracking-widest">إجمالي الطلبات</p>
                    </div>
                    <div class="p-8 text-center hover:bg-white transition-colors">
                        <p class="text-4xl font-black text-blue-700 mb-1"><?php echo $stats['in_progress'] + $stats['under_review']; ?></p>
                        <p class="text-xs font-black text-slate-400 uppercase tracking-widest">طلبات نشطة</p>
                    </div>
                    <div class="p-8 text-center hover:bg-white transition-colors">
                        <p class="text-4xl font-black text-emerald-600 mb-1"><?php echo $stats['completed']; ?></p>
                        <p class="text-xs font-black text-slate-400 uppercase tracking-widest">معاملات مكتملة</p>
                    </div>
                </div>
            </div>

            <div class="grid lg:grid-cols-2 gap-10">
                <!-- Personal Info Form -->
                <div class="bg-white rounded-[2.5rem] shadow-sm border border-slate-100 p-8 md:p-10">
                    <div class="flex items-center gap-4 mb-8">
                        <div class="w-12 h-12 bg-primary-50 rounded-2xl flex items-center justify-center text-primary-700">
                            <i data-feather="edit-2" class="w-6 h-6"></i>
                        </div>
                        <div>
                            <h3 class="text-xl font-black text-slate-800">البيانات الأساسية</h3>
                            <p class="text-xs text-slate-400 font-bold uppercase tracking-widest mt-0.5">تحديث معلومات التواصل</p>
                        </div>
                    </div>

                    <form method="POST" class="space-y-6">
                        <input type="hidden" name="action" value="update_profile">
                        
                        <div class="space-y-2">
                            <label class="text-[11px] font-black text-slate-400 uppercase tracking-widest mr-2">الاسم الكامل</label>
                            <div class="relative group">
                                <div class="absolute inset-y-0 right-0 pr-5 flex items-center pointer-events-none text-slate-400 group-focus-within:text-primary-600 transition-colors">
                                    <i data-feather="user" class="w-4 h-4"></i>
                                </div>
                                <input type="text" name="full_name" value="<?php echo $citizen['full_name']; ?>"
                                       class="w-full pr-12 pl-4 py-4 bg-slate-50 border border-slate-200 rounded-2xl focus:ring-4 focus:ring-primary-500/10 focus:border-primary-500 focus:bg-white outline-none transition-all font-bold text-slate-700"
                                       required>
                            </div>
                        </div>

                        <div class="space-y-2">
                            <label class="text-[11px] font-black text-slate-400 uppercase tracking-widest mr-2">رقم الهوية الوطنية</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 right-0 pr-5 flex items-center pointer-events-none text-slate-300">
                                    <i data-feather="credit-card" class="w-4 h-4"></i>
                                </div>
                                <input type="text" value="<?php echo $citizen['national_id']; ?>"
                                       class="w-full pr-12 pl-4 py-4 bg-slate-100 border border-slate-200 rounded-2xl text-slate-400 font-bold cursor-not-allowed" disabled>
                                <div class="absolute inset-y-0 left-0 pl-4 flex items-center">
                                    <i data-feather="lock" class="w-3 h-3 text-slate-300"></i>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                            <div class="space-y-2">
                                <label class="text-[11px] font-black text-slate-400 uppercase tracking-widest mr-2">البريد الإلكتروني</label>
                                <input type="email" name="email" value="<?php echo $citizen['email']; ?>"
                                       class="w-full px-5 py-4 bg-slate-50 border border-slate-200 rounded-2xl focus:ring-4 focus:ring-primary-500/10 focus:border-primary-500 focus:bg-white outline-none transition-all font-bold text-slate-700"
                                       required>
                            </div>
                            <div class="space-y-2">
                                <label class="text-[11px] font-black text-slate-400 uppercase tracking-widest mr-2">رقم الجوال</label>
                                <input type="tel" name="phone" value="<?php echo $citizen['phone']; ?>"
                                       class="w-full px-5 py-4 bg-slate-50 border border-slate-200 rounded-2xl focus:ring-4 focus:ring-primary-500/10 focus:border-primary-500 focus:bg-white outline-none transition-all font-bold text-slate-700 text-left"
                                       dir="ltr" required>
                            </div>
                        </div>

                        <button type="submit" class="w-full py-4 bg-primary-800 text-white rounded-2xl hover:bg-primary-900 transition-all font-black shadow-lg shadow-primary-900/20 active:scale-[0.98]">
                            تحديث البيانات الشخصية
                        </button>
                    </form>
                </div>

                <!-- Security Form -->
                <div class="bg-white rounded-[2.5rem] shadow-sm border border-slate-100 p-8 md:p-10">
                    <div class="flex items-center gap-4 mb-8">
                        <div class="w-12 h-12 bg-amber-50 rounded-2xl flex items-center justify-center text-amber-700">
                            <i data-feather="shield" class="w-6 h-6"></i>
                        </div>
                        <div>
                            <h3 class="text-xl font-black text-slate-800">الأمان والخصوصية</h3>
                            <p class="text-xs text-slate-400 font-bold uppercase tracking-widest mt-0.5">تغيير كلمة المرور</p>
                        </div>
                    </div>

                    <form method="POST" class="space-y-6">
                        <input type="hidden" name="action" value="change_password">
                        
                        <div class="space-y-2">
                            <label class="text-[11px] font-black text-slate-400 uppercase tracking-widest mr-2">كلمة المرور الحالية</label>
                            <input type="password" name="current_password"
                                   class="w-full px-5 py-4 bg-slate-50 border border-slate-200 rounded-2xl focus:ring-4 focus:ring-primary-500/10 focus:border-primary-500 focus:bg-white outline-none transition-all font-bold text-slate-700"
                                   placeholder="أدخل كلمة المرور الحالية" required>
                        </div>

                        <div class="space-y-2">
                            <label class="text-[11px] font-black text-slate-400 uppercase tracking-widest mr-2">كلمة المرور الجديدة</label>
                            <input type="password" name="new_password"
                                   class="w-full px-5 py-4 bg-slate-50 border border-slate-200 rounded-2xl focus:ring-4 focus:ring-primary-500/10 focus:border-primary-500 focus:bg-white outline-none transition-all font-bold text-slate-700"
                                   placeholder="8 أحرف على الأقل" required>
                        </div>

                        <div class="space-y-2">
                            <label class="text-[11px] font-black text-slate-400 uppercase tracking-widest mr-2">تأكيد كلمة المرور</label>
                            <input type="password" name="confirm_password"
                                   class="w-full px-5 py-4 bg-slate-50 border border-slate-200 rounded-2xl focus:ring-4 focus:ring-primary-500/10 focus:border-primary-500 focus:bg-white outline-none transition-all font-bold text-slate-700"
                                   placeholder="أعد كتابة كلمة المرور الجديدة" required>
                        </div>

                        <button type="submit" class="w-full py-4 bg-slate-900 text-white rounded-2xl hover:bg-black transition-all font-black shadow-lg shadow-black/20 active:scale-[0.98]">
                            تحديث كلمة المرور
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-slate-900 text-slate-400 py-12 mt-10">
        <div class="container mx-auto px-4 text-center">
            <div class="flex flex-col items-center gap-4">
                <div class="w-10 h-10 bg-white/5 rounded-xl flex items-center justify-center mb-2">
                    <i data-feather="shield" class="w-5 h-5 text-white/50"></i>
                </div>
                <p class="text-sm font-bold">© <?php echo date('Y'); ?> <?php echo getSetting('site_name'); ?>. كافة الحقوق محفوظة.</p>
            </div>
        </div>
    </footer>

    <script>
        feather.replace();
    </script>
</body>
</html>