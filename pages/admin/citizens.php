<?php
/**
 * إدارة المواطنين - الأدمن 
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

// Handle toggle status action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_status') {
    $citizenId = intval($_POST['citizen_id']);
    
    // Get current status
    $stmt = $db->prepare("SELECT is_active FROM citizens WHERE id = ?");
    $stmt->execute([$citizenId]);
    $currentStatus = $stmt->fetchColumn();
    
    if ($currentStatus !== false) {
        // Toggle status
        $newStatus = $currentStatus ? 0 : 1;
        $stmt = $db->prepare("UPDATE citizens SET is_active = ? WHERE id = ?");
        $stmt->execute([$newStatus, $citizenId]);
        
        $_SESSION['flash_message'] = 'تم تغيير حالة الحساب بنجاح';
        $_SESSION['flash_type'] = 'success';
    } else {
        $_SESSION['flash_message'] = 'المواطن غير موجود';
        $_SESSION['flash_type'] = 'error';
    }
    
    redirect('citizens.php' . ($_GET ? '?' . http_build_query($_GET) : ''));
}

// Handle AJAX request for citizen details
if (isset($_GET['ajax']) && $_GET['ajax'] === 'get_citizen_details' && isset($_GET['citizen_id'])) {
    header('Content-Type: application/json; charset=utf-8');
    
    $citizenId = intval($_GET['citizen_id']);
    
    // Get citizen details
    $stmt = $db->prepare("
        SELECT c.*, 
               COUNT(r.id) as total_requests
        FROM citizens c
        LEFT JOIN requests r ON c.id = r.citizen_id
        WHERE c.id = ?
        GROUP BY c.id
    ");
    $stmt->execute([$citizenId]);
    $citizen = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$citizen) {
        echo json_encode(['error' => 'المواطن غير موجود']);
        exit;
    }
    
    // Get recent 5 requests
    $stmt = $db->prepare("
        SELECT r.id, r.request_number, r.title, r.status, r.created_at, s.title as service_title
        FROM requests r
        JOIN services s ON r.service_id = s.id
        WHERE r.citizen_id = ?
        ORDER BY r.created_at DESC
        LIMIT 5
    ");
    $stmt->execute([$citizenId]);
    $recentRequests = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format data
    $response = [
        'id' => $citizen['id'],
        'full_name' => $citizen['full_name'],
        'national_id' => $citizen['national_id'],
        'email' => $citizen['email'],
        'phone' => $citizen['phone'],
        'avatar' => $citizen['avatar'],
        'created_at' => formatDate($citizen['created_at'], 'full'),
        'email_verified_at' => $citizen['email_verified_at'] ? formatDate($citizen['email_verified_at'], 'full') : null,
        'is_active' => $citizen['is_active'],
        'total_requests' => $citizen['total_requests'],
        'recent_requests' => $recentRequests
    ];
    
    echo json_encode($response);
    exit;
}

$db = db();

// Pagination
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Filters
$status = sanitize($_GET['status'] ?? '');
$verification = sanitize($_GET['verification'] ?? '');
$search = sanitize($_GET['search'] ?? '');

// Build query
$where = [];
$params = [];

if ($status === 'active') {
    $where[] = "c.is_active = 1";
} elseif ($status === 'inactive') {
    $where[] = "c.is_active = 0";
}

if ($verification === 'verified') {
    $where[] = "c.email_verified_at IS NOT NULL";
} elseif ($verification === 'unverified') {
    $where[] = "c.email_verified_at IS NULL";
}

if ($search) {
    $where[] = "(c.full_name LIKE ? OR c.national_id LIKE ? OR c.email LIKE ? OR c.phone LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
}

$whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Count total citizens
$stmt = $db->prepare("SELECT COUNT(*) FROM citizens c $whereClause");
$stmt->execute($params);
$totalCitizens = $stmt->fetchColumn();
$totalPages = ceil($totalCitizens / $perPage);

// Get citizens with request count
$sql = "
    SELECT c.*, 
           COUNT(r.id) as requests_count,
           CASE WHEN c.email_verified_at IS NOT NULL THEN 1 ELSE 0 END as is_verified
    FROM citizens c
    LEFT JOIN requests r ON c.id = r.citizen_id
    $whereClause
    GROUP BY c.id
    ORDER BY c.created_at DESC
    LIMIT $perPage OFFSET $offset
";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$citizens = $stmt->fetchAll();

$pageTitle = 'إدارة المواطنين';
$currentPage = 'citizens';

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
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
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
    <style>
        body {
            font-family: 'Cairo', sans-serif;
        }
    </style>
</head>
<body class="bg-gray-50" x-data="citizenManager()">
    
    <div class="flex h-screen overflow-hidden">
        
        <!-- Sidebar -->
        <aside class="w-64 bg-primary-900 text-white flex-shrink-0">
            <div class="h-full flex flex-col">
                <!-- Logo -->
                <div class="p-6 border-b border-primary-800">
                    <h1 class="text-xl font-bold">بوابة أمانة حائل</h1>
                    <p class="text-xs text-primary-200 mt-1">لوحة التحكم</p>
                </div>

                <!-- Navigation -->
                <nav class="flex-1 overflow-y-auto py-6">
                    <!-- الرئيسية -->
                    <div class="px-4 mb-4">
                        <p class="text-xs font-semibold text-primary-300 uppercase mb-2">الرئيسية</p>
                        <a href="dashboard.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-primary-800 transition-colors">
                            <i data-feather="home" class="w-5 h-5"></i>
                            <span>لوحة التحكم</span>
                        </a>
                        <a href="requests.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-primary-800 transition-colors">
                            <i data-feather="inbox" class="w-5 h-5"></i>
                            <span>الطلبات</span>
                        </a>
                    </div>

                    <!-- إدارة -->
                    <div class="px-4 mb-4">
                        <p class="text-xs font-semibold text-primary-300 uppercase mb-2">إدارة</p>
                        <a href="services.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-primary-800 transition-colors">
                            <i data-feather="grid" class="w-5 h-5"></i>
                            <span>الخدمات</span>
                        </a>
                        <a href="categories.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-primary-800 transition-colors">
                            <i data-feather="folder" class="w-5 h-5"></i>
                            <span>التصنيفات</span>
                        </a>
                        <a href="citizens.php" class="flex items-center gap-3 px-4 py-3 rounded-lg bg-primary-800 transition-colors">
                            <i data-feather="users" class="w-5 h-5"></i>
                            <span>المواطنين</span>
                        </a>
                        <a href="notifications.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-primary-800 transition-colors">
                            <i data-feather="bell" class="w-5 h-5"></i>
                            <span>الإشعارات</span>
                        </a>
                        <a href="faqs.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-primary-800 transition-colors">
                            <i data-feather="help-circle" class="w-5 h-5"></i>
                            <span>الأسئلة الشائعة</span>
                        </a>
                    </div>

                    <!-- الإعدادات -->
                    <div class="px-4 mb-4">
                        <p class="text-xs font-semibold text-primary-300 uppercase mb-2">الإعدادات</p>
                        <a href="settings.php" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-primary-800 transition-colors">
                            <i data-feather="settings" class="w-5 h-5"></i>
                            <span>إعدادات النظام</span>
                        </a>
                    </div>
                </nav>

                <!-- User Info -->
                <div class="p-4 border-t border-primary-800">
                    <div class="flex items-center gap-3 mb-3">
                        <div class="w-10 h-10 rounded-full bg-primary-700 flex items-center justify-center">
                            <i data-feather="user" class="w-5 h-5"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium truncate"><?php echo sanitize(getCurrentAdmin()['name']); ?></p>
                            <p class="text-xs text-primary-300">مدير النظام</p>
                        </div>
                    </div>
                    <a href="logout.php" class="flex items-center justify-center gap-2 w-full px-4 py-2 bg-primary-800 hover:bg-primary-700 rounded-lg text-sm transition-colors">
                        <i data-feather="log-out" class="w-4 h-4"></i>
                        <span>تسجيل الخروج</span>
                    </a>
                </div>
            </div>
        </aside>

        <!-- Main Content -->
        <div class="flex-1 flex flex-col overflow-hidden">
            
            <!-- Header -->
            <header class="bg-white border-b border-gray-200 px-8 py-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-2xl font-bold text-gray-800"><?php echo $pageTitle; ?></h2>
                        <p class="text-sm text-gray-600 mt-1">إدارة حسابات المواطنين</p>
                    </div>
                </div>
            </header>

            <!-- Page Content -->
            <main class="flex-1 overflow-y-auto p-8">
                
                <?php 
                $flash = getFlashMessage();
                if ($flash): 
                ?>
                    <div class="mb-6">
                        <?php echo showMessage($flash['text'], $flash['type']); ?>
                    </div>
                <?php endif; ?>

                <!-- Filters and Search -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-6">
                    <form method="GET" class="flex flex-col md:flex-row gap-4">
                        <!-- Search -->
                        <div class="flex-1">
                            <div class="relative">
                                <i data-feather="search" class="w-5 h-5 text-gray-400 absolute right-3 top-1/2 -translate-y-1/2"></i>
                                <input type="text" name="search" value="<?php echo sanitize($search); ?>" 
                                    placeholder="البحث بالاسم، الهوية، البريد أو الجوال..." 
                                    class="w-full pr-10 pl-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                            </div>
                        </div>

                        <!-- Status Filter -->
                        <div class="w-full md:w-48">
                            <select name="status" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                <option value="">جميع الحالات</option>
                                <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>نشط</option>
                                <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>غير نشط</option>
                            </select>
                        </div>

                        <!-- Verification Filter -->
                        <div class="w-full md:w-48">
                            <select name="verification" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                <option value="">جميع التوثيقات</option>
                                <option value="verified" <?php echo $verification === 'verified' ? 'selected' : ''; ?>>موثق</option>
                                <option value="unverified" <?php echo $verification === 'unverified' ? 'selected' : ''; ?>>غير موثق</option>
                            </select>
                        </div>

                        <!-- Buttons -->
                        <div class="flex gap-2">
                            <button type="submit" class="px-6 py-3 bg-primary-600 hover:bg-primary-700 text-white rounded-lg transition-colors">
                                <i data-feather="filter" class="w-5 h-5 inline ml-2"></i>
                                تصفية
                            </button>
                            <?php if ($search || $status || $verification): ?>
                            <a href="citizens.php" class="px-6 py-3 bg-gray-200 hover:bg-gray-300 text-gray-700 rounded-lg transition-colors">
                                إعادة تعيين
                            </a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>

                <!-- Statistics -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-600 text-sm">إجمالي المواطنين</p>
                                <p class="text-3xl font-bold text-gray-900 mt-2"><?php echo number_format($totalCitizens); ?></p>
                            </div>
                            <div class="w-12 h-12 bg-primary-100 rounded-lg flex items-center justify-center">
                                <i data-feather="users" class="w-6 h-6 text-primary-600"></i>
                            </div>
                        </div>
                    </div>

                    <?php
                    $activeCount = $db->query("SELECT COUNT(*) FROM citizens WHERE is_active = 1")->fetchColumn();
                    $verifiedCount = $db->query("SELECT COUNT(*) FROM citizens WHERE email_verified_at IS NOT NULL")->fetchColumn();
                    ?>

                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-600 text-sm">حسابات نشطة</p>
                                <p class="text-3xl font-bold text-green-600 mt-2"><?php echo number_format($activeCount); ?></p>
                            </div>
                            <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                                <i data-feather="check-circle" class="w-6 h-6 text-green-600"></i>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-600 text-sm">بريد موثق</p>
                                <p class="text-3xl font-bold text-blue-600 mt-2"><?php echo number_format($verifiedCount); ?></p>
                            </div>
                            <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                                <i data-feather="mail" class="w-6 h-6 text-blue-600"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Citizens Table -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-50 border-b border-gray-200">
                                <tr>
                                    <th class="px-6 py-4 text-right text-xs font-semibold text-gray-600 uppercase">المواطن</th>
                                    <th class="px-6 py-4 text-right text-xs font-semibold text-gray-600 uppercase">رقم الهوية</th>
                                    <th class="px-6 py-4 text-right text-xs font-semibold text-gray-600 uppercase">البريد الإلكتروني</th>
                                    <th class="px-6 py-4 text-right text-xs font-semibold text-gray-600 uppercase">الجوال</th>
                                    <th class="px-6 py-4 text-right text-xs font-semibold text-gray-600 uppercase">تاريخ التسجيل</th>
                                    <th class="px-6 py-4 text-right text-xs font-semibold text-gray-600 uppercase">الطلبات</th>
                                    <th class="px-6 py-4 text-right text-xs font-semibold text-gray-600 uppercase">الحالة</th>
                                    <th class="px-6 py-4 text-center text-xs font-semibold text-gray-600 uppercase">الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php if (empty($citizens)): ?>
                                <tr>
                                    <td colspan="8" class="px-6 py-12 text-center text-gray-500">
                                        <i data-feather="users" class="w-12 h-12 mx-auto mb-4 text-gray-400"></i>
                                        <p>لا توجد حسابات مواطنين</p>
                                    </td>
                                </tr>
                                <?php else: ?>
                                <?php foreach ($citizens as $citizen): ?>
                                <tr class="hover:bg-gray-50 transition-colors">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <?php if ($citizen['avatar']): ?>
                                            <img src="../../<?php echo sanitize($citizen['avatar']); ?>" alt="" class="w-10 h-10 rounded-full object-cover">
                                            <?php else: ?>
                                            <div class="w-10 h-10 rounded-full bg-primary-100 text-primary-600 flex items-center justify-center font-semibold">
                                                <?php echo mb_substr($citizen['full_name'], 0, 1); ?>
                                            </div>
                                            <?php endif; ?>
                                            <div>
                                                <p class="font-medium text-gray-900"><?php echo sanitize($citizen['full_name']); ?></p>
                                                <?php if ($citizen['is_verified']): ?>
                                                <span class="inline-flex items-center gap-1 text-xs text-green-600">
                                                    <i data-feather="check-circle" class="w-3 h-3"></i>
                                                    موثق
                                                </span>
                                                <?php else: ?>
                                                <span class="inline-flex items-center gap-1 text-xs text-gray-500">
                                                    <i data-feather="circle" class="w-3 h-3"></i>
                                                    غير موثق
                                                </span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-gray-700"><?php echo sanitize($citizen['national_id']); ?></td>
                                    <td class="px-6 py-4 text-gray-700"><?php echo sanitize($citizen['email']); ?></td>
                                    <td class="px-6 py-4 text-gray-700"><?php echo sanitize($citizen['phone']); ?></td>
                                    <td class="px-6 py-4 text-gray-700"><?php echo formatDate($citizen['created_at'], 'short'); ?></td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex items-center gap-1 px-3 py-1 bg-blue-100 text-blue-700 rounded-full text-sm font-medium">
                                            <i data-feather="file-text" class="w-4 h-4"></i>
                                            <?php echo number_format($citizen['requests_count']); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <?php if ($citizen['is_active']): ?>
                                        <span class="inline-flex items-center gap-1 px-3 py-1 bg-green-100 text-green-700 rounded-full text-sm font-medium">
                                            <i data-feather="check-circle" class="w-4 h-4"></i>
                                            نشط
                                        </span>
                                        <?php else: ?>
                                        <span class="inline-flex items-center gap-1 px-3 py-1 bg-red-100 text-red-700 rounded-full text-sm font-medium">
                                            <i data-feather="x-circle" class="w-4 h-4"></i>
                                            غير نشط
                                        </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center justify-center gap-2">
                                            <button @click="viewDetails(<?php echo $citizen['id']; ?>)" class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors" title="عرض التفاصيل">
                                                <i data-feather="eye" class="w-5 h-5"></i>
                                            </button>
                                            <form method="POST" class="inline" onsubmit="return confirm('هل تريد تغيير حالة هذا الحساب؟');">
                                                <input type="hidden" name="action" value="toggle_status">
                                                <input type="hidden" name="citizen_id" value="<?php echo $citizen['id']; ?>">
                                                <button type="submit" class="p-2 text-orange-600 hover:bg-orange-50 rounded-lg transition-colors" title="تغيير الحالة">
                                                    <i data-feather="power" class="w-5 h-5"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                    <div class="px-6 py-4 bg-gray-50 border-t border-gray-200">
                        <div class="flex items-center justify-between">
                            <div class="text-sm text-gray-600">
                                عرض <?php echo count($citizens); ?> من أصل <?php echo number_format($totalCitizens); ?> مواطن
                            </div>
                            <div class="flex gap-2">
                                <?php if ($page > 1): ?>
                                <a href="?page=<?php echo $page - 1; ?><?php echo $status ? '&status=' . $status : ''; ?><?php echo $verification ? '&verification=' . $verification : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
                                   class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                                    السابق
                                </a>
                                <?php endif; ?>
                                
                                <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                <a href="?page=<?php echo $i; ?><?php echo $status ? '&status=' . $status : ''; ?><?php echo $verification ? '&verification=' . $verification : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
                                   class="px-4 py-2 border rounded-lg transition-colors <?php echo $i === $page ? 'bg-primary-600 text-white border-primary-600' : 'border-gray-300 hover:bg-gray-50'; ?>">
                                    <?php echo $i; ?>
                                </a>
                                <?php endfor; ?>
                                
                                <?php if ($page < $totalPages): ?>
                                <a href="?page=<?php echo $page + 1; ?><?php echo $status ? '&status=' . $status : ''; ?><?php echo $verification ? '&verification=' . $verification : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
                                   class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                                    التالي
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

            </main>
        </div>
    </div>

    <!-- View Citizen Details Modal -->
    <div x-show="showModal" 
         x-cloak
         class="fixed inset-0 z-50 overflow-y-auto" 
         style="display: none;">
        <!-- Overlay -->
        <div class="fixed inset-0 bg-black bg-opacity-50 transition-opacity" 
             @click="closeModal()"></div>
        
        <!-- Modal Content -->
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="relative bg-white rounded-xl shadow-xl max-w-4xl w-full max-h-[90vh] overflow-y-auto" 
                 @click.stop>
                
                <!-- Modal Header -->
                <div class="sticky top-0 bg-white border-b px-6 py-4 flex justify-between items-center rounded-t-xl">
                    <h3 class="text-xl font-bold text-gray-900">تفاصيل المواطن</h3>
                    <button @click="closeModal()" class="text-gray-400 hover:text-gray-600">
                        <i data-feather="x" class="w-6 h-6"></i>
                    </button>
                </div>

                <!-- Modal Body -->
                <div class="p-6" x-show="!loading">
                    <template x-if="citizenData">
                        <div class="space-y-6">
                            
                            <!-- Citizen Profile Section -->
                            <div class="bg-gradient-to-br from-primary-50 to-blue-50 rounded-xl p-6">
                                <div class="flex items-center gap-6">
                                    <!-- Avatar -->
                                    <template x-if="citizenData.avatar">
                                        <img :src="'../../' + citizenData.avatar" alt="" class="w-24 h-24 rounded-full object-cover border-4 border-white shadow-lg">
                                    </template>
                                    <template x-if="!citizenData.avatar">
                                        <div class="w-24 h-24 rounded-full bg-primary-600 text-white flex items-center justify-center font-bold text-3xl border-4 border-white shadow-lg">
                                            <span x-text="citizenData.full_name ? citizenData.full_name.charAt(0) : ''"></span>
                                        </div>
                                    </template>
                                    
                                    <!-- Basic Info -->
                                    <div class="flex-1">
                                        <h4 class="text-2xl font-bold text-gray-900 mb-2" x-text="citizenData.full_name"></h4>
                                        <div class="flex flex-wrap items-center gap-3">
                                            <span class="inline-flex items-center gap-1 px-3 py-1 bg-white rounded-full text-sm font-medium text-gray-700 shadow-sm">
                                                <i data-feather="credit-card" class="w-4 h-4"></i>
                                                <span x-text="citizenData.national_id"></span>
                                            </span>
                                            <template x-if="citizenData.email_verified_at">
                                                <span class="inline-flex items-center gap-1 px-3 py-1 bg-green-100 text-green-700 rounded-full text-sm font-medium">
                                                    <i data-feather="check-circle" class="w-4 h-4"></i>
                                                    بريد موثق
                                                </span>
                                            </template>
                                            <template x-if="!citizenData.email_verified_at">
                                                <span class="inline-flex items-center gap-1 px-3 py-1 bg-gray-100 text-gray-600 rounded-full text-sm font-medium">
                                                    <i data-feather="circle" class="w-4 h-4"></i>
                                                    بريد غير موثق
                                                </span>
                                            </template>
                                            <template x-if="citizenData.is_active">
                                                <span class="inline-flex items-center gap-1 px-3 py-1 bg-green-100 text-green-700 rounded-full text-sm font-medium">
                                                    <i data-feather="check-circle" class="w-4 h-4"></i>
                                                    حساب نشط
                                                </span>
                                            </template>
                                            <template x-if="!citizenData.is_active">
                                                <span class="inline-flex items-center gap-1 px-3 py-1 bg-red-100 text-red-700 rounded-full text-sm font-medium">
                                                    <i data-feather="x-circle" class="w-4 h-4"></i>
                                                    حساب غير نشط
                                                </span>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Contact Information -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="bg-gray-50 rounded-lg p-4">
                                    <div class="flex items-center gap-3 mb-2">
                                        <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                                            <i data-feather="mail" class="w-5 h-5 text-blue-600"></i>
                                        </div>
                                        <div>
                                            <p class="text-xs text-gray-500">البريد الإلكتروني</p>
                                            <p class="text-sm font-medium text-gray-900" x-text="citizenData.email"></p>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="bg-gray-50 rounded-lg p-4">
                                    <div class="flex items-center gap-3 mb-2">
                                        <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center">
                                            <i data-feather="phone" class="w-5 h-5 text-green-600"></i>
                                        </div>
                                        <div>
                                            <p class="text-xs text-gray-500">رقم الجوال</p>
                                            <p class="text-sm font-medium text-gray-900" x-text="citizenData.phone"></p>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="bg-gray-50 rounded-lg p-4">
                                    <div class="flex items-center gap-3 mb-2">
                                        <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center">
                                            <i data-feather="calendar" class="w-5 h-5 text-purple-600"></i>
                                        </div>
                                        <div>
                                            <p class="text-xs text-gray-500">تاريخ التسجيل</p>
                                            <p class="text-sm font-medium text-gray-900" x-text="citizenData.created_at"></p>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="bg-gray-50 rounded-lg p-4">
                                    <div class="flex items-center gap-3 mb-2">
                                        <div class="w-10 h-10 bg-orange-100 rounded-lg flex items-center justify-center">
                                            <i data-feather="file-text" class="w-5 h-5 text-orange-600"></i>
                                        </div>
                                        <div>
                                            <p class="text-xs text-gray-500">إجمالي الطلبات</p>
                                            <p class="text-2xl font-bold text-gray-900" x-text="citizenData.total_requests"></p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Email Verification Status -->
                            <template x-if="citizenData.email_verified_at">
                                <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                                    <div class="flex items-center gap-3">
                                        <i data-feather="check-circle" class="w-5 h-5 text-green-600"></i>
                                        <div>
                                            <p class="text-sm font-medium text-green-900">تم توثيق البريد الإلكتروني</p>
                                            <p class="text-xs text-green-700" x-text="'تاريخ التوثيق: ' + citizenData.email_verified_at"></p>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            <!-- Recent Requests Section -->
                            <div>
                                <h5 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                                    <i data-feather="list" class="w-5 h-5"></i>
                                    آخر الطلبات (آخر 5 طلبات)
                                </h5>
                                
                                <template x-if="citizenData.recent_requests && citizenData.recent_requests.length > 0">
                                    <div class="space-y-3">
                                        <template x-for="request in citizenData.recent_requests" :key="request.id">
                                            <div class="bg-white border border-gray-200 rounded-lg p-4 hover:border-primary-300 transition-colors">
                                                <div class="flex items-start justify-between gap-4">
                                                    <div class="flex-1">
                                                        <div class="flex items-center gap-2 mb-2">
                                                            <span class="text-xs font-mono px-2 py-1 bg-gray-100 text-gray-700 rounded" x-text="request.request_number"></span>
                                                            <span class="text-xs px-2 py-1 rounded" 
                                                                  :class="{
                                                                      'bg-slate-100 text-slate-700': request.status === 'received',
                                                                      'bg-amber-100 text-amber-700': request.status === 'under_review',
                                                                      'bg-blue-100 text-blue-700': request.status === 'in_progress',
                                                                      'bg-green-100 text-green-700': request.status === 'completed',
                                                                      'bg-red-100 text-red-700': request.status === 'rejected',
                                                                      'bg-orange-100 text-orange-700': request.status === 'postponed'
                                                                  }"
                                                                  x-text="getStatusLabel(request.status)">
                                                            </span>
                                                        </div>
                                                        <h6 class="font-medium text-gray-900 mb-1" x-text="request.title"></h6>
                                                        <p class="text-sm text-gray-600 mb-2">
                                                            <i data-feather="grid" class="w-4 h-4 inline ml-1"></i>
                                                            <span x-text="request.service_title"></span>
                                                        </p>
                                                        <p class="text-xs text-gray-500" x-text="request.created_at"></p>
                                                    </div>
                                                    <a :href="'request-details.php?id=' + request.id" 
                                                       class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors"
                                                       title="عرض التفاصيل">
                                                        <i data-feather="external-link" class="w-5 h-5"></i>
                                                    </a>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                                
                                <template x-if="!citizenData.recent_requests || citizenData.recent_requests.length === 0">
                                    <div class="text-center py-8 bg-gray-50 rounded-lg">
                                        <i data-feather="inbox" class="w-12 h-12 mx-auto mb-3 text-gray-400"></i>
                                        <p class="text-gray-500">لا توجد طلبات</p>
                                    </div>
                                </template>
                            </div>

                        </div>
                    </template>
                </div>

                <!-- Loading State -->
                <div x-show="loading" class="p-12 text-center">
                    <div class="inline-block animate-spin rounded-full h-12 w-12 border-b-2 border-primary-600"></div>
                    <p class="mt-4 text-gray-600">جاري تحميل البيانات...</p>
                </div>

                <!-- Modal Footer -->
                <div class="sticky bottom-0 bg-gray-50 border-t px-6 py-4 rounded-b-xl">
                    <button @click="closeModal()" class="px-6 py-2 bg-gray-200 hover:bg-gray-300 text-gray-700 rounded-lg transition-colors">
                        إغلاق
                    </button>
                </div>

            </div>
        </div>
    </div>

    <!-- Alpine.js Component Script -->
    <script>
        function citizenManager() {
            return {
                showModal: false,
                loading: false,
                citizenData: null,
                
                statusLabels: {
                    'received': 'استلام',
                    'under_review': 'تحت المراجعة',
                    'in_progress': 'قيد التنفيذ',
                    'completed': 'مكتمل',
                    'rejected': 'مرفوض',
                    'postponed': 'مؤجل'
                },
                
                viewDetails(citizenId) {
                    this.showModal = true;
                    this.loading = true;
                    this.citizenData = null;
                    
                    // Fetch citizen details
                    fetch(`?ajax=get_citizen_details&citizen_id=${citizenId}`)
                        .then(response => response.json())
                        .then(data => {
                            if (data.error) {
                                alert(data.error);
                                this.closeModal();
                            } else {
                                this.citizenData = data;
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            alert('حدث خطأ أثناء تحميل البيانات');
                            this.closeModal();
                        })
                        .finally(() => {
                            this.loading = false;
                            // Re-initialize Feather icons after content is loaded
                            setTimeout(() => feather.replace(), 100);
                        });
                },
                
                closeModal() {
                    this.showModal = false;
                    this.citizenData = null;
                },
                
                getStatusLabel(status) {
                    return this.statusLabels[status] || status;
                }
            };
        }
    </script>

    <!-- Feather Icons -->
    <script src="https://unpkg.com/feather-icons"></script>
    <script>
        feather.replace();
    </script>

</body>
</html>
