<?php


define('HAIL_PORTAL', true);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

requireAdmin();

$admin = getCurrentAdmin();
$db = db();

// Get statistics
$stats = [
    'requests' => $db->query("SELECT COUNT(*) FROM requests")->fetchColumn(),
    'citizens' => $db->query("SELECT COUNT(*) FROM citizens")->fetchColumn(),
    'services' => $db->query("SELECT COUNT(*) FROM services WHERE is_active = 1")->fetchColumn(),
    'pending' => $db->query("SELECT COUNT(*) FROM requests WHERE status IN ('received', 'under_review')")->fetchColumn(),
];

// Status breakdown
$statusCounts = $db->query("SELECT status, COUNT(*) as count FROM requests GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);

// Recent requests
$recentRequests = $db->query("
    SELECT r.*, s.title as service_title, c.full_name as citizen_name
    FROM requests r
    JOIN services s ON r.service_id = s.id
    JOIN citizens c ON r.citizen_id = c.id
    ORDER BY r.created_at DESC
    LIMIT 10
")->fetchAll();

// Services breakdown
$servicesCount = $db->query("
    SELECT s.title, COUNT(r.id) as count
    FROM services s
    LEFT JOIN requests r ON s.id = r.service_id
    GROUP BY s.id
    ORDER BY count DESC
    LIMIT 5
")->fetchAll();

// Status labels
$statusLabels = [
    'received' => 'استلام',
    'under_review' => 'مراجعة',
    'in_progress' => 'تنفيذ',
    'completed' => 'مكتمل',
    'rejected' => 'مرفوض',
    'postponed' => 'مؤجل'
];

$statusColors = [
    'received' => 'bg-slate-500',
    'under_review' => 'bg-amber-500',
    'in_progress' => 'bg-primary-600',
    'completed' => 'bg-emerald-500',
    'rejected' => 'bg-rose-500',
    'postponed' => 'bg-orange-500'
];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم - <?php echo getSetting('site_name'); ?></title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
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
        ::-webkit-scrollbar { width: 5px; height: 5px; }
        ::-webkit-scrollbar-track { background: #f1f5f9; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
        
        .sidebar-link.active {
            background: linear-gradient(to left, rgba(7, 89, 133, 0.1), transparent);
            border-right: 4px solid #075985;
            color: #075985;
        }
        
        .glass-card {
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.5);
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-900 antialiased" x-data="{ sidebarOpen: true }">

    <div class="flex min-h-screen relative">
        
        <!-- Sidebar -->
        <aside 
            :class="sidebarOpen ? 'w-72' : 'w-20'"
            class="bg-slate-900 text-white flex flex-col fixed h-full transition-all duration-300 ease-in-out z-30 shadow-2xl">
            
            <!-- Logo Section -->
            <div class="p-6 border-b border-slate-800/50 flex items-center gap-4 overflow-hidden whitespace-nowrap">
                <div class="w-10 h-10 bg-white rounded-xl flex items-center justify-center flex-shrink-0 shadow-lg shadow-white/5">
                    <i data-feather="shield" class="w-6 h-6 text-primary-800"></i>
                </div>
                <div x-show="sidebarOpen" class="transition-opacity duration-300">
                    <h1 class="font-bold text-lg leading-tight"><?php echo getSetting('site_name', 'بوابة حائل'); ?></h1>
                    <p class="text-[10px] text-slate-400 uppercase tracking-widest">لوحة التحكم المركزية</p>
                </div>
            </div>

            <!-- Navigation -->
            <nav class="flex-1 py-6 overflow-y-auto overflow-x-hidden">
                <div x-show="sidebarOpen" class="px-6 mb-4 text-[11px] font-bold text-slate-500 uppercase tracking-widest">الرئيسية</div>
                
                <a href="dashboard.php" class="sidebar-link active group flex items-center gap-4 px-6 py-3.5 hover:bg-slate-800/50 transition-all">
                    <i data-feather="layout" class="w-5 h-5 flex-shrink-0"></i>
                    <span x-show="sidebarOpen" class="font-medium">نظرة عامة</span>
                </a>

                <a href="requests.php" class="group flex items-center gap-4 px-6 py-3.5 hover:bg-slate-800/50 transition-all text-slate-400 hover:text-white">
                    <i data-feather="inbox" class="w-5 h-5 flex-shrink-0"></i>
                    <span x-show="sidebarOpen" class="font-medium flex-1">الطلبات</span>
                    <?php if ($stats['pending'] > 0): ?>
                        <span x-show="sidebarOpen" class="bg-primary-600 text-white text-[10px] font-bold px-2 py-0.5 rounded-lg"><?php echo $stats['pending']; ?></span>
                    <?php endif; ?>
                </a>

                <div x-show="sidebarOpen" class="px-6 mt-8 mb-4 text-[11px] font-bold text-slate-500 uppercase tracking-widest">إدارة</div>
                
                <a href="services.php" class="group flex items-center gap-4 px-6 py-3.5 hover:bg-slate-800/50 transition-all text-slate-400 hover:text-white">
                    <i data-feather="grid" class="w-5 h-5 flex-shrink-0"></i>
                    <span x-show="sidebarOpen" class="font-medium">الخدمات</span>
                </a>

                <a href="categories.php" class="group flex items-center gap-4 px-6 py-3.5 hover:bg-slate-800/50 transition-all text-slate-400 hover:text-white">
                    <i data-feather="folder" class="w-5 h-5 flex-shrink-0"></i>
                    <span x-show="sidebarOpen" class="font-medium">التصنيفات</span>
                </a>

                <a href="citizens.php" class="group flex items-center gap-4 px-6 py-3.5 hover:bg-slate-800/50 transition-all text-slate-400 hover:text-white">
                    <i data-feather="users" class="w-5 h-5 flex-shrink-0"></i>
                    <span x-show="sidebarOpen" class="font-medium">المواطنين</span>
                </a>

                <a href="notifications.php" class="group flex items-center gap-4 px-6 py-3.5 hover:bg-slate-800/50 transition-all text-slate-400 hover:text-white">
                    <i data-feather="bell" class="w-5 h-5 flex-shrink-0"></i>
                    <span x-show="sidebarOpen" class="font-medium">الإشعارات</span>
                </a>

                <a href="faqs.php" class="group flex items-center gap-4 px-6 py-3.5 hover:bg-slate-800/50 transition-all text-slate-400 hover:text-white">
                    <i data-feather="help-circle" class="w-5 h-5 flex-shrink-0"></i>
                    <span x-show="sidebarOpen" class="font-medium">الأسئلة الشائعة</span>
                </a>

                <div x-show="sidebarOpen" class="px-6 mt-8 mb-4 text-[11px] font-bold text-slate-500 uppercase tracking-widest">الإعدادات</div>
                
                <a href="settings.php" class="group flex items-center gap-4 px-6 py-3.5 hover:bg-slate-800/50 transition-all text-slate-400 hover:text-white">
                    <i data-feather="settings" class="w-5 h-5 flex-shrink-0"></i>
                    <span x-show="sidebarOpen" class="font-medium">إعدادات النظام</span>
                </a>
            </nav>

            <!-- User Profile Section -->
            <div class="p-6 border-t border-slate-800/50 bg-slate-900/50">
                <div class="flex items-center gap-4 mb-4 overflow-hidden">
                    <div class="w-10 h-10 bg-gradient-to-tr from-primary-600 to-primary-800 rounded-xl flex items-center justify-center flex-shrink-0 shadow-lg">
                        <span class="font-bold text-white"><?php echo mb_substr($admin['name'], 0, 1, 'UTF-8'); ?></span>
                    </div>
                    <div x-show="sidebarOpen" class="transition-opacity duration-300">
                        <p class="font-bold text-sm truncate w-32"><?php echo $admin['name']; ?></p>
                        <p class="text-[10px] text-slate-500"><?php echo $admin['role'] === 'super_admin' ? 'مدير النظام' : 'موظف'; ?></p>
                    </div>
                </div>
                <a href="logout.php" class="flex items-center gap-3 text-rose-400 hover:text-rose-300 text-xs font-bold transition-colors">
                    <i data-feather="power" class="w-4 h-4"></i>
                    <span x-show="sidebarOpen">خروج آمن</span>
                </a>
            </div>
        </aside>

        <!-- Main Content Area -->
        <main 
            :class="sidebarOpen ? 'mr-72' : 'mr-20'"
            class="flex-1 transition-all duration-300 ease-in-out">
            
            <!-- Top Header -->
            <header class="bg-white/80 backdrop-blur-md sticky top-0 z-20 border-b border-slate-200">
                <div class="flex items-center justify-between px-8 py-4">
                    <div class="flex items-center gap-4">
                        <button @click="sidebarOpen = !sidebarOpen" class="p-2 hover:bg-slate-100 rounded-lg transition-colors text-slate-500">
                            <i data-feather="menu" class="w-5 h-5"></i>
                        </button>
                        <h1 class="text-xl font-extrabold text-slate-800">لوحة التحكم</h1>
                    </div>
                    
                    <div class="flex items-center gap-6">
                        <div class="hidden md:flex items-center gap-2 px-4 py-2 bg-slate-100 rounded-2xl text-slate-600">
                            <i data-feather="calendar" class="w-4 h-4"></i>
                            <span class="text-xs font-bold"><?php echo formatDate('now'); ?></span>
                        </div>
                        <div class="relative group">
                            <button class="w-10 h-10 bg-slate-100 rounded-full flex items-center justify-center text-slate-500 hover:bg-primary-50 hover:text-primary-600 transition-all">
                                <i data-feather="bell" class="w-5 h-5"></i>
                                <span class="absolute top-0 left-0 w-3 h-3 bg-rose-500 border-2 border-white rounded-full"></span>
                            </button>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Dashboard Content -->
            <div class="p-8 max-w-[1600px] mx-auto">
                
                <!-- Welcome Section -->
                <div class="mb-10">
                    <h2 class="text-2xl font-bold text-slate-800">مرحباً، <?php echo explode(' ', $admin['name'])[0]; ?> 👋</h2>
                    <p class="text-slate-500 mt-1">إليك ملخص سريع لما يحدث في المنصة اليوم.</p>
                </div>

                <!-- Stats Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-10">
                    <!-- Stat 1 -->
                    <div class="bg-white rounded-[2rem] p-6 shadow-sm border border-slate-100 hover:shadow-xl hover:shadow-slate-200/50 transition-all group">
                        <div class="flex items-center justify-between mb-4">
                            <div class="w-12 h-12 bg-blue-50 text-blue-600 rounded-2xl flex items-center justify-center group-hover:scale-110 transition-transform">
                                <i data-feather="file-text" class="w-6 h-6"></i>
                            </div>
                            <span class="text-[10px] font-bold text-blue-600 bg-blue-50 px-2 py-1 rounded-lg uppercase tracking-wider">الطلبات</span>
                        </div>
                        <div>
                            <p class="text-3xl font-black text-slate-800 leading-none"><?php echo number_format($stats['requests']); ?></p>
                            <div class="mt-4 flex items-center gap-2">
                                <div class="flex -space-x-2 rtl:space-x-reverse">
                                    <div class="w-6 h-6 rounded-full border-2 border-white bg-slate-200"></div>
                                    <div class="w-6 h-6 rounded-full border-2 border-white bg-slate-300"></div>
                                </div>
                                <span class="text-xs font-bold text-amber-600"><?php echo $stats['pending']; ?> بانتظار المراجعة</span>
                            </div>
                        </div>
                    </div>

                    <!-- Stat 2 -->
                    <div class="bg-white rounded-[2rem] p-6 shadow-sm border border-slate-100 hover:shadow-xl hover:shadow-slate-200/50 transition-all group">
                        <div class="flex items-center justify-between mb-4">
                            <div class="w-12 h-12 bg-emerald-50 text-emerald-600 rounded-2xl flex items-center justify-center group-hover:scale-110 transition-transform">
                                <i data-feather="users" class="w-6 h-6"></i>
                            </div>
                            <span class="text-[10px] font-bold text-emerald-600 bg-emerald-50 px-2 py-1 rounded-lg uppercase tracking-wider">المواطنين</span>
                        </div>
                        <div>
                            <p class="text-3xl font-black text-slate-800 leading-none"><?php echo number_format($stats['citizens']); ?></p>
                            <p class="mt-4 text-xs font-bold text-slate-400">مواطن مسجل في المنصة</p>
                        </div>
                    </div>

                    <!-- Stat 3 -->
                    <div class="bg-white rounded-[2rem] p-6 shadow-sm border border-slate-100 hover:shadow-xl hover:shadow-slate-200/50 transition-all group">
                        <div class="flex items-center justify-between mb-4">
                            <div class="w-12 h-12 bg-purple-50 text-purple-600 rounded-2xl flex items-center justify-center group-hover:scale-110 transition-transform">
                                <i data-feather="grid" class="w-6 h-6"></i>
                            </div>
                            <span class="text-[10px] font-bold text-purple-600 bg-purple-50 px-2 py-1 rounded-lg uppercase tracking-wider">الخدمات</span>
                        </div>
                        <div>
                            <p class="text-3xl font-black text-slate-800 leading-none"><?php echo number_format($stats['services']); ?></p>
                            <p class="mt-4 text-xs font-bold text-slate-400">خدمة إلكترونية مفعلة</p>
                        </div>
                    </div>

                    <!-- Stat 4 -->
                    <div class="bg-white rounded-[2rem] p-6 shadow-sm border border-slate-100 hover:shadow-xl hover:shadow-slate-200/50 transition-all group">
                        <div class="flex items-center justify-between mb-4">
                            <div class="w-12 h-12 bg-orange-50 text-orange-600 rounded-2xl flex items-center justify-center group-hover:scale-110 transition-transform">
                                <i data-feather="check-circle" class="w-6 h-6"></i>
                            </div>
                            <span class="text-[10px] font-bold text-orange-600 bg-orange-50 px-2 py-1 rounded-lg uppercase tracking-wider">الإنجاز</span>
                        </div>
                        <div>
                            <p class="text-3xl font-black text-slate-800 leading-none"><?php echo number_format($statusCounts['completed'] ?? 0); ?></p>
                            <p class="mt-4 text-xs font-bold text-slate-400">طلب تم تنفيذه بالكامل</p>
                        </div>
                    </div>
                </div>

                <!-- Tables and Charts Section -->
                <div class="grid lg:grid-cols-3 gap-8">
                    
                    <!-- Recent Requests Table -->
                    <div class="lg:col-span-2 bg-white rounded-[2.5rem] shadow-sm border border-slate-100 overflow-hidden">
                        <div class="px-8 py-6 border-b border-slate-50 flex items-center justify-between bg-slate-50/50">
                            <div>
                                <h2 class="font-black text-slate-800 text-lg">أحدث الطلبات الواردة</h2>
                                <p class="text-xs text-slate-500 mt-0.5">متابعة فورية للطلبات الجديدة</p>
                            </div>
                            <a href="requests.php" class="px-4 py-2 bg-white border border-slate-200 rounded-xl text-xs font-bold text-primary-700 hover:bg-primary-50 transition-colors shadow-sm">عرض السجل الكامل</a>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-right">
                                <thead>
                                    <tr class="text-slate-400 text-[11px] font-bold uppercase tracking-widest border-b border-slate-50">
                                        <th class="px-8 py-4">رقم المرجع</th>
                                        <th class="px-8 py-4">المستفيد</th>
                                        <th class="px-8 py-4">نوع الخدمة</th>
                                        <th class="px-8 py-4 text-center">الحالة</th>
                                        <th class="px-8 py-4">التاريخ</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-50">
                                    <?php foreach ($recentRequests as $req): ?>
                                        <tr class="hover:bg-slate-50/80 transition-colors group">
                                            <td class="px-8 py-5">
                                                <span class="text-sm font-bold text-primary-700 bg-primary-50 px-3 py-1 rounded-lg">#<?php echo $req['request_number']; ?></span>
                                            </td>
                                            <td class="px-8 py-5">
                                                <p class="text-sm font-bold text-slate-700"><?php echo $req['citizen_name']; ?></p>
                                            </td>
                                            <td class="px-8 py-5">
                                                <p class="text-sm text-slate-600 max-w-[200px] truncate"><?php echo $req['service_title']; ?></p>
                                            </td>
                                            <td class="px-8 py-5 text-center">
                                                <span class="inline-flex items-center px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wide text-white <?php echo $statusColors[$req['status']]; ?> shadow-sm shadow-black/5">
                                                    <?php echo $statusLabels[$req['status']]; ?>
                                                </span>
                                            </td>
                                            <td class="px-8 py-5">
                                                <p class="text-xs font-bold text-slate-400"><?php echo formatDate($req['created_at']); ?></p>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Status Breakdown Sidebar -->
                    <div class="space-y-8">
                        <div class="bg-white rounded-[2.5rem] shadow-sm border border-slate-100 p-8">
                            <div class="mb-8">
                                <h2 class="font-black text-slate-800 text-lg">مؤشرات الأداء</h2>
                                <p class="text-xs text-slate-500 mt-0.5">توزيع الطلبات حسب الحالة</p>
                            </div>
                            <div class="space-y-6">
                                <?php
                                $total = array_sum($statusCounts) ?: 1;
                                foreach ($statusLabels as $key => $label): 
                                    $count = $statusCounts[$key] ?? 0;
                                    $percent = round(($count / $total) * 100);
                                ?>
                                    <div class="group">
                                        <div class="flex items-center justify-between mb-2">
                                            <div class="flex items-center gap-2">
                                                <div class="w-2 h-2 rounded-full <?php echo $statusColors[$key]; ?>"></div>
                                                <span class="text-xs font-bold text-slate-600"><?php echo $label; ?></span>
                                            </div>
                                            <span class="text-xs font-black text-slate-800"><?php echo $count; ?> <span class="text-[10px] text-slate-400 font-normal">(<?php echo $percent; ?>%)</span></span>
                                        </div>
                                        <div class="h-2 bg-slate-100 rounded-full overflow-hidden">
                                            <div class="h-full rounded-full <?php echo $statusColors[$key]; ?> transition-all duration-1000 ease-out group-hover:opacity-80"
                                                 style="width: <?php echo $percent; ?>%"></div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Top Services -->
                        <div class="bg-gradient-to-br from-primary-800 to-primary-950 rounded-[2.5rem] shadow-xl p-8 text-white relative overflow-hidden">
                            <div class="absolute top-0 left-0 w-full h-full opacity-10 pointer-events-none">
                                <svg width="100%" height="100%" viewBox="0 0 100 100" preserveAspectRatio="none">
                                    <path d="M0 100 C 20 0 50 0 100 100 Z" fill="white"></path>
                                </svg>
                            </div>
                            <div class="relative z-10">
                                <h2 class="font-black text-lg mb-6">الخدمات الأكثر طلباً</h2>
                                <div class="space-y-4">
                                    <?php foreach ($servicesCount as $index => $s): ?>
                                        <div class="flex items-center gap-4 bg-white/10 p-3 rounded-2xl border border-white/5">
                                            <div class="w-8 h-8 bg-white/20 rounded-lg flex items-center justify-center font-bold text-xs"><?php echo $index + 1; ?></div>
                                            <div class="flex-1">
                                                <p class="text-xs font-bold truncate"><?php echo $s['title']; ?></p>
                                                <p class="text-[10px] text-primary-200 mt-0.5"><?php echo $s['count']; ?> طلب</p>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </main>
    </div>

    <script>
        feather.replace();
    </script>
</body>
</html>
