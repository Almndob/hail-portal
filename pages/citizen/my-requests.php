<?php
/**
 * صفحة طلباتي ة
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

// Get requests
$db = db();
$requests = $db->prepare("
    SELECT r.*, s.title as service_title, s.category_id
    FROM requests r
    JOIN services s ON r.service_id = s.id
    WHERE r.citizen_id = ?
    ORDER BY r.created_at DESC
");
$requests->execute([$_SESSION['citizen_id']]);
$requests = $requests->fetchAll();

// Status colors
$statusColors = [
    'received' => ['bg' => 'bg-slate-100', 'text' => 'text-slate-700', 'icon' => 'bg-slate-500'],
    'under_review' => ['bg' => 'bg-amber-50', 'text' => 'text-amber-700', 'icon' => 'bg-amber-500'],
    'in_progress' => ['bg' => 'bg-primary-50', 'text' => 'text-primary-700', 'icon' => 'bg-primary-600'],
    'completed' => ['bg' => 'bg-emerald-50', 'text' => 'text-emerald-700', 'icon' => 'bg-emerald-500'],
    'rejected' => ['bg' => 'bg-rose-50', 'text' => 'text-rose-700', 'icon' => 'bg-rose-500'],
    'postponed' => ['bg' => 'bg-orange-50', 'text' => 'text-orange-700', 'icon' => 'bg-orange-500']
];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>طلباتي - <?php echo getSetting('site_name'); ?></title>
    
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
        .card-hover {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .card-hover:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 25px -5px rgb(0 0 0 / 0.05), 0 8px 10px -6px rgb(0 0 0 / 0.05);
        }
    </style>
</head>
<body class="bg-pattern min-h-screen flex flex-col text-slate-900 antialiased">

    <!-- Navbar -->
    <header class="bg-white/80 backdrop-blur-md sticky top-0 z-50 border-b border-slate-200">
        <div class="container mx-auto px-4 lg:px-8 py-4">
            <div class="flex items-center justify-between">
                <a href="../../index.php" class="flex items-center gap-4 group">
                    <div class="w-12 h-12 bg-primary-800 rounded-2xl flex items-center justify-center shadow-lg shadow-primary-900/20 group-hover:scale-105 transition-transform">
                        <i data-feather="shield" class="w-7 h-7 text-white"></i>
                    </div>
                    <div class="hidden sm:block">
                        <h1 class="text-xl font-black text-primary-900 leading-none"><?php echo getSetting('site_name'); ?></h1>
                        <p class="text-[10px] text-slate-400 uppercase tracking-widest mt-1">بوابة الخدمات الرقمية</p>
                    </div>
                </a>
                
                <div class="flex items-center gap-3">
                    <div class="hidden md:flex flex-col items-end ml-4">
                        <span class="text-sm font-bold text-slate-800"><?php echo $citizen['full_name']; ?></span>
                        <span class="text-[10px] text-slate-400 font-medium">مواطن مسجل</span>
                    </div>
                    <div class="flex items-center gap-2 bg-slate-100 p-1.5 rounded-2xl">
                        <a href="profile.php" class="w-10 h-10 bg-white rounded-xl flex items-center justify-center text-slate-500 hover:text-primary-700 hover:shadow-sm transition-all">
                            <i data-feather="user" class="w-5 h-5"></i>
                        </a>
                        <a href="../../api/auth.php?action=logout" class="w-10 h-10 bg-white rounded-xl flex items-center justify-center text-slate-400 hover:text-rose-600 hover:shadow-sm transition-all">
                            <i data-feather="log-out" class="w-5 h-5"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Page Content -->
    <main class="flex-grow py-10">
        <div class="container mx-auto px-4 lg:px-8">
            
            <!-- Welcome Header -->
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-12">
                <div>
                    <div class="flex items-center gap-2 text-primary-700 font-bold text-sm mb-2">
                        <i data-feather="grid" class="w-4 h-4"></i>
                        <span>لوحة التحكم الخاصة بك</span>
                    </div>
                    <h1 class="text-4xl font-black text-slate-800">سجل طلباتي</h1>
                    <p class="text-slate-500 mt-2 text-lg">متابعة وإدارة جميع معاملاتك الإلكترونية في مكان واحد</p>
                </div>
                <a href="new-request.php" class="group px-8 py-4 bg-primary-800 text-white rounded-[2rem] hover:bg-primary-900 transition-all font-bold flex items-center gap-3 shadow-xl shadow-primary-900/20 active:scale-95">
                    <i data-feather="plus" class="w-5 h-5 group-hover:rotate-90 transition-transform"></i>
                    تقديم طلب جديد
                </a>
            </div>

            <!-- Stats Overview -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-12">
                <!-- Stat Card 1 -->
                <div class="bg-white rounded-[2rem] p-6 shadow-sm border border-slate-100 relative overflow-hidden group">
                    <div class="absolute -right-4 -top-4 w-24 h-24 bg-primary-50 rounded-full opacity-50 group-hover:scale-110 transition-transform"></div>
                    <div class="relative z-10 flex items-center gap-5">
                        <div class="w-14 h-14 bg-primary-100 rounded-2xl flex items-center justify-center text-primary-700">
                            <i data-feather="file-text" class="w-7 h-7"></i>
                        </div>
                        <div>
                            <p class="text-3xl font-black text-slate-800"><?php echo $stats['total']; ?></p>
                            <p class="text-xs font-bold text-slate-400 uppercase tracking-wide">إجمالي الطلبات</p>
                        </div>
                    </div>
                </div>

                <!-- Stat Card 2 -->
                <div class="bg-white rounded-[2rem] p-6 shadow-sm border border-slate-100 relative overflow-hidden group">
                    <div class="absolute -right-4 -top-4 w-24 h-24 bg-blue-50 rounded-full opacity-50 group-hover:scale-110 transition-transform"></div>
                    <div class="relative z-10 flex items-center gap-5">
                        <div class="w-14 h-14 bg-blue-100 rounded-2xl flex items-center justify-center text-blue-700">
                            <i data-feather="activity" class="w-7 h-7"></i>
                        </div>
                        <div>
                            <p class="text-3xl font-black text-blue-800"><?php echo $stats['in_progress'] + $stats['under_review']; ?></p>
                            <p class="text-xs font-bold text-slate-400 uppercase tracking-wide">قيد المعالجة</p>
                        </div>
                    </div>
                </div>

                <!-- Stat Card 3 -->
                <div class="bg-white rounded-[2rem] p-6 shadow-sm border border-slate-100 relative overflow-hidden group">
                    <div class="absolute -right-4 -top-4 w-24 h-24 bg-emerald-50 rounded-full opacity-50 group-hover:scale-110 transition-transform"></div>
                    <div class="relative z-10 flex items-center gap-5">
                        <div class="w-14 h-14 bg-emerald-100 rounded-2xl flex items-center justify-center text-emerald-700">
                            <i data-feather="check-circle" class="w-7 h-7"></i>
                        </div>
                        <div>
                            <p class="text-3xl font-black text-emerald-800"><?php echo $stats['completed']; ?></p>
                            <p class="text-xs font-bold text-slate-400 uppercase tracking-wide">طلبات مكتملة</p>
                        </div>
                    </div>
                </div>

                <!-- Stat Card 4 -->
                <div class="bg-white rounded-[2rem] p-6 shadow-sm border border-slate-100 relative overflow-hidden group">
                    <div class="absolute -right-4 -top-4 w-24 h-24 bg-rose-50 rounded-full opacity-50 group-hover:scale-110 transition-transform"></div>
                    <div class="relative z-10 flex items-center gap-5">
                        <div class="w-14 h-14 bg-rose-100 rounded-2xl flex items-center justify-center text-rose-700">
                            <i data-feather="alert-circle" class="w-7 h-7"></i>
                        </div>
                        <div>
                            <p class="text-3xl font-black text-rose-800"><?php echo $stats['rejected']; ?></p>
                            <p class="text-xs font-bold text-slate-400 uppercase tracking-wide">طلبات مرفوضة</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Requests List -->
            <div class="space-y-6">
                <div class="flex items-center justify-between px-4">
                    <h2 class="text-xl font-black text-slate-800 flex items-center gap-3">
                        <span class="w-2 h-8 bg-primary-800 rounded-full"></span>
                        قائمة المعاملات الأخيرة
                    </h2>
                </div>

                <?php if (empty($requests)): ?>
                    <div class="bg-white rounded-[3rem] p-20 text-center border border-dashed border-slate-200 shadow-inner">
                        <div class="w-32 h-32 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-8 shadow-inner">
                            <i data-feather="inbox" class="w-16 h-16 text-slate-200"></i>
                        </div>
                        <h3 class="text-2xl font-black text-slate-800 mb-3">لا توجد طلبات مسجلة</h3>
                        <p class="text-slate-400 max-w-md mx-auto mb-10 leading-relaxed">يبدو أنك لم تقم بتقديم أي طلبات حتى الآن. ابدأ الآن بالاستفادة من خدماتنا الرقمية.</p>
                        <a href="new-request.php" class="inline-flex items-center gap-3 px-10 py-4 bg-primary-800 text-white rounded-[2rem] font-black shadow-xl shadow-primary-900/20 hover:bg-primary-900 transition-all">
                            اكتشف الخدمات المتاحة
                            <i data-feather="arrow-left" class="w-5 h-5"></i>
                        </a>
                    </div>
                <?php else: ?>
                    <div class="grid grid-cols-1 gap-4">
                        <?php foreach ($requests as $req): 
                            $status = REQUEST_STATUS[$req['status']];
                            $colors = $statusColors[$req['status']];
                        ?>
                            <div class="bg-white rounded-[2rem] p-6 shadow-sm border border-slate-100 card-hover group">
                                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                                    <div class="flex flex-col sm:flex-row sm:items-center gap-6 flex-1">
                                        <!-- Request Number Badge -->
                                        <div class="flex-shrink-0">
                                            <div class="bg-slate-50 border border-slate-100 rounded-2xl p-4 text-center min-w-[120px]">
                                                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">رقم الطلب</p>
                                                <p class="text-lg font-black text-primary-800 font-mono">#<?php echo $req['request_number']; ?></p>
                                            </div>
                                        </div>
                                        
                                        <!-- Service Info -->
                                        <div class="flex-1">
                                            <div class="flex items-center gap-2 mb-2">
                                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wide <?php echo $colors['bg']; ?> <?php echo $colors['text']; ?>">
                                                    <span class="w-1.5 h-1.5 rounded-full <?php echo $colors['icon']; ?>"></span>
                                                    <?php echo $status['label']; ?>
                                                </span>
                                                <span class="text-[10px] font-bold text-slate-400 flex items-center gap-1">
                                                    <i data-feather="calendar" class="w-3 h-3"></i>
                                                    <?php echo formatDate($req['created_at']); ?>
                                                </span>
                                            </div>
                                            <h3 class="text-xl font-extrabold text-slate-800 group-hover:text-primary-800 transition-colors mb-1"><?php echo $req['service_title']; ?></h3>
                                            <p class="text-sm text-slate-500 line-clamp-1 font-medium"><?php echo truncate($req['title'], 100); ?></p>
                                        </div>
                                    </div>

                                    <!-- Actions -->
                                    <div class="flex items-center gap-3 self-end lg:self-center">
                                        <a href="request-details.php?id=<?php echo $req['id']; ?>" 
                                           class="flex items-center gap-2 px-6 py-3 bg-slate-50 text-slate-600 rounded-2xl font-bold text-sm hover:bg-primary-800 hover:text-white transition-all group/btn shadow-sm">
                                            <span>تفاصيل الطلب</span>
                                            <i data-feather="eye" class="w-4 h-4 group-hover/btn:scale-110 transition-transform"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Quick Action Banner -->
            <div class="mt-16 bg-gradient-to-br from-primary-900 via-primary-800 to-primary-950 rounded-[3rem] p-10 text-white relative overflow-hidden shadow-2xl">
                <div class="absolute top-0 right-0 w-64 h-64 bg-white/5 rounded-full -mr-32 -mt-32 blur-3xl"></div>
                <div class="absolute bottom-0 left-0 w-64 h-64 bg-primary-600/20 rounded-full -ml-32 -mb-32 blur-3xl"></div>
                
                <div class="relative z-10 flex flex-col md:flex-row items-center justify-between gap-8">
                    <div class="text-center md:text-right">
                        <h2 class="text-3xl font-black mb-3">هل تبحث عن طلب معين؟</h2>
                        <p class="text-primary-100 text-lg max-w-xl">يمكنك استخدام خاصية التتبع السريع برقم الطلب مباشرة دون الحاجة للبحث في السجل.</p>
                    </div>
                    <a href="track-request.php" class="px-10 py-5 bg-white text-primary-900 rounded-[2rem] font-black shadow-xl hover:bg-primary-50 transition-all flex items-center gap-3 whitespace-nowrap active:scale-95">
                        <i data-feather="search" class="w-6 h-6"></i>
                        تتبع سريع للطلب
                    </a>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-slate-900 text-slate-400 py-12 mt-10">
        <div class="container mx-auto px-4 lg:px-8">
            <div class="flex flex-col md:flex-row items-center justify-between gap-8">
                <div class="flex items-center gap-4">
                    <div class="w-10 h-10 bg-white/5 rounded-xl flex items-center justify-center">
                        <i data-feather="shield" class="w-5 h-5 text-white/50"></i>
                    </div>
                    <p class="text-sm font-bold">© <?php echo date('Y'); ?> <?php echo getSetting('site_name'); ?>. كافة الحقوق محفوظة.</p>
                </div>
                <div class="flex items-center gap-6">
                    <a href="#" class="text-xs font-bold hover:text-white transition-colors">سياسة الخصوصية</a>
                    <a href="#" class="text-xs font-bold hover:text-white transition-colors">شروط الاستخدام</a>
                    <a href="#" class="text-xs font-bold hover:text-white transition-colors">اتصل بنا</a>
                </div>
            </div>
        </div>
    </footer>

    <script>
        feather.replace();
    </script>
</body>
</html>
