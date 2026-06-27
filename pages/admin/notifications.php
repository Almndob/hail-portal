<?php
/**
 * إدارة الإشعارات - الأدمن
 * بوابة أمانة حائل الرقمية
 */

define('HAIL_PORTAL', true);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

requireAdmin();

$db = db();

// Pagination
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Filters
$type = sanitize($_GET['type'] ?? '');
$readStatus = sanitize($_GET['read_status'] ?? '');
$search = sanitize($_GET['search'] ?? '');

// Build query
$where = [];
$params = [];

if ($type) {
    $where[] = "n.type = ?";
    $params[] = $type;
}

if ($readStatus === 'read') {
    $where[] = "n.is_read = 1";
} elseif ($readStatus === 'unread') {
    $where[] = "n.is_read = 0";
}

if ($search) {
    $where[] = "(c.full_name LIKE ? OR n.title LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Count total notifications
$stmt = $db->prepare("
    SELECT COUNT(*) 
    FROM notifications n
    JOIN citizens c ON n.citizen_id = c.id
    $whereClause
");
$stmt->execute($params);
$totalNotifications = $stmt->fetchColumn();
$totalPages = ceil($totalNotifications / $perPage);

// Get notifications
$sql = "
    SELECT n.*, c.full_name as citizen_name
    FROM notifications n
    JOIN citizens c ON n.citizen_id = c.id
    $whereClause
    ORDER BY n.created_at DESC
    LIMIT $perPage OFFSET $offset
";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$notifications = $stmt->fetchAll();

$typeColors = [
    'info' => 'bg-blue-500',
    'success' => 'bg-emerald-500',
    'warning' => 'bg-amber-500',
    'error' => 'bg-rose-500'
];

$typeLabels = [
    'info' => 'معلومات',
    'success' => 'نجاح',
    'warning' => 'تحذير',
    'error' => 'خطأ'
];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الإشعارات - <?php echo getSetting('site_name'); ?></title>
    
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
        
        .sidebar-link.active {
            background: linear-gradient(to left, rgba(7, 89, 133, 0.1), transparent);
            border-right: 4px solid #075985;
            color: #075985;
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-900 antialiased" x-data="{ sidebarOpen: true }">

    <div class="flex min-h-screen">
        
        <!-- Sidebar -->
        <aside 
            :class="sidebarOpen ? 'w-72' : 'w-20'"
            class="bg-slate-900 text-white flex flex-col fixed h-full transition-all duration-300 ease-in-out z-30 shadow-2xl">
            
            <div class="p-6 border-b border-slate-800/50 flex items-center gap-4 overflow-hidden whitespace-nowrap">
                <div class="w-10 h-10 bg-white rounded-xl flex items-center justify-center flex-shrink-0">
                    <i data-feather="shield" class="w-6 h-6 text-primary-800"></i>
                </div>
                <div x-show="sidebarOpen">
                    <h1 class="font-bold text-lg"><?php echo getSetting('site_name'); ?></h1>
                    <p class="text-[10px] text-slate-400 uppercase tracking-widest">لوحة التحكم</p>
                </div>
            </div>

            <nav class="flex-1 py-6 overflow-y-auto overflow-x-hidden">
                <div x-show="sidebarOpen" class="px-6 mb-4 text-[11px] font-bold text-slate-500 uppercase tracking-widest">الرئيسية</div>
                
                <a href="dashboard.php" class="group flex items-center gap-4 px-6 py-3.5 hover:bg-slate-800/50 transition-all text-slate-400 hover:text-white">
                    <i data-feather="layout" class="w-5 h-5 flex-shrink-0"></i>
                    <span x-show="sidebarOpen" class="font-medium">نظرة عامة</span>
                </a>

                <a href="requests.php" class="group flex items-center gap-4 px-6 py-3.5 hover:bg-slate-800/50 transition-all text-slate-400 hover:text-white">
                    <i data-feather="inbox" class="w-5 h-5 flex-shrink-0"></i>
                    <span x-show="sidebarOpen" class="font-medium flex-1">الطلبات</span>
                    <?php 
                    $pendingCount = $db->query("SELECT COUNT(*) FROM requests WHERE status IN ('received', 'under_review')")->fetchColumn();
                    if ($pendingCount > 0): 
                    ?>
                        <span x-show="sidebarOpen" class="bg-primary-600 text-white text-[10px] font-bold px-2 py-0.5 rounded-lg"><?php echo $pendingCount; ?></span>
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

                <a href="notifications.php" class="sidebar-link active group flex items-center gap-4 px-6 py-3.5 transition-all">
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

            <div class="p-6 border-t border-slate-800/50">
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
            
            <!-- Header -->
            <header class="bg-white/80 backdrop-blur-md sticky top-0 z-20 border-b border-slate-200">
                <div class="flex items-center justify-between px-8 py-4">
                    <div class="flex items-center gap-4">
                        <button @click="sidebarOpen = !sidebarOpen" class="p-2 hover:bg-slate-100 rounded-lg transition-colors text-slate-500">
                            <i data-feather="menu" class="w-5 h-5"></i>
                        </button>
                        <h1 class="text-xl font-extrabold text-slate-800">إدارة الإشعارات</h1>
                    </div>
                    <div class="flex items-center gap-4">
                        <div class="bg-primary-50 text-primary-700 px-4 py-1.5 rounded-full text-xs font-black border border-primary-100">
                            إجمالي: <?php echo number_format($totalNotifications); ?> إشعار
                        </div>
                    </div>
                </div>
            </header>

            <div class="p-8 max-w-[1600px] mx-auto">
                
                <!-- Flash Message -->
                <?php 
                $flash = getFlashMessage();
                if ($flash): 
                ?>
                    <div class="mb-6 p-4 rounded-2xl <?php echo $flash['type'] === 'success' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-rose-50 text-rose-800 border border-rose-200'; ?>">
                        <div class="flex items-center gap-3">
                            <i data-feather="<?php echo $flash['type'] === 'success' ? 'check-circle' : 'alert-circle'; ?>" class="w-5 h-5"></i>
                            <span class="font-bold"><?php echo $flash['text']; ?></span>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Filters Section -->
                <div class="bg-white rounded-[2rem] shadow-sm border border-slate-100 p-6 mb-8">
                    <form method="GET" class="flex flex-col md:flex-row gap-4 items-end">
                        <div class="flex-1 w-full space-y-2">
                            <label class="text-[11px] font-black text-slate-400 uppercase tracking-widest mr-1">البحث</label>
                            <div class="relative group">
                                <div class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none text-slate-400 group-focus-within:text-primary-600 transition-colors">
                                    <i data-feather="search" class="w-4 h-4"></i>
                                </div>
                                <input type="text" name="search" value="<?php echo $search; ?>"
                                       placeholder="ابحث باسم المواطن أو عنوان الإشعار..."
                                       class="w-full pr-11 pl-4 py-3 bg-slate-50 border border-slate-200 rounded-2xl focus:ring-4 focus:ring-primary-500/10 focus:border-primary-500 outline-none transition-all placeholder:text-slate-400 text-sm">
                            </div>
                        </div>
                        
                        <div class="w-full md:w-48 space-y-2">
                            <label class="text-[11px] font-black text-slate-400 uppercase tracking-widest mr-1">النوع</label>
                            <select name="type" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-2xl focus:ring-4 focus:ring-primary-500/10 focus:border-primary-500 outline-none transition-all text-sm">
                                <option value="">جميع الأنواع</option>
                                <option value="info" <?php echo $type === 'info' ? 'selected' : ''; ?>>معلومات</option>
                                <option value="success" <?php echo $type === 'success' ? 'selected' : ''; ?>>نجاح</option>
                                <option value="warning" <?php echo $type === 'warning' ? 'selected' : ''; ?>>تحذير</option>
                                <option value="error" <?php echo $type === 'error' ? 'selected' : ''; ?>>خطأ</option>
                            </select>
                        </div>

                        <div class="w-full md:w-48 space-y-2">
                            <label class="text-[11px] font-black text-slate-400 uppercase tracking-widest mr-1">حالة القراءة</label>
                            <select name="read_status" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-2xl focus:ring-4 focus:ring-primary-500/10 focus:border-primary-500 outline-none transition-all text-sm">
                                <option value="">الكل</option>
                                <option value="read" <?php echo $readStatus === 'read' ? 'selected' : ''; ?>>مقروء</option>
                                <option value="unread" <?php echo $readStatus === 'unread' ? 'selected' : ''; ?>>غير مقروء</option>
                            </select>
                        </div>

                        <button type="submit" class="w-full md:w-auto px-8 py-3 bg-primary-800 text-white rounded-2xl hover:bg-primary-900 transition-all font-bold text-sm shadow-lg shadow-primary-900/20">
                            <span>تحديث النتائج</span>
                        </button>
                    </form>
                </div>

                <!-- Notifications Table Card -->
                <div class="bg-white rounded-[2.5rem] shadow-sm border border-slate-100 overflow-hidden">
                    <?php if (empty($notifications)): ?>
                        <div class="text-center py-20">
                            <div class="w-20 h-20 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-4">
                                <i data-feather="bell" class="w-10 h-10 text-slate-300"></i>
                            </div>
                            <h3 class="text-lg font-bold text-slate-800">لا توجد نتائج</h3>
                            <p class="text-slate-400 mt-1">لم نجد أي إشعارات تطابق معايير البحث الحالية.</p>
                            <a href="notifications.php" class="inline-block mt-4 text-primary-600 font-bold hover:underline">إعادة ضبط الفلاتر</a>
                        </div>
                    <?php else: ?>
                        <div class="overflow-x-auto">
                            <table class="w-full text-right">
                                <thead>
                                    <tr class="text-slate-400 text-[11px] font-bold uppercase tracking-widest border-b border-slate-50 bg-slate-50/30">
                                        <th class="px-8 py-5">المواطن</th>
                                        <th class="px-8 py-5">العنوان</th>
                                        <th class="px-8 py-5">معاينة الرسالة</th>
                                        <th class="px-8 py-5 text-center">النوع</th>
                                        <th class="px-8 py-5 text-center">الحالة</th>
                                        <th class="px-8 py-5">التاريخ</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-50">
                                    <?php foreach ($notifications as $notif): ?>
                                        <tr class="hover:bg-slate-50/80 transition-colors group">
                                            <td class="px-8 py-6">
                                                <div class="flex items-center gap-3">
                                                    <div class="w-9 h-9 bg-slate-100 rounded-full flex items-center justify-center text-slate-400 font-bold text-xs">
                                                        <?php echo mb_substr($notif['citizen_name'], 0, 1, 'UTF-8'); ?>
                                                    </div>
                                                    <p class="text-sm font-bold text-slate-800"><?php echo $notif['citizen_name']; ?></p>
                                                </div>
                                            </td>
                                            <td class="px-8 py-6">
                                                <p class="text-sm font-bold text-slate-700"><?php echo $notif['title']; ?></p>
                                            </td>
                                            <td class="px-8 py-6">
                                                <p class="text-sm text-slate-600 max-w-[300px] truncate"><?php echo truncate($notif['message'], 60); ?></p>
                                            </td>
                                            <td class="px-8 py-6 text-center">
                                                <span class="inline-flex items-center px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wide text-white <?php echo $typeColors[$notif['type']]; ?> shadow-sm">
                                                    <?php echo $typeLabels[$notif['type']]; ?>
                                                </span>
                                            </td>
                                            <td class="px-8 py-6 text-center">
                                                <?php if ($notif['is_read']): ?>
                                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wide text-slate-600 bg-slate-100">
                                                        مقروء
                                                    </span>
                                                <?php else: ?>
                                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wide text-primary-700 bg-primary-50">
                                                        غير مقروء
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-8 py-6">
                                                <p class="text-xs font-bold text-slate-400"><?php echo formatDate($notif['created_at']); ?></p>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination Section -->
                        <?php if ($totalPages > 1): ?>
                            <div class="px-8 py-6 border-t border-slate-50 bg-slate-50/30 flex flex-col sm:flex-row items-center justify-between gap-4">
                                <p class="text-xs font-bold text-slate-400">
                                    عرض <span class="text-slate-800"><?php echo (($page - 1) * $perPage) + 1; ?></span> إلى <span class="text-slate-800"><?php echo min($page * $perPage, $totalNotifications); ?></span> من أصل <span class="text-slate-800"><?php echo $totalNotifications; ?></span> إشعار
                                </p>
                                <div class="flex items-center gap-1">
                                    <?php if ($page > 1): ?>
                                        <a href="?page=<?php echo $page - 1; ?>&type=<?php echo $type; ?>&read_status=<?php echo $readStatus; ?>&search=<?php echo $search; ?>"
                                           class="w-10 h-10 flex items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 hover:bg-primary-50 hover:text-primary-700 transition-all">
                                            <i data-feather="chevron-right" class="w-4 h-4"></i>
                                        </a>
                                    <?php endif; ?>
                                    
                                    <?php 
                                    $start_page = max(1, $page - 1);
                                    $end_page = min($totalPages, $page + 1);
                                    for ($i = $start_page; $i <= $end_page; $i++): 
                                    ?>
                                        <a href="?page=<?php echo $i; ?>&type=<?php echo $type; ?>&read_status=<?php echo $readStatus; ?>&search=<?php echo $search; ?>"
                                           class="w-10 h-10 flex items-center justify-center rounded-xl font-bold text-xs transition-all <?php echo $i == $page ? 'bg-primary-800 text-white shadow-lg shadow-primary-900/20' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50'; ?>">
                                            <?php echo $i; ?>
                                        </a>
                                    <?php endfor; ?>

                                    <?php if ($page < $totalPages): ?>
                                        <a href="?page=<?php echo $page + 1; ?>&type=<?php echo $type; ?>&read_status=<?php echo $readStatus; ?>&search=<?php echo $search; ?>"
                                           class="w-10 h-10 flex items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 hover:bg-primary-50 hover:text-primary-700 transition-all">
                                            <i data-feather="chevron-left" class="w-4 h-4"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <script>
        feather.replace();
    </script>
</body>
</html>
