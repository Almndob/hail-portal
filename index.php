<?php
/**
 * الصفحة الرئيسية -
 * بوابة أمانة حائل الرقمية
 */

define('HAIL_PORTAL', true);
require_once 'config/database.php';
require_once 'includes/functions.php';

// Initialize session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pageTitle = 'الرئيسية';
$currentPage = 'home';

// Get statistics
$db = db();
$stats = [
    'services' => $db->query("SELECT COUNT(*) FROM services WHERE is_active = 1")->fetchColumn(),
    'requests' => $db->query("SELECT COUNT(*) FROM requests")->fetchColumn(),
    'citizens' => $db->query("SELECT COUNT(*) FROM citizens")->fetchColumn(),
    'completed' => $db->query("SELECT COUNT(*) FROM requests WHERE status = 'completed'")->fetchColumn()
];

$categories = getAllCategories();
$featuredServices = getFeaturedServices(6);
$faqs = getFAQs();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="بوابة أمانة حائل الرقمية - خدمات إلكترونية موحدة لخدمة المواطنين">
    <title>بوابة أمانة حائل الرقمية - <?php echo getSetting('site_name', 'خدمات إلكترونية موحدة'); ?></title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: {
                            50: '#f0f9ff',
                            100: '#e0f2fe',
                            200: '#bae6fd',
                            600: '#0284c7',
                            700: '#0369a1',
                            800: '#075985',
                            900: '#0c4a6e',
                            950: '#082f49',
                        }
                    },
                    fontFamily: { cairo: ['Cairo', 'sans-serif'] },
                    borderRadius: {
                        '4xl': '2rem',
                        '5xl': '3rem',
                    }
                }
            }
        }
    </script>

    <!-- Feather Icons -->
    <script src="https://unpkg.com/feather-icons"></script>

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        body { font-family: 'Cairo', sans-serif; }
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #f1f5f9; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }

        .hero-pattern {
            background-image: radial-gradient(rgba(255, 255, 255, 0.1) 1px, transparent 1px);
            background-size: 30px 30px;
        }
        
        .glass-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .hover-lift {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .hover-lift:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px -15px rgba(0, 0, 0, 0.1);
        }

        @keyframes float {
            0%, 100% { transform: translateY(0) rotate(0); }
            50% { transform: translateY(-20px) rotate(2deg); }
        }
        .animate-float { animation: float 6s ease-in-out infinite; }
    </style>
</head>
<body class="bg-[#F8FAFC] text-slate-800 antialiased overflow-x-hidden">

    <!-- Top Navigation -->
    <header class="bg-white/80 backdrop-blur-md sticky top-0 z-50 border-b border-slate-100">
        <div class="bg-primary-950 text-white/80 py-2.5 text-[11px] font-black uppercase tracking-[0.2em]">
            <div class="container mx-auto px-6 flex justify-between items-center">
                <div class="flex items-center gap-6">
                    <span class="flex items-center gap-2">
                        <i data-feather="phone" class="w-3.5 h-3.5 text-primary-400"></i>
                        <?php echo getSetting('contact_phone', '016-XXX-XXXX'); ?>
                    </span>
                    <span class="hidden sm:flex items-center gap-2">
                        <i data-feather="clock" class="w-3.5 h-3.5 text-primary-400"></i>
                        <?php echo getSetting('working_hours', '8:00 ص - 4:00 م'); ?>
                    </span>
                </div>
                <div class="flex items-center gap-6">
                    <?php if (isLoggedIn()): ?>
                        <div class="flex items-center gap-4">
                            <a href="pages/citizen/notifications.php" class="relative group">
                                <i data-feather="bell" class="w-4 h-4 group-hover:text-white transition-colors"></i>
                                <?php $unread = getUnreadNotificationsCount($_SESSION['citizen_id']); ?>
                                <?php if ($unread > 0): ?>
                                    <span class="absolute -top-1.5 -right-1.5 bg-rose-500 text-white text-[9px] w-4 h-4 rounded-full flex items-center justify-center border-2 border-primary-950"><?php echo $unread; ?></span>
                                <?php endif; ?>
                            </a>
                            <span class="text-white font-bold"><?php echo getCurrentCitizen()['full_name']; ?></span>
                        </div>
                    <?php else: ?>
                        <a href="pages/login.php" class="hover:text-white transition-colors">دخول الموظفين</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <nav class="container mx-auto px-6 py-4">
            <div class="flex items-center justify-between">
                <a href="index.php" class="flex items-center gap-4 group">
                    <div class="w-12 h-12 bg-primary-800 rounded-2xl flex items-center justify-center shadow-lg shadow-primary-900/20 group-hover:rotate-6 transition-transform">
                        <i data-feather="shield" class="w-6 h-6 text-white"></i>
                    </div>
                    <div>
                        <h1 class="text-xl font-black text-primary-900 leading-none"><?php echo getSetting('site_name', 'بوابة أمانة حائل'); ?></h1>
                        <p class="text-[10px] text-slate-400 uppercase tracking-widest mt-1">المنصة الرقمية الموحدة</p>
                    </div>
                </a>

                <div class="hidden lg:flex items-center gap-10">
                    <a href="index.php" class="text-primary-800 font-black text-sm uppercase tracking-widest">الرئيسية</a>
                    <a href="pages/citizen/services.php" class="text-slate-500 hover:text-primary-800 font-bold text-sm transition-colors">الخدمات</a>
                    <a href="pages/citizen/track-request.php" class="text-slate-500 hover:text-primary-800 font-bold text-sm transition-colors">تتبع الطلب</a>
                    <a href="pages/faq.php" class="text-slate-500 hover:text-primary-800 font-bold text-sm transition-colors">الأسئلة الشائعة</a>
                </div>

                <div class="flex items-center gap-4">
                    <?php if (isLoggedIn()): ?>
                        <a href="pages/citizen/my-requests.php" class="px-8 py-3 bg-primary-800 text-white rounded-2xl hover:bg-primary-900 transition-all font-black text-sm shadow-xl shadow-primary-900/20 active:scale-95">
                            لوحة التحكم
                        </a>
                    <?php else: ?>
                        <div class="hidden sm:flex items-center gap-2">
                            <a href="pages/login.php" class="px-6 py-3 text-primary-800 font-black text-sm hover:bg-primary-50 rounded-2xl transition-all">دخول</a>
                            <a href="pages/register.php" class="px-8 py-3 bg-primary-800 text-white rounded-2xl hover:bg-primary-900 transition-all font-black text-sm shadow-xl shadow-primary-900/20 active:scale-95">حساب جديد</a>
                        </div>
                    <?php endif; ?>
                    <button class="lg:hidden w-11 h-11 bg-slate-100 rounded-xl flex items-center justify-center text-slate-600">
                        <i data-feather="menu" class="w-6 h-6"></i>
                    </button>
                </div>
            </div>
        </nav>
    </header>

    <main>
        <!-- Hero Section -->
        <section class="relative bg-primary-900 pt-20 pb-32 overflow-hidden">
            <!-- Background Elements -->
            <div class="absolute inset-0 hero-pattern opacity-20"></div>
            <div class="absolute -top-24 -right-24 w-96 h-96 bg-primary-600 rounded-full blur-[120px] opacity-20"></div>
            <div class="absolute -bottom-24 -left-24 w-96 h-96 bg-sky-400 rounded-full blur-[120px] opacity-20"></div>

            <div class="container mx-auto px-6 relative z-10">
                <div class="grid lg:grid-cols-2 gap-20 items-center">
                    <div class="animate-fade-in">
                        <div class="inline-flex items-center gap-2 px-4 py-2 bg-white/10 backdrop-blur-md rounded-full text-primary-100 text-[11px] font-black uppercase tracking-[0.2em] mb-8 border border-white/10">
                            <span class="w-2 h-2 bg-emerald-400 rounded-full animate-pulse"></span>
                            رؤية المملكة 2030
                        </div>
                        <h1 class="text-4xl md:text-6xl font-black text-white leading-[1.2] mb-8">
                            مرحباً بك في <br>
                            <span class="text-transparent bg-clip-text bg-gradient-to-r from-sky-300 to-primary-200">بوابة أمانة حائل</span>
                        </h1>
                        <p class="text-lg md:text-xl text-primary-100/70 mb-12 leading-relaxed max-w-xl font-medium">
                            نحو تحول رقمي ذكي يضع خدمات الأمانة بين يديك. قدم طلباتك، تتبع معاملتك، وأنجز أعمالك في دقائق.
                        </p>

                        <!-- Modern Search -->
                        <form action="pages/citizen/services.php" method="GET" class="relative max-w-2xl group">
                            <div class="absolute inset-0 bg-primary-400/20 blur-2xl rounded-3xl group-focus-within:bg-primary-400/40 transition-all"></div>
                            <div class="relative flex flex-col sm:flex-row gap-3 p-2.5 bg-white rounded-[2rem] shadow-2xl">
                                <div class="flex-1 relative flex items-center">
                                    <i data-feather="search" class="w-5 h-5 text-slate-400 absolute right-5"></i>
                                    <input type="text" name="search" placeholder="ما هي الخدمة التي تبحث عنها؟"
                                           class="w-full pr-14 pl-6 py-4 rounded-2xl border-0 focus:ring-0 text-slate-800 font-bold placeholder:text-slate-400">
                                </div>
                                <button type="submit" class="px-10 py-4 bg-primary-800 text-white rounded-[1.5rem] hover:bg-primary-950 transition-all font-black shadow-lg shadow-primary-900/20">
                                    بحث سريع
                                </button>
                            </div>
                        </form>

                        <!-- Stats Grid -->
                        <div class="grid grid-cols-3 gap-8 mt-16 max-w-lg">
                            <div>
                                <p class="text-3xl font-black text-white mb-1"><?php echo number_format($stats['services']); ?>+</p>
                                <p class="text-[10px] font-black text-primary-200 uppercase tracking-widest">خدمة رقمية</p>
                            </div>
                            <div>
                                <p class="text-3xl font-black text-white mb-1"><?php echo number_format($stats['requests'] / 1000, 1); ?>K</p>
                                <p class="text-[10px] font-black text-primary-200 uppercase tracking-widest">طلب مكتمل</p>
                            </div>
                            <div>
                                <p class="text-3xl font-black text-white mb-1">24/7</p>
                                <p class="text-[10px] font-black text-primary-200 uppercase tracking-widest">دعم فني</p>
                            </div>
                        </div>
                    </div>

                    <div class="hidden lg:block relative">
                        <div class="absolute inset-0 bg-gradient-to-tr from-primary-800/40 to-transparent rounded-[4rem] blur-3xl"></div>
                        <div class="relative glass-card rounded-[4rem] p-10 border border-white/10 shadow-2xl animate-float">
                            <div class="flex items-center gap-6 mb-10">
                                <div class="w-16 h-16 bg-primary-800 rounded-3xl flex items-center justify-center shadow-xl shadow-primary-900/20">
                                    <i data-feather="zap" class="w-8 h-8 text-white"></i>
                                </div>
                                <div>
                                    <h3 class="text-xl font-black text-slate-900">الوصول السريع</h3>
                                    <p class="text-sm text-slate-500 font-medium">أنجز مهامك بضغطة زر</p>
                                </div>
                            </div>
                            
                            <div class="space-y-4">
                                <a href="pages/citizen/track-request.php" class="flex items-center justify-between p-5 bg-slate-50 rounded-[2rem] hover:bg-primary-50 hover:scale-[1.02] transition-all group">
                                    <div class="flex items-center gap-4">
                                        <div class="w-10 h-10 bg-white rounded-2xl flex items-center justify-center text-primary-600 shadow-sm">
                                            <i data-feather="compass" class="w-5 h-5"></i>
                                        </div>
                                        <span class="font-black text-slate-700">تتبع حالة طلبك</span>
                                    </div>
                                    <i data-feather="arrow-left" class="w-4 h-4 text-slate-300 group-hover:text-primary-600 transition-colors"></i>
                                </a>
                                <a href="pages/citizen/services.php" class="flex items-center justify-between p-5 bg-slate-50 rounded-[2rem] hover:bg-primary-50 hover:scale-[1.02] transition-all group">
                                    <div class="flex items-center gap-4">
                                        <div class="w-10 h-10 bg-white rounded-2xl flex items-center justify-center text-primary-600 shadow-sm">
                                            <i data-feather="grid" class="w-5 h-5"></i>
                                        </div>
                                        <span class="font-black text-slate-700">دليل الخدمات</span>
                                    </div>
                                    <i data-feather="arrow-left" class="w-4 h-4 text-slate-300 group-hover:text-primary-600 transition-colors"></i>
                                </a>
                                <a href="<?php echo isLoggedIn() ? 'pages/citizen/new-request.php' : 'pages/login.php?redirect=pages/citizen/new-request.php'; ?>"
                                   class="flex items-center justify-between p-6 bg-primary-800 rounded-[2.5rem] hover:bg-primary-950 hover:scale-[1.02] transition-all group shadow-xl shadow-primary-900/20">
                                    <div class="flex items-center gap-4 text-white">
                                        <div class="w-10 h-10 bg-white/10 rounded-2xl flex items-center justify-center">
                                            <i data-feather="plus-circle" class="w-6 h-6"></i>
                                        </div>
                                        <span class="font-black">بدء معاملة جديدة</span>
                                    </div>
                                    <i data-feather="arrow-left" class="w-5 h-5 text-white/50 group-hover:text-white transition-colors"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Curve -->
            <div class="absolute bottom-0 left-0 w-full overflow-hidden leading-none">
                <svg class="relative block w-full h-[100px]" data-name="Layer 1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 120" preserveAspectRatio="none">
                    <path d="M321.39,56.44c58-10.79,114.16-30.13,172-41.86,82.39-16.72,168.19-17.73,250.45-.39C823.78,31,906.67,72,985.66,92.83c70.05,18.48,146.53,26.09,214.34,3V0H0V27.35A600.21,600.21,0,0,0,321.39,56.44Z" fill="#F8FAFC"></path>
                </svg>
            </div>
        </section>

        <!-- Categories Section -->
        <section class="py-24">
            <div class="container mx-auto px-6">
                <div class="text-center mb-20">
                    <h2 class="text-3xl md:text-4xl font-black text-slate-900 mb-4 tracking-tight">استكشف خدماتنا حسب التصنيف</h2>
                    <p class="text-slate-500 max-w-2xl mx-auto font-medium">تم تنظيم الخدمات في فئات ذكية لتسهيل عملية البحث والوصول</p>
                </div>
                
                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-8">
                    <?php foreach ($categories as $index => $category): ?>
                        <a href="pages/citizen/services.php?category=<?php echo $category['slug']; ?>"
                           class="group relative flex flex-col items-center p-8 bg-white rounded-[2.5rem] border border-slate-100 hover-lift text-center overflow-hidden">
                            <div class="absolute top-0 left-0 w-full h-1 bg-transparent group-hover:bg-primary-600 transition-all" style="background-color: <?php echo $category['color']; ?>;"></div>
                            <div class="w-20 h-20 mb-6 rounded-3xl flex items-center justify-center transition-all group-hover:scale-110 shadow-sm"
                                 style="background-color: <?php echo $category['color']; ?>10;">
                                <i data-feather="<?php echo $category['icon']; ?>" class="w-10 h-10" style="color: <?php echo $category['color']; ?>;"></i>
                            </div>
                            <h3 class="font-black text-slate-800 text-sm leading-relaxed"><?php echo $category['name']; ?></h3>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- Featured Services -->
        <section class="py-24 bg-slate-100/50 relative">
            <div class="container mx-auto px-6">
                <div class="flex flex-col md:flex-row items-center justify-between mb-16 gap-6">
                    <div class="text-center md:text-right">
                        <h2 class="text-3xl md:text-4xl font-black text-slate-900 mb-2">الخدمات الأكثر طلباً</h2>
                        <p class="text-slate-500 font-medium">نخبة من خدماتنا الرقمية المتميزة</p>
                    </div>
                    <a href="pages/citizen/services.php" class="flex items-center gap-3 px-8 py-4 bg-white border border-slate-200 text-primary-800 rounded-[1.5rem] hover:bg-primary-800 hover:text-white transition-all font-black text-sm shadow-sm group">
                        عرض كافة الخدمات
                        <i data-feather="arrow-left" class="w-4 h-4 group-hover:-translate-x-1 transition-transform"></i>
                    </a>
                </div>

                <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-10">
                    <?php foreach ($featuredServices as $service): ?>
                        <div class="group bg-white rounded-[3rem] shadow-sm border border-slate-100 overflow-hidden hover-lift">
                            <div class="relative h-52 overflow-hidden">
                                <?php if ($service['image']): ?>
                                    <img src="<?php echo $service['image']; ?>" alt="<?php echo $service['title']; ?>"
                                         class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700">
                                <?php else: ?>
                                    <div class="w-full h-full bg-gradient-to-br from-primary-50 to-primary-100 flex items-center justify-center">
                                        <i data-feather="layers" class="w-16 h-16 text-primary-200"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="absolute top-6 right-6 flex gap-2">
                                    <span class="px-4 py-1.5 bg-white/90 backdrop-blur-md text-primary-800 rounded-full text-[10px] font-black uppercase tracking-widest shadow-sm">
                                        <?php echo $service['category_name']; ?>
                                    </span>
                                </div>
                            </div>
                            <div class="p-8">
                                <h3 class="text-xl font-black text-slate-800 mb-4 leading-relaxed"><?php echo $service['title']; ?></h3>
                                <p class="text-slate-500 text-sm leading-relaxed mb-8 line-clamp-2 font-medium"><?php echo $service['description']; ?></p>
                                
                                <div class="flex items-center justify-between pt-6 border-t border-slate-50">
                                    <div class="flex items-center gap-4">
                                        <div class="flex items-center gap-2 text-slate-400 text-xs font-bold">
                                            <i data-feather="clock" class="w-3.5 h-3.5"></i>
                                            <?php echo $service['duration']; ?>
                                        </div>
                                        <div class="w-1 h-1 bg-slate-200 rounded-full"></div>
                                        <div class="text-emerald-600 text-xs font-black">
                                            <?php echo $service['fees'] > 0 ? number_format($service['fees'], 2) . ' ر.س' : 'خدمة مجانية'; ?>
                                        </div>
                                    </div>
                                    <a href="pages/citizen/service-details.php?slug=<?php echo $service['slug']; ?>"
                                       class="w-10 h-10 bg-slate-100 rounded-2xl flex items-center justify-center text-slate-400 hover:bg-primary-800 hover:text-white transition-all group/btn shadow-sm">
                                        <i data-feather="arrow-left" class="w-5 h-5 group-hover/btn:-translate-x-1 transition-transform"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- Process Section -->
        <section class="py-24 overflow-hidden">
            <div class="container mx-auto px-6">
                <div class="text-center mb-20">
                    <h2 class="text-3xl md:text-4xl font-black text-slate-900 mb-4">رحلة الخدمة الرقمية</h2>
                    <p class="text-slate-500 font-medium">خطوات بسيطة تفصلك عن إنجاز معاملتك</p>
                </div>
                
                <div class="grid md:grid-cols-4 gap-12 relative">
                    <!-- Connector Line (Desktop) -->
                    <div class="hidden md:block absolute top-16 left-0 w-full h-0.5 bg-slate-100 -z-10"></div>
                    
                    <div class="text-center group">
                        <div class="w-32 h-32 mx-auto mb-8 bg-white rounded-[2.5rem] shadow-xl shadow-slate-200/50 flex items-center justify-center relative border border-slate-50 group-hover:scale-110 transition-transform">
                            <i data-feather="user-plus" class="w-12 h-12 text-primary-700"></i>
                            <span class="absolute -top-3 -right-3 w-10 h-10 bg-primary-800 text-white rounded-2xl flex items-center justify-center font-black text-sm shadow-lg border-4 border-white">01</span>
                        </div>
                        <h3 class="font-black text-slate-800 text-lg mb-2">تسجيل الحساب</h3>
                        <p class="text-slate-400 text-sm font-medium">أنشئ هويتك الرقمية في البوابة</p>
                    </div>
                    <div class="text-center group">
                        <div class="w-32 h-32 mx-auto mb-8 bg-white rounded-[2.5rem] shadow-xl shadow-slate-200/50 flex items-center justify-center relative border border-slate-50 group-hover:scale-110 transition-transform">
                            <i data-feather="search" class="w-12 h-12 text-sky-600"></i>
                            <span class="absolute -top-3 -right-3 w-10 h-10 bg-sky-600 text-white rounded-2xl flex items-center justify-center font-black text-sm shadow-lg border-4 border-white">02</span>
                        </div>
                        <h3 class="font-black text-slate-800 text-lg mb-2">اختيار الخدمة</h3>
                        <p class="text-slate-400 text-sm font-medium">ابحث عن الخدمة التي تحتاجها</p>
                    </div>
                    <div class="text-center group">
                        <div class="w-32 h-32 mx-auto mb-8 bg-white rounded-[2.5rem] shadow-xl shadow-slate-200/50 flex items-center justify-center relative border border-slate-50 group-hover:scale-110 transition-transform">
                            <i data-feather="edit-3" class="w-12 h-12 text-amber-600"></i>
                            <span class="absolute -top-3 -right-3 w-10 h-10 bg-amber-600 text-white rounded-2xl flex items-center justify-center font-black text-sm shadow-lg border-4 border-white">03</span>
                        </div>
                        <h3 class="font-black text-slate-800 text-lg mb-2">تقديم الطلب</h3>
                        <p class="text-slate-400 text-sm font-medium">املأ البيانات وارفع المرفقات</p>
                    </div>
                    <div class="text-center group">
                        <div class="w-32 h-32 mx-auto mb-8 bg-white rounded-[2.5rem] shadow-xl shadow-slate-200/50 flex items-center justify-center relative border border-slate-50 group-hover:scale-110 transition-transform">
                            <i data-feather="check-circle" class="w-12 h-12 text-emerald-600"></i>
                            <span class="absolute -top-3 -right-3 w-10 h-10 bg-emerald-600 text-white rounded-2xl flex items-center justify-center font-black text-sm shadow-lg border-4 border-white">04</span>
                        </div>
                        <h3 class="font-black text-slate-800 text-lg mb-2">الإنجاز والمتابعة</h3>
                        <p class="text-slate-400 text-sm font-medium">تتبع معاملتك حتى الانتهاء</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- FAQ Section -->
        <section class="py-24 bg-slate-900 relative overflow-hidden">
            <div class="absolute top-0 right-0 w-96 h-96 bg-primary-600/10 rounded-full blur-[100px]"></div>
            <div class="container mx-auto px-6 relative z-10">
                <div class="grid lg:grid-cols-2 gap-20 items-start">
                    <div>
                        <div class="inline-flex items-center gap-2 px-4 py-2 bg-white/5 rounded-full text-primary-400 text-[10px] font-black uppercase tracking-[0.2em] mb-6">
                            مركز المساعدة
                        </div>
                        <h2 class="text-4xl font-black text-white mb-6">لديك استفسار؟ <br> نحن هنا للإجابة</h2>
                        <p class="text-slate-400 text-lg mb-10 font-medium">جمعنا لك أكثر الأسئلة شيوعاً لتوفير وقتك وجهدك.</p>
                        <a href="pages/faq.php" class="inline-flex items-center gap-4 text-white font-black hover:text-primary-400 transition-colors group">
                            تصفح كافة الأسئلة الشائعة
                            <i data-feather="arrow-left" class="w-5 h-5 group-hover:-translate-x-2 transition-transform"></i>
                        </a>
                    </div>
                    
                    <div x-data="{ open: null }" class="space-y-4">
                        <?php foreach (array_slice($faqs, 0, 4) as $index => $faq): ?>
                            <div class="bg-white/5 border border-white/10 rounded-[2rem] overflow-hidden transition-all duration-300"
                                 :class="{ 'bg-white/10 border-white/20 ring-1 ring-white/20': open === <?php echo $index; ?> }">
                                <button @click="open === <?php echo $index; ?> ? open = null : open = <?php echo $index; ?>"
                                        class="w-full px-8 py-6 flex items-center justify-between text-right group">
                                    <span class="font-black text-white group-hover:text-primary-400 transition-colors"><?php echo $faq['question']; ?></span>
                                    <div class="w-8 h-8 bg-white/5 rounded-xl flex items-center justify-center text-white/50 group-hover:text-white transition-all"
                                         :class="{ 'rotate-180 bg-primary-800 text-white': open === <?php echo $index; ?> }">
                                        <i data-feather="chevron-down" class="w-4 h-4"></i>
                                    </div>
                                </button>
                                <div x-show="open === <?php echo $index; ?>" x-collapse>
                                    <div class="px-8 pb-8 text-slate-400 text-sm leading-relaxed font-medium">
                                        <?php echo $faq['answer']; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </section>

        <!-- CTA -->
        <section class="py-24">
            <div class="container mx-auto px-6">
                <div class="relative bg-primary-800 rounded-[4rem] p-12 md:p-20 overflow-hidden shadow-2xl shadow-primary-900/30">
                    <div class="absolute inset-0 hero-pattern opacity-10"></div>
                    <div class="relative z-10 text-center max-w-3xl mx-auto">
                        <h2 class="text-3xl md:text-5xl font-black text-white mb-8 leading-tight">ابدأ رحلتك الرقمية معنا اليوم</h2>
                        <p class="text-primary-100/70 text-lg mb-12 font-medium">انضم إلى آلاف المستفيدين من خدمات أمانة حائل الإلكترونية وأنجز معاملاتك بكل يسر وسهولة.</p>
                        <div class="flex flex-col sm:flex-row items-center justify-center gap-6">
                            <?php if (isLoggedIn()): ?>
                                <a href="pages/citizen/new-request.php" class="w-full sm:w-auto px-12 py-5 bg-white text-primary-900 rounded-[2rem] hover:bg-slate-100 transition-all font-black shadow-xl shadow-black/10 active:scale-95">
                                    تقديم طلب جديد
                                </a>
                            <?php else: ?>
                                <a href="pages/register.php" class="w-full sm:w-auto px-12 py-5 bg-white text-primary-900 rounded-[2rem] hover:bg-slate-100 transition-all font-black shadow-xl shadow-black/10 active:scale-95">
                                    إنشاء حساب مجاني
                                </a>
                                <a href="pages/login.php" class="w-full sm:w-auto px-12 py-5 bg-primary-700 text-white rounded-[2rem] hover:bg-primary-950 transition-all font-black border border-white/10">
                                    تسجيل الدخول
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer class="bg-slate-950 text-slate-400 py-20 border-t border-white/5">
        <div class="container mx-auto px-6">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-16 mb-20">
                <div class="space-y-8">
                    <a href="index.php" class="flex items-center gap-4">
                        <div class="w-10 h-10 bg-white/5 rounded-xl flex items-center justify-center">
                            <i data-feather="shield" class="w-5 h-5 text-white"></i>
                        </div>
                        <h3 class="text-white font-black"><?php echo getSetting('site_name', 'بوابة أمانة حائل'); ?></h3>
                    </a>
                    <p class="text-sm leading-relaxed font-medium"><?php echo getSetting('site_description', 'المنصة الرقمية الموحدة لخدمات أمانة منطقة حائل، نسعى لتوفير تجربة مستخدم استثنائية تواكب رؤية 2030.'); ?></p>
                </div>
                
                <div>
                    <h4 class="text-white font-black mb-8 uppercase tracking-widest text-xs">خريطة الموقع</h4>
                    <ul class="space-y-4 text-sm font-bold">
                        <li><a href="index.php" class="hover:text-white transition-colors">الرئيسية</a></li>
                        <li><a href="pages/citizen/services.php" class="hover:text-white transition-colors">دليل الخدمات</a></li>
                        <li><a href="pages/citizen/track-request.php" class="hover:text-white transition-colors">تتبع المعاملات</a></li>
                        <li><a href="pages/faq.php" class="hover:text-white transition-colors">الأسئلة الشائعة</a></li>
                    </ul>
                </div>

                <div>
                    <h4 class="text-white font-black mb-8 uppercase tracking-widest text-xs">تواصل معنا</h4>
                    <ul class="space-y-6 text-sm font-bold">
                        <li class="flex items-center gap-4">
                            <div class="w-8 h-8 bg-white/5 rounded-lg flex items-center justify-center text-primary-400">
                                <i data-feather="phone" class="w-4 h-4"></i>
                            </div>
                            <?php echo getSetting('contact_phone', '016-XXX-XXXX'); ?>
                        </li>
                        <li class="flex items-center gap-4">
                            <div class="w-8 h-8 bg-white/5 rounded-lg flex items-center justify-center text-primary-400">
                                <i data-feather="mail" class="w-4 h-4"></i>
                            </div>
                            <?php echo getSetting('contact_email', 'info@hail.gov.sa'); ?>
                        </li>
                    </ul>
                </div>

                <div>
                    <h4 class="text-white font-black mb-8 uppercase tracking-widest text-xs">تحميل التطبيق</h4>
                    <div class="space-y-4">
                        <div class="p-4 bg-white/5 rounded-2xl border border-white/10 hover:bg-white/10 transition-colors cursor-pointer group">
                            <div class="flex items-center gap-4">
                                <i data-feather="play" class="w-6 h-6 text-white group-hover:scale-110 transition-transform"></i>
                                <div>
                                    <p class="text-[9px] font-black uppercase tracking-widest text-slate-500">متوفر على</p>
                                    <p class="text-white font-black text-sm">Google Play</p>
                                </div>
                            </div>
                        </div>
                        <div class="p-4 bg-white/5 rounded-2xl border border-white/10 hover:bg-white/10 transition-colors cursor-pointer group">
                            <div class="flex items-center gap-4">
                                <i data-feather="apple" class="w-6 h-6 text-white group-hover:scale-110 transition-transform"></i>
                                <div>
                                    <p class="text-[9px] font-black uppercase tracking-widest text-slate-500">متوفر على</p>
                                    <p class="text-white font-black text-sm">App Store</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="pt-10 border-t border-white/5 flex flex-col md:flex-row items-center justify-between gap-6">
                <p class="text-xs font-bold">© <?php echo date('Y'); ?> <?php echo getSetting('site_name', 'بوابة أمانة حائل الرقمية'); ?>. جميع الحقوق محفوظة.</p>
                <div class="flex items-center gap-8 text-[10px] font-black uppercase tracking-widest">
                    <a href="#" class="hover:text-white transition-colors">سياسة الخصوصية</a>
                    <a href="#" class="hover:text-white transition-colors">شروط الاستخدام</a>
                </div>
            </div>
        </div>
    </footer>

    <script>
        feather.replace();
    </script>
</body>
</html>
