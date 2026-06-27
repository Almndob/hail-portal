<?php
/**
 * صفحة إعدادات النظام
 * بوابة أمانة حائل الرقمية
 */

define('HAIL_PORTAL', true);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

requireAdmin();

$admin = getCurrentAdmin();
$db = db();

// Get statistics for sidebar badge
$stats = [
    'pending' => $db->query("SELECT COUNT(*) FROM requests WHERE status IN ('received', 'under_review')")->fetchColumn(),
];

$pageTitle = 'إعدادات النظام';
$currentPage = 'settings';

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - <?php echo getSetting('site_name'); ?></title>
    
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
                
                <a href="dashboard.php" class="group flex items-center gap-4 px-6 py-3.5 hover:bg-slate-800/50 transition-all text-slate-400 hover:text-white">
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
                
                <a href="settings.php" class="sidebar-link active group flex items-center gap-4 px-6 py-3.5 hover:bg-slate-800/50 transition-all">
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
                        <h1 class="text-xl font-extrabold text-slate-800"><?php echo $pageTitle; ?></h1>
                    </div>
                    
                    <div class="flex items-center gap-6">
                        <div class="hidden md:flex items-center gap-2 px-4 py-2 bg-slate-100 rounded-2xl text-slate-600">
                            <i data-feather="calendar" class="w-4 h-4"></i>
                            <span class="text-xs font-bold"><?php echo formatDate('now'); ?></span>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Settings Content -->
            <div class="p-8 max-w-4xl mx-auto">
                
                <!-- Page Description -->
                <div class="mb-8">
                    <p class="text-slate-500">إدارة الإعدادات العامة للنظام ومعلومات الاتصال</p>
                </div>

                <!-- Settings Form -->
                <div class="bg-white rounded-[2rem] shadow-sm border border-slate-100 overflow-hidden">
                    <div class="p-8">
                        <h2 class="text-xl font-bold text-slate-800 mb-8">محتوى الصفحة قيد التطوير</h2>
                        <p class="text-slate-600">سيتم إضافة نموذج الإعدادات في المهام التالية.</p>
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
