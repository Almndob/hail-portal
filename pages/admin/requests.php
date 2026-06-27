<?php
/**
 * إدارة الطلبات - الأدمن 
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
$status = sanitize($_GET['status'] ?? '');
$search = sanitize($_GET['search'] ?? '');

// Build query
$where = [];
$params = [];

if ($status) {
    $where[] = "r.status = ?";
    $params[] = $status;
}

if ($search) {
    $where[] = "(r.request_number LIKE ? OR c.full_name LIKE ? OR s.title LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Count
$stmt = $db->prepare("SELECT COUNT(*) FROM requests r $whereClause");
$stmt->execute($params);
$totalRequests = $stmt->fetchColumn();
$totalPages = ceil($totalRequests / $perPage);

// Get requests
$sql = "
    SELECT r.*, s.title as service_title, c.full_name as citizen_name, c.email as citizen_email, c.phone as citizen_phone
    FROM requests r
    JOIN services s ON r.service_id = s.id
    JOIN citizens c ON r.citizen_id = c.id
    $whereClause
    ORDER BY r.created_at DESC
    LIMIT $perPage OFFSET $offset
";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$requests = $stmt->fetchAll();

$statusLabels = REQUEST_STATUS;
$statusColors = [
    'received' => 'bg-slate-500',
    'under_review' => 'bg-amber-500',
    'in_progress' => 'bg-primary-600',
    'completed' => 'bg-emerald-500',
    'rejected' => 'bg-rose-500',
    'postponed' => 'bg-orange-500'
];

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $requestId = intval($_POST['request_id']);
    $newStatus = sanitize($_POST['status']);
    $notes = sanitize($_POST['notes'] ?? '');

    $stmt = $db->prepare("SELECT status FROM requests WHERE id = ?");
    $stmt->execute([$requestId]);
    $oldStatus = $stmt->fetchColumn();

    if ($oldStatus && $newStatus !== $oldStatus) {
        // Update request
        $stmt = $db->prepare("UPDATE requests SET status = ?, notes = ? WHERE id = ?");
        $stmt->execute([$newStatus, $notes, $requestId]);

        // Log status change
        logStatusChange($requestId, $oldStatus, $newStatus, $notes, $_SESSION['admin_id']);

        // Create notification for citizen
        $stmt = $db->prepare("SELECT citizen_id, request_number FROM requests WHERE id = ?");
        $stmt->execute([$requestId]);
        $req = $stmt->fetch();

        createNotification(
            $req['citizen_id'],
            'تحديث على طلبك',
            'تم تحديث حالة طلب رقم ' . $req['request_number'] . ' إلى: ' . $statusLabels[$newStatus]['label'],
            $requestId,
            'info',
            '../citizen/request-details.php?id=' . $requestId
        );

        $_SESSION['flash_message'] = 'تم تحديث حالة الطلب بنجاح';
        $_SESSION['flash_type'] = 'success';
        redirect('requests.php');
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الطلبات - <?php echo getSetting('site_name'); ?></title>
    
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
        
        <!-- Sidebar (Same as dashboard for consistency) -->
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

                <a href="requests.php" class="sidebar-link active group flex items-center gap-4 px-6 py-3.5 transition-all">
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
                        <h1 class="text-xl font-extrabold text-slate-800">إدارة الطلبات</h1>
                    </div>
                    <div class="flex items-center gap-4">
                        <div class="bg-primary-50 text-primary-700 px-4 py-1.5 rounded-full text-xs font-black border border-primary-100">
                            إجمالي: <?php echo number_format($totalRequests); ?> طلب
                        </div>
                    </div>
                </div>
            </header>

            <div class="p-8 max-w-[1600px] mx-auto">
                
                <!-- Filters Section -->
                <div class="bg-white rounded-[2rem] shadow-sm border border-slate-100 p-6 mb-8">
                    <form method="GET" class="flex flex-col md:flex-row gap-4 items-end">
                        <div class="flex-1 w-full space-y-2">
                            <label class="text-[11px] font-black text-slate-400 uppercase tracking-widest mr-1">البحث الذكي</label>
                            <div class="relative group">
                                <div class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none text-slate-400 group-focus-within:text-primary-600 transition-colors">
                                    <i data-feather="search" class="w-4 h-4"></i>
                                </div>
                                <input type="text" name="search" value="<?php echo $search; ?>"
                                       placeholder="ابحث برقم الطلب، اسم المواطن، أو نوع الخدمة..."
                                       class="w-full pr-11 pl-4 py-3 bg-slate-50 border border-slate-200 rounded-2xl focus:ring-4 focus:ring-primary-500/10 focus:border-primary-500 outline-none transition-all placeholder:text-slate-400 text-sm">
                            </div>
                        </div>
                        
                        <div class="w-full md:w-64 space-y-2">
                            <label class="text-[11px] font-black text-slate-400 uppercase tracking-widest mr-1">فلترة حسب الحالة</label>
                            <select name="status" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-2xl focus:ring-4 focus:ring-primary-500/10 focus:border-primary-500 outline-none transition-all text-sm appearance-none">
                                <option value="">جميع الحالات</option>
                                <?php foreach ($statusLabels as $key => $status_item): ?>
                                    <option value="<?php echo $key; ?>" <?php echo $status === $key ? 'selected' : ''; ?>>
                                        <?php echo $status_item['label']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <button type="submit" class="w-full md:w-auto px-8 py-3 bg-primary-800 text-white rounded-2xl hover:bg-primary-900 transition-all font-bold text-sm shadow-lg shadow-primary-900/20 flex items-center justify-center gap-2">
                            <span>تحديث النتائج</span>
                        </button>
                    </form>
                </div>

                <!-- Requests Table Card -->
                <div class="bg-white rounded-[2.5rem] shadow-sm border border-slate-100 overflow-hidden">
                    <?php if (empty($requests)): ?>
                        <div class="text-center py-20">
                            <div class="w-20 h-20 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-4">
                                <i data-feather="inbox" class="w-10 h-10 text-slate-300"></i>
                            </div>
                            <h3 class="text-lg font-bold text-slate-800">لا توجد نتائج</h3>
                            <p class="text-slate-400 mt-1">لم نجد أي طلبات تطابق معايير البحث الحالية.</p>
                            <a href="requests.php" class="inline-block mt-4 text-primary-600 font-bold hover:underline">إعادة ضبط الفلاتر</a>
                        </div>
                    <?php else: ?>
                        <div class="overflow-x-auto">
                            <table class="w-full text-right">
                                <thead>
                                    <tr class="text-slate-400 text-[11px] font-bold uppercase tracking-widest border-b border-slate-50 bg-slate-50/30">
                                        <th class="px-8 py-5">رقم الطلب</th>
                                        <th class="px-8 py-5">المواطن</th>
                                        <th class="px-8 py-5">نوع الخدمة</th>
                                        <th class="px-8 py-5 text-center">الحالة</th>
                                        <th class="px-8 py-5">التاريخ</th>
                                        <th class="px-8 py-5 text-left">الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-50">
                                    <?php foreach ($requests as $req): ?>
                                        <tr class="hover:bg-slate-50/80 transition-colors group">
                                            <td class="px-8 py-6">
                                                <span class="text-sm font-black text-primary-700 bg-primary-50 px-3 py-1.5 rounded-xl border border-primary-100">
                                                    #<?php echo $req['request_number']; ?>
                                                </span>
                                            </td>
                                            <td class="px-8 py-6">
                                                <div class="flex items-center gap-3">
                                                    <div class="w-9 h-9 bg-slate-100 rounded-full flex items-center justify-center text-slate-400 font-bold text-xs">
                                                        <?php echo mb_substr($req['citizen_name'], 0, 1, 'UTF-8'); ?>
                                                    </div>
                                                    <div>
                                                        <p class="text-sm font-bold text-slate-800 leading-none mb-1"><?php echo $req['citizen_name']; ?></p>
                                                        <p class="text-[11px] text-slate-400 font-medium"><?php echo $req['citizen_phone']; ?></p>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-8 py-6">
                                                <p class="text-sm text-slate-600 max-w-[220px] truncate font-medium"><?php echo $req['service_title']; ?></p>
                                            </td>
                                            <td class="px-8 py-6 text-center">
                                                <span class="inline-flex items-center px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wide text-white <?php echo $statusColors[$req['status']]; ?> shadow-sm">
                                                    <?php echo $statusLabels[$req['status']]['label']; ?>
                                                </span>
                                            </td>
                                            <td class="px-8 py-6">
                                                <p class="text-xs font-bold text-slate-400"><?php echo formatDate($req['created_at']); ?></p>
                                            </td>
                                            <td class="px-8 py-6">
                                                <div class="flex items-center justify-end gap-2">
                                                    <button onclick="openModal(<?php echo $req['id']; ?>, '<?php echo $req['status']; ?>')"
                                                            class="w-9 h-9 flex items-center justify-center text-primary-600 bg-primary-50 hover:bg-primary-600 hover:text-white rounded-xl transition-all shadow-sm" title="تحديث الحالة">
                                                        <i data-feather="edit-3" class="w-4 h-4"></i>
                                                    </button>
                                                    <a href="request-details.php?id=<?php echo $req['id']; ?>"
                                                       class="w-9 h-9 flex items-center justify-center text-slate-500 bg-slate-100 hover:bg-slate-800 hover:text-white rounded-xl transition-all shadow-sm" title="عرض التفاصيل">
                                                        <i data-feather="external-link" class="w-4 h-4"></i>
                                                    </a>
                                                </div>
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
                                    عرض <span class="text-slate-800"><?php echo (($page - 1) * $perPage) + 1; ?></span> إلى <span class="text-slate-800"><?php echo min($page * $perPage, $totalRequests); ?></span> من أصل <span class="text-slate-800"><?php echo $totalRequests; ?></span> طلب
                                </p>
                                <div class="flex items-center gap-1">
                                    <?php if ($page > 1): ?>
                                        <a href="?page=<?php echo $page - 1; ?>&status=<?php echo $status; ?>&search=<?php echo $search; ?>"
                                           class="w-10 h-10 flex items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 hover:bg-primary-50 hover:text-primary-700 transition-all">
                                            <i data-feather="chevron-right" class="w-4 h-4"></i>
                                        </a>
                                    <?php endif; ?>
                                    
                                    <?php 
                                    $start_page = max(1, $page - 1);
                                    $end_page = min($totalPages, $page + 1);
                                    for ($i = $start_page; $i <= $end_page; $i++): 
                                    ?>
                                        <a href="?page=<?php echo $i; ?>&status=<?php echo $status; ?>&search=<?php echo $search; ?>"
                                           class="w-10 h-10 flex items-center justify-center rounded-xl font-bold text-xs transition-all <?php echo $i == $page ? 'bg-primary-800 text-white shadow-lg shadow-primary-900/20' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50'; ?>">
                                            <?php echo $i; ?>
                                        </a>
                                    <?php endfor; ?>

                                    <?php if ($page < $totalPages): ?>
                                        <a href="?page=<?php echo $page + 1; ?>&status=<?php echo $status; ?>&search=<?php echo $search; ?>"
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

    <!-- Improved Status Update Modal -->
    <div x-data="{ 
            open: false, 
            requestId: null, 
            currentStatus: '' 
         }" 
         @open-modal.window="open = true; requestId = $event.detail.id; currentStatus = $event.detail.status"
         x-show="open" 
         class="fixed inset-0 z-[100] overflow-y-auto" 
         style="display: none;"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">
        
        <div class="flex items-center justify-center min-h-screen px-4 py-8">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="open = false"></div>
            
            <div class="bg-white rounded-[2.5rem] shadow-2xl w-full max-w-lg p-8 relative z-10 border border-slate-100"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 scale-95 translate-y-4"
                 x-transition:enter-end="opacity-100 scale-100 translate-y-0">
                
                <div class="flex items-center justify-between mb-8">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 bg-primary-50 rounded-2xl flex items-center justify-center text-primary-600">
                            <i data-feather="refresh-cw" class="w-6 h-6"></i>
                        </div>
                        <div>
                            <h3 class="text-xl font-black text-slate-800">تحديث حالة الطلب</h3>
                            <p class="text-xs text-slate-400 mt-0.5 font-medium">تغيير حالة المعالجة الحالية</p>
                        </div>
                    </div>
                    <button @click="open = false" class="text-slate-400 hover:text-slate-600 transition-colors">
                        <i data-feather="x" class="w-6 h-6"></i>
                    </button>
                </div>

                <form method="POST" class="space-y-6">
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="request_id" :value="requestId">

                    <div class="space-y-2">
                        <label class="text-[11px] font-black text-slate-400 uppercase tracking-widest mr-1">الحالة الجديدة</label>
                        <div class="grid grid-cols-2 gap-3">
                            <?php foreach ($statusLabels as $key => $status_opt): ?>
                                <label class="relative flex items-center p-3 rounded-2xl border cursor-pointer transition-all hover:bg-slate-50"
                                       :class="currentStatus === '<?php echo $key; ?>' ? 'border-primary-600 bg-primary-50/50 ring-2 ring-primary-500/10' : 'border-slate-100'">
                                    <input type="radio" name="status" value="<?php echo $key; ?>" x-model="currentStatus" class="hidden">
                                    <div class="flex items-center gap-2">
                                        <div class="w-2 h-2 rounded-full <?php echo $statusColors[$key]; ?>"></div>
                                        <span class="text-xs font-bold text-slate-700"><?php echo $status_opt['label']; ?></span>
                                    </div>
                                    <div x-show="currentStatus === '<?php echo $key; ?>'" class="absolute left-3">
                                        <i data-feather="check-circle" class="w-4 h-4 text-primary-600"></i>
                                    </div>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="text-[11px] font-black text-slate-400 uppercase tracking-widest mr-1">ملاحظات التحديث</label>
                        <textarea name="notes" rows="4"
                                  class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-2xl focus:ring-4 focus:ring-primary-500/10 focus:border-primary-500 outline-none transition-all placeholder:text-slate-400 text-sm"
                                  placeholder="اكتب هنا أي تفاصيل إضافية للمواطن بخصوص هذا التحديث..."></textarea>
                    </div>

                    <div class="flex items-center gap-3 pt-4">
                        <button type="submit"
                                class="flex-1 py-4 bg-primary-800 text-white rounded-2xl hover:bg-primary-900 transition-all font-bold shadow-lg shadow-primary-900/20">حفظ التغييرات</button>
                        <button type="button" @click="open = false"
                                class="px-8 py-4 bg-slate-100 text-slate-600 rounded-2xl hover:bg-slate-200 transition-all font-bold">إلغاء</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function openModal(id, status) {
            window.dispatchEvent(new CustomEvent('open-modal', { detail: { id, status } }));
        }
        feather.replace();
    </script>
</body>
</html>
