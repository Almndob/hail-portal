<?php
/**
 * صفحة اتصل بنا -
 * بوابة أمانة حائل الرقمية
 */

define('HAIL_PORTAL', true);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pageTitle = 'اتصل بنا';
$currentPage = 'contact';
$success = null;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $subject = sanitize($_POST['subject'] ?? '');
    $message = sanitize($_POST['message'] ?? '');

    if (empty($name)) $errors[] = 'يرجى إدخال الاسم';
    if (!isValidEmail($email)) $errors[] = 'البريد الإلكتروني غير صالح';
    if (empty($subject)) $errors[] = 'يرجى إدخال الموضوع';
    if (empty($message)) $errors[] = 'يرجى إدخال الرسالة';

    if (empty($errors)) {
        // In production, this would send an email or save to database
        $success = true;
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - <?php echo getSetting('site_name'); ?></title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    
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
                    fontFamily: { cairo: ['Cairo', 'sans-serif'] },
                }
            }
        }
    </script>
    <script src="https://unpkg.com/feather-icons"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    
    <style>
        body { font-family: 'Cairo', sans-serif; }
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #f1f5f9; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
        
        .bg-pattern {
            background-color: #f8fafc;
            background-image: radial-gradient(#e2e8f0 0.5px, transparent 0.5px);
            background-size: 24px 24px;
        }

        .input-focus {
            transition: all 0.3s ease;
        }
        .input-focus:focus {
            transform: translateX(-4px);
            box-shadow: 10px 0 0 -2px #075985;
        }
    </style>
</head>
<body class="bg-pattern min-h-screen flex flex-col text-slate-900 antialiased">

    <!-- Header -->
    <header class="bg-white/80 backdrop-blur-md sticky top-0 z-50 border-b border-slate-200">
        <nav class="container mx-auto px-4 lg:px-8 py-4">
            <div class="flex items-center justify-between">
                <a href="../index.php" class="flex items-center gap-4 group">
                    <div class="w-11 h-11 bg-primary-800 rounded-2xl flex items-center justify-center shadow-lg shadow-primary-900/20 group-hover:rotate-6 transition-transform">
                        <i data-feather="shield" class="w-6 h-6 text-white"></i>
                    </div>
                    <div>
                        <h1 class="text-lg font-black text-primary-900 leading-none"><?php echo getSetting('site_name', 'بوابة أمانة حائل'); ?></h1>
                        <p class="text-[10px] text-slate-400 uppercase tracking-widest mt-1">قنوات التواصل المباشر</p>
                    </div>
                </a>
                <div class="flex items-center gap-3">
                    <?php if (isLoggedIn()): ?>
                        <a href="citizen/my-requests.php" class="hidden sm:flex items-center gap-2 px-4 py-2 text-sm font-bold text-slate-600 hover:text-primary-800 rounded-xl transition-all">
                            طلباتي
                        </a>
                        <a href="../api/auth.php?action=logout" class="w-10 h-10 bg-slate-100 rounded-xl flex items-center justify-center text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-all">
                            <i data-feather="log-out" class="w-5 h-5"></i>
                        </a>
                    <?php else: ?>
                        <a href="login.php" class="px-6 py-2 text-sm font-black text-primary-800 hover:bg-primary-50 rounded-xl transition-all">دخول</a>
                    <?php endif; ?>
                </div>
            </div>
        </nav>
    </header>

    <!-- Hero Section -->
    <section class="bg-primary-900 relative py-20 overflow-hidden">
        <div class="absolute inset-0 opacity-10">
            <svg width="100%" height="100%" viewBox="0 0 100 100" preserveAspectRatio="none">
                <path d="M0 100 C 20 0 50 0 100 100 Z" fill="white"></path>
            </svg>
        </div>
        <div class="container mx-auto px-4 relative z-10">
            <div class="max-w-3xl mx-auto text-center">
                <div class="w-20 h-20 bg-white/10 backdrop-blur-md rounded-[2rem] flex items-center justify-center mx-auto mb-8 border border-white/10 shadow-xl">
                    <i data-feather="mail" class="w-10 h-10 text-white"></i>
                </div>
                <h1 class="text-3xl md:text-5xl font-black text-white mb-6 leading-tight">نسعد بتواصلكم</h1>
                <p class="text-primary-100/70 text-lg font-medium leading-relaxed">فريقنا جاهز للرد على استفساراتكم وملاحظاتكم لضمان تقديم أفضل خدمة رقمية.</p>
            </div>
        </div>
    </section>

    <!-- Main Content -->
    <main class="flex-grow py-16">
        <div class="container mx-auto px-4 lg:px-8 max-w-6xl">
            <div class="grid lg:grid-cols-12 gap-12">
                
                <!-- Contact Information -->
                <div class="lg:col-span-4 space-y-6">
                    <h2 class="text-xl font-black text-slate-900 mb-8 flex items-center gap-3">
                        <span class="w-8 h-1 bg-primary-800 rounded-full"></span>
                        معلومات التواصل
                    </h2>

                    <div class="bg-white rounded-[2rem] p-8 shadow-sm border border-slate-100 group hover:border-primary-200 transition-all duration-300">
                        <div class="flex items-start gap-5">
                            <div class="w-12 h-12 bg-primary-50 rounded-2xl flex items-center justify-center text-primary-700 shadow-sm group-hover:bg-primary-800 group-hover:text-white transition-all">
                                <i data-feather="map-pin" class="w-6 h-6"></i>
                            </div>
                            <div>
                                <h3 class="font-black text-slate-800 mb-2">العنوان الرئيسي</h3>
                                <p class="text-slate-500 text-sm font-medium leading-relaxed"><?php echo getSetting('address', 'منطقة حائل، المملكة العربية السعودية'); ?></p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-[2rem] p-8 shadow-sm border border-slate-100 group hover:border-primary-200 transition-all duration-300">
                        <div class="flex items-start gap-5">
                            <div class="w-12 h-12 bg-primary-50 rounded-2xl flex items-center justify-center text-primary-700 shadow-sm group-hover:bg-primary-800 group-hover:text-white transition-all">
                                <i data-feather="phone" class="w-6 h-6"></i>
                            </div>
                            <div>
                                <h3 class="font-black text-slate-800 mb-2">مركز الاتصال</h3>
                                <p class="text-slate-500 text-sm font-black dir-ltr"><?php echo getSetting('contact_phone', '016-XXX-XXXX'); ?></p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-[2rem] p-8 shadow-sm border border-slate-100 group hover:border-primary-200 transition-all duration-300">
                        <div class="flex items-start gap-5">
                            <div class="w-12 h-12 bg-primary-50 rounded-2xl flex items-center justify-center text-primary-700 shadow-sm group-hover:bg-primary-800 group-hover:text-white transition-all">
                                <i data-feather="mail" class="w-6 h-6"></i>
                            </div>
                            <div>
                                <h3 class="font-black text-slate-800 mb-2">البريد الإلكتروني</h3>
                                <p class="text-slate-500 text-sm font-bold"><?php echo getSetting('contact_email', 'info@hail.gov.sa'); ?></p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-[2rem] p-8 shadow-sm border border-slate-100 group hover:border-primary-200 transition-all duration-300">
                        <div class="flex items-start gap-5">
                            <div class="w-12 h-12 bg-primary-50 rounded-2xl flex items-center justify-center text-primary-700 shadow-sm group-hover:bg-primary-800 group-hover:text-white transition-all">
                                <i data-feather="clock" class="w-6 h-6"></i>
                            </div>
                            <div>
                                <h3 class="font-black text-slate-800 mb-2">ساعات العمل</h3>
                                <p class="text-slate-500 text-sm font-medium leading-relaxed"><?php echo getSetting('working_hours', 'الأحد - الخميس: 8:00 ص - 4:00 م'); ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Contact Form -->
                <div class="lg:col-span-8">
                    <div class="bg-white rounded-[3rem] shadow-xl shadow-slate-200/50 border border-slate-100 p-8 md:p-12 relative overflow-hidden">
                        <div class="absolute top-0 right-0 w-32 h-32 bg-primary-50 rounded-bl-[5rem] -mr-16 -mt-16 opacity-50"></div>
                        
                        <?php if ($success): ?>
                            <div class="text-center py-16 animate-fade-in">
                                <div class="w-24 h-24 bg-emerald-50 rounded-[2.5rem] flex items-center justify-center mx-auto mb-8 text-emerald-500 shadow-sm">
                                    <i data-feather="check-circle" class="w-12 h-12"></i>
                                </div>
                                <h3 class="text-2xl font-black text-slate-800 mb-4">تم استلام رسالتكم بنجاح</h3>
                                <p class="text-slate-500 font-medium mb-10 max-w-sm mx-auto">شكراً لتواصلكم معنا. سيقوم الفريق المختص بمراجعة رسالتكم والرد عليكم في أقرب وقت ممكن.</p>
                                <a href="../index.php" class="inline-flex items-center gap-3 px-10 py-4 bg-primary-800 text-white rounded-2xl font-black text-sm hover:bg-primary-950 transition-all shadow-xl shadow-primary-900/20">
                                    <i data-feather="arrow-right" class="w-4 h-4"></i>
                                    العودة للرئيسية
                                </a>
                            </div>
                        <?php else: ?>
                            <h2 class="text-2xl font-black text-slate-900 mb-10">أرسل لنا رسالة</h2>

                            <?php if (!empty($errors)): ?>
                                <div class="mb-10 p-5 bg-rose-50 border border-rose-100 rounded-3xl flex items-center gap-4 text-rose-700 animate-shake">
                                    <i data-feather="alert-circle" class="w-6 h-6"></i>
                                    <span class="font-bold text-sm"><?php echo $errors[0]; ?></span>
                                </div>
                            <?php endif; ?>

                            <form method="POST" class="space-y-8">
                                <div class="grid md:grid-cols-2 gap-8">
                                    <div class="space-y-3">
                                        <label class="block text-xs font-black text-slate-400 uppercase tracking-widest">الاسم الكامل</label>
                                        <div class="relative flex items-center">
                                            <i data-feather="user" class="w-5 h-5 text-slate-300 absolute right-5"></i>
                                            <input type="text" name="name" value="<?php echo $_POST['name'] ?? ''; ?>"
                                                   class="w-full pr-14 pl-6 py-4 bg-slate-50 border-0 rounded-2xl focus:ring-0 text-slate-800 font-bold placeholder:text-slate-300 input-focus"
                                                   placeholder="أدخل اسمك الثلاثي" required>
                                        </div>
                                    </div>
                                    <div class="space-y-3">
                                        <label class="block text-xs font-black text-slate-400 uppercase tracking-widest">البريد الإلكتروني</label>
                                        <div class="relative flex items-center">
                                            <i data-feather="mail" class="w-5 h-5 text-slate-300 absolute right-5"></i>
                                            <input type="email" name="email" value="<?php echo $_POST['email'] ?? ''; ?>"
                                                   class="w-full pr-14 pl-6 py-4 bg-slate-50 border-0 rounded-2xl focus:ring-0 text-slate-800 font-bold placeholder:text-slate-300 input-focus"
                                                   placeholder="example@domain.com" required>
                                        </div>
                                    </div>
                                </div>

                                <div class="grid md:grid-cols-2 gap-8">
                                    <div class="space-y-3">
                                        <label class="block text-xs font-black text-slate-400 uppercase tracking-widest">رقم الجوال (اختياري)</label>
                                        <div class="relative flex items-center">
                                            <i data-feather="phone" class="w-5 h-5 text-slate-300 absolute right-5"></i>
                                            <input type="tel" name="phone" value="<?php echo $_POST['phone'] ?? ''; ?>"
                                                   class="w-full pr-14 pl-6 py-4 bg-slate-50 border-0 rounded-2xl focus:ring-0 text-slate-800 font-bold placeholder:text-slate-300 input-focus dir-ltr"
                                                   placeholder="05XXXXXXXX">
                                        </div>
                                    </div>
                                    <div class="space-y-3">
                                        <label class="block text-xs font-black text-slate-400 uppercase tracking-widest">موضوع الرسالة</label>
                                        <div class="relative flex items-center">
                                            <i data-feather="edit-3" class="w-5 h-5 text-slate-300 absolute right-5"></i>
                                            <input type="text" name="subject" value="<?php echo $_POST['subject'] ?? ''; ?>"
                                                   class="w-full pr-14 pl-6 py-4 bg-slate-50 border-0 rounded-2xl focus:ring-0 text-slate-800 font-bold placeholder:text-slate-300 input-focus"
                                                   placeholder="كيف يمكننا مساعدتك؟" required>
                                        </div>
                                    </div>
                                </div>

                                <div class="space-y-3">
                                    <label class="block text-xs font-black text-slate-400 uppercase tracking-widest">تفاصيل الرسالة</label>
                                    <textarea name="message" rows="6"
                                              class="w-full px-6 py-5 bg-slate-50 border-0 rounded-3xl focus:ring-0 text-slate-800 font-bold placeholder:text-slate-300 input-focus resize-none"
                                              placeholder="اكتب رسالتك هنا بالتفصيل..." required><?php echo $_POST['message'] ?? ''; ?></textarea>
                                </div>

                                <button type="submit" class="w-full md:w-auto px-12 py-5 bg-primary-800 text-white rounded-[2rem] font-black text-sm hover:bg-primary-950 transition-all shadow-xl shadow-primary-900/20 active:scale-95 flex items-center justify-center gap-3 group">
                                    <i data-feather="send" class="w-5 h-5 group-hover:-translate-y-1 group-hover:translate-x-1 transition-transform"></i>
                                    إرسال الرسالة الآن
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-slate-950 text-slate-500 py-10 mt-auto border-t border-white/5">
        <div class="container mx-auto px-4 text-center">
            <p class="text-[10px] font-black uppercase tracking-[0.2em]">© <?php echo date('Y'); ?> <?php echo getSetting('site_name'); ?> • بوابة التواصل الرقمي</p>
        </div>
    </footer>

    <script>
        feather.replace();
    </script>
</body>
</html>
